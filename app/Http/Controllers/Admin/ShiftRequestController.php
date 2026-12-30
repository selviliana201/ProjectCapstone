<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\ShiftRequest;
use App\Models\ShiftSchedule;
use App\Notifications\ShiftRequestDecidedNotification;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ShiftRequestController extends Controller
{
    /**
     * KF-05 / UC-05: Daftar pengajuan pertukaran shift untuk diputuskan admin.
     */
    public function index(Request $request)
    {
        $status = $request->input('status', '');
        $department = $request->input('department', '');
        $search = trim((string) $request->input('search', ''));

        $query = ShiftRequest::query()
            ->with([
                'employee:id,nip,name,department,position',
                'fromShift:id,name,start_time,end_time',
                'toShift:id,name,start_time,end_time',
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

        if ($search !== '') {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $requests = $query->get()->map(fn (ShiftRequest $req) => [
            'id' => $req->id,
            'employee_name' => $req->employee?->name ?? '-',
            'employee_nip' => $req->employee?->nip ?? '-',
            'department' => $req->employee?->department ?? '-',
            'position' => $req->employee?->position ?? '-',
            'request_date' => $req->request_date->toDateString(),
            'request_date_label' => $req->request_date->translatedFormat('l, d M Y'),
            'from_shift_name' => $req->fromShift?->name ?? '-',
            'from_shift_time' => $req->fromShift ? "{$req->fromShift->start_time} - {$req->fromShift->end_time}" : '-',
            'to_shift_name' => $req->toShift?->name ?? '-',
            'to_shift_time' => $req->toShift ? "{$req->toShift->start_time} - {$req->toShift->end_time}" : '-',
            'reason' => $req->reason,
            'status' => $req->status,
            'admin_note' => $req->admin_note,
            'decided_by' => $req->decidedBy?->name,
            'decided_at' => $req->decided_at?->translatedFormat('d M Y H:i'),
            'created_at' => $req->created_at?->translatedFormat('d M Y H:i'),
        ]);

        $departments = Employee::query()
            ->whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $counts = [
            'pending' => ShiftRequest::where('status', 'pending')->count(),
            'approved' => ShiftRequest::where('status', 'approved')->count(),
            'rejected' => ShiftRequest::where('status', 'rejected')->count(),
            'cancelled' => ShiftRequest::where('status', 'cancelled')->count(),
        ];

        return Inertia::render('Auth/Admin/ShiftRequest/Index', [
            'requests' => $requests,
            'departments' => $departments,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'department' => $department,
                'search' => $search,
            ],
        ]);
    }

    /**
     * KF-05 / UC-05: Menyetujui pengajuan pertukaran shift & memperbarui jadwal otomatis (transaksi atomik KNF-06).
     */
    public function approve(Request $request, ShiftRequest $shiftRequest)
    {
        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $errorMessage = null;

        DB::transaction(function () use ($shiftRequest, $validated, &$errorMessage) {
            $locked = ShiftRequest::with(['employee.user', 'fromShift', 'toShift'])
                ->lockForUpdate()
                ->findOrFail($shiftRequest->id);

            if ($locked->status !== 'pending') {
                $errorMessage = 'Pengajuan ini sudah diproses sebelumnya.';
                return;
            }

            // UC-05 Alternative Flow: pastikan jadwal belum berubah & tidak bentrok cuti
            $schedule = ShiftSchedule::query()
                ->lockForUpdate()
                ->where('employee_id', $locked->employee_id)
                ->whereDate('schedule_date', $locked->request_date->toDateString())
                ->first();

            if (!$schedule || (int) $schedule->shift_id !== (int) $locked->from_shift_id) {
                $errorMessage = 'Jadwal shift pegawai telah berubah sejak pengajuan dibuat sehingga persetujuan tidak dapat diproses.';
                return;
            }

            $hasApprovedLeave = LeaveRequest::query()
                ->where('employee_id', $locked->employee_id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $locked->request_date->toDateString())
                ->whereDate('end_date', '>=', $locked->request_date->toDateString())
                ->exists();

            if ($hasApprovedLeave) {
                $errorMessage = 'Tanggal tersebut bentrok dengan cuti yang sudah disetujui sehingga persetujuan tidak dapat diproses.';
                return;
            }

            // Perbarui jadwal shift pegawai secara otomatis
            $schedule->update([
                'shift_id' => $locked->to_shift_id,
                'notes' => trim(($schedule->notes ? $schedule->notes . ' | ' : '') . "Ditukar dari Shift {$locked->fromShift->name} ke {$locked->toShift->name}"),
            ]);

            $locked->update([
                'shift_schedule_id' => $schedule->id,
                'status' => 'approved',
                'admin_note' => $validated['admin_note'] ?? null,
                'decided_by' => Auth::id(),
                'decided_at' => now(),
            ]);

            $empName = $locked->employee?->name ?? 'Pegawai';
            $dateStr = $locked->request_date->toDateString();

            AuditLogger::record(
                'shift_request.approved',
                'ShiftRequest',
                $locked->id,
                "Menyetujui pertukaran shift {$empName} tanggal {$dateStr} ({$locked->fromShift->name} -> {$locked->toShift->name}).",
                [
                    'employee_id' => $locked->employee_id,
                    'schedule_id' => $schedule->id,
                    'from_shift_id' => $locked->from_shift_id,
                    'to_shift_id' => $locked->to_shift_id,
                    'admin_note' => $validated['admin_note'] ?? null,
                ]
            );
        });

        if ($errorMessage) {
            return back()->with('error', $errorMessage);
        }

        $shiftRequest->refresh()->load(['employee.user', 'fromShift', 'toShift']);
        if ((bool) Setting::get('notify_employee_decision', '1') && $shiftRequest->employee?->user) {
            $shiftRequest->employee->user->notify(new ShiftRequestDecidedNotification($shiftRequest));
        }

        return back()->with('success', 'Pengajuan pertukaran shift disetujui dan jadwal pegawai telah diperbarui otomatis.');
    }

    /**
     * KF-05 / UC-05: Menolak pengajuan pertukaran shift disertai catatan.
     */
    public function reject(Request $request, ShiftRequest $shiftRequest)
    {
        $validated = $request->validate([
            'admin_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'admin_note.required' => 'Catatan alasan penolakan wajib diisi.',
            'admin_note.min' => 'Catatan alasan penolakan minimal 3 karakter.',
        ]);

        if ($shiftRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan ini sudah diproses sebelumnya.');
        }

        $shiftRequest->update([
            'status' => 'rejected',
            'admin_note' => $validated['admin_note'],
            'decided_by' => Auth::id(),
            'decided_at' => now(),
        ]);

        $shiftRequest->load(['employee.user', 'fromShift', 'toShift']);

        AuditLogger::record(
            'shift_request.rejected',
            'ShiftRequest',
            $shiftRequest->id,
            "Menolak pertukaran shift {$shiftRequest->employee?->name} tanggal {$shiftRequest->request_date->toDateString()}.",
            ['admin_note' => $validated['admin_note']]
        );

        if ((bool) Setting::get('notify_employee_decision', '1') && $shiftRequest->employee?->user) {
            $shiftRequest->employee->user->notify(new ShiftRequestDecidedNotification($shiftRequest));
        }

        return back()->with('success', 'Pengajuan pertukaran shift telah ditolak.');
    }
}
