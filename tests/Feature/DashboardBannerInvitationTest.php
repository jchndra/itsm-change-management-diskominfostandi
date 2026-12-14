<?php

use App\Models\DashboardBanner;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function invitationTestManager(): User
{
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    return $manager;
}

function invitationTestPdf(string $name = 'undangan.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
    );
}

function invitationTestDocx(string $name = 'lampiran.docx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'banner-docx-');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString(
        '[Content_Types].xml',
        '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        .'<Override PartName="/word/document.xml" '
        .'ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>'
    );
    $zip->addFromString(
        'word/document.xml',
        '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        .'<w:body/></w:document>'
    );
    $zip->close();

    $content = file_get_contents($path);
    unlink($path);

    return UploadedFile::fake()->createWithContent($name, $content);
}

function invitationBannerData(array $overrides = []): array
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

test('Change Manager dapat membuat banner undangan lengkap', function () {
    $banner = app(DashboardBannerService::class)->create(
        invitationTestManager(),
        invitationBannerData()
    );

    expect($banner->template)->toBe('invitation')
        ->and($banner->title)->toBe('Rapat Koordinasi Layanan TI')
        ->and($banner->description)->toBe('Menghadiri rapat koordinasi layanan TI triwulan IV.')
        ->and($banner->button_action)->toBe('url')
        ->and($banner->button_text)->toBe('Lihat Undangan')
        ->and($banner->button_url)->toBe('https://diskominfostandi.example.com/undangan')
        ->and($banner->background_color)->toBe('#7F1D1D')
        ->and($banner->text_color)->toBe('#FFFFFF')
        ->and($banner->highlight_text)->toBeNull()
        ->and($banner->quote_text)->toBeNull();

    expect($banner->detail)->not->toBeNull()
        ->and($banner->detail->content['letter_number'])->toBe('005/UND/12/2026')
        ->and($banner->detail->content['organizer'])->toBe('Bidang Layanan TI')
        ->and($banner->detail->design_settings['background_end'])->toBe('#9A3412');
});

test('Undangan mewajibkan isi tombol dan tujuan tombol', function () {
    $errors = [];

    try {
        app(DashboardBannerService::class)->create(
            invitationTestManager(),
            invitationBannerData([
                'description' => null,
                'button_text' => null,
                'button_action' => null,
                'button_url' => null,
            ])
        );
    } catch (ValidationException $exception) {
        $errors = $exception->errors();
    }

    expect($errors)->toHaveKeys(['description', 'button_text', 'button_action'])
        ->and(DashboardBanner::query()->count())->toBe(0);
});

test('Tombol undangan tidak boleh mencampur tautan dan lampiran', function () {
    expect(fn () => app(DashboardBannerService::class)->create(
        invitationTestManager(),
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => 'https://example.com/masih-ada-url',
            'attachments' => [invitationTestPdf()],
        ])
    ))->toThrow(ValidationException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('Tujuan lampiran undangan wajib memiliki lampiran', function () {
    expect(fn () => app(DashboardBannerService::class)->create(
        invitationTestManager(),
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => null,
        ])
    ))->toThrow(ValidationException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('Undangan mendukung banyak lampiran privat dengan posisi berurutan', function () {
    $banner = app(DashboardBannerService::class)->create(
        invitationTestManager(),
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => null,
            'attachments' => [
                invitationTestPdf('surat-undangan.pdf'),
                invitationTestDocx('lampiran-rapat.docx'),
                invitationTestPdf('notulen.pdf'),
            ],
        ])
    );

    expect($banner->attachments)->toHaveCount(3)
        ->and($banner->attachments->pluck('position')->all())->toBe([1, 2, 3])
        ->and($banner->button_action)->toBe('attachments');

    foreach ($banner->attachments as $attachment) {
        expect($attachment->file_path)->toStartWith('dashboard-banners/attachments/')
            ->and($attachment->file_size)->toBeGreaterThan(0);

        Storage::disk('local')->assertExists($attachment->file_path);
        Storage::disk('public')->assertMissing($attachment->file_path);
    }
});

test('Lampiran menolak ekstensi dan MIME aktual yang tidak sesuai', function () {
    expect(fn () => app(DashboardBannerService::class)->create(
        invitationTestManager(),
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => null,
            'attachments' => [
                invitationTestPdf('dokumen.exe'),
            ],
        ])
    ))->toThrow(ValidationException::class);

    expect(fn () => app(DashboardBannerService::class)->create(
        invitationTestManager(),
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => null,
            'attachments' => [
                UploadedFile::fake()->createWithContent('dokumen.pdf', '<html>bukan pdf</html>'),
            ],
        ])
    ))->toThrow(ValidationException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('Jumlah lampiran dibatasi sepuluh file', function () {
    $attachments = [];

    for ($index = 1; $index <= 11; $index++) {
        $attachments[] = invitationTestPdf("lampiran-{$index}.pdf");
    }

    expect(fn () => app(DashboardBannerService::class)->create(
        invitationTestManager(),
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => null,
            'attachments' => $attachments,
        ])
    ))->toThrow(ValidationException::class);

    expect(DashboardBanner::query()->count())->toBe(0);
});

test('Lampiran lama dapat dihapus dan file bersih setelah update', function () {
    $service = app(DashboardBannerService::class);
    $manager = invitationTestManager();

    $banner = $service->create(
        $manager,
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => null,
            'attachments' => [
                invitationTestPdf('pertama.pdf'),
                invitationTestPdf('kedua.pdf'),
            ],
        ])
    );

    $first = $banner->attachments->first();
    $second = $banner->attachments->last();

    $updated = $service->update(
        $manager,
        $banner,
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => null,
            'remove_attachment_ids' => [$first->id],
        ])
    );

    expect($updated->attachments)->toHaveCount(1)
        ->and($updated->attachments->first()->id)->toBe($second->id);

    $this->assertDatabaseMissing('dashboard_banner_attachments', ['id' => $first->id]);
    Storage::disk('local')->assertMissing($first->file_path);
    Storage::disk('local')->assertExists($second->file_path);
});

test('Memperbarui banner quote lama ke undangan membersihkan media dan teks lama', function () {
    $service = app(DashboardBannerService::class);
    $manager = invitationTestManager();

    $oldImagePath = 'dashboard-banners/kutipan-lama.jpg';
    $oldAudioPath = 'dashboard-banners/kutipan-lama.mp3';

    Storage::disk('local')->put($oldImagePath, 'gambar lama');
    Storage::disk('local')->put($oldAudioPath, 'audio lama');

    $legacyBanner = DashboardBanner::create([
        'template' => 'quote',
        'title' => 'Kutipan Lama',
        'description' => 'Kutipan yang tidak boleh terbawa.',
        'quote_text' => 'Kutipan lama yang harus dibersihkan.',
        'button_text' => null,
        'button_url' => null,
        'background_color' => '#1D4ED8',
        'text_color' => '#FFFFFF',
        'image_path' => $oldImagePath,
        'audio_path' => $oldAudioPath,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'is_active' => false,
        'created_by' => $manager->id,
        'updated_by' => $manager->id,
    ]);

    $legacyBanner->targets()->create(['audience' => 'pemohon']);

    $updated = $service->update(
        $manager,
        $legacyBanner,
        invitationBannerData()
    );

    expect($updated->template)->toBe('invitation')
        ->and($updated->image_path)->toBeNull()
        ->and($updated->audio_path)->toBeNull()
        ->and($updated->quote_text)->toBeNull()
        ->and($updated->detail->content['letter_number'])->toBe('005/UND/12/2026');

    Storage::disk('local')->assertMissing($oldImagePath);
    Storage::disk('local')->assertMissing($oldAudioPath);
});

test('Undangan tidak dapat diubah ke template lama', function () {
    $service = app(DashboardBannerService::class);
    $manager = invitationTestManager();

    $banner = $service->create(
        $manager,
        invitationBannerData([
            'button_action' => 'attachments',
            'button_url' => null,
            'attachments' => [invitationTestPdf('lampiran.pdf')],
        ])
    );

    $attachment = $banner->attachments->first();

    expect(fn () => $service->update($manager, $banner, [
        'template' => 'standard',
        'label' => 'Informasi',
        'title' => 'Banner Standard Baru',
        'description' => 'Kembali ke template lama.',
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

    expect($banner->template)->toBe('invitation')
        ->and($banner->detail)->not->toBeNull()
        ->and($banner->attachments)->toHaveCount(1);

    $this->assertDatabaseHas('dashboard_banner_details', [
        'dashboard_banner_id' => $banner->id,
    ]);

    Storage::disk('local')->assertExists($attachment->file_path);
});
