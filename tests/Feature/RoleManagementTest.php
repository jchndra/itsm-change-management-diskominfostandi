<?php

use App\Exceptions\UserAccountException;
use App\Livewire\SuperAdmin\Roles;
use App\Models\User;
use App\Services\RoleManagementService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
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

test('Super Admin dapat membuat role kustom beserta permission dan audit log', function () {
    $admin = roleMgmtUser('Super Admin');

    $role = app(RoleManagementService::class)->createRole($admin, 'Auditor', ['audit_log.view']);

    expect($role->name)->toBe('Auditor')
        ->and($role->permissions()->pluck('name')->all())->toBe(['audit_log.view']);

    $log = Activity::query()
        ->where('subject_type', Role::class)
        ->where('subject_id', $role->id)
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->log_name)->toBe('account')
        ->and($log->properties['event'])->toBe('role_created');
});

test('role bawaan sistem tidak dapat dibuat ulang lewat form', function () {
    $admin = roleMgmtUser('Super Admin');

    expect(fn () => app(RoleManagementService::class)->createRole($admin, 'Pemohon', ['rfc.view_own']))
        ->toThrow(UserAccountException::class, 'hanya dapat dibuat oleh seeder');
});

test('role selain Super Admin tidak boleh diberi permission khusus', function () {
    $admin = roleMgmtUser('Super Admin');

    expect(fn () => app(RoleManagementService::class)->createRole($admin, 'Auditor', ['users.manage']))
        ->toThrow(UserAccountException::class, 'hanya boleh dimiliki role Super Admin');
});

test('nama role bawaan sistem tidak dapat diubah', function () {
    $admin = roleMgmtUser('Super Admin');
    $pemohon = Role::findByName('Pemohon');

    expect(fn () => app(RoleManagementService::class)->updateRole($admin, $pemohon, 'Pemohon Baru', ['rfc.view_own']))
        ->toThrow(UserAccountException::class, 'Nama role bawaan sistem tidak dapat diubah');
});

test('permission role bawaan selain Super Admin masih dapat diperbarui', function () {
    $admin = roleMgmtUser('Super Admin');
    $pemohon = Role::findByName('Pemohon');

    app(RoleManagementService::class)->updateRole($admin, $pemohon, 'Pemohon', ['rfc.view_own']);

    expect($pemohon->fresh()->permissions()->pluck('name')->all())->toBe(['rfc.view_own']);
});

test('permission role Super Admin dikunci oleh sistem', function () {
    $admin = roleMgmtUser('Super Admin');
    $superAdminRole = Role::findByName('Super Admin');

    expect(fn () => app(RoleManagementService::class)->updateRole(
        $admin,
        $superAdminRole,
        'Super Admin',
        ['users.manage']
    ))->toThrow(UserAccountException::class, 'Permission role Super Admin dikunci oleh sistem');
});

test('role bawaan sistem tidak dapat dihapus', function () {
    $admin = roleMgmtUser('Super Admin');
    $timRilis = Role::findByName('Tim Rilis');

    expect(fn () => app(RoleManagementService::class)->deleteRole($admin, $timRilis))
        ->toThrow(UserAccountException::class, 'Role bawaan sistem tidak dapat dihapus');
});

test('role kustom yang masih dipakai akun tidak dapat dihapus', function () {
    $admin = roleMgmtUser('Super Admin');
    $service = app(RoleManagementService::class);
    $role = $service->createRole($admin, 'Auditor', ['audit_log.view']);

    roleMgmtUser('Auditor');

    expect(fn () => $service->deleteRole($admin, $role))
        ->toThrow(UserAccountException::class, 'Role yang masih dipakai akun tidak dapat dihapus');
});

test('role kustom tanpa pemakai dapat dihapus dan tercatat di audit log', function () {
    $admin = roleMgmtUser('Super Admin');
    $service = app(RoleManagementService::class);
    $role = $service->createRole($admin, 'Auditor', ['audit_log.view']);

    $service->deleteRole($admin, $role);

    $this->assertDatabaseMissing('roles', ['id' => $role->id]);

    $log = Activity::query()
        ->where('log_name', 'account')
        ->where('description', 'like', '%menghapus role Auditor%')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->properties['event'])->toBe('role_deleted');
});

test('form kelola role mewajibkan konfirmasi kata sandi dan menolak permission khusus', function () {
    $admin = roleMgmtUser('Super Admin');

    $component = Livewire::actingAs($admin)
        ->test(Roles::class)
        ->call('create')
        ->set('roleName', 'Auditor')
        ->set('selectedPermissions', ['audit_log.view'])
        ->call('save')
        ->assertHasErrors(['confirmPassword']);

    expect(Role::query()->where('name', 'Auditor')->exists())->toBeFalse();

    $component->set('confirmPassword', 'kata-sandi-lama')
        ->call('save')
        ->assertHasNoErrors();

    expect(Role::query()->where('name', 'Auditor')->exists())->toBeTrue();
});

test('form kelola role menolak permission users.manage yang dimanipulasi', function () {
    $admin = roleMgmtUser('Super Admin');

    Livewire::actingAs($admin)
        ->test(Roles::class)
        ->call('create')
        ->set('roleName', 'Auditor')
        ->set('selectedPermissions', ['users.manage'])
        ->set('confirmPassword', 'kata-sandi-lama')
        ->call('save')
        ->assertHasErrors(['roleForm']);

    expect(Role::query()->where('name', 'Auditor')->exists())->toBeFalse();
});

test('hapus role dari form membutuhkan konfirmasi kata sandi', function () {
    $admin = roleMgmtUser('Super Admin');
    $service = app(RoleManagementService::class);
    $role = $service->createRole($admin, 'Auditor', ['audit_log.view']);

    $component = Livewire::actingAs($admin)
        ->test(Roles::class)
        ->call('confirmDelete', $role->id)
        ->set('confirmPassword', 'salah')
        ->call('destroy')
        ->assertHasErrors(['confirmPassword']);

    expect(Role::query()->whereKey($role->id)->exists())->toBeTrue();

    $component->set('confirmPassword', 'kata-sandi-lama')
        ->call('destroy')
        ->assertHasNoErrors();

    expect(Role::query()->whereKey($role->id)->exists())->toBeFalse();
});
