<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Position;
use App\Models\User;

class PositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function update(User $user, Position $model): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function delete(User $user, Position $model): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }
}
