<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/lupa-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profil', function (Request $request) {
        $employee = $request->user()->employee;

        return $employee
            ? redirect()->route('employees.show', $employee)
            : redirect()->route('dashboard')->with('error', 'Akun Anda belum terhubung dengan data pegawai.');
    })->name('profile.show');

    // Pegawai: daftar untuk Admin, HRD, Manager; detail juga untuk pegawai ybs (dicek oleh EmployeePolicy)
    Route::get('/pegawai', [EmployeeController::class, 'index'])
        ->middleware('role:admin,hrd,manager')
        ->name('employees.index');

    Route::middleware('role:admin,hrd')->group(function () {
        Route::get('/pegawai/tambah', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/pegawai', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/pegawai/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/pegawai/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/pegawai/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

        Route::resource('departemen', DepartmentController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('departments')
            ->parameters(['departemen' => 'department']);

        Route::resource('jabatan', PositionController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('positions')
            ->parameters(['jabatan' => 'position']);
    });

    Route::get('/pegawai/{employee}', [EmployeeController::class, 'show'])->name('employees.show');

    // Pengaturan akun (semua pengguna)
    Route::get('/akun', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/akun/profil', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/akun/kata-sandi', [AccountController::class, 'updatePassword'])->name('account.password');

    // Notifikasi
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Kehadiran: semua role (data dibatasi sesuai role), kelola oleh Admin/HRD
    Route::get('/kehadiran', [AttendanceController::class, 'index'])->name('attendances.index');
    Route::post('/kehadiran/absen-masuk', [AttendanceController::class, 'clockIn'])->name('attendances.clock-in');
    Route::post('/kehadiran/absen-pulang', [AttendanceController::class, 'clockOut'])->name('attendances.clock-out');
    Route::middleware('role:admin,hrd')->group(function () {
        Route::post('/kehadiran', [AttendanceController::class, 'store'])->name('attendances.store');
        Route::put('/kehadiran/{attendance}', [AttendanceController::class, 'update'])->name('attendances.update');
        Route::delete('/kehadiran/{attendance}', [AttendanceController::class, 'destroy'])->name('attendances.destroy');
    });

    // Cuti: semua role mengajukan; persetujuan dicek oleh LeaveRequestPolicy
    Route::get('/cuti', [LeaveRequestController::class, 'index'])->name('leave-requests.index');
    Route::post('/cuti', [LeaveRequestController::class, 'store'])->name('leave-requests.store');
    Route::patch('/cuti/{leaveRequest}/setujui', [LeaveRequestController::class, 'approve'])
        ->middleware('role:admin,hrd,manager')->name('leave-requests.approve');
    Route::patch('/cuti/{leaveRequest}/tolak', [LeaveRequestController::class, 'reject'])
        ->middleware('role:admin,hrd,manager')->name('leave-requests.reject');
    Route::delete('/cuti/{leaveRequest}', [LeaveRequestController::class, 'destroy'])->name('leave-requests.destroy');

    // Kontrak: Admin & HRD
    Route::middleware('role:admin,hrd')->group(function () {
        Route::resource('kontrak', ContractController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('contracts')
            ->parameters(['kontrak' => 'contract']);
    });

    // Penggajian: Admin & HRD mengelola, Pegawai melihat miliknya; Manager tidak punya akses
    Route::get('/penggajian', [PayrollController::class, 'index'])
        ->middleware('role:admin,hrd,pegawai')->name('payrolls.index');
    Route::middleware('role:admin,hrd')->group(function () {
        Route::post('/penggajian/generate', [PayrollController::class, 'generate'])->name('payrolls.generate');
        Route::post('/penggajian/bayar-semua', [PayrollController::class, 'payAll'])->name('payrolls.pay-all');
        Route::put('/penggajian/{payroll}', [PayrollController::class, 'update'])->name('payrolls.update');
        Route::patch('/penggajian/{payroll}/bayar', [PayrollController::class, 'pay'])->name('payrolls.pay');
        Route::delete('/penggajian/{payroll}', [PayrollController::class, 'destroy'])->name('payrolls.destroy');
    });

    // Laporan: Admin, HRD, Manager (jenis laporan dibatasi lagi di ReportService)
    Route::middleware('role:admin,hrd,manager')->group(function () {
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/{type}/{format}', [ReportController::class, 'export'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('reports.export');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::resource('pengguna', UserController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('users')
            ->parameters(['pengguna' => 'user']);
        Route::patch('/pengguna/{user}/status', [UserController::class, 'toggleActive'])->name('users.toggle');
        Route::put('/pengguna/{user}/kata-sandi', [UserController::class, 'resetPassword'])->name('users.password');
    });
});
