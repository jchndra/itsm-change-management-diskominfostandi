<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function themeUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

test('halaman Super Admin memuat kelas theme-sky', function () {
    $superAdmin = themeUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.dashboard'))
        ->assertOk()
        ->assertSee('theme-sky', false);
});

test('halaman Pemohon tidak memuat kelas theme-sky', function () {
    $pemohon = themeUser('Pemohon');

    $this->actingAs($pemohon)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertDontSee('theme-sky', false);
});

test('halaman Change Manager tidak memuat kelas theme-sky', function () {
    $manager = themeUser('Change Manager');

    $this->actingAs($manager)
        ->get(route('change-manager.dashboard'))
        ->assertOk()
        ->assertDontSee('theme-sky', false);
});

test('halaman Kelola Pengguna memuat kelas theme-sky', function () {
    $superAdmin = themeUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.users.index'))
        ->assertOk()
        ->assertSee('theme-sky', false);
});

test('halaman Detail Akun memuat kelas theme-sky', function () {
    $superAdmin = themeUser('Super Admin');
    $target = themeUser('Pemohon');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.users.show', $target))
        ->assertOk()
        ->assertSee('theme-sky', false);
});

test('halaman Audit Log memuat kelas theme-sky', function () {
    $superAdmin = themeUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.audit-log.index'))
        ->assertOk()
        ->assertSee('theme-sky', false);
});

test('halaman Tim Rilis tidak memuat kelas theme-sky', function () {
    $member = themeUser('Tim Rilis');

    $this->actingAs($member)
        ->get(route('release-team.dashboard'))
        ->assertOk()
        ->assertDontSee('theme-sky', false);
});
