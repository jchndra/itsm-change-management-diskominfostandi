<?php

use App\Models\DashboardBanner;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\DashboardBannerDisplayService;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function displayBannerData(array $overrides = []): array
{
    return array_merge([
        'template' => 'invitation',
        'label' => 'Informasi',
        'title' => 'Banner Display',
        'description' => 'Informasi untuk pengguna dashboard.',
        'button_text' => 'Lihat Detail',
        'button_action' => 'url',
        'button_url' => 'https://example.com/detail',
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
        'gradient_end_color' => '#9A3412',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
    ], $overrides);
}

function displayCreateAndActivateBanner(User $actor, array $data): DashboardBanner
{
    $service = app(DashboardBannerService::class);
    $banner = $service->create($actor, displayBannerData($data));

    return $service->activate($actor, $banner);
}

test('Pemohon hanya melihat banner aktif sesuai jadwal dan audiensnya', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner sedang tayang',
        'audiences' => ['pemohon'],
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHour(),
    ]);

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner belum mulai',
        'audiences' => ['pemohon'],
        'starts_at' => now()->addHour(),
        'ends_at' => now()->addDays(2),
    ]);

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner sudah berakhir',
        'audiences' => ['pemohon'],
        'starts_at' => now()->subDays(2),
        'ends_at' => now()->subHour(),
    ]);

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner untuk Change Manager',
        'audiences' => ['change_manager'],
    ]);

    $banners = app(DashboardBannerDisplayService::class)->forUser($requester);

    expect($banners->pluck('title')->all())
        ->toBe(['Banner sedang tayang']);
});

test('Change Manager hanya melihat banner untuk audiens Change Manager', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner CM',
        'audiences' => ['change_manager'],
    ]);

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner Pemohon',
        'audiences' => ['pemohon'],
    ]);

    $banners = app(DashboardBannerDisplayService::class)->forUser($manager);

    expect($banners->pluck('title')->all())->toBe(['Banner CM']);
});

test('Tim Rilis melihat banner grup dengan banner Change Manager lebih dahulu', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $releaseUser = User::factory()->create();
    $releaseUser->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $releaseUser->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner Change Manager',
        'audiences' => ['aplikasi'],
        'position' => 10,
    ]);

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner grup jaringan',
        'audiences' => ['jaringan'],
    ]);

    $service = app(DashboardBannerService::class);

    foreach ([['Banner personal pertama', 0], ['Banner personal kedua', 1]] as [$title, $position]) {
        $personalBanner = $service->create($manager, displayBannerData([
            'title' => $title,
            'position' => $position,
            'audiences' => ['aplikasi'],
        ]));
        $personalBanner->forceFill(['owner_user_id' => $releaseUser->id])->save();
        $service->activate($manager, $personalBanner);
    }

    $banners = app(DashboardBannerDisplayService::class)->forUser($releaseUser);

    expect($banners->pluck('title')->all())->toBe([
        'Banner Change Manager',
        'Banner personal pertama',
        'Banner personal kedua',
    ]);
});

test('Penayangan dibatasi maksimal lima banner', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $ids = [];

    for ($i = 1; $i <= 6; $i++) {
        $banner = app(DashboardBannerService::class)->create(
            $manager,
            displayBannerData([
                'title' => "Banner {$i}",
                'position' => $i,
            ])
        );

        $ids[] = $banner->id;
    }

    DB::table('dashboard_banners')
        ->whereIn('id', $ids)
        ->update(['is_active' => true]);

    $banners = app(DashboardBannerDisplayService::class)->forUser($requester);

    expect($banners)->toHaveCount(5)
        ->and($banners->pluck('title')->all())->toBe([
            'Banner 1',
            'Banner 2',
            'Banner 3',
            'Banner 4',
            'Banner 5',
        ]);
});

test('Akun nonaktif dan Tim Rilis tanpa anggota aktif tidak mendapat banner', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    displayCreateAndActivateBanner($manager, [
        'title' => 'Banner aplikasi',
        'audiences' => ['aplikasi'],
    ]);

    $inactiveUser = User::factory()->create([
        'is_active' => false,
    ]);
    $inactiveUser->assignRole('Tim Rilis');

    $unlinkedUser = User::factory()->create();
    $unlinkedUser->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $unlinkedUser->id,
        'team_group' => 'aplikasi',
        'is_active' => false,
    ]);

    $service = app(DashboardBannerDisplayService::class);

    expect($service->forUser($inactiveUser))->toBeEmpty()
        ->and($service->forUser($unlinkedUser))->toBeEmpty();
});

test('Banner template lama yang tersisa di database tidak ditampilkan', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    foreach (['standard', 'highlight', 'quote'] as $template) {
        $banner = DashboardBanner::create([
            'template' => $template,
            'label' => 'Informasi',
            'title' => "Banner {$template} Tersisa",
            'description' => 'Banner lama yang harus disembunyikan sambil menunggu purge.',
            'background_color' => '#1D4ED8',
            'text_color' => '#FFFFFF',
            'is_active' => true,
        ]);

        $banner->targets()->create(['audience' => 'pemohon']);
    }

    $banners = app(DashboardBannerDisplayService::class)->forUser($requester);

    expect($banners)->toBeEmpty();
});
