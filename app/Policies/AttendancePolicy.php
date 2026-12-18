<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    /**
     * Semua role bisa membuka halaman kehadiran; datanya dibatasi sesuai role di controller.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    /**
     * Absen mandiri hanya untuk akun yang terhubung dengan data pegawai aktif.
     */
    public function clockIn(User $user): bool
    {
        return (bool) $user->employee?->is_active;
    }
}
