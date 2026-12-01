<?php

use App\Livewire\SuperAdmin\Users;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function amlUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

test('hanya Super Admin yang bisa membuka halaman kelola pengguna', function () {
    foreach (['Pemohon', 'Change Manager', 'Tim Rilis'] as $role) {
        $user = amlUser($role);

        $this->actingAs($user)
            ->get(route('super-admin.users.index'))
            ->assertForbidden();
    }

    $superAdmin = amlUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.users.index'))
        ->assertOk();
});

test('request Livewire yang dimanipulasi (target diri sendiri) ditolak', function () {
    $superAdmin = amlUser('Super Admin');
    $originalActive = $superAdmin->is_active;

    $component = Livewire::actingAs($superAdmin)
        ->test(Users::class);

    try {
        $component->call('toggleActive', $superAdmin->id);
    } catch (Throwable $e) {
        // expected rejection
    }

    expect($superAdmin->fresh()->is_active)->toBe($originalActive);
});
