<?php

use App\Models\Employee;
use App\Models\Position;
use App\Models\User;

function employeePayload(array $overrides = []): array
{
    $position = Position::where('name', 'Software Engineer')->firstOrFail();

    return [
        'nip' => 'MHK2026901',
        'full_name' => 'Citra Ayuningtyas',
        'gender' => 'P',
        'birth_place' => 'Yogyakarta',
        'birth_date' => '2000-04-12',
        'address' => 'Jl. Kaliurang Km 5, Sleman',
        'phone' => '081234567890',
        'email' => 'citra.ayuningtyas@mohalka.test',
        'department_id' => $position->department_id,
        'position_id' => $position->id,
        'join_date' => today()->toDateString(),
        'employment_status' => 'kontrak',
        'contract_type' => 'pkwt',
        'education' => 's1',
        'is_active' => 1,
        'create_account' => 1,
        'role' => 'pegawai',
        'password' => 'rahasia123',
        ...$overrides,
    ];
}

it('HRD bisa menambah pegawai sekaligus akun loginnya', function () {
    $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->post(route('employees.store'), employeePayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $employee = Employee::where('nip', 'MHK2026901')->firstOrFail();

    expect($employee->user)->not->toBeNull()
        ->and($employee->user->email)->toBe('citra.ayuningtyas@mohalka.test')
        ->and($employee->user->role->value)->toBe('pegawai');
});

it('menolak NIP dan email yang sudah terdaftar', function () {
    $existing = Employee::first();

    $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->post(route('employees.store'), employeePayload(['nip' => $existing->nip, 'email' => $existing->email]))
        ->assertSessionHasErrors(['nip', 'email']);
});

it('menolak jabatan yang bukan milik departemen terpilih', function () {
    $otherPosition = Position::where('name', 'Akuntan')->firstOrFail();

    $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->post(route('employees.store'), employeePayload(['position_id' => $otherPosition->id]))
        ->assertSessionHasErrors('position_id');
});

it('mengarsipkan pegawai dan menonaktifkan akunnya', function () {
    $employee = userByEmail('intan.permatasari@mohalka.test')->employee;

    $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->delete(route('employees.destroy', $employee))
        ->assertRedirect(route('employees.index'));

    $this->assertSoftDeleted($employee);
    expect(User::find($employee->user_id)->is_active)->toBeFalse();
});

it('melarang manager menambah pegawai', function () {
    $this->actingAs(userByEmail('manager@mohalka.test'))
        ->post(route('employees.store'), employeePayload())
        ->assertForbidden();
});

it('menolak penghapusan departemen yang masih memiliki pegawai', function () {
    $department = userByEmail('pegawai@mohalka.test')->employee->department;

    $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->delete(route('departments.destroy', $department))
        ->assertSessionHas('error');

    $this->assertNotSoftDeleted($department);
});
