<?php

use App\Models\Employee;

it('menampilkan dashboard untuk setiap role', function (string $email) {
    $this->actingAs(userByEmail($email))->get(route('dashboard'))->assertOk();
})->with(['admin@mohalka.test', 'hrd@mohalka.test', 'manager@mohalka.test', 'pegawai@mohalka.test']);

it('membatasi akses halaman sesuai role', function (string $email, string $route, int $status) {
    $this->actingAs(userByEmail($email))->get(route($route))->assertStatus($status);
})->with([
    'admin → pengguna' => ['admin@mohalka.test', 'users.index', 200],
    'admin → log aktivitas' => ['admin@mohalka.test', 'activity-logs.index', 200],
    'admin → pengaturan' => ['admin@mohalka.test', 'settings.index', 200],
    'hrd → pegawai' => ['hrd@mohalka.test', 'employees.index', 200],
    'hrd → kontrak' => ['hrd@mohalka.test', 'contracts.index', 200],
    'hrd → penggajian' => ['hrd@mohalka.test', 'payrolls.index', 200],
    'hrd → laporan' => ['hrd@mohalka.test', 'reports.index', 200],
    'hrd ✗ pengguna' => ['hrd@mohalka.test', 'users.index', 403],
    'manager → pegawai' => ['manager@mohalka.test', 'employees.index', 200],
    'manager → cuti' => ['manager@mohalka.test', 'leave-requests.index', 200],
    'manager ✗ departemen' => ['manager@mohalka.test', 'departments.index', 403],
    'manager ✗ penggajian' => ['manager@mohalka.test', 'payrolls.index', 403],
    'pegawai → kehadiran' => ['pegawai@mohalka.test', 'attendances.index', 200],
    'pegawai → cuti' => ['pegawai@mohalka.test', 'leave-requests.index', 200],
    'pegawai → gaji saya' => ['pegawai@mohalka.test', 'payrolls.index', 200],
    'pegawai → akun' => ['pegawai@mohalka.test', 'account.edit', 200],
    'pegawai ✗ pegawai' => ['pegawai@mohalka.test', 'employees.index', 403],
    'pegawai ✗ laporan' => ['pegawai@mohalka.test', 'reports.index', 403],
]);

it('hanya mengizinkan pegawai melihat profilnya sendiri', function () {
    $user = userByEmail('pegawai@mohalka.test');
    $other = Employee::where('id', '!=', $user->employee->id)->first();

    $this->actingAs($user)->get(route('employees.show', $user->employee))->assertOk();
    $this->actingAs($user)->get(route('employees.show', $other))->assertForbidden();
});

it('membatasi manager pada pegawai departemennya', function () {
    $manager = userByEmail('manager@mohalka.test');
    $outside = Employee::where('department_id', '!=', $manager->employee->department_id)->first();

    $this->actingAs($manager)->get(route('employees.show', $outside))->assertForbidden();
    $this->actingAs($manager)->get(route('employees.index'))->assertOk()->assertDontSee($outside->full_name);
});
