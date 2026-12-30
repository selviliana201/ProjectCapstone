<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\ShiftSchedule;
use App\Support\HospitalUnitPolicy;
use App\Support\IndonesianHolidays;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class ShiftScheduleController extends Controller
{
    /**
     * KF-03 / UC-01: Pegawai melihat kalender & jadwal shift miliknya.
     *
     * Aturan realistis RSUD Cibabat:
     * - Unit layanan 24 jam (IGD, Rawat Inap, ICU, dll) memakai sistem giliran shift & jaga:
     *   akhir pekan & tanggal merah tetap bisa berisi jadwal jaga, sedangkan hari tanpa jadwal
     *   pada bulan yang sudah dijadwalkan menjadi hari "Lepas Dinas" (libur bergiliran).
     * - Unit Rawat Jalan (Poliklinik) & Administrasi mengikuti hari kerja reguler:
     *   Sabtu, Minggu, dan tanggal merah otomatis libur, kecuali bila Admin menetapkan jadwal praktik/piket.
     */
    public function index(Request $request)
    {
        $employee = $request->user()->employee;

        $month = $request->input('month', now()->format('Y-m'));
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now()->startOfMonth();
            $month = $monthStart->format('Y-m');
        }
        $monthEnd = $monthStart->copy()->endOfMonth();

        $department = $employee?->department ?? '';
        $is24HourUnit = HospitalUnitPolicy::is24HourUnit($department);

        $schedules = collect();
        $leaveDatesMap = [];

        if ($employee) {
            $schedules = ShiftSchedule::query()
                ->with('shift:id,name,start_time,end_time')
                ->where('employee_id', $employee->id)
                ->whereBetween('schedule_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->orderBy('schedule_date')
                ->get()
                ->map(fn (ShiftSchedule $item) => [
                    'id' => $item->id,
                    'date' => $item->schedule_date->toDateString(),
                    'date_label' => $item->schedule_date->translatedFormat('l, d M Y'),
                    'shift_id' => $item->shift_id,
                    'shift_name' => $item->shift?->name ?? '-',
                    'start_time' => $item->shift?->start_time ?? '-',
                    'end_time' => $item->shift?->end_time ?? '-',
                    'overnight' => $item->shift ? $item->shift->isOvernight() : false,
                    'notes' => $item->notes,
                ]);

            $approvedLeaves = LeaveRequest::query()
                ->with('leaveType:id,name')
                ->where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $monthEnd->toDateString())
                ->whereDate('end_date', '>=', $monthStart->toDateString())
                ->get();

            foreach ($approvedLeaves as $leave) {
                $rangeStart = $leave->start_date->copy()->max($monthStart);
                $rangeEnd = $leave->end_date->copy()->min($monthEnd);
                foreach (CarbonPeriod::create($rangeStart, $rangeEnd) as $date) {
                    $key = $date->toDateString();
                    $leaveDatesMap[$key] = [
                        'date' => $key,
                        'date_label' => $date->translatedFormat('l, d M Y'),
                        'leave_type' => $leave->leaveType?->name ?? 'Cuti',
                        'reason' => $leave->reason,
                    ];
                }
            }
        }

        $scheduleByDate = $schedules->keyBy('date');
        $hasMonthlySchedule = $schedules->isNotEmpty();

        $calendarDays = [];
        $monthHolidays = [];
        $totalDayOff = 0;
        $totalHolidayDuty = 0;

        foreach (CarbonPeriod::create($monthStart, $monthEnd) as $day) {
            $dateStr = $day->toDateString();
            $isWeekend = $day->isWeekend(); // Sabtu (6) & Minggu (0)
            $isSunday = $day->isSunday();
            $holidayName = IndonesianHolidays::nameForDate($day);
            $isHoliday = $holidayName !== null;
            $schedule = $scheduleByDate->get($dateStr);
            $leave = $leaveDatesMap[$dateStr] ?? null;

            // Tentukan status hari berdasarkan pola unit kerja RSUD Cibabat
            $dayStatus = 'normal'; // 'leave' | 'duty' | 'duty_holiday' | 'day_off' | 'lepas_dinas' | 'normal'
            if ($leave) {
                $dayStatus = 'leave';
            } elseif ($schedule) {
                if ($isHoliday || $isWeekend) {
                    $dayStatus = 'duty_holiday';
                    $totalHolidayDuty++;
                } else {
                    $dayStatus = 'duty';
                }
            } elseif ($is24HourUnit) {
                // Unit 24 jam (IGD/Rawat Inap/ICU/dll): tidak otomatis libur serentak di weekend/tanggal merah.
                // Bila admin sudah menyusun jadwal bulan ini, hari tanpa jadwal = Lepas Dinas (libur bergiliran).
                if ($hasMonthlySchedule) {
                    $dayStatus = 'lepas_dinas';
                    $totalDayOff++;
                }
            } else {
                // Unit Rawat Jalan (Poliklinik) & Administrasi: Sabtu, Minggu, & Tanggal Merah otomatis libur bila tidak dijadwalkan praktik/piket.
                if ($isHoliday || $isWeekend) {
                    $dayStatus = 'day_off';
                    $totalDayOff++;
                }
            }

            if ($isHoliday) {
                $monthHolidays[] = [
                    'date' => $dateStr,
                    'date_label' => $day->translatedFormat('l, d F Y'),
                    'name' => $holidayName,
                ];
            }

            $calendarDays[] = [
                'date' => $dateStr,
                'day' => $day->day,
                'day_of_week' => $day->dayOfWeek, // 0=Min ... 6=Sab
                'is_today' => $day->isToday(),
                'is_sunday' => $isSunday,
                'is_weekend' => $isWeekend,
                'is_holiday' => $isHoliday,
                'holiday_name' => $holidayName,
                'day_status' => $dayStatus,
                'schedule' => $schedule,
                'leave' => $leave,
            ];
        }

        return Inertia::render('Auth/pegawai/JadwalShift', [
            'month' => $month,
            'monthLabel' => $monthStart->translatedFormat('F Y'),
            'prevMonth' => $monthStart->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonthNoOverflow()->format('Y-m'),
            'defaultShift' => $employee?->shift ?? 'Pagi',
            'unitInfo' => [
                'department' => $department ?: '-',
                'position' => $employee?->position ?? '-',
                'is_24h_unit' => $is24HourUnit,
                'operational_label' => HospitalUnitPolicy::operationalLabel($department),
            ],
            'schedules' => $schedules->values(),
            'leaves' => array_values($leaveDatesMap),
            'holidays' => $monthHolidays,
            'calendarDays' => $calendarDays,
            'summary' => [
                'total_shifts' => $schedules->count(),
                'total_holiday_duty' => $totalHolidayDuty,
                'total_leave_days' => count($leaveDatesMap),
                'total_day_off' => $totalDayOff,
                'total_national_holidays' => count($monthHolidays),
                'by_shift' => $schedules->groupBy('shift_name')->map->count(),
            ],
        ]);
    }
}
