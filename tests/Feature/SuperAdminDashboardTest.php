<?php

use App\Models\User;
use App\Services\SuperAdminMetricsService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function sdUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['is_active' => true], $attributes));
    $user->assignRole($role);

    return $user;
}

test('halaman hanya terbuka untuk Super Admin', function () {
    foreach (['Pemohon', 'Change Manager', 'Tim Rilis'] as $role) {
        $user = sdUser($role);

        $this->actingAs($user)
            ->get(route('super-admin.dashboard'))
            ->assertForbidden();
    }

    $superAdmin = sdUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.dashboard'))
        ->assertOk();
});

test('kartu daftar menaut ke halaman pengguna dengan filter yang sesuai', function () {
    $superAdmin = sdUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.dashboard'))
        ->assertSee(route('super-admin.users.index', ['status' => 'must_change']), false)
        ->assertSee(route('super-admin.users.index', ['status' => 'never_login']), false)
        ->assertSee(route('super-admin.users.index', ['status' => 'dormant']), false);
});

test('angka metrik benar pada data uji', function () {
    // active user with login
    $u1 = sdUser('Pemohon', ['last_login_at' => now()]);
    // active user never logged in
    $u2 = sdUser('Pemohon');
    // inactive
    $u3 = sdUser('Pemohon', ['is_active' => false]);
    // must change password
    $u4 = sdUser('Pemohon', ['must_change_password' => true]);
    // dormant: active, last login 90 days ago
    $u5 = sdUser('Pemohon', ['last_login_at' => now()->subDays(90)]);
    // soft-deleted
    $u6 = sdUser('Pemohon');
    $u6->delete();

    // login failed activity
    activity('auth')->withProperties(['event' => 'login_failed'])->log('Login gagal');

    $overview = app(SuperAdminMetricsService::class)->overview();

    expect($overview['total_users'])->toBe(User::query()->count())
        ->and($overview['active_users'])->toBe(User::query()->where('is_active', true)->count())
        ->and($overview['inactive_users'])->toBe(User::query()->where('is_active', false)->count())
        ->and($overview['deleted_users'])->toBe(User::onlyTrashed()->count())
        ->and($overview['never_logged_in'])->toBe(User::query()->where('is_active', true)->whereNull('last_login_at')->count())
        ->and($overview['dormant_users'])->toBe(User::query()->where('is_active', true)->whereRaw('COALESCE(last_login_at, created_at) < ?', [now()->subDays(60)])->count())
        ->and($overview['login_failed_24h'])->toBeGreaterThanOrEqual(1)
        ->and($overview['must_change_password'])->toBeGreaterThanOrEqual(1);
});

test('jumlah query tidak bertambah seiring jumlah akun', function () {
    for ($i = 0; $i < 5; $i++) {
        sdUser('Pemohon');
    }

    $superAdmin = sdUser('Super Admin');

    DB::enableQueryLog();
    $this->actingAs($superAdmin)->get(route('super-admin.dashboard'))->assertOk();
    $count5 = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Second request without adding users (same data) to establish baseline variance
    DB::enableQueryLog();
    $this->actingAs($superAdmin)->get(route('super-admin.dashboard'))->assertOk();
    $count5b = count(DB::getQueryLog());
    DB::disableQueryLog();

    for ($i = 0; $i < 45; $i++) {
        sdUser('Pemohon');
    }

    DB::enableQueryLog();
    $this->actingAs($superAdmin)->get(route('super-admin.dashboard'))->assertOk();
    $count50 = count(DB::getQueryLog());
    DB::disableQueryLog();

    // No linear growth: count at 50 users should not exceed count at 5 users by more than a small constant
    expect($count50)->toBeLessThanOrEqual(max($count5, $count5b) + 20);
});
