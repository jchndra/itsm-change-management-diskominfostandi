<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

const CREATE_SUPER_ADMIN_PASSWORD_QUESTION = 'Kata sandi Super Admin (minimal 12 karakter)';
const CREATE_SUPER_ADMIN_CONFIRM_QUESTION = 'Ulangi kata sandi Super Admin';

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

it('membuat akun Super Admin lewat perintah artisan', function () {
    $password = 'kata-sandi-super-aman';

    $this->artisan('paraf:create-superadmin', [
        '--name' => 'Siti Super Admin',
        '--email' => 'SITI@Example.Test',
    ])
        ->expectsQuestion(CREATE_SUPER_ADMIN_PASSWORD_QUESTION, $password)
        ->expectsQuestion(CREATE_SUPER_ADMIN_CONFIRM_QUESTION, $password)
        ->assertSuccessful();

    $user = User::query()->where('email', 'siti@example.test')->firstOrFail();

    expect($user->name)->toBe('Siti Super Admin')
        ->and($user->is_active)->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->hasRole('Super Admin'))->toBeTrue()
        ->and($user->password)->not->toBe($password)
        ->and(Hash::check($password, $user->password))->toBeTrue();

    $activity = Activity::query()
        ->where('log_name', 'account')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and(data_get($activity->properties, 'event'))->toBe('superadmin_created_via_cli')
        ->and($activity->subject_id)->toBe($user->id)
        ->and(json_encode($activity->properties))->not->toContain($password)
        ->and($activity->description)->not->toContain($password);
});

it('menolak email yang sudah dipakai akun lain', function () {
    User::factory()->create(['email' => 'dipakai@example.test']);

    $this->artisan('paraf:create-superadmin', [
        '--name' => 'Akun Duplikat',
        '--email' => 'dipakai@example.test',
    ])
        ->expectsOutputToContain('sudah dipakai akun lain')
        ->assertFailed();

    expect(User::query()->where('email', 'dipakai@example.test')->count())->toBe(1)
        ->and(User::query()->where('name', 'Akun Duplikat')->exists())->toBeFalse();
});

it('menolak bila batas jumlah Super Admin sudah tercapai', function () {
    config(['account.max_super_admins' => 2]);

    foreach ([1, 2] as $index) {
        $existing = User::factory()->create(['email' => "superadmin{$index}@example.test"]);
        $existing->assignRole('Super Admin');
    }

    $this->artisan('paraf:create-superadmin', [
        '--name' => 'Super Admin Baru',
        '--email' => 'superadmin.baru@example.test',
    ])
        ->expectsOutputToContain('batas maksimal')
        ->assertFailed();

    expect(User::query()->role('Super Admin')->count())->toBe(2)
        ->and(User::query()->where('email', 'superadmin.baru@example.test')->exists())->toBeFalse();
});

it('menghitung akun Super Admin nonaktif terhadap batas maksimal', function () {
    config(['account.max_super_admins' => 2]);

    $inactiveSuperAdmin = User::factory()->create([
        'email' => 'superadmin.inactive@example.test',
        'is_active' => false,
    ]);
    $inactiveSuperAdmin->assignRole('Super Admin');
    $existingSuperAdmin = User::factory()->create(['email' => 'superadmin.active@example.test']);
    $existingSuperAdmin->assignRole('Super Admin');

    $this->artisan('paraf:create-superadmin', [
        '--name' => 'Super Admin Baru',
        '--email' => 'superadmin.baru@example.test',
    ])
        ->expectsOutputToContain('batas maksimal')
        ->assertFailed();

    expect(User::query()->role('Super Admin')->count())->toBe(2)
        ->and(User::query()->where('email', 'superadmin.baru@example.test')->exists())->toBeFalse();
});

it('menolak pembuatan akun bila role Super Admin belum ada', function () {
    Role::query()->where('name', 'Super Admin')->delete();

    $this->artisan('paraf:create-superadmin', [
        '--name' => 'Tanpa Role',
        '--email' => 'tanpa.role@example.test',
    ])
        ->expectsOutputToContain('PermissionSeeder')
        ->assertFailed();

    expect(User::query()->where('email', 'tanpa.role@example.test')->exists())->toBeFalse();
});

it('menolak kata sandi yang kurang dari dua belas karakter', function () {
    $this->artisan('paraf:create-superadmin', [
        '--name' => 'Kata Sandi Pendek',
        '--email' => 'sandi.pendek@example.test',
    ])
        ->expectsQuestion(CREATE_SUPER_ADMIN_PASSWORD_QUESTION, 'pendek')
        ->expectsOutputToContain('minimal 12 karakter')
        ->assertFailed();

    expect(User::query()->where('email', 'sandi.pendek@example.test')->exists())->toBeFalse();
});

it('menolak konfirmasi kata sandi yang tidak cocok', function () {
    $this->artisan('paraf:create-superadmin', [
        '--name' => 'Konfirmasi Salah',
        '--email' => 'konfirmasi.salah@example.test',
    ])
        ->expectsQuestion(CREATE_SUPER_ADMIN_PASSWORD_QUESTION, 'kata-sandi-super-aman')
        ->expectsQuestion(CREATE_SUPER_ADMIN_CONFIRM_QUESTION, 'kata-sandi-super-beda')
        ->expectsOutputToContain('Konfirmasi kata sandi tidak cocok')
        ->assertFailed();

    expect(User::query()->where('email', 'konfirmasi.salah@example.test')->exists())->toBeFalse();
});
