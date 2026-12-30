<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\ShiftRequest;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Notifications\RequestCancelledNotification;
use App\Notifications\ShiftRequestSubmittedNotification;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class ShiftRequestController extends Controller
{
    /**
     * KF-04 / UC-04: Halaman pengajuan pertukaran shift milik pegawai.
     */
    public function index(Request $request)
    {
        $employee = $request->user()->employee;
        $minDaysBefore = (int) Setting::get('shift_request_min_days_before', 1);
        $earliestDate = now()->startOfDay()->addDays($minDaysBefore)->toDateString();

        $upcomingSchedules = collect();
        $myRequests = collect();

        if ($employee) {
            $upcomingSchedules = ShiftSchedule::query()
                ->with('shift:id,name,start_time,end_time')
                ->where('employee_id', $employee->id)
                ->whereDate('schedule_date', '>=', now()->toDateString())
                ->orderBy('schedule_date')
                ->limit(60)
                ->get()
                ->map(fn (ShiftSchedule $item) => [
                    'id' => $item->id,
                    'date' => $item->schedule_date->toDateString(),
                    'date_label' => $item->schedule_date->translatedFormat('l, d M Y'),
                    'shift_id' => $item->shift_id,
                    'shift_name' => $item->shift?->name ?? '-',
                    'start_time' => $item->shift?->start_time ?? '-',
                    'end_time' => $item->shift?->end_time ?? '-',
                    'eligible' => $item->schedule_date->toDateString() >= $earliestDate,
                ]);

            $myRequests = ShiftRequest::query()
                ->with(['fromShift:id,name,start_time,end_time', 'toShift:id,name,start_time,end_time', 'decidedBy:id,name'])
                ->where('employee_id', $employee->id)
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (ShiftRequest $req) => [
                    'id' => $req->id,
                    'request_date' => $req->request_date->toDateString(),
                    'request_date_label' => $req->request_date->translatedFormat('d M Y'),
                    'from_shift' => $req->fromShift ? "{$req->fromShift->name} ({$req->fromShift->start_time}-{$req->fromShift->end_time})" : '-',
                    'to_shift' => $req->toShift ? "{$req->toShift->name} ({$req->toShift->start_time}-{$req->toShift->end_time})" : '-',
                    'reason' => $req->reason,
                    'status' => $req->status,
                    'admin_note' => $req->admin_note,
                    'decided_by' => $req->decidedBy?->name,
                    'decided_at' => $req->decided_at?->translatedFormat('d M Y H:i'),
                    'created_at' => $req->created_at?->translatedFormat('d M Y H:i'),
                ]);
        }

        $shifts = Shift::query()
            ->orderBy('start_time')
            ->get(['id', 'name', 'start_time', 'end_time']);

        return Inertia::render('Auth/pegawai/PengajuanShift', [
            'upcomingSchedules' => $upcomingSchedules,
            'shifts' => $shifts,
            'requests' => $myRequests,
            'minDaysBefore' => $minDaysBefore,
            'earliestDate' => $earliestDate,
        ]);
    }

    /**
     * KF-04 / UC-04: Menyimpan pengajuan pertukaran shift individual pegawai.
     */
    public function store(Request $request)
    {
        $employee = $request->user()->employee;
        if (!$employee) {
            return back()->with('error', 'Data pegawai tidak ditemukan.');
        }

        $validated = $request->validate([
            'request_date' => ['required', 'date'],
            'to_shift_id' => ['required', 'exists:shifts,id'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'request_date.required' => 'Tanggal shift wajib dipilih.',
            'to_shift_id.required' => 'Shift tujuan wajib dipilih.',
            'reason.required' => 'Alasan pengajuan wajib diisi.',
            'reason.min' => 'Alasan pengajuan minimal 5 karakter.',
        ]);

        $requestDate = Carbon::parse($validated['request_date'])->startOfDay();
        $minDaysBefore = (int) Setting::get('shift_request_min_days_before', 1);
        $earliestAllowed = now()->startOfDay()->addDays($minDaysBefore);

        // 1. Cek batas waktu pengajuan (KF-04 / UC-04)
        if ($requestDate->lt($earliestAllowed)) {
            return back()->withErrors([
                'request_date' => "Pengajuan melewati batas waktu. Pertukaran shift minimal diajukan H-{$minDaysBefore} sebelum tanggal shift.",
            ]);
        }

        // 2. Pastikan pegawai memiliki jadwal shift pada tanggal tersebut
        $schedule = ShiftSchedule::query()
            ->with('shift')
            ->where('employee_id', $employee->id)
            ->whereDate('schedule_date', $requestDate->toDateString())
            ->first();

        if (!$schedule) {
            return back()->withErrors([
                'request_date' => 'Anda belum memiliki jadwal shift yang ditetapkan pada tanggal tersebut.',
            ]);
        }

        // 3. Shift tujuan tidak boleh sama dengan shift asal
        if ((int) $validated['to_shift_id'] === (int) $schedule->shift_id) {
            return back()->withErrors([
                'to_shift_id' => 'Shift tujuan tidak boleh sama dengan shift asal Anda.',
            ]);
        }

        // 4. Cek bentrok cuti (disetujui maupun pending) pada tanggal tersebut
        $hasLeaveConflict = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $requestDate->toDateString())
            ->whereDate('end_date', '>=', $requestDate->toDateString())
            ->exists();

        if ($hasLeaveConflict) {
            return back()->withErrors([
                'request_date' => 'Tanggal tersebut bentrok dengan pengajuan atau jadwal cuti Anda.',
            ]);
        }

        // 5. Cek apakah sudah ada pengajuan shift pending di tanggal yang sama
        $hasPendingShiftRequest = ShiftRequest::query()
            ->where('employee_id', $employee->id)
            ->whereDate('request_date', $requestDate->toDateString())
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingShiftRequest) {
            return back()->withErrors([
                'request_date' => 'Anda masih memiliki pengajuan pertukaran shift yang menunggu persetujuan pada tanggal tersebut.',
            ]);
        }

        $shiftRequest = ShiftRequest::create([
            'employee_id' => $employee->id,
            'shift_schedule_id' => $schedule->id,
            'from_shift_id' => $schedule->shift_id,
            'to_shift_id' => $validated['to_shift_id'],
            'request_date' => $requestDate->toDateString(),
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        $shiftRequest->load(['employee', 'fromShift', 'toShift']);

        AuditLogger::record(
            'shift_request.submitted',
            'ShiftRequest',
            $shiftRequest->id,
            "{$employee->name} mengajukan pertukaran shift {$shiftRequest->fromShift->name} ke {$shiftRequest->toShift->name} untuk tanggal {$requestDate->toDateString()}.",
            [
                'employee_id' => $employee->id,
                'request_date' => $requestDate->toDateString(),
                'from_shift_id' => $schedule->shift_id,
                'to_shift_id' => (int) $validated['to_shift_id'],
            ]
        );

        // Kirim notifikasi ke seluruh administrator (KF-11)
        if ((bool) Setting::get('notify_admin_new_request', '1')) {
            $admins = User::where('role', 'admin')->get();
            Notification::send($admins, new ShiftRequestSubmittedNotification($shiftRequest));
        }

        return back()->with('success', 'Pengajuan pertukaran shift berhasil dikirim dan menunggu persetujuan administrator.');
    }

    /**
     * KF-09 / UC-09: Membatalkan pengajuan pertukaran shift yang masih pending.
     */
    public function cancel(Request $request, ShiftRequest $shiftRequest)
    {
        $employee = $request->user()->employee;

        // KNF-02: Hanya pemilik pengajuan yang boleh membatalkan
        if (!$employee || $shiftRequest->employee_id !== $employee->id) {
            abort(403, 'Anda tidak berhak membatalkan pengajuan ini.');
        }

        if ($shiftRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan sudah diproses administrator dan tidak dapat dibatalkan.');
        }

        $shiftRequest->update(['status' => 'cancelled']);

        $dateLabel = $shiftRequest->request_date->translatedFormat('d M Y');
        AuditLogger::record(
            'shift_request.cancelled',
            'ShiftRequest',
            $shiftRequest->id,
            "{$employee->name} membatalkan pengajuan pertukaran shift tanggal {$dateLabel}."
        );

        $admins = User::where('role', 'admin')->get();
        Notification::send($admins, new RequestCancelledNotification(
            $employee->name,
            'Pertukaran Shift',
            "tanggal {$dateLabel}",
            route('admin.shift-requests.index')
        ));

        return back()->with('success', 'Pengajuan pertukaran shift berhasil dibatalkan.');
    }
}
