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

function quoteMotivationManager(string $name = 'Budi Santoso'): User
{
    $manager = User::factory()->create(['name' => $name]);
    $manager->assignRole('Change Manager');

    return $manager;
}

function quoteMotivationWav(string $name = 'kutipan.wav'): UploadedFile
{
    $samples = str_repeat("\x00\x00", 800);
    $wav = 'RIFF'.pack('V', 36 + strlen($samples))
        .'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16)
        .'data'.pack('V', strlen($samples)).$samples;

    return UploadedFile::fake()->createWithContent($name, $wav);
}

function quoteMotivationBannerData(array $overrides = []): array
{
    return array_merge([
        'template' => 'quote_motivation',
        'label' => null,
        'title' => null,
        'description' => null,
        'button_text' => null,
        'button_url' => null,
        'button_action' => null,
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#E0E7FF',
        'text_color' => '#1E293B',
        'background_mode' => 'color',
        'gradient_end_color' => null,
        'palette' => null,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
        'content' => [
            'quote_text' => 'Keamanan siber bukanlah sebuah proyek yang memiliki garis akhir. Ini adalah komitmen berkelanjutan yang harus kita jaga setiap hari.',
            'author_name' => 'Tim Keamanan Informasi',
            'author_unit' => 'Diskominfostandi',
        ],
    ], $overrides);
}

function quoteMotivationValidationErrors(callable $callback): array
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

test('Template Quote Motivation dapat dibuat dan detail tersimpan', function () {
    $banner = app(DashboardBannerService::class)->create(
        quoteMotivationManager(),
        quoteMotivationBannerData()
    );

    $fresh = DashboardBanner::with(['detail', 'attachments'])->findOrFail($banner->id);

    expect($fresh->template)->toBe('quote_motivation')
        ->and($fresh->title)->toBe('Keamanan siber bukanlah sebuah proyek yang memiliki garis ak')
        ->and($fresh->button_text)->toBeNull()
        ->and($fresh->button_action)->toBeNull()
        ->and($fresh->background_color)->toBe('#E0E7FF')
        ->and($fresh->detail->content['author_name'])->toBe('Tim Keamanan Informasi')
        ->and($fresh->detail->content['author_unit'])->toBe('Diskominfostandi')
        ->and($fresh->detail->design_settings['background_mode'])->toBe('color')
        ->and($fresh->detail->design_settings['background_attachment_id'])->toBeNull();
});

test('Kutipan dan nama pengutip wajib, unit boleh kosong', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteMotivationManager();

    $errors = quoteMotivationValidationErrors(fn () => $service->create(
        $manager,
        quoteMotivationBannerData([
            'content' => [
                'quote_text' => null,
                'author_name' => 'Tim Keamanan Informasi',
                'author_unit' => 'Diskominfostandi',
            ],
        ])
    ));

    expect($errors)->toHaveKey('content.quote_text');

    $errors = quoteMotivationValidationErrors(fn () => $service->create(
        $manager,
        quoteMotivationBannerData([
            'content' => [
                'quote_text' => 'Kutipan motivasi.',
                'author_name' => null,
                'author_unit' => 'Diskominfostandi',
            ],
        ])
    ));

    expect($errors)->toHaveKey('content.author_name');

    $banner = $service->create($manager, quoteMotivationBannerData([
        'content' => [
            'quote_text' => 'Kutipan tanpa unit.',
            'author_name' => 'Tim Keamanan Informasi',
            'author_unit' => null,
        ],
    ]));

    expect($banner->detail->content)->not->toHaveKey('author_unit');

    $errors = quoteMotivationValidationErrors(fn () => $service->create(
        $manager,
        quoteMotivationBannerData(['background_mode' => 'image'])
    ));

    expect($errors)->toHaveKey('background_image');

    $errors = quoteMotivationValidationErrors(fn () => $service->create(
        $manager,
        quoteMotivationBannerData([
            'audio' => UploadedFile::fake()->createWithContent('palsu.mp3', 'bukan audio asli'),
        ])
    ));

    expect($errors)->toHaveKey('audio');
});

test('Dashboard menampilkan foto profil pembuat atau fallback inisial pembuat', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteMotivationManager('Budi Santoso');

    $banner = $service->create($manager, quoteMotivationBannerData());
    $service->activate($manager, $banner);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('Keamanan siber bukanlah sebuah proyek yang memiliki garis akhir.')
        ->assertSee('Tim Keamanan Informasi')
        ->assertSee('Diskominfostandi')
        ->assertSee('#E0E7FF', false)
        ->assertSee('BS');
});

test('Foto profil pembuat dipakai bila tersedia di disk public', function () {
    Storage::fake('public');
    Storage::disk('public')->put('profile-photos/budi.jpg', 'isi foto');

    $creator = User::factory()->make(['name' => 'Budi Santoso']);
    $creator->setAttribute('profile_photo_path', 'profile-photos/budi.jpg');

    $html = view('components.dashboard.banner-quote-motivation', [
        'content' => [
            'quote_text' => 'Kutipan motivasi.',
            'author_name' => 'Tim Keamanan Informasi',
            'author_unit' => 'Diskominfostandi',
        ],
        'design' => [],
        'backgroundColor' => '#E0E7FF',
        'textColor' => '#1E293B',
        'attachments' => collect(),
        'bannerId' => 999,
        'creator' => $creator,
        'preview' => false,
    ])->render();

    expect($html)->toContain('/storage/profile-photos/budi.jpg');
});

test('Background gambar tersimpan privat dan tampil pada dashboard', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteMotivationManager();

    $banner = $service->create($manager, quoteMotivationBannerData([
        'background_mode' => 'image',
        'background_image' => UploadedFile::fake()->image('latar.jpg', 1200, 800),
    ]));

    $background = $banner->attachments->first();

    expect($banner->detail->design_settings['background_mode'])->toBe('image')
        ->and($banner->detail->design_settings['background_attachment_id'])->toBe($background->id)
        ->and($background->mime_type)->toBe('image/jpeg')
        ->and($background->file_path)->toStartWith('dashboard-banners/attachments/');

    Storage::disk('local')->assertExists($background->file_path);
    Storage::disk('public')->assertMissing($background->file_path);

    $service->activate($manager, $banner);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('object-cover', false)
        ->assertSee(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $background->id,
        ]), false);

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
            'attachment' => $background->id,
        ]))
        ->assertNotFound();
});

test('Audio tersimpan privat, tanpa autoplay, dan hanya untuk audiens berhak', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteMotivationManager();

    $banner = $service->create($manager, quoteMotivationBannerData([
        'audio' => quoteMotivationWav(),
    ]));

    $audio = $banner->attachments->first();

    expect($audio->mime_type)->toBe('audio/x-wav')
        ->and($banner->detail->design_settings['audio_attachment_id'])->toBe($audio->id);

    Storage::disk('local')->assertExists($audio->file_path);
    Storage::disk('public')->assertMissing($audio->file_path);

    $service->activate($manager, $banner);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('data-banner-audio x-ref="audio" preload="none"', false)
        ->assertDontSee('<audio autoplay', false)
        ->assertSee(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $audio->id,
        ]), false);

    $response = $this->actingAs($requester)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $audio->id,
        ]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'audio/x-wav');

    $otherAudienceUser = User::factory()->create();
    $otherAudienceUser->assignRole('Tim Rilis');
    ReleaseTeamMember::factory()->create([
        'user_id' => $otherAudienceUser->id,
        'team_group' => 'jaringan',
        'is_active' => true,
    ]);

    $this->actingAs($otherAudienceUser)
        ->get(route('dashboard-banners.attachments.show', [
            'banner' => $banner->id,
            'attachment' => $audio->id,
        ]))
        ->assertNotFound();
});

test('form Kutipan otomatis mengisi identitas dari profil dan tetap bisa diedit', function () {
    $manager = quoteMotivationManager('Budi Santoso');
    $manager->update([
        'position' => 'Kepala Bidang',
    ]);

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'quote_motivation')
        ->assertSet('content.author_name', 'Budi Santoso')
        ->assertSet('content.author_unit', 'Kepala Bidang')
        ->set('quote_layout', '2')
        ->assertSet('content.author_name', 'Budi Santoso')
        ->assertSet('content.author_unit', 'Kepala Bidang')
        ->set('content.author_name', 'Nama Pengutip Manual')
        ->set('content.author_unit', 'Unit Manual')
        ->assertSet('content.author_name', 'Nama Pengutip Manual')
        ->assertSet('content.author_unit', 'Unit Manual');
});

test('mengedit Kutipan mempertahankan identitas pengutip yang tersimpan', function () {
    $manager = quoteMotivationManager();

    $banner = app(DashboardBannerService::class)->create(
        $manager,
        quoteMotivationBannerData([
            'content' => [
                'quote_text' => 'Kutipan lama.',
                'author_name' => 'Nama Pengutip Lama',
                'author_unit' => 'Unit Lama',
            ],
        ])
    );

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('editBanner', $banner->id)
        ->assertSet('content.author_name', 'Nama Pengutip Lama')
        ->assertSet('content.author_unit', 'Unit Lama');
});
test('Preview form dan dashboard memakai data Quote Motivation yang konsisten', function () {
    $manager = quoteMotivationManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'quote_motivation')
        ->set('content.quote_text', 'Keamanan siber bukanlah sebuah proyek yang memiliki garis akhir.')
        ->set('content.author_name', 'Tim Keamanan Informasi')
        ->set('content.author_unit', 'Diskominfostandi')
        ->assertSee('Keamanan siber bukanlah sebuah proyek yang memiliki garis akhir.')
        ->assertSee('Tim Keamanan Informasi')
        ->assertSee('#D6D6D2', false)
        ->set('audiences', ['pemohon'])
        ->call('saveBanner')
        ->assertHasNoErrors();

    $banner = DashboardBanner::query()
        ->where('template', 'quote_motivation')
        ->firstOrFail();

    expect($banner->detail->content['author_name'])->toBe('Tim Keamanan Informasi');

    app(DashboardBannerService::class)->activate($manager, $banner);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('Keamanan siber bukanlah sebuah proyek yang memiliki garis akhir.')
        ->assertSee('Tim Keamanan Informasi')
        ->assertSee('Diskominfostandi');
});

test('Penggantian gambar latar dan penghapusan banner membersihkan file lama', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteMotivationManager();

    $banner = $service->create($manager, quoteMotivationBannerData([
        'background_mode' => 'image',
        'background_image' => UploadedFile::fake()->image('lama.jpg', 800, 600),
    ]));

    $oldBackground = $banner->attachments->first();
    $oldPath = $oldBackground->file_path;

    $updated = $service->update($manager, $banner, quoteMotivationBannerData([
        'background_mode' => 'image',
        'background_image' => UploadedFile::fake()->image('baru.jpg', 800, 600),
    ]));

    $newBackground = $updated->attachments->first();

    expect($updated->attachments)->toHaveCount(1)
        ->and($updated->detail->design_settings['background_attachment_id'])->toBe($newBackground->id)
        ->and($newBackground->id)->not->toBe($oldBackground->id);

    Storage::disk('local')->assertMissing($oldPath);
    Storage::disk('local')->assertExists($newBackground->file_path);

    $newPath = $newBackground->file_path;

    $service->delete($manager, $updated);

    Storage::disk('local')->assertMissing($newPath);
    expect(DashboardBanner::query()->whereKey($banner->id)->exists())->toBeFalse();
});

test('Template invitation, system update, dan announcement tetap dapat dibuat', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteMotivationManager();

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
        'content' => ['letter_number' => '005/UND/12/2026'],
    ]);

    $systemUpdate = $service->create($manager, [
        'template' => 'system_update',
        'label' => 'Update Sistem',
        'title' => 'Pembaruan Portal Layanan',
        'description' => 'Portal layanan diperbarui dengan antarmuka baru.',
        'button_text' => 'Lihat Detail',
        'button_action' => 'attachments',
        'button_url' => null,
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
        'attachments' => [
            UploadedFile::fake()->createWithContent(
                'catatan-rilis.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
            ),
        ],
    ]);

    $announcement = $service->create($manager, quoteMotivationPengumumanData());

    expect($invitation->template)->toBe('invitation')
        ->and($systemUpdate->template)->toBe('system_update')
        ->and($announcement->template)->toBe('announcement');
});

function quoteMotivationPengumumanData(): array
{
    return [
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
        'content' => ['download_label' => 'Unduh PDF'],
        'download_attachment_index' => 0,
        'attachments' => [
            UploadedFile::fake()->createWithContent(
                'laporan-sla.pdf',
                "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
            ),
        ],
    ];
}
