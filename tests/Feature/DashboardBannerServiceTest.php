<?php

use App\Exceptions\DashboardBannerException;
use App\Models\DashboardBanner;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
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
        'template' => 'invitation',
        'label' => 'Informasi',
        'title' => 'Pemeliharaan Sistem',
        'description' => 'Informasi pemeliharaan layanan sistem.',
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

test('Tim Rilis tidak dapat membuat banner', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $actor->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    expect(fn () => app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'audiences' => ['pemohon', 'jaringan'],
            'owner_user_id' => $actor->id,
        ])
    ))->toThrow(AuthorizationException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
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
        $actor,
        bannerValidData(['audiences' => ['jaringan']])
    );
    $banner->forceFill(['owner_user_id' => $releaseActor->id])->save();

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

test('Tim Rilis tidak dapat memperbarui banner', function () {
    $cm = User::factory()->create();
    $cm->assignRole('Change Manager');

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
    $banner = $service->create($cm, bannerValidData());
    $banner->forceFill(['owner_user_id' => $owner->id])->save();

    foreach ([$owner, $otherActor] as $actor) {
        expect(fn () => $service->update(
            $actor,
            $banner,
            bannerValidData(['title' => 'Percobaan edit'])
        ))->toThrow(AuthorizationException::class);
    }

    expect($banner->fresh()->title)->toBe('Pemeliharaan Sistem');
});

test('Input gambar dan audio diabaikan pada template baru', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $banner = app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'image' => UploadedFile::fake()->image('banner.jpg', 800, 600),
            'audio' => UploadedFile::fake()->createWithContent('banner.mp3', 'bukan audio asli'),
            'highlight_text' => 'Tidak boleh tersimpan',
            'quote_text' => 'Tidak boleh tersimpan',
        ])
    );

    expect($banner->image_path)->toBeNull()
        ->and($banner->audio_path)->toBeNull()
        ->and($banner->highlight_text)->toBeNull()
        ->and($banner->quote_text)->toBeNull()
        ->and(Storage::disk('local')->allFiles('dashboard-banners'))->toBe([]);
});

test('Memperbarui banner membersihkan file image dan audio lama', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);
    $banner = $service->create($actor, bannerValidData());

    $imagePath = 'dashboard-banners/sisa-lama.jpg';
    $audioPath = 'dashboard-banners/sisa-lama.mp3';

    Storage::disk('local')->put($imagePath, 'image lama');
    Storage::disk('local')->put($audioPath, 'audio lama');

    $banner->forceFill([
        'image_path' => $imagePath,
        'audio_path' => $audioPath,
        'highlight_text' => 'Sisa highlight lama',
        'quote_text' => 'Sisa quote lama',
    ])->save();

    $updated = $service->update(
        $actor,
        $banner,
        bannerValidData(['title' => 'Judul Setelah Pembersihan'])
    );

    expect($updated->image_path)->toBeNull()
        ->and($updated->audio_path)->toBeNull()
        ->and($updated->highlight_text)->toBeNull()
        ->and($updated->quote_text)->toBeNull();

    Storage::disk('local')->assertMissing($imagePath);
    Storage::disk('local')->assertMissing($audioPath);
});

test('Kombinasi warna biru dan putih memenuhi kontras minimal', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $banner = app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'template' => 'quote_motivation',
            'quote_layout' => '1',
            'background_mode' => 'color',
            'content' => [
                'quote_text' => 'Kutipan pengujian warna.',
                'author_name' => 'Kepala Dinas',
            ],
            'background_color' => '#1D4ED8',
            'text_color' => '#FFFFFF',
        ])
    );

    expect($banner->background_color)->toBe('#1D4ED8')
        ->and($banner->text_color)->toBe('#FFFFFF');
});

test('Kombinasi warna kontras rendah tetap dapat digunakan pada kutipan', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $banner = app(DashboardBannerService::class)->create(
        $actor,
        bannerValidData([
            'template' => 'quote_motivation',
            'quote_layout' => '1',
            'content' => [
                'quote_text' => 'Kutipan pengujian warna.',
                'author_name' => 'Kepala Dinas',
            ],
            'background_color' => '#CCCCCC',
            'text_color' => '#FFFFFF',
        ])
    );

    expect($banner->background_color)->toBe('#CCCCCC')
        ->and($banner->text_color)->toBe('#FFFFFF');

    expect(DashboardBanner::query()->count())->toBe(1);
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

test('Banner aktif berjadwal masa depan ikut dihitung dalam kuota audiens', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);

    for ($i = 1; $i <= 5; $i++) {
        $banner = $service->create(
            $actor,
            bannerValidData([
                'title' => "Banner terjadwal {$i}",
                'starts_at' => now()->addDays(5)->toDateTimeString(),
                'ends_at' => now()->addDays(10)->toDateTimeString(),
            ])
        );

        $service->activate($actor, $banner);
    }

    $sixthBanner = $service->create(
        $actor,
        bannerValidData([
            'title' => 'Banner keenam terjadwal',
            'starts_at' => now()->addDays(6)->toDateTimeString(),
            'ends_at' => now()->addDays(11)->toDateTimeString(),
        ])
    );

    expect(fn () => $service->activate($actor, $sixthBanner))
        ->toThrow(DashboardBannerException::class);

    expect($sixthBanner->fresh()->is_active)->toBeFalse();
});

test('Banner aktif yang sudah berakhir tidak dihitung dalam kuota', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);

    for ($i = 1; $i <= 5; $i++) {
        $banner = $service->create(
            $actor,
            bannerValidData([
                'title' => "Banner berakhir {$i}",
                'starts_at' => now()->subDays(10)->toDateTimeString(),
                'ends_at' => now()->subDays(1)->toDateTimeString(),
            ])
        );

        $service->activate($actor, $banner);
    }

    $newBanner = $service->create(
        $actor,
        bannerValidData(['title' => 'Banner pengganti'])
    );

    expect($service->activate($actor, $newBanner)->is_active)->toBeTrue();
});

test('Update banner aktif yang melampaui kuota ditolak', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);

    for ($i = 1; $i <= 5; $i++) {
        $banner = $service->create(
            $actor,
            bannerValidData(['title' => "Banner pemohon {$i}"])
        );

        $service->activate($actor, $banner);
    }

    $activeOtherAudience = $service->create(
        $actor,
        bannerValidData([
            'title' => 'Banner change manager',
            'audiences' => ['change_manager'],
        ])
    );
    $service->activate($actor, $activeOtherAudience);

    expect(fn () => $service->update(
        $actor,
        $activeOtherAudience,
        bannerValidData([
            'title' => 'Banner change manager dipindah',
            'audiences' => ['pemohon'],
        ])
    ))->toThrow(DashboardBannerException::class);

    $fresh = $activeOtherAudience->fresh();

    expect($fresh->title)->toBe('Banner change manager')
        ->and($fresh->targets->pluck('audience')->all())->toBe(['change_manager']);
});

test('Batas dua banner aktif untuk setiap anggota Tim Rilis', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Tim Rilis');

    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    ReleaseTeamMember::factory()->create([
        'user_id' => $actor->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    $service = app(DashboardBannerService::class);

    $firstBanner = $service->create(
        $manager,
        bannerValidData(['title' => 'Banner pertama'])
    );
    $secondBanner = $service->create(
        $manager,
        bannerValidData(['title' => 'Banner kedua'])
    );
    $thirdBanner = $service->create(
        $manager,
        bannerValidData(['title' => 'Banner ketiga'])
    );

    foreach ([$firstBanner, $secondBanner, $thirdBanner] as $banner) {
        $banner->forceFill(['owner_user_id' => $actor->id])->save();
    }

    $service->activate($manager, $firstBanner);
    $service->activate($manager, $secondBanner);

    expect(fn () => $service->activate($manager, $thirdBanner))
        ->toThrow(DashboardBannerException::class);

    expect($thirdBanner->fresh()->is_active)->toBeFalse();

    expect(
        DashboardBanner::query()
            ->where('owner_user_id', $actor->id)
            ->where('is_active', true)
            ->count()
    )->toBe(2);
});
test('Aktivasi ulang banner aktif tetap memeriksa kuota', function () {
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

    $activeSixth = $service->create(
        $actor,
        bannerValidData(['title' => 'Banner keenam aktif'])
    );
    $activeSixth->forceFill(['is_active' => true])->save();

    expect(fn () => $service->activate($actor, $activeSixth))
        ->toThrow(DashboardBannerException::class);
});

test('Aktivasi ulang banner aktif dalam kuota tidak mencatat audit ganda', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);
    $banner = $service->create($actor, bannerValidData());
    $activated = $service->activate($actor, $banner);

    $auditCount = Activity::query()
        ->where('subject_type', DashboardBanner::class)
        ->where('subject_id', $banner->id)
        ->where('description', 'Banner dashboard diaktifkan.')
        ->count();

    $reactivated = $service->activate($actor, $activated);

    expect($reactivated->is_active)->toBeTrue()
        ->and(
            Activity::query()
                ->where('subject_type', DashboardBanner::class)
                ->where('subject_id', $banner->id)
                ->where('description', 'Banner dashboard diaktifkan.')
                ->count()
        )->toBe($auditCount);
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

test('Kegagalan menghapus file media dicatat sebagai warning tanpa membatalkan penghapusan banner', function () {
    $actor = User::factory()->create();
    $actor->assignRole('Change Manager');

    $service = app(DashboardBannerService::class);
    $banner = $service->create($actor, bannerValidData());

    $imagePath = 'dashboard-banners/gagal-dihapus.jpg';
    $banner->update(['image_path' => $imagePath]);

    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('delete')->once()->with($imagePath)->andReturnFalse();
    Storage::shouldReceive('disk')->with('local')->andReturn($disk);

    Log::spy();

    $service->delete($actor, $banner);

    $this->assertDatabaseMissing('dashboard_banners', [
        'id' => $banner->id,
    ]);

    $this->assertDatabaseMissing('dashboard_banner_targets', [
        'dashboard_banner_id' => $banner->id,
    ]);

    Log::shouldHaveReceived('warning')
        ->once()
        ->with(
            'File media banner gagal dihapus.',
            Mockery::on(fn (array $context): bool => ($context['path'] ?? null) === $imagePath)
        );
});
