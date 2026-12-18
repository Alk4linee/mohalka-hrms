<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function update(User $user, Department $model): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function delete(User $user, Department $model): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }
}
