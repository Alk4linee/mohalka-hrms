<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole(Role::Admin);
    }

    /**
     * Admin tidak boleh menghapus atau menonaktifkan akunnya sendiri.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->hasRole(Role::Admin) && $user->isNot($model);
    }

    public function toggleActive(User $user, User $model): bool
    {
        return $user->hasRole(Role::Admin) && $user->isNot($model);
    }
}
