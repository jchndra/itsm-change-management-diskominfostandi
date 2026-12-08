<?php

use App\Models\DashboardBanner;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function mediaTestCreateBanner(array $overrides = []): DashboardBanner
{
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $data = array_merge([
        'template' => 'standard',
        'label' => 'Informasi',
        'title' => 'Banner Media Test',
        'description' => 'Pengujian akses media banner.',
        'button_text' => null,
        'button_url' => null,
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
    ], $overrides);

    $banner = app(DashboardBannerService::class)->create($manager, $data);

    Storage::disk('local')->put(
        'dashboard-banners/media-test.png',
        base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=',
            true
        )
    );

    $banner->forceFill([
        'image_path' => 'dashboard-banners/media-test.png',
        'is_active' => true,
    ])->save();

    return $banner;
}

test('Pemohon dapat mengakses gambar banner yang ditujukan kepadanya', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $banner = mediaTestCreateBanner();

    $response = $this->actingAs($requester)->get(
        route('dashboard-banners.media', [
            'banner' => $banner->id,
            'type' => 'image',
        ])
    );

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $cacheControl = $response->headers->get('Cache-Control');

    expect($cacheControl)
        ->toContain('private')
        ->toContain('no-store')
        ->not->toContain('public');
});

test('Pengguna dari audiens lain tidak dapat mengakses media banner', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $banner = mediaTestCreateBanner([
        'audiences' => ['aplikasi'],
    ]);

    $this->actingAs($requester)
        ->get(route('dashboard-banners.media', [
            'banner' => $banner->id,
            'type' => 'image',
        ]))
        ->assertNotFound();
});

test('Pengunjung tanpa autentikasi tidak dapat mengakses media banner', function () {
    $banner = mediaTestCreateBanner();

    $this->get(route('dashboard-banners.media', [
        'banner' => $banner->id,
        'type' => 'image',
    ]))->assertRedirect(route('login'));
});

test('Media banner yang tidak aktif tidak dapat diakses', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $banner = mediaTestCreateBanner();
    $banner->forceFill(['is_active' => false])->save();

    $this->actingAs($requester)
        ->get(route('dashboard-banners.media', [
            'banner' => $banner->id,
            'type' => 'image',
        ]))
        ->assertNotFound();
});

test('Change Manager dapat melihat preview gambar banner miliknya meskipun belum aktif', function () {
    $banner = mediaTestCreateBanner();

    $manager = User::query()->findOrFail($banner->created_by);

    $banner->forceFill(['is_active' => false])->save();

    $this->actingAs($manager)
        ->get(route('dashboard-banners.media', [
            'banner' => $banner->id,
            'type' => 'image',
        ]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

test('Media banner yang sudah kedaluwarsa tidak dapat diakses', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $banner = mediaTestCreateBanner([
        'ends_at' => now()->subMinute(),
    ]);

    $this->actingAs($requester)
        ->get(route('dashboard-banners.media', [
            'banner' => $banner->id,
            'type' => 'image',
        ]))
        ->assertNotFound();
});
