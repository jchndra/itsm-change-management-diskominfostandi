<?php

use App\Models\DashboardBannerAttachment;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function attachmentPreviewBanner(string $template, string $buttonText): array
{
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $isSystemUpdate = $template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE;

    $banner = app(DashboardBannerService::class)->create(
        $manager,
        array_merge([
            'template' => $template,
            'label' => $isSystemUpdate ? 'Update Sistem' : 'Undangan Rapat',
            'title' => 'Judul Banner Pratinjau',
            'description' => $isSystemUpdate ? null : 'Deskripsi undangan.',
            'button_text' => $buttonText,
            'button_action' => 'attachments',
            'button_url' => null,
            'background_color' => $isSystemUpdate ? '#FAFAFA' : '#7F1D1D',
            'text_color' => $isSystemUpdate ? '#111827' : '#FFFFFF',
            'palette' => $isSystemUpdate ? 'white' : null,
            'system_update_layout' => $isSystemUpdate ? '1' : null,
            'gradient_end_color' => $isSystemUpdate ? null : '#9A3412',
            'starts_at' => null,
            'ends_at' => null,
            'position' => 0,
            'audiences' => ['pemohon'],
            'content' => $isSystemUpdate
                ? [
                    'system_name' => 'Portal Layanan',
                    'version' => '2.4.0',
                    'change_category' => 'Peningkatan antarmuka',
                ]
                : [
                    'event_date' => 'Senin, 8 Desember 2026',
                    'event_time' => '09.00 WIB',
                    'location' => 'Aula Diskominfostandi',
                ],
            'attachments' => [
                UploadedFile::fake()->createWithContent(
                    'catatan-rilis.pdf',
                    "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n"
                ),
            ],
        ])
    );

    return [$banner, $banner->attachments()->firstOrFail()];
}

/**
 * @param  Collection<int, DashboardBannerAttachment>  $attachments
 */
function renderBannerAttachmentButton(
    Collection $attachments,
    int $bannerId,
    string $buttonText,
    string $variant,
): string {
    return Blade::render(
        '<x-dashboard.banner-button :text="$text" action="attachments" :attachments="$attachments" :banner-id="$bannerId" :variant="$variant" />',
        [
            'text' => $buttonText,
            'attachments' => $attachments,
            'bannerId' => $bannerId,
            'variant' => $variant,
        ]
    );
}

test('tombol System Update membuka popup pratinjau dokumen langsung seperti undangan', function () {
    [$banner, $attachment] = attachmentPreviewBanner(
        DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
        'Lihat Detail'
    );

    $previewUrl = route('dashboard-banners.attachments.show', [
        'banner' => $banner->id,
        'attachment' => $attachment->id,
    ]);

    $html = renderBannerAttachmentButton(
        $banner->attachments,
        $banner->id,
        'Lihat Detail',
        'system-light'
    );

    expect($html)
        ->toContain('aria-label="Pratinjau dokumen pembaruan sistem"')
        ->toContain('Pratinjau dokumen pembaruan sistem')
        ->toContain('Tutup pratinjau dokumen pembaruan sistem')
        ->toContain('href="'.$previewUrl.'?download=1"')
        ->toContain('<iframe src="'.$previewUrl.'"')
        ->toContain('catatan-rilis.pdf')
        ->not->toContain('Daftar lampiran banner')
        ->not->toContain('Daftar lampiran');
});

test('tombol Undangan tetap memakai popup pratinjau dokumen undangan', function () {
    [$banner, $attachment] = attachmentPreviewBanner(
        DashboardBannerService::TEMPLATE_INVITATION,
        'Lihat Undangan'
    );

    $previewUrl = route('dashboard-banners.attachments.show', [
        'banner' => $banner->id,
        'attachment' => $attachment->id,
    ]);

    $html = renderBannerAttachmentButton(
        $banner->attachments,
        $banner->id,
        'Lihat Undangan',
        'invitation'
    );

    expect($html)
        ->toContain('aria-label="Pratinjau undangan"')
        ->toContain('Pratinjau dokumen undangan')
        ->toContain('Tutup pratinjau undangan')
        ->toContain('<iframe src="'.$previewUrl.'"');
});
