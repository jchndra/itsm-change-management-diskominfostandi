<?php

use App\Livewire\DashboardBanners\Index;
use App\Models\DashboardBanner;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

it('menolak Pemohon membuka halaman Kelola Banner', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester);

    Livewire::test(Index::class)
        ->assertForbidden();
});

it('membatasi daftar Tim Rilis hanya pada banner miliknya', function () {
    $member = User::factory()->create();
    $member->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $member->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    $otherMember = User::factory()->create();
    $otherMember->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $otherMember->id,
        'team_group' => 'jaringan',
        'is_active' => true,
    ]);

    $service = app(DashboardBannerService::class);

    $service->create($member, [
        'template' => 'standard',
        'title' => 'Banner Milik Saya',
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
    ]);

    $service->create($otherMember, [
        'template' => 'standard',
        'title' => 'Banner Milik Anggota Lain',
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
    ]);

    $this->actingAs($member);

    Livewire::test(Index::class)
        ->assertOk()
        ->assertSee('Banner Milik Saya')
        ->assertDontSee('Banner Milik Anggota Lain');
});

it('memungkinkan Change Manager membuat banner', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->call('createBanner')
        ->assertSet('showForm', true)
        ->set('title', 'Pengumuman Pemeliharaan')
        ->set('description', 'Informasi pemeliharaan layanan.')
        ->set('audiences', ['pemohon', 'change_manager'])
        ->call('saveBanner')
        ->assertHasNoErrors();

    $banner = DashboardBanner::query()
        ->where('title', 'Pengumuman Pemeliharaan')
        ->first();

    expect($banner)->not->toBeNull()
        ->and($banner->owner_user_id)->toBeNull()
        ->and($banner->is_active)->toBeFalse();

    expect($banner->targets()->pluck('audience')->sort()->values()->all())
        ->toBe(['change_manager', 'pemohon']);
});

it('mempertahankan owner dan target banner Tim Rilis saat diedit Change Manager', function () {
    $releaseUser = User::factory()->create();
    $releaseUser->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $releaseUser->id,
        'team_group' => 'jaringan',
        'is_active' => true,
    ]);

    $banner = app(DashboardBannerService::class)->create($releaseUser, [
        'template' => 'standard',
        'title' => 'Banner Jaringan Sebelum Edit',
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
    ]);

    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->call('editBanner', $banner->id)
        ->assertSet('editingBannerId', $banner->id)
        ->set('title', 'Banner Jaringan Setelah Edit')
        ->call('saveBanner')
        ->assertHasNoErrors();

    $banner->refresh();

    expect($banner->title)->toBe('Banner Jaringan Setelah Edit')
        ->and($banner->owner_user_id)->toBe($releaseUser->id)
        ->and($banner->targets()->pluck('audience')->all())
        ->toBe(['jaringan']);
});

it('tetap memuat dashboard Change Manager saat permission banner belum terdaftar', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    Permission::query()
        ->whereIn('name', ['banner.manage-any', 'banner.manage-own'])
        ->delete();

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->actingAs($manager)
        ->get(route('change-manager.dashboard'))
        ->assertOk()
        ->assertDontSee('Kelola Banner');
});
