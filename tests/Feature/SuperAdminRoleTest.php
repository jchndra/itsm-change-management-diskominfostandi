<?php

use App\Enums\RfcStatus;
use App\Models\ChangeRequest;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function superAdminRoleUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['is_active' => true], $attributes));

    $user->assignRole($role);

    return $user;
}

function superAdminRoleRfc(User $requester): ChangeRequest
{
    return ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::SUBMITTED->value,
    ]);
}

it('tidak memberi Super Admin satu pun permission RFC', function () {
    $superAdmin = superAdminRoleUser('Super Admin');

    $rfcPermissions = Permission::query()
        ->where('name', 'like', 'rfc.%')
        ->orderBy('name')
        ->pluck('name')
        ->all();

    expect($rfcPermissions)->not->toBeEmpty();

    foreach ($rfcPermissions as $rfcPermission) {
        expect($superAdmin->can($rfcPermission))->toBeFalse();
    }
});

it('memberi Super Admin hanya permission pengelolaan akun dan role', function () {
    $superAdmin = superAdminRoleUser('Super Admin');

    expect($superAdmin->getAllPermissions()->pluck('name')->sort()->values()->all())
        ->toBe([
            'audit_log.view',
            'master_data.manage',
            'release_team.manage',
            'roles.manage',
            'users.manage',
        ]);
});

it('menolak Super Admin di seluruh rute RFC', function (string $routeName) {
    $superAdmin = superAdminRoleUser('Super Admin');
    $requester = superAdminRoleUser('Pemohon');
    $rfc = superAdminRoleRfc($requester);

    $parameters = in_array($routeName, [
        'change-requests.index',
        'disposition.index',
        'change-manager.monitoring',
        'change-manager.release-team',
    ], true)
        ? []
        : ['rfc' => $rfc];

    $this->actingAs($superAdmin)
        ->get(route($routeName, $parameters))
        ->assertForbidden();
})->with([
    'change-requests.index',
    'disposition.index',
    'change-manager.monitoring',
    'change-manager.release-team',
    'change-requests.record-decision',
    'change-requests.evaluate-and-close',
]);

it('mengizinkan Super Admin membuka dashboard Super Admin', function () {
    $superAdmin = superAdminRoleUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.dashboard'))
        ->assertOk();
});

it('mengarahkan Super Admin ke dashboard Super Admin setelah login', function () {
    $superAdmin = superAdminRoleUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get('/')
        ->assertRedirect(route('super-admin.dashboard'));
});

it('menolak pengguna ber-permission users.manage tanpa role Super Admin dari dashboard', function () {
    $user = superAdminRoleUser('Pemohon');
    $user->givePermissionTo('users.manage');

    $this->actingAs($user)
        ->get(route('super-admin.dashboard'))
        ->assertForbidden();
});

it('menolak role lain di halaman kelola pengguna dan mengizinkan Super Admin', function (string $role) {
    $user = superAdminRoleUser($role);

    $this->actingAs($user)
        ->get(route('super-admin.users.index'))
        ->assertForbidden();
})->with(['Pemohon', 'Change Manager', 'Tim Rilis']);

it('mengizinkan Super Admin membuka halaman kelola pengguna', function () {
    $superAdmin = superAdminRoleUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.users.index'))
        ->assertOk();
});

it('tidak lagi menyediakan role Admin sebagai peninggalan', function () {
    expect(Role::query()->where('name', 'Admin')->exists())->toBeFalse();
});
