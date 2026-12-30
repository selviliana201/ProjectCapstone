<?php

namespace App\Models;

use App\Support\ShiftSchedule as ShiftScheduleHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'nip',
        'name',
        'nik',
        'email',
        'phone',
        'gender',
        'position',
        'department',
        'status',
        'start_date',
        'shift',
        'face_id_registered',
        'photo',
        'face_updated_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'face_id_registered' => 'boolean',
        'face_updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Detail jam shift pegawai ini (mulai, selesai, jendela absen masuk
     * & pulang, batas terlambat) — dihitung dari config/attendance.php.
     */
    public function shiftDefinition(?string $date = null): array
    {
        return ShiftScheduleHelper::definitionForEmployee($this, $date);
    }

    /**
     * Apakah shift pegawai ini melewati tengah malam (mis. shift Malam
     * 23:00 - 07:00). Kalau ya, jendela absen pulangnya jatuh pada
     * tanggal setelah tanggal absen masuknya.
     */
    public function hasOvernightShift(?string $date = null): bool
    {
        return $this->shiftDefinition($date)['overnight'] ?? false;
    }

    /**
     * Absensi milik pegawai ini yang masih "berjalan" hari ini.
     *
     * Untuk shift Pagi/Siang, ini cukup dicari berdasarkan tanggal hari
     * ini. Tapi untuk shift Malam (23:00 - 07:00), absen masuk dicatat
     * dengan tanggal KEMARIN sedangkan absen pulangnya baru dilakukan
     * dini hari INI — jadi kalau tidak ketemu data untuk hari ini, dan
     * shift pegawai melewati tengah malam, cek juga absensi kemarin yang
     * belum di-checkout.
     */
    public function todayAttendance(): ?Attendance
    {
        $today = $this->attendances()
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        if ($today) {
            return $today;
        }

        $yesterday = now()->copy()->subDay()->toDateString();
        if ($this->hasOvernightShift($yesterday)) {
            return $this->attendances()
                ->whereDate('attendance_date', $yesterday)
                ->whereNull('check_out_at')
                ->whereNotNull('check_in_at')
                ->first();
        }

        return null;
    }

    public function attendanceRequests(): HasMany
    {
        return $this->hasMany(AttendanceRequest::class);
    }

    public function shiftSchedules(): HasMany
    {
        return $this->hasMany(ShiftSchedule::class);
    }

    public function shiftRequests(): HasMany
    {
        return $this->hasMany(ShiftRequest::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Ambil jadwal shift yang ditetapkan pada tanggal tertentu (bila ada).
     */
    public function scheduleForDate(?string $date = null): ?ShiftSchedule
    {
        $targetDate = $date ?? now()->toDateString();

        return $this->shiftSchedules()
            ->with('shift')
            ->whereDate('schedule_date', $targetDate)
            ->first();
    }

    /**
     * Cek apakah pegawai memiliki cuti yang disetujui pada tanggal tertentu.
     */
    public function activeLeaveOn(?string $date = null): ?LeaveRequest
    {
        $targetDate = $date ?? now()->toDateString();

        return $this->leaveRequests()
            ->with('leaveType')
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $targetDate)
            ->whereDate('end_date', '>=', $targetDate)
            ->first();
    }
}