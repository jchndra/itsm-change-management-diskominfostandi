<?php

namespace App\Policies;

use App\Models\DashboardBanner;
use App\Models\User;

class DashboardBannerPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageAny($user);
    }

    public function view(User $user, DashboardBanner $banner): bool
    {
        return $this->canManageAny($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageAny($user);
    }

    public function update(User $user, DashboardBanner $banner): bool
    {
        return $this->canManageAny($user);
    }

    public function delete(User $user, DashboardBanner $banner): bool
    {
        return $this->canManageAny($user);
    }

    private function canManageAny(User $user): bool
    {
        return $user->is_active
            && ! $user->hasAnyRole(['Admin', 'Super Admin'])
            && $user->hasRole('Change Manager')
            && $user->checkPermissionTo('banner.manage-any');
    }
}
