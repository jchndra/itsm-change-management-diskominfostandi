<?php

use App\Livewire\DashboardBanners\Index;
use App\Models\DashboardBanner;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function structuredBannerManager(): User
{
    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    return $manager;
}

test('Change Manager membuat banner undangan dari form', function () {
    $manager = structuredBannerManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'invitation')
        ->set('title', 'Rapat Koordinasi Layanan')
        ->set('description', 'Undangan rapat koordinasi layanan TI.')
        ->set('button_text', 'Lihat Undangan')
        ->set('button_url', 'https://diskominfostandi.example.com/undangan')
        ->set('content.letter_number', '010/UND/12/2026')
        ->set('content.event_date', 'Senin, 8 Desember 2026')
        ->set('content.location', 'Aula Diskominfostandi')
        ->set('audiences', ['pemohon'])
        ->call('saveBanner')
        ->assertHasNoErrors()
        ->assertSet('showForm', false);

    $banner = DashboardBanner::query()
        ->where('title', 'Rapat Koordinasi Layanan')
        ->firstOrFail();

    expect($banner->template)->toBe('invitation')
        ->and($banner->button_action)->toBe('url')
        ->and($banner->button_url)->toBe('https://diskominfostandi.example.com/undangan')
        ->and($banner->detail->content['letter_number'])->toBe('010/UND/12/2026')
        ->and($banner->detail->design_settings['background_end'])->toBe('#9A3412');

    expect($banner->targets()->pluck('audience')->all())->toBe(['pemohon']);
});

test('Change Manager membuat banner system update dengan palet pilihan', function () {
    $manager = structuredBannerManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'system_update')
        ->set('palette', 'purple')
        ->set('title', 'Pembaruan Portal Layanan')
        ->set('description', 'Portal layanan diperbarui dengan antarmuka baru.')
        ->set('button_enabled', true)
        ->set('button_url', 'https://diskominfostandi.example.com/catatan-rilis')
        ->set('audiences', ['pemohon'])
        ->call('saveBanner')
        ->assertHasNoErrors();

    $banner = DashboardBanner::query()
        ->where('title', 'Pembaruan Portal Layanan')
        ->firstOrFail();

    expect($banner->template)->toBe('system_update')
        ->and($banner->label)->toBe('Update Sistem')
        ->and($banner->background_color)->toBe('#3B0764')
        ->and($banner->button_text)->toBe('Lihat Detail')
        ->and($banner->button_action)->toBe('url')
        ->and($banner->detail->design_settings['palette'])->toBe('purple');
});

test('Mengganti template di form mereset data template sebelumnya', function () {
    $manager = structuredBannerManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'system_update')
        ->set('palette', 'teal')
        ->set('content.system_name', 'Sistem Lama')
        ->set('button_enabled', true)
        ->set('button_action', 'attachments')
        ->set('template', 'invitation')
        ->assertSet('label', null)
        ->assertSet('palette', 'blue')
        ->assertSet('content.system_name', null)
        ->assertSet('content.letter_number', null)
        ->assertSet('button_action', 'url')
        ->assertSet('button_text', 'Lihat Undangan')
        ->assertSet('button_url', null)
        ->assertSet('background_color', '#7F1D1D')
        ->assertSet('gradient_end_color', '#9A3412');
});

test('Form edit memuat detail banner terstruktur', function () {
    $manager = structuredBannerManager();

    $banner = app(DashboardBannerService::class)->create($manager, [
        'template' => 'system_update',
        'label' => 'Perbaikan',
        'title' => 'Perbaikan Sinkronisasi',
        'description' => 'Sinkronisasi data diperbaiki.',
        'button_text' => 'Lihat Detail',
        'button_action' => 'url',
        'button_url' => 'https://diskominfostandi.example.com/detail',
        'background_color' => '#0B2A5B',
        'text_color' => '#FFFFFF',
        'palette' => 'green',
        'content' => [
            'system_name' => 'Sistem Informasi',
            'version' => '1.8.2',
            'change_category' => 'Perbaikan',
        ],
        'gradient_end_color' => null,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
    ]);

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('editBanner', $banner->id)
        ->assertSet('template', 'system_update')
        ->assertSet('palette', 'green')
        ->assertSet('button_enabled', true)
        ->assertSet('button_action', 'url')
        ->assertSet('content.system_name', 'Sistem Informasi')
        ->assertSet('content.version', '1.8.2')
        ->assertSet('label', 'Perbaikan');
});
