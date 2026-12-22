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

function announcementManager(): User
{
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    return $manager;
}

function announcementReleaseUser(string $teamGroup = 'aplikasi'): User
{
    $user = User::factory()->create();
    $user->assignRole('Tim Rilis');

    ReleaseTeamMember::factory()->create([
        'user_id' => $user->id,
        'team_group' => $teamGroup,
        'is_active' => true,
    ]);

    return $user;
}

function announcementPdf(string $name = 'laporan-sla.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
    );
}

function announcementBannerData(array $overrides = []): array
{
    return array_merge([
        'template' => 'announcement',
        'label' => 'PENGUMUMAN',
        'title' => 'Tingkat Keberhasilan Implementasi Mencapai 98%.',
        'description' => null,
        'button_text' => 'Lihat Laporan SLA',
        'button_action' => 'attachments',
        'button_url' => null,
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#FAFAFA',
        'text_color' => '#111827',
        'gradient_preset' => 'white',
        'gradient_end_color' => null,
        'palette' => null,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
        'content' => [],

        'attachments' => [announcementPdf()],
    ], $overrides);
}

function announcementValidationErrors(callable $callback): array
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

test('Palet Pengumuman Layout 1 dimulai Putih lalu Hitam dan default Putih', function () {
    expect(array_keys(DashboardBannerService::ANNOUNCEMENT_GRADIENTS))
        ->toBe(['white', 'black', 'indigo_sky', 'blue_violet', 'magenta_violet'])
        ->and(DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT)
        ->toBe('white');

    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $whiteBanner = $service->create($manager, announcementBannerData([
        'announcement_layout' => '1',
        'gradient_preset' => null,
    ]));

    $white = DashboardBanner::with('detail')->findOrFail($whiteBanner->id);

    expect($white->background_color)->toBe('#FAFAFA')
        ->and($white->text_color)->toBe('#111827')
        ->and($white->detail->design_settings['gradient_preset'])->toBe('white');

    $blackBanner = $service->create($manager, announcementBannerData([
        'announcement_layout' => '1',
        'gradient_preset' => 'black',
    ]));

    $black = DashboardBanner::with('detail')->findOrFail($blackBanner->id);

    expect($black->background_color)->toBe('#1A0C13')
        ->and($black->text_color)->toBe('#FFFFFF')
        ->and($black->detail->design_settings['gradient_preset'])->toBe('black');
});

test('Form Pengumuman menggunakan Putih sebagai default dan dapat memilih Hitam', function () {
    $manager = announcementManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'announcement')
        ->assertSet('gradient_preset', 'white')
        ->assertSet('background_color', '#FAFAFA')
        ->assertSet('text_color', '#111827')
        ->set('gradient_preset', 'black')
        ->assertSet('background_color', '#1A0C13')
        ->assertSet('text_color', '#FFFFFF');
});
test('Template Pengumuman dapat dibuat dan detail tersimpan', function () {
    $banner = app(DashboardBannerService::class)->create(
        announcementManager(),
        announcementBannerData()
    );

    $fresh = DashboardBanner::with(['detail', 'attachments'])->findOrFail($banner->id);

    expect($fresh->template)->toBe('announcement')
        ->and($fresh->label)->toBe('PENGUMUMAN')
        ->and($fresh->title)->toBe('Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->and($fresh->background_color)->toBe('#FAFAFA')
        ->and($fresh->detail->design_settings['gradient_preset'])->toBe('white');

    Storage::disk('local')->assertExists($fresh->attachments->first()->file_path);
    Storage::disk('public')->assertMissing($fresh->attachments->first()->file_path);
});

test('Field wajib Pengumuman divalidasi', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $cases = [
        'title' => ['title' => ''],
        'button_text' => ['button_text' => null],
        'button_action' => ['button_action' => null, 'button_url' => null],
        'gradient_preset' => ['gradient_preset' => 'tidak-valid'],

        'button_url' => ['button_url' => 'javascript:alert(1)'],
    ];

    foreach ($cases as $expectedKey => $overrides) {
        $errors = announcementValidationErrors(
            fn () => $service->create($manager, announcementBannerData($overrides))
        );

        expect($errors)->toHaveKey($expectedKey);
    }
});

test('Label Pengumuman otomatis ditetapkan untuk kedua layout', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    foreach (['1', '2'] as $layout) {
        $data = announcementBannerData([
            'announcement_layout' => $layout,
            'title' => 'Pengujian label otomatis Layout '.$layout,
        ]);

        unset($data['label']);

        $banner = $service->create($manager, $data);

        expect($banner->label)->toBe('PENGUMUMAN');
    }
});

test('Tombol utama Pengumuman memakai satu lampiran tanpa target unduhan khusus', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $banner = $service->create($manager, announcementBannerData([
        'attachments' => [announcementPdf('laporan-sla.pdf')],
    ]));

    $fresh = DashboardBanner::with(['detail', 'attachments'])->findOrFail($banner->id);

    expect($fresh->button_action)->toBe('attachments')
        ->and($fresh->button_url)->toBeNull()
        ->and($fresh->attachments)->toHaveCount(1)
        ->and($fresh->attachments->first()->original_name)->toBe('laporan-sla.pdf');
});

test('Pengumuman menolak lebih dari satu lampiran saat dibuat', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $errors = announcementValidationErrors(
        fn () => $service->create($manager, announcementBannerData([
            'attachments' => [
                announcementPdf('pertama.pdf'),
                announcementPdf('kedua.pdf'),
            ],
        ]))
    );

    expect($errors)->toHaveKey('attachments');
});

test('Pemilik Tim Rilis tidak dapat preview lampiran banner personal sebelum aktif', function () {
    $owner = announcementReleaseUser();
    $manager = announcementManager();
    $service = app(DashboardBannerService::class);

    $banner = $service->create($manager, announcementBannerData());
    $banner->forceFill(['owner_user_id' => $owner->id])->save();

    $attachment = $banner->attachments->first();

    expect($banner->is_active)->toBeFalse();

    $this->actingAs($owner)->get(
        route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ])
    )->assertNotFound();
});

test('Tim Rilis dapat membuka lampiran banner aktif yang ditujukan kepadanya', function () {
    $owner = announcementReleaseUser();
    $manager = announcementManager();
    $service = app(DashboardBannerService::class);

    $banner = $service->create($manager, announcementBannerData([
        'audiences' => ['aplikasi'],
    ]));
    $banner->forceFill(['owner_user_id' => $owner->id])->save();
    $service->activate($manager, $banner);

    $attachment = $banner->attachments->first();

    $response = $this->actingAs($owner)->get(
        route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ])
    );

    $response->assertOk();

    expect((string) $response->headers->get('Content-Disposition'))
        ->toContain('inline');
});

test('Tim Rilis dari grup lain tidak dapat membuka lampiran banner audiens lain', function () {
    $owner = announcementReleaseUser('aplikasi');
    $otherMember = announcementReleaseUser('jaringan');
    $manager = announcementManager();
    $service = app(DashboardBannerService::class);

    $banner = $service->create($manager, announcementBannerData([
        'audiences' => ['aplikasi'],
    ]));
    $banner->forceFill(['owner_user_id' => $owner->id])->save();
    $service->activate($manager, $banner);

    $attachment = $banner->attachments->first();

    $this->actingAs($otherMember)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ]))
        ->assertNotFound();
});

test('Change Manager dapat preview lampiran banner milik Tim Rilis', function () {
    $owner = announcementReleaseUser();
    $manager = announcementManager();
    $service = app(DashboardBannerService::class);

    $banner = $service->create($manager, announcementBannerData());
    $banner->forceFill(['owner_user_id' => $owner->id])->save();

    $attachment = $banner->attachments->first();

    $response = $this->actingAs($manager)->get(
        route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
        ])
    );

    $response->assertOk();

    expect((string) $response->headers->get('Content-Disposition'))
        ->toContain('inline');
});

test('Aksi unduh hanya mengakses lampiran milik banner tersebut', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $banner = $service->create($manager, announcementBannerData());
    $service->activate($manager, $banner);

    $otherBanner = $service->create($manager, announcementBannerData([
        'title' => 'Pencapaian Lain Mencapai 95%.',
    ]));
    $service->activate($manager, $otherBanner);

    $attachment = $banner->attachments->first();

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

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

    $this->actingAs($requester)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $otherBanner->id,
            'attachment' => $attachment->id,
            'download' => 1,
        ]))
        ->assertNotFound();
});

test('Pengguna yang tidak berhak tidak dapat mengakses lampiran Pengumuman', function () {
    $service = app(DashboardBannerService::class);
    $banner = $service->create(announcementManager(), announcementBannerData());
    $service->activate(User::query()->findOrFail($banner->created_by), $banner);

    $attachment = $banner->attachments->first();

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
            'download' => 1,
        ]))
        ->assertNotFound();
});

test('Dashboard menampilkan Pengumuman dengan satu lampiran melalui tombol utama', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $banner = $service->create($manager, announcementBannerData([
        'button_action' => 'attachments',
        'button_url' => null,
        'attachments' => [
            announcementPdf('ringkasan.pdf'),
        ],
    ]));

    $service->activate($manager, $banner);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $attachment = $banner->attachments->first();

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('PENGUMUMAN')
        ->assertSee('Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->assertSee('Lihat Laporan SLA')
        ->assertSee('ringkasan.pdf')
        ->assertSee('Unduh')
        ->assertSee(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $attachment->id,
            'download' => 1,
        ]), false);
});

test('Update Pengumuman dapat mengganti satu lampiran', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $banner = $service->create($manager, announcementBannerData([
        'attachments' => [announcementPdf('pertama.pdf')],
    ]));

    $oldAttachment = $banner->attachments->first();

    $service->update($manager, $banner, announcementBannerData([
        'remove_attachment_ids' => [$oldAttachment->id],
        'attachments' => [announcementPdf('pengganti.pdf')],
    ]));

    $fresh = DashboardBanner::with(['detail', 'attachments'])->findOrFail($banner->id);

    expect($fresh->attachments->pluck('original_name')->all())
        ->toBe(['pengganti.pdf']);
});

test('Update Pengumuman menolak lampiran kedua jika file lama tidak dihapus', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $banner = $service->create($manager, announcementBannerData([
        'attachments' => [announcementPdf('pertama.pdf')],
    ]));

    $errors = announcementValidationErrors(
        fn () => $service->update($manager, $banner, announcementBannerData([
            'attachments' => [announcementPdf('kedua.pdf')],
        ]))
    );

    expect($errors)->toHaveKey('attachments')
        ->and($banner->fresh()->attachments()->count())->toBe(1);
});

test('Form Pengumuman membuat banner dengan tombol utama dan lampiran', function () {
    $manager = announcementManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'announcement')
        ->assertSet('label', 'PENGUMUMAN')
        ->assertSet('button_text', null)
        ->assertSet('button_action', 'attachments')
        ->assertDontSee('Aksi Unduh Laporan')
        ->assertDontSee('Label aksi unduh')
        ->set('button_text', 'Lihat Lampiran')
        ->set('title', 'Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->set('attachments', [announcementPdf('laporan-sla.pdf')])
        ->set('audiences', ['pemohon'])
        ->call('saveBanner')
        ->assertHasNoErrors()
        ->assertSet('showForm', false);

    $banner = DashboardBanner::with(['detail', 'attachments'])
        ->where('template', 'announcement')
        ->where('title', 'Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->firstOrFail();

    expect($banner->button_action)->toBe('attachments')
        ->and($banner->button_url)->toBeNull()
        ->and($banner->attachments)->toHaveCount(1)
        ->and($banner->detail->design_settings['gradient_preset'])->toBe('white');
});

test('Preview form Pengumuman memakai renderer Pengumuman', function () {
    $manager = announcementManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'announcement')
        ->set('title', 'Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->assertSee('Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->assertSee('Lihat Lampiran')
        ->assertDontSee('Unduh PDF')
        ->assertSee('#FAFAFA', false)
        ->assertSee('#111827', false)
        ->assertSee('bg-slate-900', false);
});

test('Layout 2 Pengumuman tersimpan dan tetap terpilih saat diedit', function () {
    $manager = announcementManager();

    $banner = app(DashboardBannerService::class)->create(
        $manager,
        announcementBannerData([
            'announcement_layout' => '2',
            'announcement_line_preset' => 'purple',
        ])
    );

    $fresh = DashboardBanner::with('detail')->findOrFail($banner->id);

    expect($fresh->background_color)->toBe('#FAFAFA')
        ->and($fresh->text_color)->toBe('#0F172A')
        ->and($fresh->detail->design_settings['announcement_layout'])->toBe('2')
        ->and($fresh->detail->design_settings['announcement_line_preset'])->toBe('purple');

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('editBanner', $fresh->id)
        ->assertSet('announcement_layout', '2')
        ->assertSet('announcement_line_preset', 'purple')
        ->assertSet('template', 'announcement');
});

test('Preview Pengumuman Layout 2 merender ornamen pita dan warna putih', function () {
    $manager = announcementManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'announcement')
        ->set('announcement_layout', '2')
        ->set('title', 'Pengumuman Layout Dua')
        ->assertSee('Pengumuman Layout Dua')
        ->assertSee('M -30 260', false)
        ->assertSee('#f2f4f7', false)
        ->assertSee('#FAFAFA', false)
        ->assertSee('#0F172A', false)
        ->assertSee('Lihat Lampiran')
        ->assertDontSee('Unduh PDF');
});
test('Preview Pengumuman Layout 2 mengikuti warna ornamen yang dipilih tanpa mengubah latar putih', function () {
    $manager = announcementManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'announcement')
        ->set('announcement_layout', '2')
        ->set('announcement_line_preset', 'purple')
        ->set('title', 'Preview Warna Ornamen')
        ->assertSee('Warna garis ornamen pita')
        ->assertSee('stroke="#DDD6FE"', false)
        ->assertSee('background-color: #FAFAFA', false)
        ->assertSee('color: #0F172A', false);
});

test('Warna garis lama Pengumuman Layout 2 tetap dikenali saat diedit', function () {
    $manager = announcementManager();

    foreach ([
        'indigo' => '#C7D2FE',
        'magenta' => '#F5D0FE',
    ] as $preset => $hex) {
        $banner = DashboardBanner::create([
            'template' => 'announcement',
            'label' => 'PENGUMUMAN',
            'title' => 'Pengumuman Lama '.$preset,
            'description' => null,
            'button_text' => 'Lihat Lampiran',
            'button_action' => 'attachments',
            'button_url' => null,
            'background_color' => '#FAFAFA',
            'text_color' => '#0F172A',
            'starts_at' => null,
            'ends_at' => null,
            'position' => 0,
            'is_active' => false,
            'created_by' => $manager->id,
            'updated_by' => $manager->id,
        ]);

        $banner->targets()->create(['audience' => 'pemohon']);
        $banner->detail()->create([
            'content' => null,
            'design_settings' => [
                'gradient_preset' => 'white',
                'announcement_layout' => '2',
                'announcement_line_preset' => $preset,
            ],
        ]);

        $fresh = $banner->fresh(['detail']);

        expect($fresh->detail->design_settings['announcement_line_preset'])
            ->toBe($preset);

        Livewire::actingAs($manager)
            ->test(Index::class)
            ->call('editBanner', $fresh->id)
            ->assertSet('announcement_line_preset', $preset)
            ->assertSee('Banner ini memakai warna ornamen lama.', false)
            ->assertSee('stroke="'.$hex.'"', false);
    }
});

test('Pengumuman baru menolak gradasi dan warna ornamen lama', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    foreach (array_keys(DashboardBannerService::ANNOUNCEMENT_LEGACY_GRADIENTS) as $preset) {
        $errors = announcementValidationErrors(
            fn () => $service->create($manager, announcementBannerData([
                'gradient_preset' => $preset,
            ]))
        );

        expect($errors)->toHaveKey('gradient_preset');
    }

    foreach (array_keys(DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LEGACY_LINE_COLORS) as $preset) {
        $errors = announcementValidationErrors(
            fn () => $service->create($manager, announcementBannerData([
                'announcement_layout' => '2',
                'announcement_line_preset' => $preset,
            ]))
        );

        expect($errors)->toHaveKey('announcement_line_preset');
    }

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('Pengumuman lama mempertahankan gradasi, warna ornamen, dan tautan saat diedit', function () {
    $manager = announcementManager();

    $legacyBanner = DashboardBanner::create([
        'template' => 'announcement',
        'label' => 'PENGUMUMAN',
        'title' => 'Pengumuman Lama',
        'description' => null,
        'button_text' => 'Lihat Lampiran',
        'button_action' => null,
        'button_url' => 'https://diskominfostandi.example.com/pengumuman-lama',
        'background_color' => '#FAFAFA',
        'text_color' => '#0F172A',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'is_active' => false,
        'created_by' => $manager->id,
        'updated_by' => $manager->id,
    ]);

    $legacyBanner->targets()->create(['audience' => 'pemohon']);
    $legacyBanner->detail()->create([
        'content' => null,
        'design_settings' => [
            'gradient_preset' => 'purple_blue',
            'announcement_layout' => '2',
            'announcement_line_preset' => 'indigo',
        ],
    ]);

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('editBanner', $legacyBanner->id)
        ->assertSet('gradient_preset', 'purple_blue')
        ->assertSet('announcement_line_preset', 'indigo')
        ->assertSet('button_action', 'url')
        ->assertSee('Banner ini memakai gradasi pengumuman lama.', false)
        ->assertSee('Banner ini memakai warna ornamen lama.', false)
        ->assertSee('Banner lama ini memakai tombol tautan eksternal.', false)
        ->assertSee('stroke="#C7D2FE"', false)
        ->call('saveBanner')
        ->assertHasNoErrors();

    $updated = DashboardBanner::with('detail')->findOrFail($legacyBanner->id);

    expect($updated->detail->design_settings['gradient_preset'])->toBe('purple_blue')
        ->and($updated->detail->design_settings['announcement_layout'])->toBe('2')
        ->and($updated->detail->design_settings['announcement_line_preset'])->toBe('indigo')
        ->and($updated->background_color)->toBe('#FAFAFA')
        ->and($updated->text_color)->toBe('#0F172A')
        ->and($updated->button_action)->toBe('url')
        ->and($updated->button_url)->toBe('https://diskominfostandi.example.com/pengumuman-lama');
});

test('Template invitation dan system update tetap dapat dibuat', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $invitation = $service->create($manager, [
        'template' => 'invitation',
        'label' => 'Undangan Rapat',
        'title' => 'Rapat Koordinasi Layanan TI',
        'description' => 'Menghadiri rapat koordinasi layanan TI triwulan IV.',
        'button_text' => 'Lihat Undangan',
        'button_action' => 'url',
        'button_url' => 'https://diskominfostandi.example.com/undangan',
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#7F1D1D',
        'gradient_end_color' => '#9A3412',
        'text_color' => '#FFFFFF',
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
        'content' => [
            'letter_number' => '005/UND/12/2026',
        ],
    ]);

    $systemUpdate = $service->create($manager, [
        'template' => 'system_update',
        'label' => 'Update Sistem',
        'title' => 'Pembaruan Portal Layanan',
        'description' => 'Portal layanan diperbarui dengan antarmuka baru.',
        'button_text' => 'Lihat Detail',
        'button_action' => 'attachments',
        'button_url' => null,
        'attachments' => [announcementPdf('catatan-rilis.pdf')],
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#0B2A5B',
        'text_color' => '#FFFFFF',
        'palette' => 'blue',
        'gradient_end_color' => null,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
        'content' => [],
    ]);

    expect($invitation->template)->toBe('invitation')
        ->and($invitation->description)->toBeNull()
        ->and($invitation->detail->content['letter_number'])->toBe('005/UND/12/2026')
        ->and($systemUpdate->template)->toBe('system_update')
        ->and($systemUpdate->description)->toBeNull()
        ->and($systemUpdate->detail->design_settings['palette'])->toBe('blue');
});
