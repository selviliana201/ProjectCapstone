<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Daftar Hari Libur Nasional (Tanggal Merah) Indonesia
 * serta pengecekan hari libur akhir pekan (Sabtu & Minggu).
 */
class IndonesianHolidays
{
    /**
     * Daftar tanggal merah nasional per tahun (format YYYY-MM-DD => Nama Libur).
     *
     * @return array<string, string>
     */
    public static function forYear(int $year): array
    {
        $byYear = [
            2025 => [
                '2025-01-01' => 'Tahun Baru 2025 Masehi',
                '2025-01-27' => 'Isra Mikraj Nabi Muhammad SAW',
                '2025-01-29' => 'Tahun Baru Imlek 2576 Kongzili',
                '2025-03-29' => 'Hari Suci Nyepi (Tahun Baru Saka 1947)',
                '2025-03-31' => 'Hari Raya Idul Fitri 1446 H',
                '2025-04-01' => 'Hari Raya Idul Fitri 1446 H',
                '2025-04-18' => 'Wafat Yesus Kristus',
                '2025-04-20' => 'Kebangkitan Yesus Kristus (Paskah)',
                '2025-05-01' => 'Hari Buruh Internasional',
                '2025-05-12' => 'Hari Raya Waisak 2569 BE',
                '2025-05-29' => 'Kenaikan Yesus Kristus',
                '2025-06-01' => 'Hari Lahir Pancasila',
                '2025-06-06' => 'Hari Raya Idul Adha 1446 H',
                '2025-06-27' => 'Tahun Baru Islam 1447 H',
                '2025-08-17' => 'Hari Kemerdekaan RI',
                '2025-09-05' => 'Maulid Nabi Muhammad SAW',
                '2025-12-25' => 'Hari Raya Natal',
            ],
            2026 => [
                '2026-01-01' => 'Tahun Baru 2026 Masehi',
                '2026-01-16' => 'Isra Mikraj Nabi Muhammad SAW',
                '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
                '2026-03-19' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
                '2026-03-21' => 'Hari Raya Idul Fitri 1447 H',
                '2026-03-22' => 'Hari Raya Idul Fitri 1447 H',
                '2026-04-03' => 'Wafat Yesus Kristus',
                '2026-04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
                '2026-05-01' => 'Hari Buruh Internasional',
                '2026-05-14' => 'Kenaikan Yesus Kristus',
                '2026-05-27' => 'Hari Raya Idul Adha 1447 H',
                '2026-05-31' => 'Hari Raya Waisak 2570 BE',
                '2026-06-01' => 'Hari Lahir Pancasila',
                '2026-06-16' => 'Tahun Baru Islam 1448 H',
                '2026-08-17' => 'Hari Kemerdekaan RI',
                '2026-08-25' => 'Maulid Nabi Muhammad SAW',
                '2026-12-25' => 'Hari Raya Natal',
            ],
            2027 => [
                '2027-01-01' => 'Tahun Baru 2027 Masehi',
                '2027-01-05' => 'Isra Mikraj Nabi Muhammad SAW',
                '2027-02-06' => 'Tahun Baru Imlek 2578 Kongzili',
                '2027-03-09' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)',
                '2027-03-10' => 'Hari Raya Idul Fitri 1448 H',
                '2027-03-11' => 'Hari Raya Idul Fitri 1448 H',
                '2027-03-26' => 'Wafat Yesus Kristus',
                '2027-03-28' => 'Kebangkitan Yesus Kristus (Paskah)',
                '2027-05-01' => 'Hari Buruh Internasional',
                '2027-05-06' => 'Kenaikan Yesus Kristus',
                '2027-05-17' => 'Hari Raya Idul Adha 1448 H',
                '2027-05-20' => 'Hari Raya Waisak 2571 BE',
                '2027-06-01' => 'Hari Lahir Pancasila',
                '2027-06-06' => 'Tahun Baru Islam 1449 H',
                '2027-08-15' => 'Maulid Nabi Muhammad SAW',
                '2027-08-17' => 'Hari Kemerdekaan RI',
                '2027-12-25' => 'Hari Raya Natal',
            ],
        ];

        if (isset($byYear[$year])) {
            return $byYear[$year];
        }

        // Fallback tanggal merah tetap untuk tahun lainnya
        return [
            "{$year}-01-01" => "Tahun Baru {$year} Masehi",
            "{$year}-05-01" => 'Hari Buruh Internasional',
            "{$year}-06-01" => 'Hari Lahir Pancasila',
            "{$year}-08-17" => 'Hari Kemerdekaan RI',
            "{$year}-12-25" => 'Hari Raya Natal',
        ];
    }

    /**
     * Ambil nama tanggal merah untuk suatu tanggal (null bila bukan hari libur nasional).
     */
    public static function nameForDate(Carbon|string $date): ?string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $holidays = self::forYear($carbon->year);

        return $holidays[$carbon->toDateString()] ?? null;
    }

    /**
     * Cek apakah tanggal jatuh pada akhir pekan (Sabtu atau Minggu).
     */
    public static function isWeekend(Carbon|string $date): bool
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $carbon->isWeekend();
    }

    /**
     * Cek apakah tanggal merupakan hari libur (Sabtu, Minggu, atau Tanggal Merah).
     */
    public static function isHolidayOrWeekend(Carbon|string $date): bool
    {
        return self::isWeekend($date) || self::nameForDate($date) !== null;
    }
}
