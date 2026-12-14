<?php

namespace App\Services;

use App\Exceptions\UserAccountException;
use App\Models\User;
use App\Support\ActivityPropertySanitizer;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleManagementService
{
    /**
     * Buat role baru beserta permission-nya.
     *
     * @param  array<int, string>  $permissions
     */
    public function createRole(User $actor, string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($actor, $name, $permissions): Role {
            if (! $actor->can('create', Role::class)) {
                throw new UserAccountException('Anda tidak memiliki izin untuk membuat role.');
            }

            $name = $this->normalizeName($name);
            $permissions = $this->normalizePermissions($permissions);

            if ($this->isCoreRole($name)) {
                throw new UserAccountException('Role bawaan sistem hanya dapat dibuat oleh seeder.');
            }

            $this->ensureNameAvailable($name);
            $this->ensurePermissionsAllowed($name, $permissions);

            $role = Role::create(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);

            activity('account')
                ->performedOn($role)
                ->causedBy($actor)
                ->withProperties(ActivityPropertySanitizer::sanitize([
                    'event' => 'role_created',
                    'new' => ['role' => $role->name, 'permissions' => $permissions],
                    'ip' => request()->ip(),
                ]))
                ->log("{$actor->name} membuat role {$role->name}.");

            return $role;
        });
    }

    /**
     * Perbarui nama dan permission role.
     *
     * @param  array<int, string>  $permissions
     */
    public function updateRole(User $actor, Role $role, string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($actor, $role, $name, $permissions): Role {
            if ($role->name === 'Super Admin') {
                throw new UserAccountException('Permission role Super Admin dikunci oleh sistem.');
            }

            if (! $actor->can('update', $role)) {
                throw new UserAccountException('Anda tidak memiliki izin untuk mengubah role ini.');
            }

            $name = $this->normalizeName($name);
            $permissions = $this->normalizePermissions($permissions);

            if ($this->isCoreRole($role->name) && $name !== $role->name) {
                throw new UserAccountException('Nama role bawaan sistem tidak dapat diubah.');
            }

            if (! $actor->can('syncPermissions', $role)) {
                throw new UserAccountException('Permission role Super Admin dikunci oleh sistem.');
            }

            $this->ensureNameAvailable($name, $role);
            $this->ensurePermissionsAllowed($name, $permissions);

            $oldPermissions = $role->permissions()->pluck('name')->sort()->values()->all();
            $oldName = $role->name;

            if ($oldName !== $name) {
                $role->update(['name' => $name]);
            }

            $role->syncPermissions($permissions);

            activity('account')
                ->performedOn($role)
                ->causedBy($actor)
                ->withProperties(ActivityPropertySanitizer::sanitize([
                    'event' => 'role_updated',
                    'old' => ['role' => $oldName, 'permissions' => $oldPermissions],
                    'new' => ['role' => $role->name, 'permissions' => $permissions],
                    'ip' => request()->ip(),
                ]))
                ->log("{$actor->name} memperbarui role {$role->name}.");

            return $role->fresh();
        });
    }

    /**
     * Hapus role kustom yang belum dipakai akun mana pun.
     */
    public function deleteRole(User $actor, Role $role): void
    {
        DB::transaction(function () use ($actor, $role): void {
            if (! $actor->can('delete', $role)) {
                throw new UserAccountException($this->deleteDenialMessage($role));
            }

            $roleName = $role->name;

            $role->delete();

            activity('account')
                ->causedBy($actor)
                ->withProperties(ActivityPropertySanitizer::sanitize([
                    'event' => 'role_deleted',
                    'old' => ['role' => $roleName],
                    'ip' => request()->ip(),
                ]))
                ->log("{$actor->name} menghapus role {$roleName}.");
        });
    }

    /**
     * @param  array<int, string>  $permissions
     * @return array<int, string>
     */
    private function normalizePermissions(array $permissions): array
    {
        $permissions = array_values(array_unique(array_filter(
            array_map(fn ($permission): string => trim((string) $permission), $permissions),
            fn (string $permission): bool => $permission !== ''
        )));

        $existing = Permission::query()
            ->whereIn('name', $permissions)
            ->pluck('name')
            ->all();

        if (count($existing) !== count($permissions)) {
            throw new UserAccountException('Ada permission yang tidak dikenal sistem.');
        }

        sort($existing);

        return $existing;
    }

    private function normalizeName(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw new UserAccountException('Nama role wajib diisi.');
        }

        return $name;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function ensurePermissionsAllowed(string $roleName, array $permissions): void
    {
        if ($roleName === 'Super Admin') {
            throw new UserAccountException('Permission role Super Admin dikunci oleh sistem.');
        }

        $reserved = array_values(array_intersect($permissions, PermissionSeeder::RESERVED_PERMISSIONS));

        if ($reserved !== []) {
            throw new UserAccountException(
                'Permission '.implode(', ', $reserved).' hanya boleh dimiliki role Super Admin.'
            );
        }
    }

    private function ensureNameAvailable(string $name, ?Role $ignore = null): void
    {
        $exists = Role::query()
            ->where('name', $name)
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($exists) {
            throw new UserAccountException('Nama role sudah dipakai.');
        }
    }

    private function isCoreRole(string $name): bool
    {
        return in_array($name, PermissionSeeder::CORE_ROLES, true);
    }

    private function deleteDenialMessage(Role $role): string
    {
        if ($role->name === 'Super Admin') {
            return 'Role Super Admin tidak dapat dihapus.';
        }

        if ($this->isCoreRole($role->name)) {
            return 'Role bawaan sistem tidak dapat dihapus.';
        }

        if ($role->users()->count() > 0) {
            return 'Role yang masih dipakai akun tidak dapat dihapus.';
        }

        return 'Anda tidak memiliki izin untuk menghapus role ini.';
    }
}
