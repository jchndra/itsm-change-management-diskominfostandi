<?php

use App\Livewire\SuperAdmin\Roles;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function roleMgmtUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge([
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ], $attributes));

    $user->assignRole($role);

    return $user;
}

test('hanya Super Admin yang dapat membuka halaman kelola role', function () {
    $this->actingAs(roleMgmtUser('Super Admin'))
        ->get(route('super-admin.roles.index'))
        ->assertOk();

    $this->actingAs(roleMgmtUser('Change Manager'))
        ->get(route('super-admin.roles.index'))
        ->assertForbidden();
});

test('halaman kelola role menampilkan role dan permission bawaan sistem secara baca-saja', function () {
    $admin = roleMgmtUser('Super Admin');

    $component = Livewire::actingAs($admin)
        ->test(Roles::class)
        ->assertOk()
        ->assertSee('Daftar Role')
        ->assertSee('Role bawaan sistem')
        ->assertSee('PermissionSeeder')
        ->assertDontSee('Tambah Role')
        ->assertDontSee('Simpan Role')
        ->assertDontSee('Hapus Role')
        ->assertDontSee('Edit Role');

    $roles = $component->viewData('roles');

    expect($roles->pluck('name')->all())->toBe([
        'Change Manager',
        'Pemohon',
        'Super Admin',
        'Tim Rilis',
    ]);

    $expectedPermissions = [
        'Change Manager' => [
            'banner.manage-any',
            'rfc.assess_risk',
            'rfc.assign_release',
            'rfc.close',
            'rfc.record_decision',
            'rfc.review_completeness',
            'rfc.schedule',
            'rfc.view_all',
        ],
        'Pemohon' => [
            'rfc.create',
            'rfc.view_own',
        ],
        'Super Admin' => [
            'audit_log.view',
            'master_data.manage',
            'release_team.manage',
            'roles.manage',
            'users.manage',
        ],
        'Tim Rilis' => [
            'banner.manage-own',
            'rfc.record_execution',
            'rfc.view_assigned',
        ],
    ];

    foreach ($expectedPermissions as $roleName => $permissions) {
        $actualPermissions = $roles->firstWhere('name', $roleName)
            ->permissions
            ->pluck('name')
            ->sort()
            ->values()
            ->all();

        expect($actualPermissions)->toBe($permissions);
    }
});

test('halaman kelola role tidak menampilkan role di luar role bawaan sistem', function () {
    $admin = roleMgmtUser('Super Admin');

    Role::create(['name' => 'Auditor', 'guard_name' => 'web']);

    $component = Livewire::actingAs($admin)
        ->test(Roles::class)
        ->assertDontSee('Auditor');

    expect($component->viewData('roles')->pluck('name')->all())->not->toContain('Auditor');
});

test('komponen kelola role tidak menyediakan aksi perubahan role', function () {
    foreach (['create', 'edit', 'save', 'cancelForm', 'confirmDelete', 'destroy'] as $method) {
        expect(method_exists(Roles::class, $method))->toBeFalse();
    }
});

test('kebijakan role hanya mengizinkan tampilan daftar role bagi pengelola', function () {
    $admin = roleMgmtUser('Super Admin');
    $manager = roleMgmtUser('Change Manager');
    $pemohon = Role::findByName('Pemohon');

    expect(Gate::forUser($admin)->allows('viewAny', Role::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', Role::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $pemohon))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $pemohon))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('syncPermissions', $pemohon))->toBeFalse()
        ->and(Gate::forUser($manager)->allows('viewAny', Role::class))->toBeFalse();
});

test('PermissionSeeder menetapkan ulang role dan permission bawaan sistem', function () {
    $pemohon = Role::findByName('Pemohon');
    $pemohon->givePermissionTo('roles.manage');

    $this->seed(PermissionSeeder::class);

    expect($pemohon->fresh()->permissions()->pluck('name')->sort()->values()->all())
        ->toBe(['rfc.create', 'rfc.view_own']);
});
