<?php

use App\Exceptions\DashboardBannerException;
use App\Models\DashboardBanner;
use App\Models\DashboardBannerTarget;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function bannerValidData(array $overrides = []): array
{
    return array_merge([
        'template' => 'standard',
        'label' => 'Informasi',
        'title' => 'Pemeliharaan Sistem',
        'description' => 'Informasi pemeliharaan layanan sistem.',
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
}

test('Change Manager dapat membuat banner untuk beberapa audiens', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $banner = app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'audiences' => [
                'pemohon',
                'change_manager',
                'aplikasi',
            ],
        ])
    );

    expect($banner->owner_user_id)->toBeNull()
        ->and($banner->created_by)->toBe($actor->id)
        ->and($banner->is_active)->toBeFalse()
        ->and($banner->targets->pluck('audience')->sort()->values()->all())
        ->toBe(['aplikasi', 'change_manager', 'pemohon']);

    $this->assertDatabaseHas('dashboard_banners', [
        'id' => $banner->id,
        'owner_user_id' => null,
        'created_by' => $actor->id,
        'is_active' => false,
    ]);

    expect(
        Activity::query()
            ->where('subject_type', DashboardBanner::class)
            ->where('subject_id', $banner->id)
            ->where('description', 'Banner dashboard dibuat.')
            ->exists()
    )->toBeTrue();
});

test('Tim Rilis tidak dapat memalsukan owner maupun audiens banner', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $actor->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    $otherUser = User::factory()->create();

    $banner = app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'audiences' => ['pemohon', 'jaringan'],
            'owner_user_id' => $otherUser->id,
        ])
    );

    expect($banner->owner_user_id)->toBe($actor->id)
        ->and($banner->targets->pluck('audience')->all())
        ->toBe(['aplikasi']);

    $this->assertDatabaseHas('dashboard_banners', [
        'id' => $banner->id,
        'owner_user_id' => $actor->id,
    ]);

    $this->assertDatabaseMissing('dashboard_banner_targets', [
        'dashboard_banner_id' => $banner->id,
        'audience' => 'pemohon',
    ]);

    $this->assertDatabaseMissing('dashboard_banner_targets', [
        'dashboard_banner_id' => $banner->id,
        'audience' => 'jaringan',
    ]);
});

test('Change Manager ditolak jika memilih audiens yang tidak diizinkan', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    expect(fn () => app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'audiences' => ['admin'],
        ])
    ))->toThrow(DashboardBannerException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('Pemohon tidak dapat membuat banner', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Pemohon');

    expect(fn () => app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData()
    ))->toThrow(AuthorizationException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});
test('Change Manager dapat memperbarui banner tanpa mengubah owner', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $releaseActor = User::factory()->create();
    $releaseActor->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $releaseActor->id,
        'team_group' => 'jaringan',
        'is_active' => true,
    ]);

    $service = app(DashboardBannerService::class);

    $banner = $service->create(
        $releaseActor,
        bannerValidData()
    );

    $updated = $service->update(
        $actor,
        $banner,
        bannerValidData([
            'title' => 'Jadwal Pemeliharaan',
            'audiences' => ['jaringan', 'pemohon'],
        ])
    );

    expect($updated->owner_user_id)->toBe($releaseActor->id)
        ->and($updated->title)->toBe('Jadwal Pemeliharaan')
        ->and($updated->is_active)->toBeFalse()
        ->and($updated->targets->pluck('audience')->sort()->values()->all())
        ->toBe(['jaringan']);
});

test('Tim Rilis tidak dapat memperbarui banner milik anggota lain', function () {
    $owner = User::factory()->create();
    $owner->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $owner->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    $otherActor = User::factory()->create();
    $otherActor->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $otherActor->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    $service = app(DashboardBannerService::class);
    $banner = $service->create($owner, bannerValidData());

    expect(fn () => $service->update(
        $otherActor,
        $banner,
        bannerValidData(['title' => 'Percobaan edit'])
    ))->toThrow(AuthorizationException::class);

    expect($banner->fresh()->title)->toBe('Pemeliharaan Sistem');
});

test('Change Manager dapat mengunggah gambar banner yang valid', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $image = Illuminate\Http\UploadedFile::fake()
        ->image('banner.jpg', 1280, 720);

    $banner = app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData(['image' => $image])
    );

    expect($banner->image_path)->not->toBeNull()
        ->and($banner->image_path)->toStartWith('dashboard-banners/')
        ->and(pathinfo($banner->image_path, PATHINFO_EXTENSION))->toBe('jpg');

    Storage::disk('local')->assertExists($banner->image_path);
});

test('SVG ditolak sebagai gambar banner', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $svg = Illuminate\Http\UploadedFile::fake()->createWithContent(
        'banner.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>'
    );

    expect(fn () => app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData(['image' => $svg])
    ))->toThrow(DashboardBannerException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('Gambar banner yang melebihi batas dimensi ditolak', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $image = Illuminate\Http\UploadedFile::fake()
        ->image('banner.jpg', 1921, 1080);

    expect(fn () => app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData(['image' => $image])
    ))->toThrow(DashboardBannerException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});
test('Penggantian gambar banner menghapus file gambar lama', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);

    $banner = $service->create(
        $actor,
        bannerValidData([
            'image' => Illuminate\Http\UploadedFile::fake()
                ->image('lama.jpg', 800, 600),
        ])
    );

    $oldPath = $banner->image_path;

    Storage::disk('local')->assertExists($oldPath);

    $updated = $service->update(
        $actor,
        $banner,
        bannerValidData([
            'image' => Illuminate\Http\UploadedFile::fake()
                ->image('baru.jpg', 1280, 720),
        ])
    );

    expect($updated->image_path)->not->toBe($oldPath)
        ->and($updated->image_path)->not->toBeNull();

    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($updated->image_path);
});

test('Penghapusan gambar banner menghapus file dari storage', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);

    $banner = $service->create(
        $actor,
        bannerValidData([
            'image' => Illuminate\Http\UploadedFile::fake()
                ->image('banner.jpg', 800, 600),
        ])
    );

    $oldPath = $banner->image_path;

    Storage::disk('local')->assertExists($oldPath);

    $updated = $service->update(
        $actor,
        $banner,
        bannerValidData(['remove_image' => true])
    );

    expect($updated->image_path)->toBeNull();

    Storage::disk('local')->assertMissing($oldPath);
});

test('Gambar banner lebih dari 2 MB tetap dapat diunggah', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $imagePath = tempnam(sys_get_temp_dir(), 'banner-large-');
    $imageResource = imagecreatetruecolor(1200, 1200);

    try {
        ob_start();
        imagejpeg($imageResource, null, 100);
        $jpeg = ob_get_clean();

        while (strlen($jpeg) <= 2 * 1024 * 1024) {
            imagefilledrectangle(
                $imageResource,
                random_int(0, 1199),
                random_int(0, 1199),
                random_int(0, 1199),
                random_int(0, 1199),
                imagecolorallocate(
                    $imageResource,
                    random_int(0, 255),
                    random_int(0, 255),
                    random_int(0, 255)
                )
            );

            ob_start();
            imagejpeg($imageResource, null, 100);
            $jpeg = ob_get_clean();
        }

        file_put_contents($imagePath, $jpeg);

        $image = new Illuminate\Http\UploadedFile(
            $imagePath,
            'large.jpg',
            'image/jpeg',
            null,
            true
        );

        $banner = app(DashboardBannerService::class)->create(
            $actor,
            bannerValidData(['image' => $image])
        );

        expect(filesize($imagePath))->toBeGreaterThan(2 * 1024 * 1024)
            ->and($banner->image_path)->not->toBeNull();

        Storage::disk('local')->assertExists($banner->image_path);
    } finally {
        imagedestroy($imageResource);

        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }
});
function bannerValidWavUpload(): Illuminate\Http\UploadedFile
{
    $sampleRate = 8000;
    $channels = 1;
    $bits = 16;
    $sample = pack('v', 0);

    $dataSize = strlen($sample);
    $byteRate = $sampleRate * $channels * $bits / 8;
    $blockAlign = $channels * $bits / 8;

    $wav = 'RIFF'
        . pack('V', 36 + $dataSize)
        . 'WAVEfmt '
        . pack('V', 16)
        . pack('v', 1)
        . pack('v', $channels)
        . pack('V', $sampleRate)
        . pack('V', $byteRate)
        . pack('v', $blockAlign)
        . pack('v', $bits)
        . 'data'
        . pack('V', $dataSize)
        . $sample;

    return Illuminate\Http\UploadedFile::fake()->createWithContent(
        'banner.wav',
        $wav
    );
}

test('Change Manager dapat mengunggah audio WAV yang valid', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $banner = app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData(['audio' => bannerValidWavUpload()])
    );

    expect($banner->audio_path)->not->toBeNull()
        ->and($banner->audio_path)->toStartWith('dashboard-banners/')
        ->and(pathinfo($banner->audio_path, PATHINFO_EXTENSION))->toBe('wav');

    Storage::disk('local')->assertExists($banner->audio_path);
});

test('Format audio yang tidak didukung ditolak', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $audio = Illuminate\Http\UploadedFile::fake()->createWithContent(
        'banner.txt',
        'Ini bukan file audio.'
    );

    expect(fn () => app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData(['audio' => $audio])
    ))->toThrow(DashboardBannerException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('Audio banner lebih dari 3 MB tetap dapat diunggah', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $audioPath = tempnam(sys_get_temp_dir(), 'banner-audio-');

    try {
        $sampleRate = 8000;
        $channels = 1;
        $bits = 16;
        $dataSize = 3 * 1024 * 1024;
        $dataSize += $dataSize % 2;

        $wav = 'RIFF'
            . pack('V', 36 + $dataSize)
            . 'WAVEfmt '
            . pack('V', 16)
            . pack('v', 1)
            . pack('v', $channels)
            . pack('V', $sampleRate)
            . pack('V', $sampleRate * $channels * $bits / 8)
            . pack('v', $channels * $bits / 8)
            . pack('v', $bits)
            . 'data'
            . pack('V', $dataSize)
            . str_repeat("\0", $dataSize);

        file_put_contents($audioPath, $wav);

        $audio = new Illuminate\Http\UploadedFile(
            $audioPath,
            'large.wav',
            'audio/x-wav',
            null,
            true
        );

        $banner = app(DashboardBannerService::class)->create(
            $actor,
            bannerValidData(['audio' => $audio])
        );

        expect(filesize($audioPath))->toBeGreaterThan(3 * 1024 * 1024)
            ->and($banner->audio_path)->not->toBeNull();

        Storage::disk('local')->assertExists($banner->audio_path);
    } finally {
        if (file_exists($audioPath)) {
            unlink($audioPath);
        }
    }
});
test('Kombinasi warna biru dan putih memenuhi kontras minimal', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $banner = app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'background_color' => '#1D4ED8',
            'text_color' => '#FFFFFF',
        ])
    );

    expect($banner->background_color)->toBe('#1D4ED8')
        ->and($banner->text_color)->toBe('#FFFFFF');
});

test('Kombinasi warna kontras rendah ditolak', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    expect(fn () => app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'background_color' => '#CCCCCC',
            'text_color' => '#FFFFFF',
        ])
    ))->toThrow(Illuminate\Validation\ValidationException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});
test('Aktivasi dan deaktivasi banner tercatat dalam audit log', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);
    $banner = $service->create($actor, bannerValidData());

    $activated = $service->activate($actor, $banner);

    expect($activated->is_active)->toBeTrue();

    expect(
        Activity::query()
            ->where('subject_type', DashboardBanner::class)
            ->where('subject_id', $banner->id)
            ->where('description', 'Banner dashboard diaktifkan.')
            ->exists()
    )->toBeTrue();

    $deactivated = $service->deactivate($actor, $activated);

    expect($deactivated->is_active)->toBeFalse();

    expect(
        Activity::query()
            ->where('subject_type', DashboardBanner::class)
            ->where('subject_id', $banner->id)
            ->where('description', 'Banner dashboard dinonaktifkan.')
            ->exists()
    )->toBeTrue();
});

test('Batas lima banner aktif per audiens', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);

    for ($i = 1; $i <= 5; $i++) {
        $banner = $service->create(
            $actor,
            bannerValidData(['title' => "Banner {$i}"])
        );

        $service->activate($actor, $banner);
    }

    $sixthBanner = $service->create(
        $actor,
        bannerValidData(['title' => 'Banner keenam'])
    );

    expect(fn () => $service->activate($actor, $sixthBanner))
        ->toThrow(DashboardBannerException::class);

    expect($sixthBanner->fresh()->is_active)->toBeFalse();

    expect(
        DashboardBanner::query()
            ->where('is_active', true)
            ->whereHas('targets', fn ($query) => $query->where('audience', 'pemohon'))
            ->count()
    )->toBe(5);
});

test('Batas dua banner aktif untuk setiap anggota Tim Rilis', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $actor->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    $service = app(DashboardBannerService::class);

    $firstBanner = $service->create(
        $actor,
        bannerValidData(['title' => 'Banner pertama'])
    );

    $secondBanner = $service->create(
        $actor,
        bannerValidData(['title' => 'Banner kedua'])
    );

    $thirdBanner = $service->create(
        $actor,
        bannerValidData(['title' => 'Banner ketiga'])
    );

    $service->activate($actor, $firstBanner);
    $service->activate($actor, $secondBanner);

    expect(fn () => $service->activate($actor, $thirdBanner))
        ->toThrow(DashboardBannerException::class);

    expect($thirdBanner->fresh()->is_active)->toBeFalse();

    expect(
        DashboardBanner::query()
            ->where('owner_user_id', $actor->id)
            ->where('is_active', true)
            ->count()
    )->toBe(2);
});
test('Penghapusan banner menghapus target dan media privat', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);
    $banner = $service->create($actor, bannerValidData());

    $imagePath = 'dashboard-banners/test-image.jpg';
    $audioPath = 'dashboard-banners/test-audio.mp3';

    Storage::disk('local')->put($imagePath, 'image-content');
    Storage::disk('local')->put($audioPath, 'audio-content');

    $banner->update([
        'image_path' => $imagePath,
        'audio_path' => $audioPath,
    ]);

    $service->delete($actor, $banner);

    $this->assertDatabaseMissing('dashboard_banners', [
        'id' => $banner->id,
    ]);

    $this->assertDatabaseMissing('dashboard_banner_targets', [
        'dashboard_banner_id' => $banner->id,
    ]);

    Storage::disk('local')->assertMissing($imagePath);
    Storage::disk('local')->assertMissing($audioPath);

    expect(
        Activity::query()
            ->where('subject_type', DashboardBanner::class)
            ->where('subject_id', $banner->id)
            ->where('description', 'Banner dashboard dihapus.')
            ->exists()
    )->toBeTrue();
});