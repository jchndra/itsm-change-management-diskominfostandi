<?php

use App\Models\DashboardBanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

function expiredPurgeBanner(array $overrides = []): DashboardBanner
{
    $banner = DashboardBanner::create(array_merge([
        'template' => 'announcement',
        'label' => 'Pengumuman',
        'title' => 'Banner Uji Kedaluwarsa',
        'description' => null,
        'button_text' => null,
        'button_url' => null,
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
        'image_path' => null,
        'audio_path' => null,
        'starts_at' => null,
        'ends_at' => now()->subMinute(),
        'position' => 0,
        'is_active' => true,
    ], $overrides));

    $banner->targets()->create(['audience' => 'pemohon']);

    return $banner;
}

function expiredPurgePutFile(string $path): string
{
    Storage::disk('local')->put($path, 'isi file '.$path);

    return $path;
}

function expiredPurgeAttachment(DashboardBanner $banner, string $path): void
{
    $banner->attachments()->create([
        'original_name' => basename($path),
        'file_path' => $path,
        'mime_type' => 'application/pdf',
        'file_size' => 128,
        'position' => 1,
    ]);
}

test('dry-run menampilkan banner kedaluwarsa tanpa menghapus data dan file', function () {
    $imagePath = expiredPurgePutFile('dashboard-banners/expired-dry-run.jpg');
    $audioPath = expiredPurgePutFile('dashboard-banners/expired-dry-run.mp3');
    $attachmentPath = expiredPurgePutFile('dashboard-banners/attachments/expired-dry-run.pdf');

    $banner = expiredPurgeBanner([
        'title' => 'Banner Kedaluwarsa Dry Run',
        'image_path' => $imagePath,
        'audio_path' => $audioPath,
    ]);

    expiredPurgeAttachment($banner, $attachmentPath);

    $exitCode = Artisan::call('dashboard-banners:purge-expired', [
        '--dry-run' => true,
    ]);

    $output = Artisan::output();

    expect($exitCode)->toBe(0)
        ->and($output)->toContain('Banner Kedaluwarsa Dry Run')
        ->and($output)->toContain('Dry run');

    $this->assertDatabaseHas('dashboard_banners', ['id' => $banner->id]);
    $this->assertDatabaseHas('dashboard_banner_targets', [
        'dashboard_banner_id' => $banner->id,
    ]);
    $this->assertDatabaseHas('dashboard_banner_attachments', [
        'dashboard_banner_id' => $banner->id,
    ]);

    Storage::disk('local')->assertExists($imagePath);
    Storage::disk('local')->assertExists($audioPath);
    Storage::disk('local')->assertExists($attachmentPath);

    $this->assertDatabaseMissing('activity_log', [
        'subject_type' => DashboardBanner::class,
        'subject_id' => $banner->id,
        'description' => 'Banner dashboard dihapus otomatis karena masa tayang berakhir.',
    ]);
});

test('penghapusan otomatis hanya menghapus banner yang sudah mencapai batas akhir beserta relasi dan medianya', function () {
    $now = now()->startOfSecond();
    Carbon::setTestNow($now);

    try {
        $expiredImage = expiredPurgePutFile('dashboard-banners/expired.jpg');
        $expiredAudio = expiredPurgePutFile('dashboard-banners/expired.mp3');
        $expiredAttachment = expiredPurgePutFile('dashboard-banners/attachments/expired.pdf');

        $expiredBanner = expiredPurgeBanner([
            'title' => 'Banner Sudah Kedaluwarsa',
            'image_path' => $expiredImage,
            'audio_path' => $expiredAudio,
            'ends_at' => $now->copy()->subMinute(),
        ]);

        expiredPurgeAttachment($expiredBanner, $expiredAttachment);

        $expiredBanner->detail()->create([
            'content' => ['catatan' => 'detail kedaluwarsa'],
            'design_settings' => null,
        ]);

        $boundaryImage = expiredPurgePutFile('dashboard-banners/boundary.jpg');

        $boundaryBanner = expiredPurgeBanner([
            'title' => 'Banner Tepat Batas Akhir',
            'image_path' => $boundaryImage,
            'ends_at' => $now,
        ]);

        $futureImage = expiredPurgePutFile('dashboard-banners/future.jpg');

        $futureBanner = expiredPurgeBanner([
            'title' => 'Banner Belum Kedaluwarsa',
            'image_path' => $futureImage,
            'ends_at' => $now->copy()->addDay(),
        ]);

        $noExpiryImage = expiredPurgePutFile('dashboard-banners/no-expiry.jpg');

        $noExpiryBanner = expiredPurgeBanner([
            'title' => 'Banner Tanpa Batas Akhir',
            'image_path' => $noExpiryImage,
            'ends_at' => null,
        ]);

        $exitCode = Artisan::call('dashboard-banners:purge-expired');

        expect($exitCode)->toBe(0)
            ->and(Artisan::output())->toContain('Banner berhasil dihapus: 2');

        foreach ([$expiredBanner, $boundaryBanner] as $banner) {
            $this->assertDatabaseMissing('dashboard_banners', ['id' => $banner->id]);
            $this->assertDatabaseMissing('dashboard_banner_targets', [
                'dashboard_banner_id' => $banner->id,
            ]);
        }

        $this->assertDatabaseMissing('dashboard_banner_details', [
            'dashboard_banner_id' => $expiredBanner->id,
        ]);
        $this->assertDatabaseMissing('dashboard_banner_attachments', [
            'dashboard_banner_id' => $expiredBanner->id,
        ]);

        Storage::disk('local')->assertMissing($expiredImage);
        Storage::disk('local')->assertMissing($expiredAudio);
        Storage::disk('local')->assertMissing($expiredAttachment);
        Storage::disk('local')->assertMissing($boundaryImage);

        foreach ([$futureBanner, $noExpiryBanner] as $banner) {
            $this->assertDatabaseHas('dashboard_banners', ['id' => $banner->id]);
            $this->assertDatabaseHas('dashboard_banner_targets', [
                'dashboard_banner_id' => $banner->id,
            ]);
            Storage::disk('local')->assertExists($banner->image_path);
        }

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'dashboard-banner',
            'subject_type' => DashboardBanner::class,
            'subject_id' => $expiredBanner->id,
            'causer_id' => null,
            'description' => 'Banner dashboard dihapus otomatis karena masa tayang berakhir.',
        ]);

        $properties = json_decode(
            DB::table('activity_log')
                ->where('subject_type', DashboardBanner::class)
                ->where('subject_id', $expiredBanner->id)
                ->where('description', 'Banner dashboard dihapus otomatis karena masa tayang berakhir.')
                ->value('properties'),
            true
        );

        expect($properties['action'] ?? null)->toBe('expired_deleted');
    } finally {
        Carbon::setTestNow();
    }
});

test('penghapusan otomatis tidak menghapus file di luar direktori dashboard-banners', function () {
    $outsidePath = expiredPurgePutFile('outside-secret.txt');
    $otherPath = expiredPurgePutFile('private/lainnya/secret.mp3');

    $banner = expiredPurgeBanner([
        'title' => 'Banner Dengan Path Tidak Aman',
        'image_path' => 'dashboard-banners/../outside-secret.txt',
        'audio_path' => $otherPath,
    ]);

    $exitCode = Artisan::call('dashboard-banners:purge-expired');

    expect($exitCode)->toBe(0);

    $this->assertDatabaseMissing('dashboard_banners', ['id' => $banner->id]);

    Storage::disk('local')->assertExists($outsidePath);
    Storage::disk('local')->assertExists($otherPath);
});
