<?php

namespace App\Livewire\SuperAdmin;

use App\Exceptions\UserAccountException;
use App\Livewire\Concerns\ConfirmsActorPassword;
use App\Models\User;
use App\Services\RoleManagementService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
class Roles extends Component
{
    use ConfirmsActorPassword;

    public string $search = '';

    public ?int $editingRoleId = null;

    public string $roleName = '';

    /** @var array<int, string> */
    public array $selectedPermissions = [];

    public bool $showForm = false;

    public ?int $deletingRoleId = null;

    public string $deletingRoleName = '';

    public string $statusMessage = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Role::class);
    }

    public function create(): void
    {
        Gate::authorize('create', Role::class);

        $this->resetForm();
        $this->clearConfirmPassword();
        $this->showForm = true;
    }

    public function edit(int $roleId): void
    {
        $role = Role::query()->with('permissions')->findOrFail($roleId);

        Gate::authorize('update', $role);

        if ($role->name === 'Super Admin') {
            $this->addError('roleForm', 'Permission role Super Admin dikunci oleh sistem.');

            return;
        }

        $this->editingRoleId = $role->id;
        $this->roleName = $role->name;
        $this->selectedPermissions = $role->permissions()->pluck('name')->all();
        $this->resetValidation();
        $this->clearConfirmPassword();
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->clearConfirmPassword();
    }

    public function save(RoleManagementService $service): void
    {
        $this->roleName = trim($this->roleName);

        $this->validate([
            'roleName' => ['required', 'string', 'max:255'],
        ], [
            'roleName.required' => 'Nama role wajib diisi.',
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        if ($this->editingRoleId === null) {
            Gate::authorize('create', Role::class);
        } else {
            $role = Role::query()->findOrFail($this->editingRoleId);
            Gate::authorize('update', $role);
        }

        if (! $this->confirmActorPassword()) {
            return;
        }

        try {
            if ($this->editingRoleId === null) {
                $role = $service->createRole($actor, $this->roleName, $this->selectedPermissions);
                $this->statusMessage = "Role {$role->name} berhasil dibuat.";
            } else {
                /** @var Role $role */
                $role = Role::query()->findOrFail($this->editingRoleId);
                $role = $service->updateRole($actor, $role, $this->roleName, $this->selectedPermissions);
                $this->statusMessage = "Role {$role->name} berhasil diperbarui.";
            }
        } catch (UserAccountException $exception) {
            $this->addError('roleForm', $exception->getMessage());

            return;
        }

        $this->showForm = false;
        $this->resetForm();
        $this->clearConfirmPassword();
    }

    public function confirmDelete(int $roleId): void
    {
        $role = Role::query()->findOrFail($roleId);

        Gate::authorize('delete', $role);

        $this->deletingRoleId = $role->id;
        $this->deletingRoleName = $role->name;
        $this->resetValidation();
        $this->clearConfirmPassword();
    }

    public function cancelDelete(): void
    {
        $this->deletingRoleId = null;
        $this->deletingRoleName = '';
        $this->resetValidation();
        $this->clearConfirmPassword();
    }

    public function destroy(RoleManagementService $service): void
    {
        if ($this->deletingRoleId === null) {
            return;
        }

        $role = Role::query()->findOrFail($this->deletingRoleId);

        Gate::authorize('delete', $role);

        if (! $this->confirmActorPassword()) {
            return;
        }

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->deleteRole($actor, $role);
        } catch (UserAccountException $exception) {
            $this->addError('roleDelete', $exception->getMessage());

            return;
        }

        $this->statusMessage = "Role {$this->deletingRoleName} berhasil dihapus.";
        $this->cancelDelete();
    }

    public function resetForm(): void
    {
        $this->editingRoleId = null;
        $this->roleName = '';
        $this->selectedPermissions = [];
    }

    public function render(): View
    {
        $roles = Role::query()
            ->withCount('users')
            ->with('permissions')
            ->when($this->search !== '', function ($query): void {
                $query->where('name', 'like', "%{$this->search}%");
            })
            ->orderBy('name')
            ->get();

        $permissions = Permission::query()
            ->orderBy('name')
            ->pluck('name')
            ->reject(fn (string $permission): bool => in_array($permission, PermissionSeeder::RESERVED_PERMISSIONS, true))
            ->values()
            ->all();

        $editingRole = $this->editingRoleId === null
            ? null
            : Role::query()->find($this->editingRoleId);

        return view('livewire.super-admin.roles', [
            'roles' => $roles,
            'permissions' => $permissions,
            'editingRole' => $editingRole,
            'coreRoles' => PermissionSeeder::CORE_ROLES,
            'reservedPermissions' => PermissionSeeder::RESERVED_PERMISSIONS,
        ])->title('Kelola Role');
    }
}
