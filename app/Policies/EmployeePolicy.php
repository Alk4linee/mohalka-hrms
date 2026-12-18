<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd, Role::Manager);
    }

    /**
     * Admin & HRD: semua pegawai. Manager: pegawai di departemennya. Pegawai: dirinya sendiri.
     */
    public function view(User $user, Employee $employee): bool
    {
        return match ($user->role) {
            Role::Admin, Role::Hrd => true,
            Role::Manager => $user->employee?->department_id === $employee->department_id,
            Role::Employee => $employee->user_id === $user->id,
        };
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd) && $employee->user_id !== $user->id;
    }

    /**
     * Informasi gaji hanya untuk Admin, HRD, dan pegawai yang bersangkutan.
     */
    public function viewSalary(User $user, Employee $employee): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd) || $employee->user_id === $user->id;
    }
}
