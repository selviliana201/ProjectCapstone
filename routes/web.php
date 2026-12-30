<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ApprovalController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\OfficeLocationController;
use App\Http\Controllers\Admin\ShiftController as AdminShiftController;
use App\Http\Controllers\Admin\ShiftScheduleController as AdminShiftScheduleController;
use App\Http\Controllers\Admin\ShiftRequestController as AdminShiftRequestController;
use App\Http\Controllers\Admin\LeaveTypeController as AdminLeaveTypeController;
use App\Http\Controllers\Admin\LeaveRequestController as AdminLeaveRequestController;
use App\Http\Controllers\Admin\RequestHistoryController as AdminRequestHistoryController;
use App\Http\Controllers\Admin\ShiftLeaveReportController as AdminShiftLeaveReportController;
use App\Http\Controllers\Pegawai\AttendanceController as PegawaiAttendanceController;
use App\Http\Controllers\Pegawai\DashboardController as PegawaiDashboardController;
use App\Http\Controllers\Pegawai\ProfileController as PegawaiProfileController;
use App\Http\Controllers\Pegawai\ShiftScheduleController as PegawaiShiftScheduleController;
use App\Http\Controllers\Pegawai\ShiftRequestController as PegawaiShiftRequestController;
use App\Http\Controllers\Pegawai\LeaveRequestController as PegawaiLeaveRequestController;
use App\Http\Controllers\Pegawai\RequestHistoryController as PegawaiRequestHistoryController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Landing');
});

// Profile (pegawai & admin yang sudah login)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifikasi Sistem (Bisa admin maupun pegawai)
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Akses Lampiran Cuti Terproteksi (KNF-02: hanya pemilik pengajuan & administrator)
    Route::get('/lampiran-cuti/{leaveRequest}', [PegawaiLeaveRequestController::class, 'downloadAttachment'])
        ->name('leave-requests.attachment');
});

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
| Halaman login admin dibiarkan publik (guest), sisanya WAJIB login
| dan berperan sebagai admin (role:admin). Sebelumnya seluruh rute admin
| tidak memiliki middleware sama sekali sehingga bisa diakses tanpa login.
*/

Route::get('/admin/login', function () {
    return Inertia::render('Auth/Admin/AdminLogin');
})->middleware('guest')->name('admin.login');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Manajemen Data Pegawai (KF-03)
    Route::get('/pegawai', [EmployeeController::class, 'index'])->name('employees');
    Route::get('/pegawai/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/pegawai', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/pegawai/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/pegawai/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/pegawai/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/pegawai/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    Route::get('/pegawai/{employee}/delete', [EmployeeController::class, 'deleteConfirm'])->name('employees.delete');

    Route::get('/pegawai/{employee}/reset-password', [EmployeeController::class, 'resetPasswordForm'])
        ->name('employees.reset-password');
    Route::put('/pegawai/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])
        ->name('employees.reset-password.update');

    // Reset perangkat login pegawai (KF-02 / UC-09)
    Route::put('/pegawai/{employee}/reset-device', [EmployeeController::class, 'resetDevice'])
        ->name('employees.reset-device');

    // Persetujuan Absensi Alternatif (KF-07)
    Route::get('/persetujuan-absensi', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::get('/persetujuan-absensi/{persetujuan_absensi}', [ApprovalController::class, 'show'])->name('approvals.show');
    Route::put('/persetujuan-absensi/{persetujuan_absensi}/approve', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::put('/persetujuan-absensi/{persetujuan_absensi}/reject', [ApprovalController::class, 'reject'])->name('approvals.reject');

    // Riwayat Absensi (KF-10) - data diambil langsung dari tabel attendances
    // milik pegawai, jadi otomatis nyambung dengan absen yang dicatat pegawai.
    Route::get('/absensi', [AdminAttendanceController::class, 'index'])->name('attendance.history');

    // Dashboard & Laporan (KF-11) - sama-sama baca dari tabel attendances.
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/laporan/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');

    // Pengaturan Lokasi & Radius Absensi (KF-04 / KNF-06) - dipakai langsung
    // oleh halaman absensi pegawai untuk validasi geofencing.
    Route::get('/pengaturan', [OfficeLocationController::class, 'index'])->name('settings.index');
    Route::post('/pengaturan/lokasi', [OfficeLocationController::class, 'store'])->name('settings.lokasi.store');
    Route::put('/pengaturan/lokasi/{location}', [OfficeLocationController::class, 'update'])->name('settings.lokasi.update');
    Route::delete('/pengaturan/lokasi/{location}', [OfficeLocationController::class, 'destroy'])->name('settings.lokasi.destroy');
    Route::patch('/pengaturan/lokasi/{location}/toggle-aktif', [OfficeLocationController::class, 'toggleActive'])->name('settings.lokasi.toggle-aktif');

    // Pengaturan Umum (jam kerja, notifikasi, password admin)
    Route::get('/pengaturan-umum', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/pengaturan-umum/jam-kerja', [SettingController::class, 'updateJamKerja'])->name('settings.jam-kerja');
    Route::put('/pengaturan-umum/notifikasi', [SettingController::class, 'updateNotifikasi'])->name('settings.notifikasi');
    Route::put('/pengaturan-umum/password', [SettingController::class, 'updatePassword'])->name('settings.password');

    // =========================================================================
    // MODUL MANAJEMEN SHIFT & CUTI PEGAWAI (SRS v2.0: KF-01 s/d KF-12)
    // =========================================================================

    // KF-01 / UC-02: Manajemen Master Shift
    Route::get('/master-shift', [AdminShiftController::class, 'index'])->name('shifts.index');
    Route::post('/master-shift', [AdminShiftController::class, 'store'])->name('shifts.store');
    Route::put('/master-shift/{shift}', [AdminShiftController::class, 'update'])->name('shifts.update');
    Route::delete('/master-shift/{shift}', [AdminShiftController::class, 'destroy'])->name('shifts.destroy');

    // KF-02 / UC-03: Penetapan Jadwal Shift Pegawai
    Route::get('/jadwal-shift', [AdminShiftScheduleController::class, 'index'])->name('shift-schedules.index');
    Route::post('/jadwal-shift', [AdminShiftScheduleController::class, 'store'])->name('shift-schedules.store');
    Route::put('/jadwal-shift/{shiftSchedule}', [AdminShiftScheduleController::class, 'update'])->name('shift-schedules.update');
    Route::delete('/jadwal-shift/{shiftSchedule}', [AdminShiftScheduleController::class, 'destroy'])->name('shift-schedules.destroy');

    // KF-05 / UC-05: Persetujuan Pertukaran Shift
    Route::get('/persetujuan-shift', [AdminShiftRequestController::class, 'index'])->name('shift-requests.index');
    Route::put('/persetujuan-shift/{shiftRequest}/approve', [AdminShiftRequestController::class, 'approve'])->name('shift-requests.approve');
    Route::put('/persetujuan-shift/{shiftRequest}/reject', [AdminShiftRequestController::class, 'reject'])->name('shift-requests.reject');

    // KF-06 / UC-06: Manajemen Jenis Cuti & Saldo Cuti
    Route::get('/jenis-cuti', [AdminLeaveTypeController::class, 'index'])->name('leave-types.index');
    Route::post('/jenis-cuti', [AdminLeaveTypeController::class, 'store'])->name('leave-types.store');
    Route::put('/jenis-cuti/{leaveType}', [AdminLeaveTypeController::class, 'update'])->name('leave-types.update');
    Route::delete('/jenis-cuti/{leaveType}', [AdminLeaveTypeController::class, 'destroy'])->name('leave-types.destroy');
    Route::post('/saldo-cuti', [AdminLeaveTypeController::class, 'upsertBalance'])->name('leave-balances.upsert');
    Route::post('/saldo-cuti/inisialisasi', [AdminLeaveTypeController::class, 'initializeYear'])->name('leave-balances.initialize');

    // KF-08 / UC-08: Persetujuan Pengajuan Cuti
    Route::get('/persetujuan-cuti', [AdminLeaveRequestController::class, 'index'])->name('leave-requests.index');
    Route::put('/persetujuan-cuti/{leaveRequest}/approve', [AdminLeaveRequestController::class, 'approve'])->name('leave-requests.approve');
    Route::put('/persetujuan-cuti/{leaveRequest}/reject', [AdminLeaveRequestController::class, 'reject'])->name('leave-requests.reject');

    // KF-10 / UC-10 & KNF-03: Riwayat Pengajuan & Audit Log
    Route::get('/riwayat-pengajuan', [AdminRequestHistoryController::class, 'index'])->name('request-history.index');

    // KF-12 / UC-11: Laporan Rekap Shift & Cuti (PDF & Excel)
    Route::get('/laporan-shift-cuti', [AdminShiftLeaveReportController::class, 'index'])->name('shift-leave-reports.index');
    Route::get('/laporan-shift-cuti/pdf', [AdminShiftLeaveReportController::class, 'exportPdf'])->name('shift-leave-reports.pdf');
    Route::get('/laporan-shift-cuti/excel', [AdminShiftLeaveReportController::class, 'exportExcel'])->name('shift-leave-reports.excel');
});

/*
|--------------------------------------------------------------------------
| Pegawai
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:pegawai'])->group(function () {

    Route::get('/pegawai/dashboard', [PegawaiDashboardController::class, 'index'])
        ->name('pegawai.dashboard');

    // Reverse geocoding (koordinat GPS -> alamat) untuk kartu lokasi dashboard
    Route::post('/pegawai/dashboard/alamat', [PegawaiDashboardController::class, 'reverseGeocode'])
        ->middleware('throttle:20,1')
        ->name('pegawai.dashboard.alamat');

    // Profile Saya pegawai
    Route::get('/pegawai/profile', [PegawaiProfileController::class, 'show'])
        ->name('pegawai.profile');

    Route::get('/pegawai/absensi', [PegawaiAttendanceController::class, 'index'])
        ->name('pegawai.absensi');

    Route::get('/pegawai/absensi/lokasi', [PegawaiAttendanceController::class, 'locationConfig'])
        ->name('pegawai.absensi.lokasi');

    Route::post('/pegawai/absensi/validasi-lokasi', [PegawaiAttendanceController::class, 'validateLocation'])
        ->name('pegawai.absensi.validasi-lokasi');

    Route::post('/pegawai/absensi/simpan', [PegawaiAttendanceController::class, 'store'])
        ->name('pegawai.absensi.simpan');

    Route::post('/pegawai/absensi/alternatif', [\App\Http\Controllers\Pegawai\AlternativeRequestController::class, 'store'])
        ->name('pegawai.absensi.alternatif.store');

    Route::post('/pegawai/absensi/otp/request', [PegawaiAttendanceController::class, 'requestOtp'])
        ->name('pegawai.absensi.otp.request');

    // Polling status pengajuan absensi alternatif (dipakai halaman "Menunggu Persetujuan Admin")
    Route::get('/pegawai/absensi/status-approval', [PegawaiAttendanceController::class, 'approvalStatus'])
        ->name('pegawai.absensi.status-approval');

    Route::get('/pegawai/riwayat-absensi', [PegawaiAttendanceController::class, 'riwayat'])
        ->name('pegawai.riwayat');

    Route::post('/pegawai/absensi/pulang', [PegawaiAttendanceController::class, 'storeCheckOut'])
        ->name('pegawai.absensi.pulang');

    Route::get('/pegawai/laporan', [PegawaiAttendanceController::class, 'laporan'])
        ->name('pegawai.laporan');

    Route::get('/pegawai/pengaturan', [PegawaiProfileController::class, 'edit'])
        ->name('pegawai.pengaturan');

    Route::post('/pegawai/pengaturan', [PegawaiProfileController::class, 'update'])
        ->name('pegawai.pengaturan.update');

    // =========================================================================
    // MODUL MANAJEMEN SHIFT & CUTI PEGAWAI (SRS v2.0)
    // =========================================================================

    // KF-03 / UC-01: Melihat Jadwal Shift & Tanggal Cuti
    Route::get('/pegawai/jadwal-shift', [PegawaiShiftScheduleController::class, 'index'])
        ->name('pegawai.jadwal-shift.index');

    // KF-04 & KF-09 / UC-04 & UC-09: Pengajuan & Pembatalan Pertukaran Shift
    Route::get('/pegawai/pengajuan-shift', [PegawaiShiftRequestController::class, 'index'])
        ->name('pegawai.pengajuan-shift.index');
    Route::post('/pegawai/pengajuan-shift', [PegawaiShiftRequestController::class, 'store'])
        ->name('pegawai.pengajuan-shift.store');
    Route::put('/pegawai/pengajuan-shift/{shiftRequest}/batal', [PegawaiShiftRequestController::class, 'cancel'])
        ->name('pegawai.pengajuan-shift.cancel');

    // KF-07 & KF-09 / UC-07 & UC-09: Pengajuan & Pembatalan Cuti
    Route::get('/pegawai/pengajuan-cuti', [PegawaiLeaveRequestController::class, 'index'])
        ->name('pegawai.pengajuan-cuti.index');
    Route::post('/pegawai/pengajuan-cuti', [PegawaiLeaveRequestController::class, 'store'])
        ->name('pegawai.pengajuan-cuti.store');
    Route::put('/pegawai/pengajuan-cuti/{leaveRequest}/batal', [PegawaiLeaveRequestController::class, 'cancel'])
        ->name('pegawai.pengajuan-cuti.cancel');

    // KF-10 / UC-10: Riwayat & Status Pengajuan
    Route::get('/pegawai/riwayat-pengajuan', [PegawaiRequestHistoryController::class, 'index'])
        ->name('pegawai.pengajuan.riwayat');

});

require __DIR__.'/auth.php';