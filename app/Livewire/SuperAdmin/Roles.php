<?php

namespace App\Livewire\SuperAdmin;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
class Roles extends Component
{
    public string $search = '';

    public ?int $editingRoleId = null;

    public string $roleName = '';

    public array $selectedPermissions = [];

    public bool $showForm = false;

    public function boot(): void
    {
        Gate::authorize('viewAny', Role::class);
    }

    public function create(): void
    {
        Gate::authorize('create', Role::class);

        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $roleId): void
    {
        $role = Role::query()->findOrFail($roleId);

        Gate::authorize('update', $role);

        $this->editingRoleId = $role->id;
        $this->roleName = $role->name;
        $this->selectedPermissions = $role->permissions()->pluck('name')->all();
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate([
            'roleName' => ['required', 'string', 'max:255'],
        ]);

        if ($this->editingRoleId === null) {
            Gate::authorize('create', Role::class);

            $role = Role::create(['name' => $this->roleName, 'guard_name' => 'web']);
        } else {
            $role = Role::query()->findOrFail($this->editingRoleId);

            Gate::authorize('update', $role);

            $role->update(['name' => $this->roleName]);
        }

        Gate::authorize('syncPermissions', $role);

        $role->syncPermissions($this->selectedPermissions);

        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(int $roleId): void
    {
        $role = Role::query()->findOrFail($roleId);

        Gate::authorize('delete', $role);

        $role->delete();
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

        $permissions = Permission::query()->orderBy('name')->pluck('name')->all();

        return view('livewire.super-admin.roles', [
            'roles' => $roles,
            'permissions' => $permissions,
        ])->title('Kelola Role');
    }
}
