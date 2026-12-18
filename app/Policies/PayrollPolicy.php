<?php

namespace App\Policies;

use App\Enums\PayrollStatus;
use App\Enums\Role;
use App\Models\Payroll;
use App\Models\User;

class PayrollPolicy
{
    /**
     * Manager tidak melihat gaji; Pegawai hanya melihat gajinya sendiri (dibatasi di controller).
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd, Role::Employee);
    }

    public function view(User $user, Payroll $payroll): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd) || $payroll->employee->user_id === $user->id;
    }

    public function manage(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function update(User $user, Payroll $payroll): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd) && $payroll->status === PayrollStatus::Draft;
    }

    public function delete(User $user, Payroll $payroll): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd) && $payroll->status === PayrollStatus::Draft;
    }
}
