<?php

namespace App\Support;

/**
 * Kebijakan operasional unit kerja RSUD Cibabat.
 *
 * Di rumah sakit, unit layanan 24 jam (IGD, Rawat Inap, ICU, Penunjang 24 jam, dll)
 * tetap beroperasi pada akhir pekan & tanggal merah dengan sistem giliran (shift/jaga).
 * Sementara unit Poliklinik (Rawat Jalan) & Administrasi mengikuti hari kerja reguler
 * (Sabtu, Minggu, dan tanggal merah libur, kecuali ada jadwal praktik/piket khusus).
 */
class HospitalUnitPolicy
{
    /**
     * Daftar unit kerja RSUD Cibabat yang beroperasi 24 jam / sistem giliran shift.
     * Harus selaras dengan resources/js/lib/hospitalUnits.js.
     */
    public const SHIFT_24H_UNITS = [
        'IGD',
        'Rawat Inap',
        'ICU',
        'Kamar Operasi',
        'Kamar Bersalin (VK)',
        'Radiologi',
        'Laboratorium',
        'Farmasi',
        'Gizi',
        'IPSRS (Sarana & Prasarana)',
        'Keamanan',
        'Kebersihan',
    ];

    /**
     * Cek apakah departemen termasuk unit layanan 24 jam / sistem giliran shift.
     */
    public static function is24HourUnit(?string $department): bool
    {
        if (!$department) {
            return false;
        }

        $normalized = mb_strtolower(trim($department));

        foreach (self::SHIFT_24H_UNITS as $unit) {
            if (mb_strtolower($unit) === $normalized) {
                return true;
            }
        }

        return false;
    }

    /**
     * Label kategori operasional unit untuk ditampilkan pada UI pegawai.
     */
    public static function operationalLabel(?string $department): string
    {
        return self::is24HourUnit($department)
            ? 'Layanan 24 Jam (Sistem Shift & Jaga)'
            : 'Rawat Jalan / Jam Kerja Reguler';
    }
}
