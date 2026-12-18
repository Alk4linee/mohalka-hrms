<?php

namespace App\Policies;

use App\Enums\LeaveStatus;
use App\Enums\Role;
use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Pegawai mengajukan untuk dirinya sendiri; HRD/Admin boleh mengajukan atas nama pegawai.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Hrd) || (bool) $user->employee?->is_active;
    }

    /**
     * HRD/Admin memutuskan semua pengajuan; Manager hanya untuk departemennya.
     * Tidak ada yang boleh memutuskan pengajuannya sendiri.
     */
    public function decide(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->status !== LeaveStatus::Pending || $leaveRequest->employee->user_id === $user->id) {
            return false;
        }

        return match ($user->role) {
            Role::Admin, Role::Hrd => true,
            Role::Manager => $user->employee?->department_id === $leaveRequest->employee->department_id,
            default => false,
        };
    }

    /**
     * Pengajuan yang masih menunggu dapat dibatalkan oleh pemiliknya atau HRD/Admin.
     */
    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($leaveRequest->status !== LeaveStatus::Pending) {
            return false;
        }

        return $leaveRequest->employee->user_id === $user->id || $user->hasRole(Role::Admin, Role::Hrd);
    }
}
