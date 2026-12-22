<?php

use App\Livewire\DashboardBanners\Index;
use App\Models\DashboardBanner;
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

it('menolak Tim Rilis membuka halaman Kelola Banner', function () {
    $member = User::factory()->create();
    $member->assignRole('Tim Rilis');

    $this->actingAs($member)
        ->get(route('dashboard-banners.index'))
        ->assertForbidden();

    Livewire::test(Index::class)
        ->assertForbidden();
});
it('memungkinkan Change Manager membuat banner', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->call('createBanner')
        ->assertSet('showForm', true)
        ->set('template', 'system_update')
        ->set('title', 'Pengumuman Pemeliharaan')
        ->set('description', 'Informasi pemeliharaan layanan.')
        ->set('audiences', ['pemohon', 'change_manager'])
        ->call('saveBanner')
        ->assertHasNoErrors();

    $banner = DashboardBanner::query()
        ->where('title', 'Pengumuman Pemeliharaan')
        ->first();

    expect($banner)->not->toBeNull()
        ->and($banner->template)->toBe('system_update')
        ->and($banner->owner_user_id)->toBeNull()
        ->and($banner->is_active)->toBeTrue();

    expect($banner->targets()->pluck('audience')->sort()->values()->all())
        ->toBe(['change_manager', 'pemohon']);
});

it('memungkinkan Change Manager mengedit banner tanpa mengubah target audiens', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $banner = app(DashboardBannerService::class)->create($manager, [
        'template' => 'system_update',
        'title' => 'Banner Sebelum Edit CM',
        'description' => 'Banner untuk pengujian edit Change Manager.',
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
        'audiences' => ['jaringan'],
    ]);

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->call('editBanner', $banner->id)
        ->assertSet('editingBannerId', $banner->id)
        ->set('title', 'Banner Setelah Edit CM')
        ->call('saveBanner')
        ->assertHasNoErrors();

    $banner->refresh();

    expect($banner->title)->toBe('Banner Setelah Edit CM')
        ->and($banner->owner_user_id)->toBeNull()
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

it('menampilkan status banner berdasarkan aktivasi dan jadwal', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);

    $createBanner = function (string $title, array $schedule, bool $active) use ($manager, $service) {
        $banner = $service->create($manager, array_merge([
            'template' => 'system_update',
            'title' => $title,
            'description' => 'Pengujian status banner.',
            'audiences' => ['pemohon'],
        ], $schedule));

        if ($active) {
            $banner->forceFill(['is_active' => true])->save();
        }

        return $banner;
    };

    $createBanner('Banner Selesai', [
        'starts_at' => now()->subDays(2),
        'ends_at' => now()->subHour(),
    ], true);

    $createBanner('Banner Terjadwal', [
        'starts_at' => now()->addHour(),
        'ends_at' => now()->addDays(2),
    ], true);

    $createBanner('Banner Aktif', [
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
    ], true);

    $createBanner('Banner Nonaktif', [
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
    ], false);

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->assertOk()
        ->assertSee('Banner Selesai')
        ->assertSee('Banner Terjadwal')
        ->assertSee('Banner Aktif')
        ->assertSee('Banner Nonaktif')
        ->assertSee('Selesai')
        ->assertSee('Terjadwal')
        ->assertSee('Aktif')
        ->assertSee('Nonaktif');
});
