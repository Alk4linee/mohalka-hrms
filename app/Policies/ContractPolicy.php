<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Contract;
use App\Models\User;

class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function update(User $user, Contract $contract): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }

    public function delete(User $user, Contract $contract): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd);
    }
}
