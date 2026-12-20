<?php

use App\Livewire\DashboardBanners\Index;
use App\Models\DashboardBanner;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function systemUpdateManager(): User
{
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    return $manager;
}

function systemUpdatePdf(string $name = 'catatan-rilis.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
    );
}

function systemUpdateXlsx(string $name = 'rekap-pembaruan.xlsx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'banner-xlsx-');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString(
        '[Content_Types].xml',
        '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        .'<Override PartName="/xl/workbook.xml" '
        .'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/></Types>'
    );
    $zip->addFromString(
        'xl/workbook.xml',
        '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"></workbook>'
    );
    $zip->close();

    $content = file_get_contents($path);
    unlink($path);

    return UploadedFile::fake()->createWithContent($name, $content);
}

function systemUpdateBannerData(array $overrides = []): array
{
    return array_merge([
        'template' => 'system_update',
        'label' => null,
        'title' => 'Pembaruan Portal Layanan',
        'description' => 'Portal layanan diperbarui dengan antarmuka baru dan perbaikan bug.',
        'button_text' => null,
        'button_url' => null,
        'button_action' => null,
        'background_color' => '#FAFAFA',
        'text_color' => '#111827',
        'palette' => null,
        'gradient_end_color' => null,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
        'content' => [
            'system_name' => 'Portal Layanan Terpadu',
            'version' => '2.4.0',
            'change_category' => 'Peningkatan antarmuka',
        ],
    ], $overrides);
}

function systemInvitationBannerData(array $overrides = []): array
{
    return array_merge([
        'template' => 'invitation',
        'label' => 'Undangan Rapat',
        'title' => 'Rapat Koordinasi Layanan TI',
        'description' => 'Menghadiri rapat koordinasi layanan TI triwulan IV.',
        'button_text' => 'Lihat Undangan',
        'button_action' => 'url',
        'button_url' => 'https://diskominfostandi.example.com/undangan',
        'background_color' => '#7F1D1D',
        'gradient_end_color' => '#9A3412',
        'text_color' => '#FFFFFF',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
        'content' => [
            'letter_number' => '005/UND/12/2026',
            'invitation_target' => 'Kepala OPD',
            'event_date' => 'Senin, 8 Desember 2026',
            'event_time' => '09.00 WIB',
            'location' => 'Aula Diskominfostandi',
            'organizer' => 'Bidang Layanan TI',
        ],
    ], $overrides);
}

test('System Update memakai label dan palet bawaan', function () {
    $banner = app(DashboardBannerService::class)->create(
        systemUpdateManager(),
        systemUpdateBannerData()
    );

    expect($banner->template)->toBe('system_update')
        ->and($banner->label)->toBe('Update Sistem')
        ->and($banner->background_color)->toBe('#FAFAFA')
        ->and($banner->text_color)->toBe('#111827')
        ->and($banner->button_text)->toBeNull()
        ->and($banner->button_action)->toBeNull()
        ->and($banner->description)->toBeNull();

    expect($banner->detail)->not->toBeNull()
        ->and($banner->detail->design_settings['palette'])->toBe('white')
        ->and($banner->detail->content['system_name'])->toBe('Portal Layanan Terpadu')
        ->and($banner->detail->content['version'])->toBe('2.4.0');
});

test('System Update memetakan setiap palet ke latar dan teks dengan kontras sesuai', function () {
    $service = app(DashboardBannerService::class);
    $manager = systemUpdateManager();

    expect(array_keys(DashboardBannerService::SYSTEM_UPDATE_PALETTES))
        ->toBe(['white', 'black', 'blue', 'purple', 'teal']);

    expect(array_keys(DashboardBannerService::SYSTEM_UPDATE_LAYOUT_TWO_WAVES))
        ->toBe(array_keys(DashboardBannerService::SYSTEM_UPDATE_PALETTES));

    foreach (DashboardBannerService::SYSTEM_UPDATE_PALETTES as $key => $palette) {
        $banner = $service->create(
            $manager,
            systemUpdateBannerData([
                'palette' => $key,
                'title' => 'Pembaruan '.$palette['label'],
            ])
        );

        $expectedTextColor = $key === 'white' ? '#111827' : '#FFFFFF';

        expect($banner->background_color)->toBe($palette['start'])
            ->and($banner->text_color)->toBe($expectedTextColor)
            ->and($banner->detail->design_settings['palette'])->toBe($key);
    }
});

test('System Update Layout 2 tersimpan dan tetap terpilih saat diedit', function () {
    $manager = systemUpdateManager();

    foreach (array_keys(DashboardBannerService::SYSTEM_UPDATE_PALETTES) as $paletteKey) {
        $banner = app(DashboardBannerService::class)->create(
            $manager,
            systemUpdateBannerData([
                'palette' => $paletteKey,
                'system_update_layout' => '2',
            ])
        );

        $fresh = $banner->fresh(['detail']);

        expect($fresh->detail->design_settings['system_update_layout'])
            ->toBe('2')
            ->and($fresh->detail->design_settings['palette'])
            ->toBe($paletteKey)
            ->and($fresh->background_color)
            ->toBe(DashboardBannerService::SYSTEM_UPDATE_LAYOUT_TWO_WAVES[$paletteKey]['base']['start'])
            ->and($fresh->text_color)
            ->toBe($paletteKey === 'white' ? '#111827' : '#FFFFFF');
    }

    $banner = DashboardBanner::query()
        ->where('template', 'system_update')
        ->latest('id')
        ->firstOrFail();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('editBanner', $banner->id)
        ->assertSet('system_update_layout', '2')
        ->assertSet('palette', $banner->detail->design_settings['palette']);
});

test('Preview System Update Layout 2 memakai SVG gelombang dan Layout 1 tetap memakai gradasi', function () {
    $manager = systemUpdateManager();

    $component = Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'system_update')
        ->set('system_update_layout', '2')
        ->set('palette', 'blue')
        ->set('title', 'Preview Gelombang System Update')
        ->assertSee('Palet Warna')
        ->assertSee('viewBox="0 0 1200 500"', false)
        ->assertSee('M 470,0 C 660,-15 830,35 830,165', false)
        ->assertSee('stop-color="#2360FF"', false)
        ->assertDontSee('radial-gradient', false);

    $component
        ->set('system_update_layout', '1')
        ->assertDontSee('viewBox="0 0 1200 500"', false)
        ->assertSee('radial-gradient', false);
});

test('System Update menolak palet dan kategori di luar daftar', function () {
    $errors = [];

    try {
        app(DashboardBannerService::class)->create(
            systemUpdateManager(),
            systemUpdateBannerData([
                'palette' => 'merah-acak',
                'label' => 'Pengumuman',
                'system_update_layout' => '3',
            ])
        );
    } catch (ValidationException $exception) {
        $errors = $exception->errors();
    }

    expect($errors)->toHaveKeys(['palette', 'label', 'system_update_layout'])
        ->and(DashboardBanner::query()->count())->toBe(0);
});

test('System Update menerima kategori yang disediakan', function () {
    $service = app(DashboardBannerService::class);
    $manager = systemUpdateManager();

    foreach (DashboardBannerService::SYSTEM_UPDATE_LABELS as $index => $category) {
        $banner = $service->create(
            $manager,
            systemUpdateBannerData([
                'label' => $category,
                'title' => 'Pembaruan kategori '.$index,
            ])
        );

        expect($banner->label)->toBe($category);
    }
});

test('Tombol System Update opsional tetapi wajib konsisten saat dipakai', function () {
    $manager = systemUpdateManager();
    $service = app(DashboardBannerService::class);

    $withoutButton = $service->create($manager, systemUpdateBannerData());
    expect($withoutButton->button_text)->toBeNull()
        ->and($withoutButton->button_action)->toBeNull();

    $errors = [];

    try {
        $service->create($manager, systemUpdateBannerData([
            'button_text' => 'Lihat Detail',
            'button_action' => 'url',
            'button_url' => 'https://example.com/catatan-rilis',
        ]));
    } catch (ValidationException $exception) {
        $errors = $exception->errors();
    }

    expect($errors)->toHaveKeys(['button_action', 'button_url']);

    $errors = [];

    try {
        $service->create($manager, systemUpdateBannerData([
            'button_text' => 'Lihat Detail',
            'button_action' => 'attachments',
        ]));
    } catch (ValidationException $exception) {
        $errors = $exception->errors();
    }

    expect($errors)->toHaveKey('attachments');
});

test('System Update mendukung lampiran privat dan tombol daftar lampiran', function () {
    $service = app(DashboardBannerService::class);
    $manager = systemUpdateManager();

    expect(fn () => $service->create($manager, systemUpdateBannerData([
        'button_text' => 'Lihat Detail',
        'button_action' => 'attachments',
        'attachments' => [
            systemUpdatePdf('catatan-rilis.pdf'),
            systemUpdatePdf('panduan-versi.pdf'),
        ],
    ])))->toThrow(ValidationException::class);

    $banner = $service->create($manager, systemUpdateBannerData([
        'button_text' => 'Lihat Detail',
        'button_action' => 'attachments',
        'attachments' => [systemUpdatePdf('catatan-rilis.pdf')],
    ]));

    expect($banner->button_action)->toBe('attachments')
        ->and($banner->button_url)->toBeNull()
        ->and($banner->attachments)->toHaveCount(1)
        ->and($banner->attachments->pluck('position')->all())->toBe([1]);

    foreach ($banner->attachments as $attachment) {
        expect($attachment->file_path)->toStartWith('dashboard-banners/attachments/')
            ->and($attachment->mime_type)->toBe('application/pdf');

        Storage::disk('local')->assertExists($attachment->file_path);
        Storage::disk('public')->assertMissing($attachment->file_path);
    }
});

test('Lampiran hanya dapat diakses audiens aktif atau pengelola banner', function () {
    $banner = app(DashboardBannerService::class)->create(
        systemUpdateManager(),
        systemUpdateBannerData([
            'button_text' => 'Lihat Detail',
            'button_action' => 'attachments',
            'attachments' => [systemUpdatePdf('catatan-rilis.pdf')],
        ])
    );

    $attachment = $banner->attachments->first();

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ]))
        ->assertNotFound();

    app(DashboardBannerService::class)->activate(
        User::query()->findOrFail($banner->created_by),
        $banner
    );

    $response = $this->actingAs($requester)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $cacheControl = $response->headers->get('Cache-Control');

    expect($cacheControl)
        ->toContain('private')
        ->toContain('no-store')
        ->not->toContain('public');

    $download = $this->actingAs($requester)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
            'download' => 1,
        ]));

    $download->assertOk();
    expect((string) $download->headers->get('Content-Disposition'))
        ->toContain('attachment')
        ->toContain('.pdf');
});

test('Lampiran menolak audiens lain, banner kedaluwarsa, dan lampiran silang', function () {
    $service = app(DashboardBannerService::class);
    $manager = systemUpdateManager();

    $banner = $service->create($manager, systemUpdateBannerData([
        'button_text' => 'Lihat Detail',
        'button_action' => 'attachments',
        'attachments' => [systemUpdatePdf('catatan-rilis.pdf')],
    ]));

    $attachment = $banner->attachments->first();

    $service->activate($manager, $banner);

    $otherAudienceUser = User::factory()->create();
    $otherAudienceUser->assignRole('Tim Rilis');
    ReleaseTeamMember::factory()->create([
        'user_id' => $otherAudienceUser->id,
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    $this->actingAs($otherAudienceUser)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ]))
        ->assertNotFound();

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $banner->forceFill(['ends_at' => now()->subMinute()])->save();

    $this->actingAs($requester)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ]))
        ->assertNotFound();

    $banner->forceFill(['ends_at' => null])->save();

    $otherBanner = $service->create($manager, systemUpdateBannerData([
        'title' => 'Banner lain',
    ]));

    $this->actingAs($requester)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $otherBanner->id,
            'attachment' => $attachment->id,
        ]))
        ->assertNotFound();
});

test('Lampiran dengan lokasi file di luar folder lampiran ditolak', function () {
    $banner = app(DashboardBannerService::class)->create(
        systemUpdateManager(),
        systemUpdateBannerData([
            'button_text' => 'Lihat Detail',
            'button_action' => 'attachments',
            'attachments' => [systemUpdatePdf('catatan-rilis.pdf')],
        ])
    );

    app(DashboardBannerService::class)->activate(
        User::query()->findOrFail($banner->created_by),
        $banner
    );

    $attachment = $banner->attachments->first();

    $attachment->forceFill([
        'file_path' => 'dashboard-banners/attachments/../rahasia.pdf',
    ])->save();

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ]))
        ->assertNotFound();
});

test('System Update tidak dapat diubah ke template lama', function () {
    $service = app(DashboardBannerService::class);
    $manager = systemUpdateManager();

    $banner = $service->create($manager, systemUpdateBannerData([
        'button_text' => 'Lihat Detail',
        'button_action' => 'attachments',
        'attachments' => [systemUpdatePdf('catatan-rilis.pdf')],
    ]));

    $attachmentPath = $banner->attachments->first()->file_path;

    expect(fn () => $service->update($manager, $banner, [
        'template' => 'standard',
        'label' => 'Informasi',
        'title' => 'Kembali ke banner biasa',
        'description' => 'Tanpa detail pembaruan.',
        'button_text' => null,
        'button_url' => null,
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
    ]))->toThrow(ValidationException::class);

    $banner->refresh();

    expect($banner->template)->toBe('system_update')
        ->and($banner->detail)->not->toBeNull()
        ->and($banner->attachments)->toHaveCount(1);

    Storage::disk('local')->assertExists($attachmentPath);
});

test('Ganti antar template terstruktur mempertahankan lampiran yang tidak dihapus', function () {
    $service = app(DashboardBannerService::class);
    $manager = systemUpdateManager();

    $banner = $service->create($manager, systemUpdateBannerData([
        'button_text' => 'Lihat Detail',
        'button_action' => 'attachments',
        'attachments' => [systemUpdatePdf('catatan-rilis.pdf')],
    ]));

    $updated = $service->update($manager, $banner, systemInvitationBannerData([
        'button_action' => 'attachments',
        'button_url' => null,
    ]));

    expect($updated->template)->toBe('invitation')
        ->and($updated->attachments)->toHaveCount(1)
        ->and($updated->detail->content['letter_number'])->toBe('005/UND/12/2026')
        ->and($updated->detail->design_settings['background_end'])->toBe('#FAFAFA');
});

test('Dashboard menampilkan kedua template baru tanpa fallback', function () {
    $service = app(DashboardBannerService::class);
    $manager = systemUpdateManager();

    $invitation = $service->create($manager, systemInvitationBannerData());
    $service->activate($manager, $invitation);

    $systemUpdate = $service->create($manager, systemUpdateBannerData([
        'button_text' => 'Lihat Detail',
        'button_action' => 'attachments',
        'button_url' => null,
        'attachments' => [systemUpdatePdf('catatan-rilis.pdf')],
    ]));
    $service->activate($manager, $systemUpdate);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('Lihat Undangan')
        ->assertSee('Lihat Detail')
        ->assertSee('Update Sistem')
        ->assertDontSee('system-grid-', false);
});

test('System Update menerima lampiran XLSX dengan MIME aktual', function () {
    $banner = app(DashboardBannerService::class)->create(
        systemUpdateManager(),
        systemUpdateBannerData([
            'button_text' => 'Lihat Detail',
            'button_action' => 'attachments',
            'attachments' => [systemUpdateXlsx()],
        ])
    );

    $attachment = $banner->attachments->first();

    expect($attachment->mime_type)
        ->toBe('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->and(pathinfo($attachment->file_path, PATHINFO_EXTENSION))->toBe('xlsx');

    Storage::disk('local')->assertExists($attachment->file_path);
});

test('Dashboard tidak menampilkan banner template lama yang tersisa', function () {
    $manager = systemUpdateManager();

    $banner = DashboardBanner::create([
        'template' => 'standard',
        'label' => 'Informasi',
        'title' => 'Pengumuman Lama',
        'description' => 'Banner lama harus disembunyikan.',
        'button_text' => 'Buka Detail',
        'button_url' => 'https://diskominfostandi.example.com/detail',
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'is_active' => true,
        'created_by' => $manager->id,
        'updated_by' => $manager->id,
    ]);

    $banner->targets()->create(['audience' => 'pemohon']);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertDontSee('Pengumuman Lama')
        ->assertDontSee('Buka Detail');
});

test('System Update baru menolak palet lama', function () {
    $service = app(DashboardBannerService::class);
    $manager = systemUpdateManager();

    foreach (array_keys(DashboardBannerService::SYSTEM_UPDATE_LEGACY_PALETTES) as $palette) {
        $errors = [];

        try {
            $service->create($manager, systemUpdateBannerData([
                'palette' => $palette,
            ]));
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
        }

        expect($errors)->toHaveKey('palette');

        if ($palette === 'green') {
            expect($errors['palette'][0] ?? '')->toContain('palette');
        }
    }

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('System Update lama mempertahankan palet dan tombol tautan saat diedit', function () {
    $manager = systemUpdateManager();
    $service = app(DashboardBannerService::class);

    $legacyBanner = DashboardBanner::create([
        'template' => 'system_update',
        'label' => 'Perbaikan',
        'title' => 'Perbaikan Sinkronisasi Lama',
        'description' => null,
        'button_text' => 'Lihat Detail',
        'button_action' => null,
        'button_url' => 'https://diskominfostandi.example.com/detail-lama',
        'background_color' => '#052E16',
        'text_color' => '#FFFFFF',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'is_active' => false,
        'created_by' => $manager->id,
        'updated_by' => $manager->id,
    ]);

    $legacyBanner->targets()->create(['audience' => 'pemohon']);
    $legacyBanner->detail()->create([
        'content' => [
            'system_name' => 'Sistem Informasi',
            'version' => '1.8.2',
            'change_category' => 'Perbaikan',
        ],
        'design_settings' => [
            'palette' => 'green',
            'system_update_layout' => '1',
        ],
    ]);

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('editBanner', $legacyBanner->id)
        ->assertSet('palette', 'green')
        ->assertSet('button_action', 'url')
        ->assertSet('background_color', '#052E16')
        ->assertSee('Banner ini memakai palet lama.', false)
        ->assertSee('Banner lama ini memakai tombol tautan eksternal.', false)
        ->assertSee('URL tombol (HTTP/HTTPS)', false)
        ->assertSee('#052E16', false)
        ->set('system_update_layout', '2')
        ->assertSee('stop-color="#052E16"', false)
        ->assertSee('stop-color="#064E3B"', false)
        ->set('system_update_layout', '1')
        ->call('saveBanner')
        ->assertHasNoErrors();

    $updated = DashboardBanner::with(['detail', 'attachments'])->findOrFail($legacyBanner->id);

    expect($updated->detail->design_settings['palette'])->toBe('green')
        ->and($updated->detail->design_settings['system_update_layout'])->toBe('1')
        ->and($updated->background_color)->toBe('#052E16')
        ->and($updated->text_color)->toBe('#FFFFFF')
        ->and($updated->button_action)->toBe('url')
        ->and($updated->button_url)->toBe('https://diskominfostandi.example.com/detail-lama');

    $updatedColors = $service->update($manager, $updated, systemUpdateBannerData([
        'title' => 'Perbaikan Sinkronisasi Lama',
        'palette' => 'blue',
        'button_text' => null,
        'button_action' => null,
        'button_url' => null,
        'audiences' => ['pemohon'],
    ]));

    expect($updatedColors->detail->design_settings['palette'])->toBe('blue')
        ->and($updatedColors->background_color)
        ->toBe(DashboardBannerService::SYSTEM_UPDATE_PALETTES['blue']['start'])
        ->and($updatedColors->button_action)->toBeNull();
});
