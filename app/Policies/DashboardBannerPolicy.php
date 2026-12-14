<?php

namespace App\Policies;

use App\Models\DashboardBanner;
use App\Models\User;

class DashboardBannerPolicy
{
    private const TEAM_GROUPS = [
        'aplikasi',
        'jaringan',
        'database',
    ];

    public function viewAny(User $user): bool
    {
        return $this->canManageAny($user)
            || $this->canManageOwn($user);
    }

    public function view(User $user, DashboardBanner $banner): bool
    {
        if ($this->canManageAny($user)) {
            return true;
        }

        return $this->canManageOwn($user)
            && (int) $banner->owner_user_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $this->canManageAny($user)
            || $this->canManageOwn($user);
    }

    public function update(User $user, DashboardBanner $banner): bool
    {
        if ($this->canManageAny($user)) {
            return true;
        }

        return $this->canManageOwn($user)
            && (int) $banner->owner_user_id === (int) $user->id;
    }

    public function delete(User $user, DashboardBanner $banner): bool
    {
        if ($this->canManageAny($user)) {
            return true;
        }

        return $this->canManageOwn($user)
            && (int) $banner->owner_user_id === (int) $user->id;
    }

    private function canManageAny(User $user): bool
    {
        return $user->is_active
            && ! $user->hasAnyRole(['Admin', 'Super Admin'])
            && $user->hasRole('Change Manager')
            && $user->checkPermissionTo('banner.manage-any');
    }

    private function canManageOwn(User $user): bool
    {
        if (
            ! $user->is_active
            || $user->hasAnyRole(['Admin', 'Super Admin'])
            || ! $user->hasRole('Tim Rilis')
            || ! $user->checkPermissionTo('banner.manage-own')
        ) {
            return false;
        }

        return $user->releaseTeamMember()
            ->where('is_active', true)
            ->whereIn('team_group', self::TEAM_GROUPS)
            ->exists();
    }
}
