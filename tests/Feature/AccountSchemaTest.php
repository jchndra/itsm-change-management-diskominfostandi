<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\SuperAdmin\Users;
use App\Models\Opd;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

test('migrasi menambahkan kolom pelacakan akun pada tabel users', function () {
    foreach (['last_login_at', 'last_login_ip', 'created_by_id', 'deleted_at'] as $column) {
        expect(Schema::hasColumn('users', $column))->toBeTrue();
    }
});

test('migrasi akun dapat di-rollback lalu dijalankan ulang', function () {
    $deactivation = require database_path('migrations/2026_12_01_115001_add_deactivation_fields_to_users_table.php');
    $tracking = require database_path('migrations/2026_12_01_112657_add_account_tracking_columns_to_users_table.php');

    $deactivation->down();
    $tracking->down();

    expect(Schema::hasColumn('users', 'deleted_at'))->toBeFalse()
        ->and(Schema::hasColumn('users', 'deactivated_at'))->toBeFalse();

    $tracking->up();
    $deactivation->up();

    expect(Schema::hasColumn('users', 'deleted_at'))->toBeTrue()
        ->and(Schema::hasColumn('users', 'deactivated_at'))->toBeTrue();
});

test('login berhasil mengisi last_login_at dan last_login_ip', function () {
    $user = User::factory()->create([
        'email' => 'pengguna.login@example.test',
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ]);
    $user->assignRole('Pemohon');

    Livewire::test(Login::class)
        ->set('email', 'pengguna.login@example.test')
        ->set('password', 'kata-sandi-lama')
        ->call('login')
        ->assertHasNoErrors();

    $fresh = $user->fresh();

    expect($fresh->last_login_at)->not->toBeNull()
        ->and($fresh->last_login_ip)->not->toBeNull();
});

test('akun terhapus tidak bisa login', function () {
    $user = User::factory()->create([
        'email' => 'pengguna.hapus@example.test',
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ]);
    $user->assignRole('Pemohon');

    $user->delete();

    Livewire::test(Login::class)
        ->set('email', 'pengguna.hapus@example.test')
        ->set('password', 'kata-sandi-lama')
        ->call('login')
        ->assertHasErrors('email');
});

test('pilihan anggota Tim Rilis lama hanya menampilkan anggota aktif yang belum tertaut ke akun aktif', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('Super Admin');

    $eligible = ReleaseTeamMember::factory()->create([
        'user_id' => null,
        'is_active' => true,
        'name' => 'Anggota Tersedia',
    ]);

    $linkedUser = User::factory()->create(['is_active' => true]);
    $linkedUser->assignRole('Tim Rilis');
    $linked = ReleaseTeamMember::factory()->create([
        'user_id' => $linkedUser->id,
        'is_active' => true,
        'name' => 'Anggota Tertaut',
    ]);

    $inactive = ReleaseTeamMember::factory()->create([
        'user_id' => null,
        'is_active' => false,
        'name' => 'Anggota Nonaktif',
    ]);

    $previousUser = User::factory()->create(['is_active' => true]);
    $previousUser->assignRole('Tim Rilis');
    $previousUser->delete();

    $orphaned = ReleaseTeamMember::factory()->create([
        'user_id' => $previousUser->id,
        'is_active' => true,
        'name' => 'Anggota Akun Terhapus',
    ]);

    $inactiveLinkedUser = User::factory()->create(['is_active' => false]);
    $inactiveLinkedUser->assignRole('Tim Rilis');
    $inactiveLinked = ReleaseTeamMember::factory()->create([
        'user_id' => $inactiveLinkedUser->id,
        'is_active' => true,
        'name' => 'Anggota Akun Nonaktif',
    ]);

    $component = Livewire::actingAs($admin)
        ->test(Users::class)
        ->call('openCreateModal');

    $availableIds = $component->viewData('availableReleaseTeamMembers')->pluck('id')->all();

    expect($availableIds)->toContain($eligible->id)
        ->and($availableIds)->toContain($orphaned->id)
        ->and($availableIds)->toContain($inactiveLinked->id)
        ->and($availableIds)->not->toContain($linked->id)
        ->and($availableIds)->not->toContain($inactive->id);
});

test('Register tetap memblokir email dan NIP milik akun terhapus', function () {
    $deleted = User::factory()->create([
        'name' => 'Pengguna Lama',
        'nip' => '123456789012345678',
        'email' => 'lama@example.test',
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ]);
    $deleted->assignRole('Pemohon');
    $deleted->delete();

    $opd = Opd::factory()->create(['is_active' => true]);

    Livewire::test(Register::class)
        ->set('name', 'Pengguna Baru')
        ->set('nip', '123456789012345678')
        ->set('opd_id', (string) $opd->id)
        ->set('position', 'Staf')
        ->set('email', 'lama@example.test')
        ->set('password', 'kata-sandi-baru')
        ->set('password_confirmation', 'kata-sandi-baru')
        ->call('register')
        ->assertHasErrors(['nip', 'email']);
});
