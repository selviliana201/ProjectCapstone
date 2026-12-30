<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class SettingController extends Controller
{
    /**
     * Tampilkan halaman Pengaturan.
     */
    public function edit()
    {
        return Inertia::render('Auth/Admin/Setting/Index', [
            'jamKerja' => [
                'lateTolerance' => Setting::get('late_tolerance_minutes', '15'),
                'checkInWindowMinutes' => Setting::get('check_in_window_minutes', (string) config('attendance.check_in_window_minutes', 30)),
                'checkOutWindowMinutes' => Setting::get('check_out_window_minutes', (string) config('attendance.check_out_window_minutes', 30)),
                'shiftRequestMinDaysBefore' => Setting::get('shift_request_min_days_before', '1'),
            ],
            'notifikasi' => [
                'notifyAdminNewRequest' => (bool) Setting::get('notify_admin_new_request', '1'),
                'notifyEmployeeDecision' => (bool) Setting::get('notify_employee_decision', '1'),
            ],
        ]);
    }

    /**
     * Simpan pengaturan Toleransi Absensi & Kebijakan Pengajuan Shift.
     * (Jam masuk/pulang tiap shift dikelola terpusat di Master Shift.)
     */
    public function updateJamKerja(Request $request)
    {
        $validated = $request->validate([
            'late_tolerance' => 'required|integer|min:0|max:120',
            'check_in_window_minutes' => 'required|integer|min:1|max:180',
            'check_out_window_minutes' => 'required|integer|min:1|max:180',
            'shift_request_min_days_before' => 'required|integer|min:0|max:30',
        ]);

        Setting::set('late_tolerance_minutes', (string) $validated['late_tolerance'], 'Toleransi Keterlambatan (menit)', 'jam_kerja');
        Setting::set('check_in_window_minutes', (string) $validated['check_in_window_minutes'], 'Toleransi Absen Masuk (menit)', 'jam_kerja');
        Setting::set('check_out_window_minutes', (string) $validated['check_out_window_minutes'], 'Toleransi Absen Pulang (menit)', 'jam_kerja');
        Setting::set('shift_request_min_days_before', (string) $validated['shift_request_min_days_before'], 'Batas Waktu Pengajuan Pertukaran Shift (H-N hari)', 'jam_kerja');

        return back()->with('success', 'Pengaturan toleransi absensi & kebijakan shift berhasil disimpan.');
    }

    /**
     * Simpan pengaturan Notifikasi Sistem (KF-12).
     */
    public function updateNotifikasi(Request $request)
    {
        $validated = $request->validate([
            'notify_admin_new_request' => 'boolean',
            'notify_employee_decision' => 'boolean',
        ]);

        Setting::set('notify_admin_new_request', $validated['notify_admin_new_request'] ? '1' : '0', group: 'notifikasi');
        Setting::set('notify_employee_decision', $validated['notify_employee_decision'] ? '1' : '0', group: 'notifikasi');

        return back()->with('success', 'Pengaturan notifikasi berhasil disimpan.');
    }

    /**
     * Ubah password akun admin yang sedang login.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
        ]);

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password admin berhasil diperbarui.');
    }
}