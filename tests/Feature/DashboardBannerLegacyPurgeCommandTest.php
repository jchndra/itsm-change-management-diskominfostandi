<?php

use App\Livewire\DashboardBanners\Index;
use App\Models\DashboardBanner;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

/**
 * Banner lama dibuat langsung melalui model karena DashboardBannerService
 * sudah tidak lagi menerima template standard/highlight/quote.
 */
function legacyPurgeBanner(array $overrides = []): DashboardBanner
{
    $banner = DashboardBanner::create(array_merge([
        'template' => 'standard',
        'label' => 'Informasi',
        'title' => 'Banner Lama',
        'description' => 'Banner template lama hasil data historis.',
        'button_text' => null,
        'button_url' => null,
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
        'image_path' => null,
        'audio_path' => null,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'is_active' => false,
    ], $overrides));

    $banner->targets()->create(['audience' => 'pemohon']);

    return $banner;
}

function legacyPurgePutFile(string $path): string
{
    Storage::disk('local')->put($path, 'isi file '.$path);

    return $path;
}

function legacyPurgeAttachment(DashboardBanner $banner, string $path): void
{
    $banner->attachments()->create([
        'original_name' => basename($path),
        'file_path' => $path,
        'mime_type' => 'application/pdf',
        'file_size' => 128,
        'position' => 1,
    ]);
}

test('dry-run secara default hanya menampilkan banner lama tanpa menghapus data dan file', function () {
    $imagePath = legacyPurgePutFile('dashboard-banners/legacy-highlight.jpg');
    $audioPath = legacyPurgePutFile('dashboard-banners/legacy-highlight.mp3');
    $attachmentPath = legacyPurgePutFile('dashboard-banners/attachments/legacy-highlight.pdf');

    $banner = legacyPurgeBanner([
        'template' => 'highlight',
        'title' => 'Banner Highlight Lama',
        'image_path' => $imagePath,
        'audio_path' => $audioPath,
    ]);

    legacyPurgeAttachment($banner, $attachmentPath);

    $banner->detail()->create([
        'content' => ['catatan' => 'detail lama'],
        'design_settings' => null,
    ]);

    $exitCode = Artisan::call('dashboard-banners:purge-legacy-templates');
    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->toContain('highlight')
        ->and($output)->toContain('Banner Highlight Lama')
        ->and($output)->toContain($imagePath)
        ->and($output)->toContain($audioPath)
        ->and($output)->toContain($attachmentPath)
        ->and($output)->toContain('Dry run');

    $this->assertDatabaseHas('dashboard_banners', ['id' => $banner->id]);
    $this->assertDatabaseHas('dashboard_banner_targets', ['dashboard_banner_id' => $banner->id]);
    $this->assertDatabaseHas('dashboard_banner_details', ['dashboard_banner_id' => $banner->id]);
    $this->assertDatabaseHas('dashboard_banner_attachments', ['dashboard_banner_id' => $banner->id]);

    Storage::disk('local')->assertExists($imagePath);
    Storage::disk('local')->assertExists($audioPath);
    Storage::disk('local')->assertExists($attachmentPath);
});

test('opsi --force menghapus banner lama beserta relasi dan file fisiknya', function () {
    $legacyBanners = [];

    foreach (['standard', 'highlight', 'quote'] as $template) {
        $imagePath = legacyPurgePutFile("dashboard-banners/legacy-{$template}.jpg");
        $audioPath = legacyPurgePutFile("dashboard-banners/legacy-{$template}.mp3");
        $attachmentPath = legacyPurgePutFile("dashboard-banners/attachments/legacy-{$template}.pdf");

        $banner = legacyPurgeBanner([
            'template' => $template,
            'title' => "Banner {$template} Lama",
            'image_path' => $imagePath,
            'audio_path' => $audioPath,
        ]);

        legacyPurgeAttachment($banner, $attachmentPath);

        $banner->detail()->create([
            'content' => ['catatan' => 'detail lama'],
            'design_settings' => null,
        ]);

        $legacyBanners[] = [$banner, $imagePath, $audioPath, $attachmentPath];
    }

    $exitCode = Artisan::call('dashboard-banners:purge-legacy-templates', ['--force' => true]);

    expect($exitCode)->toBe(0)
        ->and(Artisan::output())->toContain('Selesai');

    foreach ($legacyBanners as [$banner, $imagePath, $audioPath, $attachmentPath]) {
        $this->assertDatabaseMissing('dashboard_banners', ['id' => $banner->id]);
        $this->assertDatabaseMissing('dashboard_banner_targets', ['dashboard_banner_id' => $banner->id]);
        $this->assertDatabaseMissing('dashboard_banner_details', ['dashboard_banner_id' => $banner->id]);
        $this->assertDatabaseMissing('dashboard_banner_attachments', ['dashboard_banner_id' => $banner->id]);

        Storage::disk('local')->assertMissing($imagePath);
        Storage::disk('local')->assertMissing($audioPath);
        Storage::disk('local')->assertMissing($attachmentPath);
    }
});

test('banner template baru dan slug rencana tidak ikut terhapus oleh --force', function () {
    $keptBanners = [];

    foreach (['invitation', 'system_update', 'quote_motivation', 'announcement', 'maintenance'] as $template) {
        $path = legacyPurgePutFile("dashboard-banners/attachments/keep-{$template}.pdf");

        $banner = legacyPurgeBanner([
            'template' => $template,
            'title' => "Banner {$template} Baru",
            'image_path' => "dashboard-banners/keep-{$template}.jpg",
        ]);

        legacyPurgePutFile("dashboard-banners/keep-{$template}.jpg");
        legacyPurgeAttachment($banner, $path);

        $keptBanners[] = [$banner, $path];
    }

    $exitCode = Artisan::call('dashboard-banners:purge-legacy-templates', ['--force' => true]);

    expect($exitCode)->toBe(0);

    foreach ($keptBanners as [$banner, $path]) {
        $this->assertDatabaseHas('dashboard_banners', [
            'id' => $banner->id,
            'template' => $banner->template,
        ]);
        $this->assertDatabaseHas('dashboard_banner_attachments', ['dashboard_banner_id' => $banner->id]);

        Storage::disk('local')->assertExists($path);
        Storage::disk('local')->assertExists($banner->image_path);
    }
});

test('--force tidak menghapus file di luar direktori dashboard-banners', function () {
    $outsidePath = legacyPurgePutFile('outside-secret.txt');
    $otherPath = legacyPurgePutFile('private/lainnya/secret.mp3');

    $banner = legacyPurgeBanner([
        'template' => 'standard',
        'title' => 'Banner Path Manipulatif',
        'image_path' => 'dashboard-banners/../outside-secret.txt',
        'audio_path' => $otherPath,
    ]);

    $exitCode = Artisan::call('dashboard-banners:purge-legacy-templates', ['--force' => true]);

    expect($exitCode)->toBe(0);

    $this->assertDatabaseMissing('dashboard_banners', ['id' => $banner->id]);

    Storage::disk('local')->assertExists($outsidePath);
    Storage::disk('local')->assertExists($otherPath);
});

test('kegagalan transaksi tidak menghapus record maupun file banner lama', function () {
    $imagePath = legacyPurgePutFile('dashboard-banners/legacy-quote-gagal.jpg');

    $banner = legacyPurgeBanner([
        'template' => 'quote',
        'title' => 'Banner Quote Gagal Transaksi',
        'image_path' => $imagePath,
    ]);

    DB::statement(<<<'SQL'
        CREATE TRIGGER fail_legacy_banner_delete
        BEFORE DELETE ON dashboard_banners
        BEGIN
            SELECT RAISE(ABORT, 'kegagalan buatan untuk pengujian');
        END
        SQL);

    try {
        $exitCode = Artisan::call('dashboard-banners:purge-legacy-templates', ['--force' => true]);

        expect($exitCode)->toBe(1)
            ->and(Artisan::output())->toContain('dibatalkan');

        $this->assertDatabaseHas('dashboard_banners', ['id' => $banner->id]);
        $this->assertDatabaseHas('dashboard_banner_targets', ['dashboard_banner_id' => $banner->id]);

        Storage::disk('local')->assertExists($imagePath);
    } finally {
        DB::statement('DROP TRIGGER IF EXISTS fail_legacy_banner_delete');
    }
});

test('hanya template invitation, system_update, announcement, quote_motivation, dan quote_2 yang dapat dibuat melalui service', function () {
    expect(DashboardBannerService::TEMPLATES)->toBe([
        DashboardBannerService::TEMPLATE_INVITATION,
        DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
        DashboardBannerService::TEMPLATE_ANNOUNCEMENT,
        DashboardBannerService::TEMPLATE_QUOTE_MOTIVATION,
        DashboardBannerService::TEMPLATE_QUOTE_TWO,
    ])
        ->and(DashboardBannerService::TEMPLATE_QUOTE_MOTIVATION)->toBe('quote_motivation');
});

test('service menolak pembuatan banner dengan template lama', function (string $template) {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    expect(fn () => app(DashboardBannerService::class)->create($manager, [
        'template' => $template,
        'label' => 'Informasi',
        'title' => 'Banner Tidak Boleh Dibuat',
        'description' => 'Data ini harus selalu ditolak.',
        'button_text' => 'Lihat Detail',
        'button_action' => 'url',
        'button_url' => 'https://example.com/detail',
        'background_color' => '#7F1D1D',
        'text_color' => '#FFFFFF',
        'gradient_end_color' => '#9A3412',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
    ]))->toThrow(ValidationException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
})->with(['standard', 'highlight', 'quote']);

test('form banner hanya menawarkan template baru dengan nilai awal invitation', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->assertSet('template', 'invitation')
        ->assertSee('Undangan')
        ->assertSee('System Update')
        ->assertDontSee('value="standard"', false)
        ->assertDontSee('value="highlight"', false)
        ->assertDontSee('value="quote"', false);
});

test('jalur media image dan audio lama tidak lagi terdaftar', function () {
    expect(Route::has('dashboard-banners.media'))->toBeFalse()
        ->and(class_exists('App\Http\Controllers\DashboardBannerMediaController'))->toBeFalse();
});
