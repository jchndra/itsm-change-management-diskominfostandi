<?php

namespace App\Livewire\SuperAdmin;

use Database\Seeders\PermissionSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
class Roles extends Component
{
    public string $search = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Role::class);
    }

    public function render(): View
    {
        $roles = Role::query()
            ->whereIn('name', PermissionSeeder::CORE_ROLES)
            ->withCount('users')
            ->with(['permissions' => fn ($query) => $query->orderBy('name')])
            ->when($this->search !== '', function ($query): void {
                $query->where('name', 'like', "%{$this->search}%");
            })
            ->orderBy('name')
            ->get();

        return view('livewire.super-admin.roles', [
            'roles' => $roles,
        ])->title('Kelola Role');
    }
}
