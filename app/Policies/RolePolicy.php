<?php

namespace App\Policies;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('roles.manage') && $role->name !== 'Super Admin';
    }

    public function delete(User $user, Role $role): bool
    {
        return $user->can('roles.manage')
            && ! in_array($role->name, PermissionSeeder::CORE_ROLES, true)
            && $role->users()->count() === 0;
    }

    public function syncPermissions(User $user, Role $role): bool
    {
        return $user->can('roles.manage') && $role->name !== 'Super Admin';
    }
}
