<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Setting;
use App\Models\ShiftSchedule;
use App\Notifications\LeaveRequestDecidedNotification;
use App\Services\AuditLogger;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class LeaveRequestController extends Controller
{
    /**
     * KF-08 / UC-08: Daftar pengajuan cuti pegawai untuk diputuskan admin.
     */
    public function index(Request $request)
    {
        $status = (string) $request->input('status', '');
        $department = (string) $request->input('department', '');
        $leaveTypeId = (string) $request->input('leave_type_id', '');
        $search = trim((string) $request->input('search', ''));

        $query = LeaveRequest::query()
            ->with([
                'employee:id,nip,name,department,position',
                'leaveType:id,name',
                'decidedBy:id,name',
            ])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest();

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($department !== '') {
            $query->whereHas('employee', fn ($q) => $q->where('department', $department));
        }

        if ($leaveTypeId !== '') {
            $query->where('leave_type_id', $leaveTypeId);
        }

        if ($search !== '') {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $items = $query->get();

        // Ambil sisa saldo cuti terkait agar admin bisa memeriksa sebelum approve
        $balances = LeaveBalance::query()
            ->whereIn('employee_id', $items->pluck('employee_id')->unique())
            ->get()
            ->keyBy(fn (LeaveBalance $b) => "{$b->employee_id}_{$b->leave_type_id}_{$b->year}");

        $requests = $items->map(function (LeaveRequest $req) use ($balances) {
            $balKey = "{$req->employee_id}_{$req->leave_type_id}_{$req->start_date->year}";
            $bal = $balances->get($balKey);

            return [
                'id' => $req->id,
                'employee_name' => $req->employee?->name ?? '-',
                'employee_nip' => $req->employee?->nip ?? '-',
                'department' => $req->employee?->department ?? '-',
                'position' => $req->employee?->position ?? '-',
                'leave_type' => $req->leaveType?->name ?? 'Cuti',
                'start_date' => $req->start_date->toDateString(),
                'end_date' => $req->end_date->toDateString(),
                'date_range_label' => $req->start_date->isSameDay($req->end_date)
                    ? $req->start_date->translatedFormat('d M Y')
                    : $req->start_date->translatedFormat('d M Y') . ' - ' . $req->end_date->translatedFormat('d M Y'),
                'total_days' => $req->total_days,
                'remaining_quota' => $bal?->remaining_days,
                'reason' => $req->reason,
                'has_attachment' => !empty($req->attachment_path),
                'attachment_url' => $req->attachment_path ? route('leave-requests.attachment', $req->id) : null,
                'status' => $req->status,
                'admin_note' => $req->admin_note,
                'decided_by' => $req->decidedBy?->name,
                'decided_at' => $req->decided_at?->translatedFormat('d M Y H:i'),
                'created_at' => $req->created_at?->translatedFormat('d M Y H:i'),
            ];
        });

        $departments = Employee::query()
            ->whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $leaveTypes = LeaveType::orderBy('name')->get(['id', 'name']);

        $counts = [
            'pending' => LeaveRequest::where('status', 'pending')->count(),
            'approved' => LeaveRequest::where('status', 'approved')->count(),
            'rejected' => LeaveRequest::where('status', 'rejected')->count(),
            'cancelled' => LeaveRequest::where('status', 'cancelled')->count(),
        ];

        return Inertia::render('Auth/Admin/LeaveRequest/Index', [
            'requests' => $requests,
            'departments' => $departments,
            'leaveTypes' => $leaveTypes,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'department' => $department,
                'leave_type_id' => $leaveTypeId,
                'search' => $search,
            ],
        ]);
    }

    /**
     * KF-08 / UC-08: Menyetujui pengajuan cuti secara atomik (KNF-06):
     * - Cek sisa kuota & bentrok ulang
     * - Kurangi saldo cuti otomatis
     * - Catat status kehadiran sebagai 'cuti' pada setiap tanggal cuti
     * - Hapus jadwal shift yang bentrok pada tanggal cuti
     */
    public function approve(Request $request, LeaveRequest $leaveRequest)
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $errorMessage = null;

        DB::transaction(function () use ($leaveRequest, $validated, &$errorMessage) {
            $locked = LeaveRequest::with(['employee.user', 'leaveType'])
                ->lockForUpdate()
                ->findOrFail($leaveRequest->id);

            if ($locked->status !== 'pending') {
                $errorMessage = 'Pengajuan cuti ini sudah diproses sebelumnya.';
                return;
            }

            $year = (int) $locked->start_date->year;

            $balance = LeaveBalance::query()
                ->lockForUpdate()
                ->where('employee_id', $locked->employee_id)
                ->where('leave_type_id', $locked->leave_type_id)
                ->where('year', $year)
                ->first();

            if (!$balance) {
                $balance = LeaveBalance::create([
                    'employee_id' => $locked->employee_id,
                    'leave_type_id' => $locked->leave_type_id,
                    'year' => $year,
                    'allocated_days' => $locked->leaveType->default_quota,
                    'remaining_days' => $locked->leaveType->default_quota,
                ]);
            }

            // UC-08 Alternative Flow: cek kecukupan kuota ulang
            if ($balance->remaining_days < $locked->total_days) {
                $errorMessage = "Sisa kuota cuti tidak lagi mencukupi (tersisa {$balance->remaining_days} hari, diajukan {$locked->total_days} hari). Persetujuan tidak dapat diproses.";
                return;
            }

            // Cek bentrok cuti lain yang sudah disetujui
            $overlap = LeaveRequest::query()
                ->where('employee_id', $locked->employee_id)
                ->where('id', '!=', $locked->id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $locked->end_date->toDateString())
                ->whereDate('end_date', '>=', $locked->start_date->toDateString())
                ->exists();

            if ($overlap) {
                $errorMessage = 'Tanggal cuti bentrok dengan cuti lain yang sudah disetujui.';
                return;
            }

            // 1. Kurangi saldo cuti otomatis
            $balance->decrement('remaining_days', $locked->total_days);

            // 2. Tandai status kehadiran sebagai 'cuti' & bersihkan jadwal shift bentrok pada tanggal cuti
            $leaveName = $locked->leaveType?->name ?? 'Cuti';
            $period = CarbonPeriod::create($locked->start_date, $locked->end_date);

            foreach ($period as $date) {
                $dateStr = $date->toDateString();

                Attendance::updateOrCreate(
                    [
                        'employee_id' => $locked->employee_id,
                        'attendance_date' => $dateStr,
                    ],
                    [
                        'status' => 'cuti',
                        'notes' => "{$leaveName}: {$locked->reason}",
                    ]
                );
            }

            ShiftSchedule::query()
                ->where('employee_id', $locked->employee_id)
                ->whereBetween('schedule_date', [$locked->start_date->toDateString(), $locked->end_date->toDateString()])
                ->delete();

            // 3. Perbarui status pengajuan cuti
            $locked->update([
                'status' => 'approved',
                'admin_note' => $validated['admin_note'] ?? null,
                'decided_by' => Auth::id(),
                'decided_at' => now(),
            ]);

            AuditLogger::record(
                'leave_request.approved',
                'LeaveRequest',
                $locked->id,
                "Menyetujui {$leaveName} {$locked->employee?->name} ({$locked->start_date->toDateString()} s/d {$locked->end_date->toDateString()}, {$locked->total_days} hari). Sisa kuota: {$balance->fresh()->remaining_days} hari.",
                [
                    'employee_id' => $locked->employee_id,
                    'leave_type_id' => $locked->leave_type_id,
                    'total_days' => $locked->total_days,
                    'remaining_after' => $balance->fresh()->remaining_days,
                    'admin_note' => $validated['admin_note'] ?? null,
                ]
            );
        });

        if ($errorMessage) {
            return back()->with('error', $errorMessage);
        }

        $leaveRequest->refresh()->load(['employee.user', 'leaveType']);
        if ((bool) Setting::get('notify_employee_decision', '1') && $leaveRequest->employee?->user) {
            $leaveRequest->employee->user->notify(new LeaveRequestDecidedNotification($leaveRequest));
        }

        return back()->with('success', 'Pengajuan cuti disetujui. Saldo cuti telah dikurangi dan status kehadiran tercatat sebagai Cuti.');
    }

    /**
     * KF-08 / UC-08: Menolak pengajuan cuti disertai catatan.
     */
    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        $validated = $request->validate([
            'admin_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'admin_note.required' => 'Catatan alasan penolakan wajib diisi.',
            'admin_note.min' => 'Catatan alasan penolakan minimal 3 karakter.',
        ]);

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan cuti ini sudah diproses sebelumnya.');
        }

        $leaveRequest->update([
            'status' => 'rejected',
            'admin_note' => $validated['admin_note'],
            'decided_by' => Auth::id(),
            'decided_at' => now(),
        ]);

        $leaveRequest->load(['employee.user', 'leaveType']);

        AuditLogger::record(
            'leave_request.rejected',
            'LeaveRequest',
            $leaveRequest->id,
            "Menolak pengajuan {$leaveRequest->leaveType?->name} {$leaveRequest->employee?->name}.",
            ['admin_note' => $validated['admin_note']]
        );

        if ((bool) Setting::get('notify_employee_decision', '1') && $leaveRequest->employee?->user) {
            $leaveRequest->employee->user->notify(new LeaveRequestDecidedNotification($leaveRequest));
        }

        return back()->with('success', 'Pengajuan cuti telah ditolak.');
    }
}
