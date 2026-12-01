<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function manage(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function resetPassword(User $user, User $targetUser): bool
    {
        return $this->canManageTarget($user, $targetUser);
    }

    public function toggleActive(User $user, User $targetUser): bool
    {
        return $this->canManageTarget($user, $targetUser);
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $targetUser): bool
    {
        return $this->canManageTarget($user, $targetUser);
    }

    public function delete(User $user, User $targetUser): bool
    {
        if (! $this->canManageTarget($user, $targetUser)) {
            return false;
        }

        if ($targetUser->hasRole('Super Admin')) {
            return false;
        }

        return true;
    }

    public function restore(User $user, User $targetUser): bool
    {
        return $user->can('users.manage') && $targetUser->trashed();
    }

    public function assignRoles(User $user, User $targetUser): bool
    {
        return $this->updateRole($user, $targetUser);
    }

    private function canManageTarget(User $user, User $targetUser): bool
    {
        if (! $user->can('users.manage') || $user->id === $targetUser->id) {
            return false;
        }

        return ! $targetUser->hasRole('Super Admin') || $user->hasRole('Super Admin');
    }

    /**
     * Pemisahan Tugas: Admin tidak boleh mengubah peran (role) dirinya sendiri
     */
    public function updateRole(User $user, User $targetUser): bool
    {
        if (! $user->can('users.manage')) {
            return false;
        }

        if ($user->id === $targetUser->id) {
            return false;
        }

        if ($targetUser->hasRole('Super Admin')) {
            return false;
        }

        return true;
    }
}
