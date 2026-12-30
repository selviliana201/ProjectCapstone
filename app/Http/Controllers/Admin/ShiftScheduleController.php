<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Notifications\ShiftScheduleAssignedNotification;
use App\Services\AuditLogger;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ShiftScheduleController extends Controller
{
    /**
     * KF-02 / UC-03: Menampilkan daftar jadwal shift pegawai per bulan/periode.
     */
    public function index(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now()->startOfMonth();
            $month = $monthStart->format('Y-m');
        }
        $monthEnd = $monthStart->copy()->endOfMonth();

        $department = $request->input('department', '');
        $employeeId = $request->input('employee_id', '');
        $shiftId = $request->input('shift_id', '');

        $schedulesQuery = ShiftSchedule::query()
            ->with(['employee:id,nip,name,department,position', 'shift:id,name,start_time,end_time'])
            ->whereBetween('schedule_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('schedule_date')
            ->orderBy('employee_id');

        if ($department !== '') {
            $schedulesQuery->whereHas('employee', fn ($q) => $q->where('department', $department));
        }

        if ($employeeId !== '') {
            $schedulesQuery->where('employee_id', $employeeId);
        }

        if ($shiftId !== '') {
            $schedulesQuery->where('shift_id', $shiftId);
        }

        $schedules = $schedulesQuery->get()->map(fn (ShiftSchedule $item) => [
            'id' => $item->id,
            'employee_id' => $item->employee_id,
            'employee_name' => $item->employee?->name ?? '-',
            'employee_nip' => $item->employee?->nip ?? '-',
            'department' => $item->employee?->department ?? '-',
            'shift_id' => $item->shift_id,
            'shift_name' => $item->shift?->name ?? '-',
            'start_time' => $item->shift?->start_time ?? '-',
            'end_time' => $item->shift?->end_time ?? '-',
            'schedule_date' => $item->schedule_date->toDateString(),
            'schedule_date_label' => $item->schedule_date->translatedFormat('d M Y'),
            'notes' => $item->notes,
        ]);

        $employees = Employee::query()
            ->where('status', 'Aktif')
            ->orderBy('name')
            ->get(['id', 'nip', 'name', 'department', 'position', 'shift']);

        $departments = Employee::query()
            ->whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $shifts = Shift::query()
            ->orderBy('start_time')
            ->get(['id', 'name', 'start_time', 'end_time']);

        // Daftar cuti yang disetujui pada bulan terpilih sebagai informasi referensi admin
        $approvedLeaves = LeaveRequest::query()
            ->with(['employee:id,nip,name,department', 'leaveType:id,name'])
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $monthEnd->toDateString())
            ->whereDate('end_date', '>=', $monthStart->toDateString())
            ->orderBy('start_date')
            ->get()
            ->map(fn (LeaveRequest $leave) => [
                'id' => $leave->id,
                'employee_name' => $leave->employee?->name ?? '-',
                'department' => $leave->employee?->department ?? '-',
                'leave_type' => $leave->leaveType?->name ?? 'Cuti',
                'start_date' => $leave->start_date->toDateString(),
                'end_date' => $leave->end_date->toDateString(),
                'total_days' => $leave->total_days,
            ]);

        return Inertia::render('Auth/Admin/ShiftSchedule/Index', [
            'schedules' => $schedules,
            'employees' => $employees,
            'departments' => $departments,
            'shifts' => $shifts,
            'approvedLeaves' => $approvedLeaves,
            'filters' => [
                'month' => $month,
                'department' => $department,
                'employee_id' => $employeeId,
                'shift_id' => $shiftId,
            ],
        ]);
    }

    /**
     * KF-02 / UC-03: Menetapkan jadwal shift pegawai per tanggal atau per periode.
     * Menolak penyimpanan bila terjadi bentrok jadwal shift atau bentrok cuti disetujui.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', 'exists:employees,id'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'employee_ids.required' => 'Pilih minimal satu pegawai.',
            'shift_id.required' => 'Shift wajib dipilih.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ]);

        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->startOfDay();

        if ($startDate->diffInDays($endDate) > 62) {
            return back()->withErrors([
                'end_date' => 'Rentang penetapan jadwal maksimal 62 hari dalam sekali proses.',
            ]);
        }

        $dates = collect(CarbonPeriod::create($startDate, $endDate))
            ->map(fn (Carbon $d) => $d->toDateString())
            ->values();

        $employees = Employee::with('user')
            ->whereIn('id', $validated['employee_ids'])
            ->get()
            ->keyBy('id');

        $shift = Shift::findOrFail($validated['shift_id']);

        // 1. Cek bentrok jadwal shift yang sudah ada (UC-03 Alternative Flow)
        $existingSchedules = ShiftSchedule::query()
            ->whereIn('employee_id', $validated['employee_ids'])
            ->whereBetween('schedule_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get();

        if ($existingSchedules->isNotEmpty()) {
            $first = $existingSchedules->first();
            $empName = $employees->get($first->employee_id)?->name ?? 'Pegawai';
            $dateStr = $first->schedule_date->translatedFormat('d M Y');

            return back()->withErrors([
                'start_date' => "Jadwal bentrok: {$empName} sudah memiliki jadwal shift pada tanggal {$dateStr}. Hapus atau ubah jadwal yang ada terlebih dahulu.",
            ]);
        }

        // 2. Cek bentrok cuti yang sudah disetujui
        $conflictingLeave = LeaveRequest::query()
            ->with('leaveType')
            ->whereIn('employee_id', $validated['employee_ids'])
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->first();

        if ($conflictingLeave) {
            $empName = $employees->get($conflictingLeave->employee_id)?->name ?? 'Pegawai';
            $leaveType = $conflictingLeave->leaveType?->name ?? 'Cuti';
            $range = $conflictingLeave->start_date->translatedFormat('d M Y') . ' - ' . $conflictingLeave->end_date->translatedFormat('d M Y');

            return back()->withErrors([
                'start_date' => "Jadwal bentrok dengan cuti: {$empName} sedang {$leaveType} ({$range}).",
            ]);
        }

        // 3. Simpan secara atomik dalam transaksi database (KNF-06)
        $createdCount = 0;
        DB::transaction(function () use ($employees, $dates, $shift, $validated, &$createdCount) {
            foreach ($employees as $employee) {
                foreach ($dates as $date) {
                    ShiftSchedule::create([
                        'employee_id' => $employee->id,
                        'shift_id' => $shift->id,
                        'schedule_date' => $date,
                        'notes' => $validated['notes'] ?? null,
                    ]);
                    $createdCount++;
                }
            }

            AuditLogger::record(
                'shift_schedule.assigned',
                'ShiftSchedule',
                null,
                "Menetapkan jadwal Shift {$shift->name} untuk {$employees->count()} pegawai periode {$validated['start_date']} s/d {$validated['end_date']} ({$createdCount} jadwal).",
                [
                    'shift_id' => $shift->id,
                    'employee_ids' => $validated['employee_ids'],
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'count' => $createdCount,
                ]
            );
        });

        // 4. Kirim notifikasi ke pegawai (KF-11)
        $dateLabel = $startDate->isSameDay($endDate)
            ? $startDate->translatedFormat('d M Y')
            : $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y');

        foreach ($employees as $employee) {
            if ($employee->user) {
                $employee->user->notify(new ShiftScheduleAssignedNotification($shift->name, $dateLabel, false));
            }
        }

        return back()->with('success', "Berhasil menetapkan {$createdCount} jadwal Shift {$shift->name}.");
    }

    /**
     * KF-02: Mengubah shift pada jadwal yang sudah ditetapkan.
     */
    public function update(Request $request, ShiftSchedule $shiftSchedule)
    {
        $validated = $request->validate([
            'shift_id' => ['required', 'exists:shifts,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        // Pastikan tidak bentrok cuti disetujui
        $hasApprovedLeave = LeaveRequest::query()
            ->where('employee_id', $shiftSchedule->employee_id)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $shiftSchedule->schedule_date->toDateString())
            ->whereDate('end_date', '>=', $shiftSchedule->schedule_date->toDateString())
            ->exists();

        if ($hasApprovedLeave) {
            return back()->with('error', 'Jadwal tidak dapat diubah karena pegawai memiliki cuti yang disetujui pada tanggal tersebut.');
        }

        $oldShiftName = $shiftSchedule->shift?->name ?? '-';
        $newShift = Shift::findOrFail($validated['shift_id']);

        $shiftSchedule->update([
            'shift_id' => $newShift->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        $dateLabel = $shiftSchedule->schedule_date->translatedFormat('d M Y');
        $empName = $shiftSchedule->employee?->name ?? 'Pegawai';

        AuditLogger::record(
            'shift_schedule.updated',
            'ShiftSchedule',
            $shiftSchedule->id,
            "Mengubah jadwal {$empName} tanggal {$dateLabel} dari Shift {$oldShiftName} ke Shift {$newShift->name}.",
            [
                'employee_id' => $shiftSchedule->employee_id,
                'schedule_date' => $shiftSchedule->schedule_date->toDateString(),
                'old_shift' => $oldShiftName,
                'new_shift' => $newShift->name,
            ]
        );

        if ($shiftSchedule->employee?->user) {
            $shiftSchedule->employee->user->notify(
                new ShiftScheduleAssignedNotification($newShift->name, $dateLabel, true)
            );
        }

        return back()->with('success', "Jadwal {$empName} tanggal {$dateLabel} berhasil diperbarui ke Shift {$newShift->name}.");
    }

    /**
     * Menghapus jadwal shift tertentu.
     */
    public function destroy(ShiftSchedule $shiftSchedule)
    {
        $hasPendingRequest = $shiftSchedule->shiftRequests()->where('status', 'pending')->exists();
        if ($hasPendingRequest) {
            return back()->with('error', 'Jadwal ini memiliki pengajuan pertukaran shift yang masih pending. Proses pengajuan terlebih dahulu.');
        }

        $empName = $shiftSchedule->employee?->name ?? 'Pegawai';
        $dateLabel = $shiftSchedule->schedule_date->translatedFormat('d M Y');
        $id = $shiftSchedule->id;

        $shiftSchedule->delete();

        AuditLogger::record(
            'shift_schedule.deleted',
            'ShiftSchedule',
            $id,
            "Menghapus jadwal shift {$empName} untuk tanggal {$dateLabel}."
        );

        return back()->with('success', "Jadwal {$empName} tanggal {$dateLabel} berhasil dihapus.");
    }
}
