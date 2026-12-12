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
        'button_action' => 'url',
        'button_url' => 'https://diskominfostandi.example.com/laporan-sla',
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#4338CA',
        'text_color' => '#FFFFFF',
        'gradient_preset' => 'purple_blue',
        'gradient_end_color' => null,
        'palette' => null,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
        'content' => [
            'download_label' => 'Unduh PDF',
        ],
        'download_attachment_index' => 0,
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

test('Template Pengumuman dapat dibuat dan detail tersimpan', function () {
    $banner = app(DashboardBannerService::class)->create(
        announcementManager(),
        announcementBannerData()
    );

    $fresh = DashboardBanner::with(['detail', 'attachments'])->findOrFail($banner->id);

    expect($fresh->template)->toBe('announcement')
        ->and($fresh->label)->toBe('PENGUMUMAN')
        ->and($fresh->title)->toBe('Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->and($fresh->background_color)->toBe('#4338CA')
        ->and($fresh->detail->content['download_label'])->toBe('Unduh PDF')
        ->and($fresh->detail->design_settings['gradient_preset'])->toBe('purple_blue')
        ->and($fresh->detail->design_settings['download_attachment_id'])
        ->toBe($fresh->attachments->first()->id);

    Storage::disk('local')->assertExists($fresh->attachments->first()->file_path);
    Storage::disk('public')->assertMissing($fresh->attachments->first()->file_path);
});

test('Field wajib Pengumuman divalidasi', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $cases = [
        'label' => ['label' => null],
        'title' => ['title' => ''],
        'button_text' => ['button_text' => null],
        'button_action' => ['button_action' => null, 'button_url' => null],
        'gradient_preset' => ['gradient_preset' => 'tidak-valid'],
        'content.download_label' => [
            'content' => ['download_label' => null],
        ],
        'download_attachment_id' => [
            'download_attachment_index' => null,
            'attachments' => [],
        ],
        'button_url' => ['button_url' => 'javascript:alert(1)'],
    ];

    foreach ($cases as $expectedKey => $overrides) {
        $errors = announcementValidationErrors(
            fn () => $service->create($manager, announcementBannerData($overrides))
        );

        expect($errors)->toHaveKey($expectedKey);
    }
});

test('Dua aksi Pengumuman memiliki tujuan independen', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $urlBanner = $service->create($manager, announcementBannerData([
        'title' => 'Pencapaian Akses Layanan Mencapai 97%.',
    ]));

    expect($urlBanner->button_action)->toBe('url')
        ->and($urlBanner->button_url)->toBe('https://diskominfostandi.example.com/laporan-sla')
        ->and($urlBanner->detail->design_settings['download_attachment_id'])
        ->toBe($urlBanner->attachments->first()->id);

    $attachmentsBanner = $service->create($manager, announcementBannerData([
        'title' => 'Pencapaian Kepuasan Pengguna Mencapai 96%.',
        'button_action' => 'attachments',
        'button_url' => null,
        'attachments' => [
            announcementPdf('ringkasan.pdf'),
            announcementPdf('laporan-sla-lengkap.pdf'),
        ],
        'download_attachment_index' => 1,
    ]));

    $secondAttachment = $attachmentsBanner->attachments->get(1);

    expect($attachmentsBanner->button_action)->toBe('attachments')
        ->and($attachmentsBanner->button_url)->toBeNull()
        ->and($attachmentsBanner->detail->design_settings['download_attachment_id'])
        ->toBe($secondAttachment->id);
});

test('Pemilik Tim Rilis dapat preview lampiran banner miliknya sebelum aktif', function () {
    $owner = announcementReleaseUser();

    $banner = app(DashboardBannerService::class)->create(
        $owner,
        announcementBannerData()
    );

    $attachment = $banner->attachments->first();

    expect($banner->owner_user_id)->toBe($owner->id)
        ->and($banner->is_active)->toBeFalse();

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

test('Tim Rilis lain tidak dapat preview lampiran banner milik anggota lain', function () {
    $owner = announcementReleaseUser('aplikasi');
    $otherMember = announcementReleaseUser('aplikasi');

    $banner = app(DashboardBannerService::class)->create(
        $owner,
        announcementBannerData()
    );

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

    $banner = app(DashboardBannerService::class)->create(
        $owner,
        announcementBannerData()
    );

    $attachment = $banner->attachments->first();
    $manager = announcementManager();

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

test('Dashboard menampilkan Pengumuman dengan kedua aksi', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $banner = $service->create($manager, announcementBannerData([
        'button_action' => 'attachments',
        'button_url' => null,
        'attachments' => [
            announcementPdf('ringkasan.pdf'),
            announcementPdf('laporan-sla-lengkap.pdf'),
        ],
        'download_attachment_index' => 1,
    ]));
    $service->activate($manager, $banner);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $downloadAttachment = $banner->attachments->get(1);

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('PENGUMUMAN')
        ->assertSee('Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->assertSee('Lihat Laporan SLA')
        ->assertSee('Unduh PDF')
        ->assertSee('#4338CA', false)
        ->assertSee(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $downloadAttachment->id,
            'download' => 1,
        ]), false);
});

test('Update Pengumuman dapat mengganti file unduhan dan menolak penghapusan target', function () {
    $service = app(DashboardBannerService::class);
    $manager = announcementManager();

    $banner = $service->create($manager, announcementBannerData([
        'attachments' => [
            announcementPdf('pertama.pdf'),
            announcementPdf('kedua.pdf'),
        ],
        'download_attachment_index' => 1,
    ]));

    $downloadId = $banner->detail->design_settings['download_attachment_id'];

    $errors = announcementValidationErrors(fn () => $service->update(
        $manager,
        $banner,
        announcementBannerData([
            'download_attachment_index' => null,
            'download_attachment_id' => $downloadId,
            'remove_attachment_ids' => [$downloadId],
            'attachments' => [],
        ])
    ));

    expect($errors)->toHaveKey('download_attachment_id');

    $updated = $service->update($manager, $banner, announcementBannerData([
        'button_action' => 'attachments',
        'button_url' => null,
        'download_attachment_index' => 0,
        'download_attachment_id' => null,
        'attachments' => [announcementPdf('pengganti.pdf')],
    ]));

    $replacement = $updated->attachments
        ->firstWhere('original_name', 'pengganti.pdf');

    expect($replacement)->not->toBeNull()
        ->and($updated->detail->design_settings['download_attachment_id'])
        ->toBe($replacement->id);
});

test('Form Pengumuman membuat banner dengan dua aksi independen', function () {
    $manager = announcementManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'announcement')
        ->assertSet('label', 'PENGUMUMAN')
        ->assertSet('button_text', 'Lihat Laporan SLA')
        ->assertSet('button_action', 'url')
        ->assertSet('content.download_label', 'Unduh PDF')
        ->set('title', 'Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->set('button_url', 'https://diskominfostandi.example.com/laporan-sla')
        ->set('attachments', [announcementPdf('laporan-sla.pdf')])
        ->set('download_target', 'new-0')
        ->set('audiences', ['pemohon'])
        ->call('saveBanner')
        ->assertHasNoErrors()
        ->assertSet('showForm', false);

    $banner = DashboardBanner::query()
        ->where('template', 'announcement')
        ->where('title', 'Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->firstOrFail();

    expect($banner->button_action)->toBe('url')
        ->and($banner->detail->design_settings['download_attachment_id'])
        ->toBe($banner->attachments->first()->id)
        ->and($banner->detail->design_settings['gradient_preset'])->toBe('purple_blue');
});

test('Preview form Pengumuman memakai renderer Pengumuman', function () {
    $manager = announcementManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'announcement')
        ->set('title', 'Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->assertSee('Tingkat Keberhasilan Implementasi Mencapai 98%.')
        ->assertSee('Lihat Laporan SLA')
        ->assertSee('Unduh PDF')
        ->assertSee('#4338CA', false);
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
        'button_action' => 'url',
        'button_url' => 'https://diskominfostandi.example.com/catatan-rilis',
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
        ->and($invitation->detail->content['letter_number'])->toBe('005/UND/12/2026')
        ->and($systemUpdate->template)->toBe('system_update')
        ->and($systemUpdate->detail->design_settings['palette'])->toBe('blue');
});
