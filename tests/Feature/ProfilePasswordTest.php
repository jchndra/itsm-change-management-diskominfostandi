<?php

use App\Livewire\Profile;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function profilePasswordUser(array $attributes = []): User
{
    $user = User::factory()->create(array_merge([
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ], $attributes));

    $user->assignRole('Pemohon');

    return $user;
}

test('kata sandi baru 11 karakter ditolak dengan pesan minimal 12 karakter', function () {
    $user = profilePasswordUser();
    $oldHash = $user->password;

    $component = Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('current_password', 'kata-sandi-lama')
        ->set('password', 'KucingOren#')
        ->set('password_confirmation', 'KucingOren#')
        ->call('updatePassword')
        ->assertHasErrors(['password']);

    expect($component->errors()->first('password'))->toBe('Kata sandi baru minimal 12 karakter.')
        ->and($user->fresh()->password)->toBe($oldHash)
        ->and($component->get('current_password'))->toBe('')
        ->and($component->get('password'))->toBe('')
        ->and($component->get('password_confirmation'))->toBe('');
});

test('kata sandi baru 12 karakter diterima dan tidak menyimpan kata sandi di log atau output', function () {
    $user = profilePasswordUser(['must_change_password' => true]);
    $oldHash = $user->password;
    $newPassword = 'KucingOren#2';

    expect(mb_strlen($newPassword))->toBe(12);

    $component = Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('current_password', 'kata-sandi-lama')
        ->set('password', $newPassword)
        ->set('password_confirmation', $newPassword)
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertDispatched('password-updated')
        ->assertDispatched('password-form-reset')
        ->assertSet('current_password', '')
        ->assertSet('password', '')
        ->assertSet('password_confirmation', '');

    $activity = Activity::query()
        ->where('log_name', 'account')
        ->where('subject_type', User::class)
        ->where('subject_id', $user->id)
        ->latest('id')
        ->first();

    expect($user->fresh()->password)->not->toBe($oldHash)
        ->and(Hash::check($newPassword, $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->must_change_password)->toBeFalse()
        ->and($activity)->not->toBeNull()
        ->and(data_get($activity->properties, 'event'))->toBe('password_changed')
        ->and($activity->description)->toBe('Kata sandi diganti.')
        ->and(json_encode($activity->properties))->not->toContain($newPassword)
        ->and($activity->description)->not->toContain($newPassword)
        ->and($component->html())->not->toContain($newPassword);
});

test('perubahan kata sandi tidak valid ditolak tanpa mengubah hash dan mengosongkan kolom', function (
    string $currentPassword,
    string $newPassword,
    string $confirmation,
    string $errorField,
    string $errorMessage,
) {
    $user = profilePasswordUser();
    $oldHash = $user->password;

    $component = Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('current_password', $currentPassword)
        ->set('password', $newPassword)
        ->set('password_confirmation', $confirmation)
        ->call('updatePassword')
        ->assertHasErrors([$errorField]);

    expect($component->errors()->first($errorField))->toBe($errorMessage)
        ->and($user->fresh()->password)->toBe($oldHash)
        ->and($component->get('current_password'))->toBe('')
        ->and($component->get('password'))->toBe('')
        ->and($component->get('password_confirmation'))->toBe('');
})->with([
    'kata sandi saat ini salah' => [
        'kata-sandi-salah',
        'KucingOren#2',
        'KucingOren#2',
        'current_password',
        'Kata sandi saat ini salah.',
    ],
    'kata sandi baru sama dengan kata sandi saat ini' => [
        'kata-sandi-lama',
        'kata-sandi-lama',
        'kata-sandi-lama',
        'password',
        'Kata sandi baru harus berbeda dari kata sandi saat ini.',
    ],
    'konfirmasi kata sandi tidak cocok' => [
        'kata-sandi-lama',
        'KucingOren#2',
        'KucingOren#3',
        'password',
        'Konfirmasi kata sandi tidak cocok.',
    ],
]);

test('semua kolom kosong menampilkan pesan wajib isi berbahasa Indonesia', function () {
    $user = profilePasswordUser();

    $component = Livewire::actingAs($user)
        ->test(Profile::class)
        ->call('updatePassword')
        ->assertHasErrors(['current_password', 'password', 'password_confirmation']);

    expect($component->errors()->first('current_password'))->toBe('Kata sandi saat ini wajib diisi.')
        ->and($component->errors()->first('password'))->toBe('Kata sandi baru wajib diisi.')
        ->and($component->errors()->first('password_confirmation'))->toBe('Konfirmasi kata sandi wajib diisi.')
        ->and($component->get('current_password'))->toBe('')
        ->and($component->get('password'))->toBe('')
        ->and($component->get('password_confirmation'))->toBe('');
});

test('rate limiter membatasi lima percobaan ganti kata sandi per menit per pengguna', function () {
    $user = profilePasswordUser();
    $oldHash = $user->password;
    RateLimiter::clear('profile-password-update|'.$user->id);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $component = Livewire::actingAs($user)
            ->test(Profile::class)
            ->set('current_password', 'kata-sandi-salah')
            ->set('password', 'KucingOren#2')
            ->set('password_confirmation', 'KucingOren#2')
            ->call('updatePassword')
            ->assertHasErrors(['current_password']);

        expect($component->errors()->first('current_password'))->toBe('Kata sandi saat ini salah.');
    }

    $component = Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('current_password', 'kata-sandi-lama')
        ->set('password', 'KucingOren#2')
        ->set('password_confirmation', 'KucingOren#2')
        ->call('updatePassword')
        ->assertHasErrors(['current_password']);

    expect($component->errors()->first('current_password'))
        ->toBe('Terlalu banyak percobaan. Coba lagi beberapa saat lagi.')
        ->and($user->fresh()->password)->toBe($oldHash)
        ->and($component->get('current_password'))->toBe('')
        ->and($component->get('password'))->toBe('')
        ->and($component->get('password_confirmation'))->toBe('');
});

test('pengguna wajib ganti kata sandi menyelesaikan alur lewat request HTTP nyata ke update Livewire', function () {
    $user = profilePasswordUser(['must_change_password' => true]);
    $newPassword = 'KucingOren#2';
    $this->actingAs($user);

    $snapshot = json_encode(Livewire::test(Profile::class)->snapshot);

    $response = $this->withHeaders(['X-Livewire' => true])
        ->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [
                    'current_password' => 'kata-sandi-lama',
                    'password' => $newPassword,
                    'password_confirmation' => $newPassword,
                ],
                'calls' => [[
                    'path' => '',
                    'method' => 'updatePassword',
                    'params' => [],
                ]],
            ]],
        ])
        ->assertOk();

    expect($user->fresh()->must_change_password)->toBeFalse()
        ->and(Hash::check($newPassword, $user->fresh()->password))->toBeTrue()
        ->and($response->getContent())->not->toContain($newPassword)
        ->and($response->json('components.0.snapshot'))->toContain('"current_password":""')
        ->and($response->json('components.0.snapshot'))->toContain('"password":""')
        ->and($response->json('components.0.snapshot'))->toContain('"password_confirmation":""');
});

test('peringatan wajib ganti kata sandi hanya muncul sekali di halaman Profil setelah dialihkan', function () {
    $user = profilePasswordUser(['must_change_password' => true]);

    $response = $this->actingAs($user)
        ->followingRedirects()
        ->get(route('change-requests.index'))
        ->assertOk()
        ->assertSee('Anda harus mengganti kata sandi sementara terlebih dahulu.');

    $warning = 'Anda harus mengganti kata sandi sementara terlebih dahulu.';

    expect(substr_count($response->getContent(), $warning))->toBe(1);
});

test('markup formulir keamanan memuat tombol ikon mata, syarat minimal, meter, dan tanpa wire:model live', function () {
    $user = profilePasswordUser();

    $response = $this->actingAs($user)->get(route('profile.show'))->assertOk();

    $html = $response->getContent();

    expect(substr_count($html, 'aria-label="Tampilkan kata sandi"'))->toBe(3)
        ->and($html)->toContain('aria-controls="current_password"')
        ->and($html)->toContain('aria-controls="password"')
        ->and($html)->toContain('aria-controls="password_confirmation"')
        ->and($html)->toContain('Minimal 12 karakter')
        ->and($html)->toContain('data-password-meter')
        ->and($html)->toContain('Meter ini hanya saran. Yang wajib: minimal 12 karakter dan berbeda dari kata sandi saat ini.')
        ->and($html)->not->toContain('wire:model.live')
        ->and($html)->not->toContain('wire:model.blur');
});
