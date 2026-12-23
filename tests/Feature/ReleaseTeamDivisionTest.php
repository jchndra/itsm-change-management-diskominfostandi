<?php

use App\Enums\ReleaseTeamDivision;
use App\Exceptions\ReleaseTeamAccountException;
use App\Exceptions\UserAccountException;
use App\Livewire\SuperAdmin\Users;
use App\Models\Opd;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\ReleaseTeamMemberService;
use App\Services\UserAccountService;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function releaseTeamDivisionUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge([
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ], $attributes));

    $user->assignRole($role);

    return $user;
}

test('bagian Tim Rilis hanya terdiri dari tiga pilihan resmi', function () {
    expect(ReleaseTeamDivision::values())->toBe([
        'Aplikasi',
        'Infrastruktur Jaringan',
        'Pusat Data',
    ]);
});

test('migrasi menormalkan bagian Tim Rilis lama', function () {
    $member = ReleaseTeamMember::factory()->create(['role_title' => 'Aplikasi']);

    DB::table('release_team_members')
        ->where('id', $member->id)
        ->update(['role_title' => 'DevOps Engineer']);

    $migration = require database_path('migrations/2026_12_02_085945_normalize_release_team_divisions.php');

    $migration->up();

    expect($member->fresh()->role_title)->toBe('Aplikasi');
});

test('migrasi gagal jika ada bagian Tim Rilis yang tidak dikenal', function () {
    $member = ReleaseTeamMember::factory()->create(['role_title' => 'Aplikasi']);

    DB::table('release_team_members')
        ->where('id', $member->id)
        ->update(['role_title' => 'Bagian Tidak Dikenal']);

    $migration = require database_path('migrations/2026_12_02_085945_normalize_release_team_divisions.php');

    expect(fn () => $migration->up())->toThrow(RuntimeException::class);
});

test('model menolak bagian Tim Rilis di luar tiga bagian resmi', function () {
    expect(fn () => ReleaseTeamMember::factory()->create(['role_title' => 'DevOps Engineer']))
        ->toThrow(DomainException::class, 'Bagian Tim Rilis tidak valid.');
});

test('model mengisi team_group saat dibuat dan menyinkronkannya saat role_title diubah langsung', function () {
    $member = ReleaseTeamMember::factory()->create([
        'role_title' => 'Aplikasi',
        'team_group' => null,
    ]);

    expect($member->fresh()->team_group)->toBe('aplikasi');

    $member->update(['role_title' => 'Pusat Data']);

    expect($member->fresh()->role_title)->toBe('Pusat Data')
        ->and($member->fresh()->team_group)->toBe('database');
});

test('service akun menolak bagian Tim Rilis yang tidak valid', function () {
    $admin = releaseTeamDivisionUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);

    expect(fn () => app(UserAccountService::class)->createAccount($admin, [
        'name' => 'Anggota Rilis Tidak Valid',
        'nip' => '777777777777777777',
        'email' => 'bagian.invalid@example.test',
        'opd_id' => $opd->id,
        'position' => 'Staf',
        'role' => 'Tim Rilis',
        'role_title' => 'DevOps Engineer',
    ]))->toThrow(UserAccountException::class, 'Bagian Tim Rilis tidak valid.');

    expect(User::query()->where('email', 'bagian.invalid@example.test')->exists())->toBeFalse();
});

test('membuat anggota Tim Rilis baru mengisi grup banner sesuai bagian', function () {
    $admin = releaseTeamDivisionUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);

    app(UserAccountService::class)->createAccount($admin, [
        'name' => 'Anggota Rilis Pusat Data',
        'nip' => '666666666666666666',
        'email' => 'anggota.pusatdata@example.test',
        'opd_id' => $opd->id,
        'position' => 'Staf',
        'role' => 'Tim Rilis',
        'role_title' => 'Pusat Data',
    ]);

    $member = ReleaseTeamMember::query()
        ->where('name', 'Anggota Rilis Pusat Data')
        ->first();

    expect($member)->not->toBeNull()
        ->and($member->role_title)->toBe('Pusat Data')
        ->and($member->team_group)->toBe('database');
});

test('form buat akun Tim Rilis menolak bagian di luar tiga bagian resmi', function () {
    $admin = releaseTeamDivisionUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openCreateModal')
        ->set('createName', 'Anggota Rilis Tidak Valid')
        ->set('createNip', '888888888888888888')
        ->set('createEmail', 'bagian.invalid.ui@example.test')
        ->set('createOpdId', (string) $opd->id)
        ->set('createPosition', 'Staf')
        ->set('createRole', 'Tim Rilis')
        ->set('createRoleTitle', 'DevOps Engineer')
        ->call('create')
        ->assertHasErrors(['createRoleTitle' => 'in']);

    expect(User::query()->where('email', 'bagian.invalid.ui@example.test')->exists())->toBeFalse();
});

test('migrasi backfill mengisi team_group anggota Tim Rilis yang kosong', function () {
    $member = ReleaseTeamMember::factory()->create(['role_title' => 'Pusat Data']);

    DB::table('release_team_members')
        ->where('id', $member->id)
        ->update(['team_group' => null]);

    $migration = require database_path('migrations/2026_12_21_093449_backfill_team_group_on_release_team_members_table.php');

    $migration->up();

    expect($member->fresh()->team_group)->toBe('database');
});

test('service menyinkronkan team_group saat bagian yang sama disimpan ulang', function () {
    $admin = releaseTeamDivisionUser('Super Admin');
    $member = ReleaseTeamMember::factory()->create(['role_title' => 'Aplikasi']);

    DB::table('release_team_members')
        ->where('id', $member->id)
        ->update(['team_group' => null]);

    $updated = app(ReleaseTeamMemberService::class)->updateDivision($member, 'Aplikasi', $admin);

    expect($updated->team_group)->toBe('aplikasi');
});

test('Super Admin dapat mengubah bagian Tim Rilis lewat Kelola Pengguna dan mencatat activity log', function () {
    $admin = releaseTeamDivisionUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);
    $target = releaseTeamDivisionUser('Tim Rilis', [
        'opd_id' => $opd->id,
        'position' => 'Staf',
    ]);
    $member = ReleaseTeamMember::factory()->linkedTo($target)->create([
        'name' => $target->name,
        'role_title' => 'Aplikasi',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openEditModal', $target->id)
        ->assertSet('showEditModal', true)
        ->assertSet('editRoleTitle', 'Aplikasi')
        ->set('editRoleTitle', 'Pusat Data')
        ->call('saveEdit')
        ->assertHasNoErrors()
        ->assertSet('showEditModal', false)
        ->assertSee('berhasil diperbarui');

    $activity = Activity::query()
        ->where('subject_type', ReleaseTeamMember::class)
        ->where('subject_id', $member->id)
        ->latest('id')
        ->first();

    expect($member->fresh()->role_title)->toBe('Pusat Data')
        ->and($member->fresh()->team_group)->toBe('database')
        ->and($activity)->not->toBeNull()
        ->and(data_get($activity->properties, 'event'))->toBe('release_team_division_updated')
        ->and(data_get($activity->properties, 'old_division'))->toBe('Aplikasi')
        ->and(data_get($activity->properties, 'new_division'))->toBe('Pusat Data')
        ->and($activity->causer_id)->toBe($admin->id);
});

test('edit bagian Tim Rilis lewat Kelola Pengguna menolak nilai di luar tiga bagian resmi', function () {
    $admin = releaseTeamDivisionUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);
    $target = releaseTeamDivisionUser('Tim Rilis', [
        'opd_id' => $opd->id,
        'position' => 'Staf',
    ]);
    $member = ReleaseTeamMember::factory()->linkedTo($target)->create([
        'name' => $target->name,
        'role_title' => 'Aplikasi',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openEditModal', $target->id)
        ->set('editRoleTitle', 'DevOps Engineer')
        ->call('saveEdit')
        ->assertHasErrors(['editRoleTitle' => 'in']);

    expect($member->fresh()->role_title)->toBe('Aplikasi');
});

test('edit bagian Tim Rilis lewat Kelola Pengguna wajib memilih bagian', function () {
    $admin = releaseTeamDivisionUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);
    $target = releaseTeamDivisionUser('Tim Rilis', [
        'opd_id' => $opd->id,
        'position' => 'Staf',
    ]);
    $member = ReleaseTeamMember::factory()->linkedTo($target)->create([
        'name' => $target->name,
        'role_title' => 'Aplikasi',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openEditModal', $target->id)
        ->set('editRoleTitle', '')
        ->call('saveEdit')
        ->assertHasErrors(['editRoleTitle' => 'required']);

    expect($member->fresh()->role_title)->toBe('Aplikasi');
});

test('edit akun Tim Rilis lewat Kelola Pengguna menyinkronkan identitas ke anggota', function () {
    $admin = releaseTeamDivisionUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);
    $target = releaseTeamDivisionUser('Tim Rilis', [
        'opd_id' => $opd->id,
        'position' => 'Staf',
        'name' => 'Nama Lama',
        'nip' => '111111111111111111',
        'phone_number' => '081100000000',
    ]);
    $member = ReleaseTeamMember::factory()->linkedTo($target)->create([
        'name' => 'Nama Lama',
        'nip_or_nik' => '111111111111111111',
        'phone_number' => '081100000000',
        'role_title' => 'Aplikasi',
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openEditModal', $target->id)
        ->set('editName', 'Nama Baru')
        ->set('editNip', '222222222222222222')
        ->set('editPhoneNumber', '082200000000')
        ->call('saveEdit')
        ->assertHasNoErrors();

    expect($member->fresh()->name)->toBe('Nama Baru')
        ->and($member->fresh()->nip_or_nik)->toBe('222222222222222222')
        ->and($member->fresh()->phone_number)->toBe('082200000000');
});

test('service menolak pengguna tanpa permission mengubah bagian', function () {
    $requester = releaseTeamDivisionUser('Pemohon');
    $member = ReleaseTeamMember::factory()->create(['role_title' => 'Aplikasi']);

    expect(fn () => app(ReleaseTeamMemberService::class)->updateDivision($member, 'Pusat Data', $requester))
        ->toThrow(ReleaseTeamAccountException::class, 'Anda tidak berwenang mengubah bagian anggota Tim Rilis.');

    expect($member->fresh()->role_title)->toBe('Aplikasi');
});
