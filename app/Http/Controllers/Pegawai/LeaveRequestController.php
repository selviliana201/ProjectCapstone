<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\LeaveRequestSubmittedNotification;
use App\Notifications\RequestCancelledNotification;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class LeaveRequestController extends Controller
{
    /**
     * KF-07 / UC-07: Halaman pengajuan cuti & ringkasan saldo cuti pegawai.
     */
    public function index(Request $request)
    {
        $employee = $request->user()->employee;
        $currentYear = (int) now()->year;

        $leaveTypes = LeaveType::orderBy('name')->get();
        $balances = collect();
        $requests = collect();

        if ($employee) {
            // Pastikan pegawai memiliki record saldo untuk tahun berjalan
            $existingBalances = LeaveBalance::query()
                ->where('employee_id', $employee->id)
                ->where('year', $currentYear)
                ->get()
                ->keyBy('leave_type_id');

            $pendingDaysByType = LeaveRequest::query()
                ->where('employee_id', $employee->id)
                ->where('status', 'pending')
                ->whereYear('start_date', $currentYear)
                ->selectRaw('leave_type_id, SUM(total_days) as total')
                ->groupBy('leave_type_id')
                ->pluck('total', 'leave_type_id');

            $balances = $leaveTypes->map(function (LeaveType $type) use ($employee, $currentYear, $existingBalances, $pendingDaysByType) {
                $bal = $existingBalances->get($type->id);
                if (!$bal) {
                    $bal = LeaveBalance::firstOrCreate(
                        [
                            'employee_id' => $employee->id,
                            'leave_type_id' => $type->id,
                            'year' => $currentYear,
                        ],
                        [
                            'allocated_days' => $type->default_quota,
                            'remaining_days' => $type->default_quota,
                        ]
                    );
                }

                $pendingDays = (int) ($pendingDaysByType[$type->id] ?? 0);

                return [
                    'leave_type_id' => $type->id,
                    'name' => $type->name,
                    'requires_attachment' => $type->requires_attachment,
                    'description' => $type->description,
                    'allocated_days' => $bal->allocated_days,
                    'remaining_days' => $bal->remaining_days,
                    'pending_days' => $pendingDays,
                    'available_days' => max(0, $bal->remaining_days - $pendingDays),
                    'used_days' => $bal->used_days,
                ];
            });

            $requests = LeaveRequest::query()
                ->with(['leaveType:id,name', 'decidedBy:id,name'])
                ->where('employee_id', $employee->id)
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (LeaveRequest $req) => [
                    'id' => $req->id,
                    'leave_type' => $req->leaveType?->name ?? 'Cuti',
                    'start_date' => $req->start_date->toDateString(),
                    'end_date' => $req->end_date->toDateString(),
                    'date_range_label' => $req->start_date->isSameDay($req->end_date)
                        ? $req->start_date->translatedFormat('d M Y')
                        : $req->start_date->translatedFormat('d M Y') . ' - ' . $req->end_date->translatedFormat('d M Y'),
                    'total_days' => $req->total_days,
                    'reason' => $req->reason,
                    'has_attachment' => !empty($req->attachment_path),
                    'attachment_url' => $req->attachment_path ? route('leave-requests.attachment', $req->id) : null,
                    'status' => $req->status,
                    'admin_note' => $req->admin_note,
                    'decided_by' => $req->decidedBy?->name,
                    'decided_at' => $req->decided_at?->translatedFormat('d M Y H:i'),
                    'created_at' => $req->created_at?->translatedFormat('d M Y H:i'),
                ]);
        }

        return Inertia::render('Auth/pegawai/PengajuanCuti', [
            'currentYear' => $currentYear,
            'balances' => $balances,
            'requests' => $requests,
        ]);
    }

    /**
     * KF-07 / UC-07: Mengirim pengajuan cuti pegawai dengan validasi kuota, bentrok, & lampiran.
     */
    public function store(Request $request)
    {
        $employee = $request->user()->employee;
        if (!$employee) {
            return back()->with('error', 'Data pegawai tidak ditemukan.');
        }

        $validated = $request->validate([
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'leave_type_id.required' => 'Jenis cuti wajib dipilih.',
            'start_date.after_or_equal' => 'Tanggal mulai cuti tidak boleh sebelum hari ini.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'reason.required' => 'Alasan pengajuan cuti wajib diisi.',
            'attachment.mimes' => 'Lampiran harus berformat PDF, JPG, atau PNG.',
            'attachment.max' => 'Ukuran lampiran maksimal 2 MB.',
        ]);

        $leaveType = LeaveType::findOrFail($validated['leave_type_id']);
        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->startOfDay();

        if ($startDate->year !== $endDate->year) {
            return back()->withErrors([
                'end_date' => 'Pengajuan cuti lintas tahun harap dipisahkan per tahun kalender agar perhitungan saldo akurat.',
            ]);
        }

        // UC-07 Alternative Flow: cek kewajiban lampiran (mis. Cuti Sakit)
        if ($leaveType->requires_attachment && !$request->hasFile('attachment')) {
            return back()->withErrors([
                'attachment' => "Jenis {$leaveType->name} wajib melampirkan bukti pendukung (mis. surat keterangan dokter).",
            ]);
        }

        $totalDays = (int) $startDate->diffInDays($endDate) + 1;
        $year = (int) $startDate->year;

        // Cek sisa kuota cuti
        $balance = LeaveBalance::firstOrCreate(
            [
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'year' => $year,
            ],
            [
                'allocated_days' => $leaveType->default_quota,
                'remaining_days' => $leaveType->default_quota,
            ]
        );

        $pendingSameTypeDays = (int) LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('status', 'pending')
            ->whereYear('start_date', $year)
            ->sum('total_days');

        $availableDays = max(0, $balance->remaining_days - $pendingSameTypeDays);

        if ($totalDays > $availableDays) {
            return back()->withErrors([
                'end_date' => "Sisa kuota {$leaveType->name} tahun {$year} tidak mencukupi (tersedia {$availableDays} hari, diajukan {$totalDays} hari).",
            ]);
        }

        // Cek bentrok tanggal dengan pengajuan cuti lain (pending atau approved)
        $conflictingLeave = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->first();

        if ($conflictingLeave) {
            $range = $conflictingLeave->start_date->translatedFormat('d M Y') . ' - ' . $conflictingLeave->end_date->translatedFormat('d M Y');
            return back()->withErrors([
                'start_date' => "Tanggal cuti bentrok dengan pengajuan cuti Anda yang lain ({$range}).",
            ]);
        }

        // Simpan lampiran di disk privat agar hanya pemilik & admin yang dapat mengakses (KNF-02)
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave-attachments', 'local');
        }

        $leaveRequest = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_days' => $totalDays,
            'reason' => $validated['reason'],
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        $leaveRequest->load(['employee', 'leaveType']);

        AuditLogger::record(
            'leave_request.submitted',
            'LeaveRequest',
            $leaveRequest->id,
            "{$employee->name} mengajukan {$leaveType->name} ({$startDate->toDateString()} s/d {$endDate->toDateString()}, {$totalDays} hari).",
            [
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'total_days' => $totalDays,
            ]
        );

        if ((bool) Setting::get('notify_admin_new_request', '1')) {
            $admins = User::where('role', 'admin')->get();
            Notification::send($admins, new LeaveRequestSubmittedNotification($leaveRequest));
        }

        return back()->with('success', 'Pengajuan cuti berhasil dikirim dan menunggu persetujuan administrator.');
    }

    /**
     * KF-09 / UC-09: Membatalkan pengajuan cuti yang masih pending.
     */
    public function cancel(Request $request, LeaveRequest $leaveRequest)
    {
        $employee = $request->user()->employee;

        if (!$employee || $leaveRequest->employee_id !== $employee->id) {
            abort(403, 'Anda tidak berhak membatalkan pengajuan ini.');
        }

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan cuti sudah diproses administrator dan tidak dapat dibatalkan.');
        }

        $leaveRequest->update(['status' => 'cancelled']);
        $leaveRequest->load('leaveType');

        $range = $leaveRequest->start_date->translatedFormat('d M Y') . ' - ' . $leaveRequest->end_date->translatedFormat('d M Y');

        AuditLogger::record(
            'leave_request.cancelled',
            'LeaveRequest',
            $leaveRequest->id,
            "{$employee->name} membatalkan pengajuan {$leaveRequest->leaveType?->name} ({$range})."
        );

        $admins = User::where('role', 'admin')->get();
        Notification::send($admins, new RequestCancelledNotification(
            $employee->name,
            'Cuti',
            "{$leaveRequest->leaveType?->name} {$range}",
            route('admin.leave-requests.index')
        ));

        return back()->with('success', 'Pengajuan cuti berhasil dibatalkan.');
    }

    /**
     * KNF-02: Mengunduh/melihat lampiran bukti cuti hanya untuk pemilik pengajuan atau administrator.
     */
    public function downloadAttachment(Request $request, LeaveRequest $leaveRequest)
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $isOwner = $user->employee && $user->employee->id === $leaveRequest->employee_id;

        if (!$isAdmin && !$isOwner) {
            abort(403, 'Anda tidak memiliki izin mengakses lampiran ini.');
        }

        if (!$leaveRequest->attachment_path || !Storage::disk('local')->exists($leaveRequest->attachment_path)) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        return Storage::disk('local')->response($leaveRequest->attachment_path);
    }
}
