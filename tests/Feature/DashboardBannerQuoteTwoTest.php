<?php

use App\Livewire\DashboardBanners\Index;
use App\Models\DashboardBanner;
use App\Models\User;
use App\Services\DashboardBannerService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function quoteTwoManager(string $name = 'Budi Santoso'): User
{
    $manager = User::factory()->create(['name' => $name]);
    $manager->assignRole('Change Manager');

    return $manager;
}

function quoteTwoBannerData(array $overrides = []): array
{
    return array_merge([
        'template' => 'quote_2',
        'label' => null,
        'title' => null,
        'description' => null,
        'button_text' => null,
        'button_url' => null,
        'button_action' => null,
        'highlight_text' => null,
        'quote_text' => null,
        'background_color' => '#FDFBF5',
        'text_color' => '#16283C',
        'quote2_accent_preset' => 'gold',
        'gradient_end_color' => null,
        'palette' => null,
        'starts_at' => null,
        'ends_at' => null,
        'position' => 0,
        'audiences' => ['pemohon'],
        'content' => [
            'quote2_text' => 'Perubahan yang terencana menjaga layanan tetap andal bagi masyarakat.',
            'quote2_author_name' => 'Kepala Dinas',
            'quote2_author_unit' => 'Diskominfostandi Kota Bekasi',
        ],
    ], $overrides);
}

function quoteTwoValidationErrors(callable $callback): array
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

test('Template quote_2 tersedia dan dapat disimpan dengan detail spesifik', function () {
    expect(DashboardBannerService::TEMPLATES)
        ->toContain(DashboardBannerService::TEMPLATE_QUOTE_TWO);

    $banner = app(DashboardBannerService::class)->create(
        quoteTwoManager(),
        quoteTwoBannerData()
    );

    $fresh = DashboardBanner::with('detail')->findOrFail($banner->id);

    expect($fresh->template)->toBe('quote_2')
        ->and($fresh->title)->toBe('Perubahan yang terencana menjaga layanan tetap andal bagi ma')
        ->and($fresh->background_color)->toBe('#FDFBF5')
        ->and($fresh->text_color)->toBe('#16283C')
        ->and($fresh->button_text)->toBeNull()
        ->and($fresh->button_action)->toBeNull()
        ->and($fresh->detail->content['quote2_text'])
        ->toBe('Perubahan yang terencana menjaga layanan tetap andal bagi masyarakat.')
        ->and($fresh->detail->content['quote2_author_name'])->toBe('Kepala Dinas')
        ->and($fresh->detail->content['quote2_author_unit'])->toBe('Diskominfostandi Kota Bekasi')
        ->and($fresh->detail->content)->not->toHaveKey('quote_text')
        ->and($fresh->detail->design_settings['quote2_accent_preset'])->toBe('gold');
});

test('Teks kutipan dan nama jabatan wajib, instansi opsional', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteTwoManager();

    $errors = quoteTwoValidationErrors(fn () => $service->create(
        $manager,
        quoteTwoBannerData([
            'content' => [
                'quote2_text' => null,
                'quote2_author_name' => 'Kepala Dinas',
                'quote2_author_unit' => 'Diskominfostandi Kota Bekasi',
            ],
        ])
    ));

    expect($errors)->toHaveKey('content.quote2_text');

    $errors = quoteTwoValidationErrors(fn () => $service->create(
        $manager,
        quoteTwoBannerData([
            'content' => [
                'quote2_text' => 'Kutipan dua.',
                'quote2_author_name' => null,
                'quote2_author_unit' => 'Diskominfostandi Kota Bekasi',
            ],
        ])
    ));

    expect($errors)->toHaveKey('content.quote2_author_name');

    $banner = $service->create($manager, quoteTwoBannerData([
        'content' => [
            'quote2_text' => 'Kutipan tanpa instansi.',
            'quote2_author_name' => 'Kepala Dinas',
            'quote2_author_unit' => null,
        ],
    ]));

    expect($banner->detail->content)->not->toHaveKey('quote2_author_unit');

    $errors = quoteTwoValidationErrors(fn () => $service->create(
        $manager,
        quoteTwoBannerData(['quote2_accent_preset' => 'tidak-valid'])
    ));

    expect($errors)->toHaveKey('quote2_accent_preset');
});

test('Dashboard menampilkan inisial pembuat banner, bukan penonton', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteTwoManager('Budi Santoso');

    $banner = $service->create($manager, quoteTwoBannerData());
    $service->activate($manager, $banner);

    $requester = User::factory()->create(['name' => 'Citra Lestari']);
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('Perubahan yang terencana menjaga layanan tetap andal bagi masyarakat.')
        ->assertSee('Kepala Dinas')
        ->assertSee('Diskominfostandi Kota Bekasi')
        ->assertSee('#FDFBF5', false)
        ->assertSee('#B9975B', false)
        ->assertSee('BS');
});

test('Foto profil pembuat dipakai bila tersedia di disk public', function () {
    Storage::fake('public');
    Storage::disk('public')->put('profile-photos/budi.jpg', 'isi foto');

    $creator = User::factory()->make(['name' => 'Budi Santoso']);
    $creator->setAttribute('profile_photo_path', 'profile-photos/budi.jpg');

    $html = view('components.dashboard.banner-quote-two', [
        'content' => [
            'quote2_text' => 'Kutipan dua.',
            'quote2_author_name' => 'Kepala Dinas',
            'quote2_author_unit' => 'Diskominfostandi Kota Bekasi',
        ],
        'design' => ['quote2_accent_preset' => 'gold'],
        'backgroundColor' => '#FDFBF5',
        'textColor' => '#16283C',
        'creator' => $creator,
        'preview' => false,
    ])->render();

    expect($html)->toContain('/storage/profile-photos/budi.jpg')
        ->and($html)->toContain('#B9975B');
});

test('Preview form dan dashboard konsisten untuk Kutipan Layout 2', function () {
    $manager = quoteTwoManager();

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('createBanner')
        ->set('template', 'quote_motivation')
        ->assertSee('Kutipan')
        ->assertSee('Layout 1')
        ->assertSee('Layout 2')
        ->set('quote_layout', '2')
        ->assertSet('quote2_accent_preset', 'gold')
        ->set('content.quote_text', 'Perubahan yang terencana menjaga layanan tetap andal bagi masyarakat.')
        ->set('content.author_name', 'Kepala Dinas')
        ->set('content.author_unit', 'Diskominfostandi Kota Bekasi')
        ->set('quote2_accent_preset', 'bronze')
        ->assertSee('Perubahan yang terencana menjaga layanan tetap andal bagi masyarakat.')
        ->assertSee('Kepala Dinas')
        ->assertSee('#A97142', false)
        ->set('audiences', ['pemohon'])
        ->call('saveBanner')
        ->assertHasNoErrors();

    $banner = DashboardBanner::query()
        ->where('template', 'quote_motivation')
        ->firstOrFail();

    expect($banner->detail->design_settings['quote_layout'])->toBe('2')
        ->and($banner->detail->design_settings['quote2_accent_preset'])->toBe('bronze')
        ->and($banner->detail->content['quote_text'])
        ->toBe('Perubahan yang terencana menjaga layanan tetap andal bagi masyarakat.');

    app(DashboardBannerService::class)->activate($manager, $banner);

    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertSee('Perubahan yang terencana menjaga layanan tetap andal bagi masyarakat.')
        ->assertSee('Diskominfostandi Kota Bekasi')
        ->assertSee('#A97142', false);
});

test('Pengguna tanpa izin tidak dapat mengelola banner quote_2', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $this->actingAs($requester)
        ->get(route('dashboard-banners.index'))
        ->assertForbidden();

    expect(fn () => app(DashboardBannerService::class)->create(
        $requester,
        quoteTwoBannerData()
    ))->toThrow(AuthorizationException::class);
});

test('Edit dan hapus banner quote_2 bekerja', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteTwoManager();

    $banner = $service->create($manager, quoteTwoBannerData());

    $updated = $service->update($manager, $banner, quoteTwoBannerData([
        'quote2_accent_preset' => 'antique_gold',
        'content' => [
            'quote2_text' => 'Kutipan dua hasil suntingan.',
            'quote2_author_name' => 'Kepala Bidang',
            'quote2_author_unit' => 'Bidang Layanan TI',
        ],
    ]));

    expect($updated->detail->content['quote2_text'])->toBe('Kutipan dua hasil suntingan.')
        ->and($updated->detail->content['quote2_author_name'])->toBe('Kepala Bidang')
        ->and($updated->detail->design_settings['quote2_accent_preset'])->toBe('antique_gold');

    $service->delete($manager, $updated);

    expect(DashboardBanner::query()->whereKey($banner->id)->exists())->toBeFalse();
});

test('Mode gambar latar quote_2 merender tag img yang tertutup dengan benar', function () {
    $html = view('components.dashboard.banner-quote-two', [
        'content' => [
            'quote2_text' => 'Kutipan dengan gambar latar.',
            'quote2_author_name' => 'Kepala Dinas',
            'quote2_author_unit' => 'Diskominfostandi Kota Bekasi',
        ],
        'design' => [
            'quote2_accent_preset' => 'gold',
            'background_mode' => 'image',
        ],
        'backgroundColor' => '#FDFBF5',
        'textColor' => '#16283C',
        'backgroundImageUrl' => 'https://example.test/banner-latar.jpg',
        'preview' => false,
    ])->render();

    expect($html)->toMatch(
        '/<img\s+src="https:\/\/example\.test\/banner-latar\.jpg"[^>]*class="[^"]*object-cover"[^>]*>/'
    );
});

test('Edit banner quote_2 mempertahankan warna latar dan teks yang tersimpan', function () {
    $service = app(DashboardBannerService::class);
    $manager = quoteTwoManager();

    $banner = $service->create($manager, quoteTwoBannerData([
        'background_color' => '#112233',
        'text_color' => '#F8FAFC',
        'quote2_accent_preset' => 'bronze',
        'content' => [
            'quote2_text' => 'Kutipan awal.',
            'quote2_author_name' => 'Kepala Dinas',
            'quote2_author_unit' => 'Diskominfostandi Kota Bekasi',
        ],
    ]));

    Livewire::actingAs($manager)
        ->test(Index::class)
        ->call('editBanner', $banner->id)
        ->assertSet('background_color', '#112233')
        ->assertSet('text_color', '#F8FAFC')
        ->assertSet('quote2_accent_preset', 'bronze')
        ->set('content.quote_text', 'Kutipan setelah diedit.')
        ->set('content.author_name', 'Kepala Dinas')
        ->call('saveBanner')
        ->assertHasNoErrors();

    $fresh = $banner->fresh();

    expect($fresh->background_color)->toBe('#112233')
        ->and($fresh->text_color)->toBe('#F8FAFC')
        ->and($fresh->detail->content['quote2_text'])->toBe('Kutipan setelah diedit.')
        ->and($fresh->detail->design_settings['quote2_accent_preset'])->toBe('bronze');
});

test('Template quote_motivation tetap dapat dibuat tanpa tertukar dengan quote_2', function () {
    $banner = app(DashboardBannerService::class)->create(
        quoteTwoManager(),
        [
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
                'quote_text' => 'Kutipan motivasi.',
                'author_name' => 'Tim Keamanan Informasi',
                'author_unit' => 'Diskominfostandi',
            ],
        ]
    );

    expect($banner->template)->toBe('quote_motivation')
        ->and($banner->detail->content['quote_text'])->toBe('Kutipan motivasi.')
        ->and($banner->detail->content)->not->toHaveKey('quote2_text');
});
