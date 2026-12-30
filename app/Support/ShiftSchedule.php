<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\Setting;
use App\Models\Shift;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Menghitung jam kerja & jendela absensi tiap shift.
 *
 * Mendukung jadwal shift dinamis per tanggal (tabel shift_schedules & shifts)
 * dengan fallback otomatis ke shift default pegawai (employees.shift) dan
 * pengaturan jam kerja di tabel settings.
 */
class ShiftSchedule
{
    /**
     * Ambil definisi lengkap semua shift (prioritas dari master tabel shifts).
     *
     * @return array<string, array>
     */
    public static function all(): array
    {
        if (Schema::hasTable('shifts')) {
            $masterShifts = Shift::orderBy('start_time')->get();
            if ($masterShifts->isNotEmpty()) {
                $result = [];
                foreach ($masterShifts as $shift) {
                    $result[$shift->name] = self::buildDefinition($shift->name, $shift->start_time, $shift->end_time);
                }
                return $result;
            }
        }

        $shifts = [];
        foreach (['Pagi', 'Siang', 'Malam'] as $name) {
            $shifts[$name] = self::definition($name);
        }

        return $shifts;
    }

    /**
     * Ambil definisi shift aktif milik pegawai pada tanggal tertentu.
     * Memeriksa jadwal shift (shift_schedules) terlebih dahulu, lalu fallback
     * ke shift default pegawai (employees.shift).
     */
    public static function definitionForEmployee(Employee $employee, ?string $date = null): array
    {
        $targetDate = $date ?? now()->toDateString();

        if (Schema::hasTable('shift_schedules') && Schema::hasTable('shifts')) {
            $scheduled = $employee->scheduleForDate($targetDate);
            if ($scheduled && $scheduled->shift) {
                return self::buildDefinition(
                    $scheduled->shift->name,
                    $scheduled->shift->start_time,
                    $scheduled->shift->end_time
                );
            }
        }

        return self::definition($employee->shift);
    }

    /**
     * Ambil definisi satu shift berdasarkan nama shift.
     */
    public static function definition(?string $shiftName): array
    {
        $name = $shiftName ?: 'Pagi';

        if (Schema::hasTable('shifts')) {
            $master = Shift::where('name', $name)->first();
            if ($master) {
                return self::buildDefinition($master->name, $master->start_time, $master->end_time);
            }
        }

        $shiftNameLower = strtolower($name);
        $start = Setting::get("work_start_{$shiftNameLower}");

        if (!$start) {
            $fallbacks = [
                'pagi' => '07:00',
                'siang' => '15:00',
                'malam' => '23:00',
            ];
            $start = $fallbacks[$shiftNameLower] ?? '07:00';
        }

        $end = Setting::get("work_end_{$shiftNameLower}");
        if (!$end) {
            $endFallbacks = [
                'pagi' => '15:00',
                'siang' => '23:00',
                'malam' => '07:00',
            ];
            $end = $endFallbacks[$shiftNameLower] ?? '15:00';
        }

        return self::buildDefinition($name, $start, $end);
    }

    /**
     * Menyusun struktur standar definisi shift dari nama, jam mulai, dan jam selesai.
     */
    public static function buildDefinition(string $shiftName, string $start, string $end): array
    {
        $checkInMinutes = (int) Setting::get(
            'check_in_window_minutes',
            config('attendance.check_in_window_minutes', 30)
        );
        $checkOutMinutes = (int) Setting::get(
            'check_out_window_minutes',
            config('attendance.check_out_window_minutes', 30)
        );
        $lateAfterMinutes = (int) Setting::get('late_tolerance_minutes', 15);

        $startTime = Carbon::parse($start);
        $endTime = Carbon::parse($end);
        $overnight = $endTime->format('H:i') <= $startTime->format('H:i');

        return [
            'name' => $shiftName,
            'start' => $startTime->format('H:i'),
            'end' => $endTime->format('H:i'),
            'overnight' => $overnight,
            'check_in' => [
                'start' => $startTime->format('H:i'),
                'end' => $startTime->copy()->addMinutes($checkInMinutes)->format('H:i'),
            ],
            'check_out' => [
                'start' => $endTime->format('H:i'),
                'end' => $endTime->copy()->addMinutes($checkOutMinutes)->format('H:i'),
            ],
            'late_after' => $startTime->copy()->addMinutes($lateAfterMinutes)->format('H:i'),
        ];
    }

    public static function checkInWindow(?string $shiftName, string $date): array
    {
        $shift = self::definition($shiftName);

        return [
            'start' => Carbon::parse("{$date} {$shift['check_in']['start']}"),
            'end' => Carbon::parse("{$date} {$shift['check_in']['end']}"),
        ];
    }

    public static function checkInWindowForEmployee(Employee $employee, string $date): array
    {
        $shift = self::definitionForEmployee($employee, $date);

        return [
            'start' => Carbon::parse("{$date} {$shift['check_in']['start']}"),
            'end' => Carbon::parse("{$date} {$shift['check_in']['end']}"),
        ];
    }

    public static function checkOutWindow(?string $shiftName, string $attendanceDate): array
    {
        $shift = self::definition($shiftName);

        $endDate = $shift['overnight']
            ? Carbon::parse($attendanceDate)->addDay()->toDateString()
            : $attendanceDate;

        return [
            'start' => Carbon::parse("{$endDate} {$shift['check_out']['start']}"),
            'end' => Carbon::parse("{$endDate} {$shift['check_out']['end']}"),
        ];
    }

    public static function checkOutWindowForEmployee(Employee $employee, string $attendanceDate): array
    {
        $shift = self::definitionForEmployee($employee, $attendanceDate);

        $endDate = $shift['overnight']
            ? Carbon::parse($attendanceDate)->addDay()->toDateString()
            : $attendanceDate;

        return [
            'start' => Carbon::parse("{$endDate} {$shift['check_out']['start']}"),
            'end' => Carbon::parse("{$endDate} {$shift['check_out']['end']}"),
        ];
    }

    public static function lateAfter(?string $shiftName, string $date): Carbon
    {
        $shift = self::definition($shiftName);

        return Carbon::parse("{$date} {$shift['late_after']}");
    }

    public static function lateAfterForEmployee(Employee $employee, string $date): Carbon
    {
        $shift = self::definitionForEmployee($employee, $date);

        return Carbon::parse("{$date} {$shift['late_after']}");
    }
}
