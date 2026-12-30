<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\Setting;
use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftAndLeaveSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengaturan batas waktu pengajuan pertukaran shift (default H-1)
        Setting::firstOrCreate(
            ['key' => 'shift_request_min_days_before'],
            [
                'value' => '1',
                'label' => 'Batas Waktu Pengajuan Pertukaran Shift (H-N hari)',
                'group' => 'jam_kerja',
            ]
        );

        // 2. Master Shift default (mengambil jam dari Setting yang ada bila tersedia)
        $defaultShifts = [
            [
                'name' => 'Pagi',
                'start_time' => Setting::get('work_start_pagi', '07:00'),
                'end_time' => Setting::get('work_end_pagi', '15:00'),
                'description' => 'Shift kerja pagi RSUD Cibabat',
            ],
            [
                'name' => 'Siang',
                'start_time' => Setting::get('work_start_siang', '15:00'),
                'end_time' => Setting::get('work_end_siang', '23:00'),
                'description' => 'Shift kerja siang/sore RSUD Cibabat',
            ],
            [
                'name' => 'Malam',
                'start_time' => Setting::get('work_start_malam', '23:00'),
                'end_time' => Setting::get('work_end_malam', '07:00'),
                'description' => 'Shift kerja malam (lintas hari) RSUD Cibabat',
            ],
        ];

        foreach ($defaultShifts as $item) {
            Shift::firstOrCreate(['name' => $item['name']], $item);
        }

        // 3. Master Jenis Cuti default (sesuai KF-06)
        $defaultLeaveTypes = [
            [
                'name' => 'Cuti Tahunan',
                'default_quota' => 12,
                'requires_attachment' => false,
                'description' => 'Hak cuti tahunan pegawai sesuai ketentuan rumah sakit.',
            ],
            [
                'name' => 'Cuti Sakit',
                'default_quota' => 14,
                'requires_attachment' => true,
                'description' => 'Cuti karena kondisi kesehatan, wajib melampirkan surat keterangan dokter.',
            ],
            [
                'name' => 'Cuti Melahirkan',
                'default_quota' => 90,
                'requires_attachment' => true,
                'description' => 'Cuti persalinan bagi pegawai perempuan dengan surat keterangan medis.',
            ],
            [
                'name' => 'Cuti Alasan Penting',
                'default_quota' => 5,
                'requires_attachment' => false,
                'description' => 'Cuti untuk keperluan keluarga mendesak (menikah, kedukaan, dll).',
            ],
        ];

        $leaveTypes = collect();
        foreach ($defaultLeaveTypes as $item) {
            $leaveTypes->push(LeaveType::firstOrCreate(['name' => $item['name']], $item));
        }

        // 4. Inisialisasi saldo cuti tahun berjalan untuk semua pegawai yang sudah ada
        $currentYear = (int) now()->year;
        $employees = Employee::all();

        foreach ($employees as $employee) {
            foreach ($leaveTypes as $leaveType) {
                LeaveBalance::firstOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $leaveType->id,
                        'year' => $currentYear,
                    ],
                    [
                        'allocated_days' => $leaveType->default_quota,
                        'remaining_days' => $leaveType->default_quota,
                    ]
                );
            }
        }
    }
}
