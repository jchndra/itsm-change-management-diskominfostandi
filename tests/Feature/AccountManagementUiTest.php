<?php

use App\Livewire\SuperAdmin\Users;
use App\Models\Opd;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function accountUiUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge([
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ], $attributes));

    $user->assignRole($role);

    return $user;
}

function accountUiOpd(): Opd
{
    return Opd::factory()->create(['is_active' => true]);
}

test('Super Admin dapat membuat akun Pemohon dari halaman kelola pengguna', function () {
    $admin = accountUiUser('Super Admin');
    $opd = accountUiOpd();

    $component = Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openCreateModal')
        ->set('createName', 'Pemohon Baru')
        ->set('createNip', '123456789012345678')
        ->set('createEmail', 'PEMOHON.BARU@EXAMPLE.TEST')
        ->set('createOpdId', (string) $opd->id)
        ->set('createPosition', 'Staf')
        ->set('createRole', 'Pemohon')
        ->call('create');

    $component->assertHasNoErrors()
        ->assertSet('passwordGenerated', true);

    $user = User::query()->where('email', 'pemohon.baru@example.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole('Pemohon'))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->created_by_id)->toBe($admin->id)
        ->and($component->get('temporaryPassword'))->toHaveLength(12);
});

test('form buat akun menolak email dan NIP duplikat termasuk akun terhapus', function () {
    $admin = accountUiUser('Super Admin');
    $opd = accountUiOpd();

    $existing = accountUiUser('Pemohon', [
        'email' => 'duplikat@example.test',
        'nip' => '111111111111111111',
    ]);

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openCreateModal')
        ->set('createName', 'Akun Duplikat')
        ->set('createNip', '222222222222222222')
        ->set('createEmail', 'duplikat@example.test')
        ->set('createOpdId', (string) $opd->id)
        ->set('createPosition', 'Staf')
        ->set('createRole', 'Pemohon')
        ->call('create')
        ->assertHasErrors(['createEmail' => 'unique']);

    $existing->delete();

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openCreateModal')
        ->set('createName', 'Akun Duplikat')
        ->set('createNip', '111111111111111111')
        ->set('createEmail', 'akun.baru@example.test')
        ->set('createOpdId', (string) $opd->id)
        ->set('createPosition', 'Staf')
        ->set('createRole', 'Pemohon')
        ->call('create')
        ->assertHasErrors(['createNip' => 'unique']);
});

test('Super Admin dapat membuat akun Tim Rilis beserta anggotanya', function () {
    $admin = accountUiUser('Super Admin');
    $opd = accountUiOpd();

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openCreateModal')
        ->set('createName', 'Anggota Rilis')
        ->set('createNip', '333333333333333333')
        ->set('createEmail', 'anggota.rilis@example.test')
        ->set('createOpdId', (string) $opd->id)
        ->set('createPosition', 'Staf')
        ->set('createRole', 'Tim Rilis')
        ->set('createRoleTitle', 'Aplikasi')
        ->call('create')
        ->assertHasNoErrors();

    $user = User::query()->where('email', 'anggota.rilis@example.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole('Tim Rilis'))->toBeTrue()
        ->and($user->releaseTeamMember)->not->toBeNull()
        ->and($user->releaseTeamMember->role_title)->toBe('Aplikasi');
});

test('Super Admin dapat menautkan akun Tim Rilis baru ke anggota lama dari Kelola Pengguna', function () {
    $admin = accountUiUser('Super Admin');
    $opd = accountUiOpd();
    $member = ReleaseTeamMember::factory()->create([
        'user_id' => null,
        'is_active' => true,
        'name' => 'Anggota Lama',
        'role_title' => 'Infrastruktur Jaringan',
    ]);
    $memberCount = ReleaseTeamMember::count();

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openCreateModal')
        ->set('createName', 'Pengganti Anggota')
        ->set('createNip', '555555555555555555')
        ->set('createEmail', 'pengganti.anggota@example.test')
        ->set('createOpdId', (string) $opd->id)
        ->set('createPosition', 'Staf')
        ->set('createRole', 'Tim Rilis')
        ->set('createReleaseTeamMemberId', (string) $member->id)
        ->call('create')
        ->assertHasNoErrors()
        ->assertSet('passwordGenerated', true);

    $user = User::query()->where('email', 'pengganti.anggota@example.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->hasRole('Tim Rilis'))->toBeTrue()
        ->and($user->releaseTeamMember?->id)->toBe($member->id)
        ->and($member->fresh()->user_id)->toBe($user->id)
        ->and($member->fresh()->name)->toBe('Pengganti Anggota')
        ->and($member->fresh()->role_title)->toBe('Infrastruktur Jaringan')
        ->and(ReleaseTeamMember::count())->toBe($memberCount);
});

test('Super Admin dapat mengubah data akun', function () {
    $admin = accountUiUser('Super Admin');
    $opd = accountUiOpd();
    $target = accountUiUser('Pemohon', [
        'name' => 'Nama Lama',
        'email' => 'lama@example.test',
        'opd_id' => $opd->id,
        'nip' => '444444444444444444',
        'position' => 'Staf',
    ]);

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openEditModal', $target->id)
        ->set('editName', 'Nama Baru')
        ->set('editEmail', 'BARU@EXAMPLE.TEST')
        ->set('editOpdId', (string) $opd->id)
        ->set('editPosition', 'Kepala Seksi')
        ->call('saveEdit')
        ->assertHasNoErrors();

    $target->refresh();

    expect($target->name)->toBe('Nama Baru')
        ->and($target->email)->toBe('baru@example.test')
        ->and($target->position)->toBe('Kepala Seksi');
});

test('ubah role membutuhkan konfirmasi kata sandi pelaksana', function () {
    $admin = accountUiUser('Super Admin');
    $target = accountUiUser('Pemohon');

    $component = Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openRoleModal', $target->id)
        ->set('newRole', 'Change Manager')
        ->call('changeRole')
        ->assertHasErrors(['confirmPassword']);

    expect($target->fresh()->hasRole('Pemohon'))->toBeTrue();

    $component->set('confirmPassword', 'kata-sandi-lama')
        ->call('changeRole')
        ->assertHasNoErrors();

    expect($target->fresh()->hasRole('Change Manager'))->toBeTrue();
});

test('nonaktifkan akun mewajibkan alasan dan konfirmasi kata sandi', function () {
    $admin = accountUiUser('Super Admin');
    $target = accountUiUser('Pemohon', ['is_active' => true]);

    $component = Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openDeactivateModal', $target->id)
        ->call('deactivate')
        ->assertHasErrors(['deactivateReason']);

    $component->set('deactivateReason', 'Melanggar aturan penggunaan')
        ->set('confirmPassword', 'salah')
        ->call('deactivate')
        ->assertHasErrors(['confirmPassword']);

    expect($target->fresh()->is_active)->toBeTrue();

    $component->set('confirmPassword', 'kata-sandi-lama')
        ->call('deactivate')
        ->assertHasNoErrors();

    expect($target->fresh()->is_active)->toBeFalse()
        ->and($target->fresh()->deactivation_reason)->toBe('Melanggar aturan penggunaan');
});

test('hapus akun membutuhkan nama konfirmasi dan kata sandi pelaksana', function () {
    $admin = accountUiUser('Super Admin');
    $target = accountUiUser('Pemohon', [
        'name' => 'Akun Dihapus',
        'email' => 'dihapus@example.test',
    ]);

    DB::table('sessions')->insert([
        'id' => 'sesi-hapus',
        'user_id' => $target->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $component = Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openDeleteModal', $target->id)
        ->set('deleteReason', 'Akun duplikat')
        ->set('deleteConfirmName', 'Nama Salah')
        ->call('delete')
        ->assertHasErrors(['deleteConfirmName']);

    $component->set('deleteConfirmName', 'Akun Dihapus')
        ->set('confirmPassword', 'salah')
        ->call('delete')
        ->assertHasErrors(['confirmPassword']);

    expect($target->fresh())->not->toBeNull();

    $component->set('confirmPassword', 'kata-sandi-lama')
        ->call('delete')
        ->assertHasNoErrors();

    expect(User::withTrashed()->find($target->id)->trashed())->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
});

test('akun terhapus dapat dipulihkan dalam keadaan nonaktif', function () {
    $admin = accountUiUser('Super Admin');
    $target = accountUiUser('Pemohon');
    $target->delete();

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('restore', $target->id)
        ->assertHasNoErrors();

    $restored = User::withTrashed()->findOrFail($target->id);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->is_active)->toBeFalse();
});

test('tautan detail tampil untuk akun aktif dan filter status terhapus menampilkan akun terhapus', function () {
    $admin = accountUiUser('Super Admin');
    $active = accountUiUser('Pemohon', ['name' => 'Akun Aktif Detail']);
    $trashed = accountUiUser('Pemohon', ['name' => 'Akun Terhapus Filter']);
    $trashed->delete();

    $component = Livewire::actingAs($admin)->test(Users::class);

    $component->assertSee(route('super-admin.users.show', $active->id), false)
        ->assertDontSee('Akun Terhapus Filter');

    $component->set('statusFilter', 'deleted')
        ->assertSee('Akun Terhapus Filter');
});
