<?php

use App\Livewire\Profile;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function profilePhotoUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'is_active' => true,
    ], $attributes));
}

function profilePhotoAnimatedGif(): string
{
    $staticGif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true);
    $headerAndColorTable = substr($staticGif, 0, 19);
    $frameDescriptorAndData = substr($staticGif, 27, 14);
    $loopExtension = "\x21\xFF\x0BNETSCAPE2.0\x03\x01\x00\x00\x00";
    $graphicControlExtension = "\x21\xF9\x04\x00\x0A\x00\x00\x00";

    return $headerAndColorTable
        .$loopExtension
        .$graphicControlExtension.$frameDescriptorAndData
        .$graphicControlExtension.$frameDescriptorAndData
        ."\x3B";
}

function profilePhotoGifFrameCount(string $bytes): int
{
    $length = strlen($bytes);

    if ($length < 13 || substr($bytes, 0, 6) !== 'GIF89a') {
        return 0;
    }

    $position = 13;
    $packed = ord($bytes[10]);

    if (($packed & 0x80) !== 0) {
        $position += 3 * (2 ** (($packed & 0x07) + 1));
    }

    $frames = 0;

    while ($position < $length) {
        $block = ord($bytes[$position]);

        if ($block === 0x3B) {
            break;
        }

        if ($block === 0x21) {
            $position += 2;

            while ($position < $length) {
                $blockSize = ord($bytes[$position]);
                $position++;

                if ($blockSize === 0) {
                    break;
                }

                $position += $blockSize;
            }

            continue;
        }

        if ($block === 0x2C) {
            $frames++;
            $imagePacked = ord($bytes[$position + 9]);
            $position += 10;

            if (($imagePacked & 0x80) !== 0) {
                $position += 3 * (2 ** (($imagePacked & 0x07) + 1));
            }

            $position++;
            while ($position < $length) {
                $blockSize = ord($bytes[$position]);
                $position++;

                if ($blockSize === 0) {
                    break;
                }

                $position += $blockSize;
            }

            continue;
        }

        break;
    }

    return $frames;
}

test('upload foto profil menerima JPG JPEG PNG WEBP dan GIF yang valid', function (string $filename, string $expectedExtension) {
    Storage::fake('public');
    $user = profilePhotoUser();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image($filename, 64, 48))
        ->assertHasNoErrors()
        ->assertRedirect(route('profile.show'));

    $path = $user->fresh()->profile_photo_path;

    expect($path)
        ->not->toBeNull()
        ->toStartWith('profile-photos/'.$user->id.'/')
        ->toEndWith('.'.$expectedExtension)
        ->and(Storage::disk('public')->exists($path))->toBeTrue();
})->with([
    ['foto.jpg', 'jpg'],
    ['foto.jpeg', 'jpg'],
    ['foto.png', 'png'],
    ['foto.webp', 'webp'],
    ['foto.gif', 'gif'],
]);

test('GIF animasi tetap tersimpan dan tampil sebagai animasi', function () {
    Storage::fake('public');
    $user = profilePhotoUser();
    $animatedGif = profilePhotoAnimatedGif();

    expect(profilePhotoGifFrameCount($animatedGif))->toBe(2);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->createWithContent('animasi.gif', $animatedGif))
        ->assertHasNoErrors();

    $path = $user->fresh()->profile_photo_path;
    $storedContent = Storage::disk('public')->get($path);

    expect($storedContent)
        ->toBe($animatedGif)
        ->and(profilePhotoGifFrameCount($storedContent))->toBe(2);
});

test('upload dengan ekstensi palsu atau MIME tidak sesuai ditolak', function () {
    Storage::fake('public');
    $user = profilePhotoUser();
    $sourcePng = UploadedFile::fake()->image('sumber.png', 32, 32);
    $pngContent = file_get_contents($sourcePng->getRealPath());

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->createWithContent('foto.jpg', $pngContent))
        ->assertHasErrors('profile_photo')
        ->assertSee('Ekstensi file tidak sesuai dengan format foto sebenarnya.');

    expect($user->fresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('validasi menolak klaim MIME yang tidak sesuai dengan isi file', function () {
    $sourcePng = UploadedFile::fake()->image('sumber.png', 16, 16);
    $file = new UploadedFile($sourcePng->getRealPath(), 'foto.png', 'image/jpeg', null, true);

    $this->expectException(ValidationException::class);
    $this->expectExceptionMessage('Jenis MIME file tidak sesuai dengan format foto sebenarnya.');

    app(ProfilePhotoService::class)->validateUpload($file);
});

test('upload file palsu dengan ekstensi gambar ditolak', function () {
    Storage::fake('public');
    $user = profilePhotoUser();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->createWithContent('foto.jpg', 'bukan gambar asli'))
        ->assertHasErrors('profile_photo')
        ->assertSee('Format foto tidak didukung. Gunakan file JPG, JPEG, PNG, WEBP, atau GIF.');

    expect($user->fresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('upload SVG dan PDF ditolak', function (string $filename, string $content) {
    Storage::fake('public');
    $user = profilePhotoUser();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->createWithContent($filename, $content))
        ->assertHasErrors('profile_photo')
        ->assertSee('Format foto tidak didukung. Gunakan file JPG, JPEG, PNG, WEBP, atau GIF.');

    expect($user->fresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'SVG' => ['gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>'],
    'PDF' => ['dokumen.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF"],
]);

test('upload foto lebih dari 5 MB ditolak', function () {
    Storage::fake('public');
    $user = profilePhotoUser();
    $sourceJpeg = UploadedFile::fake()->image('sumber.jpg', 16, 16);
    $jpegContent = file_get_contents($sourceJpeg->getRealPath());
    $oversizedContent = $jpegContent.str_repeat("\0", (5 * 1024 * 1024) + 1);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->createWithContent('besar.jpg', $oversizedContent))
        ->assertHasErrors('profile_photo')
        ->assertSee('Ukuran foto maksimal 5 MB.');

    expect($user->fresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('mengganti foto profil menyimpan file baru lalu menghapus file lama', function () {
    Storage::fake('public');
    $user = profilePhotoUser();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image('lama.jpg', 40, 40))
        ->assertHasNoErrors();

    $oldPath = $user->fresh()->profile_photo_path;

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image('baru.png', 48, 48))
        ->assertHasNoErrors();

    $newPath = $user->fresh()->profile_photo_path;

    expect($newPath)
        ->not->toBe($oldPath)
        ->toEndWith('.png')
        ->and(Storage::disk('public')->exists($newPath))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse();
});

test('menghapus foto profil mengosongkan database menghapus file dan mengembalikan inisial', function () {
    Storage::fake('public');
    $user = profilePhotoUser(['name' => 'Budi Santoso']);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image('foto.jpg', 40, 40))
        ->assertHasNoErrors();

    $user->refresh();
    $oldPath = $user->profile_photo_path;
    $photoUrl = $user->profilePhotoUrl();

    expect($photoUrl)->not->toBeNull();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->call('removeProfilePhoto')
        ->assertHasNoErrors()
        ->assertRedirect(route('profile.show'));

    expect($user->fresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse();

    $this->actingAs($user->fresh())
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('BS')
        ->assertDontSee($photoUrl);
});

test('menghapus foto saat belum ada foto berhasil', function () {
    Storage::fake('public');
    $user = profilePhotoUser();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->call('removeProfilePhoto')
        ->assertHasNoErrors()
        ->assertRedirect(route('profile.show'));

    expect($user->fresh()->profile_photo_path)->toBeNull();
});

test('menghapus foto saat file sudah hilang tetap berhasil', function () {
    Storage::fake('public');
    $user = profilePhotoUser();
    $missingPath = 'profile-photos/'.$user->id.'/hilang.jpg';
    $user->forceFill(['profile_photo_path' => $missingPath])->save();

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->call('removeProfilePhoto')
        ->assertHasNoErrors()
        ->assertRedirect(route('profile.show'));

    expect($user->fresh()->profile_photo_path)->toBeNull();
});

test('file foto hilang menampilkan fallback inisial', function () {
    Storage::fake('public');
    $user = profilePhotoUser(['name' => 'Siti Aminah']);
    $user->forceFill(['profile_photo_path' => 'profile-photos/'.$user->id.'/hilang.jpg'])->save();

    $avatarHtml = view('components.user-avatar', [
        'user' => $user,
        'name' => $user->name,
    ])->render();
    $legacyAvatarHtml = view('components.user-avatar', [
        'name' => 'Budi Santoso',
    ])->render();

    expect($user->profilePhotoUrl())->toBeNull()
        ->and($avatarHtml)->toContain('SA')->not->toContain('<img')
        ->and($legacyAvatarHtml)->toContain('BS')->not->toContain('<img');

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('SA')
        ->assertDontSee('/storage/profile-photos/'.$user->id.'/hilang.jpg');
});

test('pengguna hanya dapat mengganti dan menghapus fotonya sendiri', function () {
    Storage::fake('public');
    $userA = profilePhotoUser(['name' => 'Ani']);
    $userB = profilePhotoUser(['name' => 'Bambang']);

    Livewire::actingAs($userB)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image('bambang.jpg', 24, 24))
        ->assertHasNoErrors();

    $userB->refresh();
    $otherPath = $userB->profile_photo_path;
    $otherContent = Storage::disk('public')->get($otherPath);

    Livewire::actingAs($userA)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image('ani.jpg', 24, 24))
        ->assertHasNoErrors();

    expect($userB->fresh()->profile_photo_path)->toBe($otherPath)
        ->and(Storage::disk('public')->exists($otherPath))->toBeTrue()
        ->and(Storage::disk('public')->get($otherPath))->toBe($otherContent)
        ->and($userA->fresh()->profile_photo_path)->not->toBe($otherPath);

    Livewire::actingAs($userA)
        ->test(Profile::class)
        ->call('removeProfilePhoto')
        ->assertHasNoErrors();

    expect($userA->fresh()->profile_photo_path)->toBeNull()
        ->and($userB->fresh()->profile_photo_path)->toBe($otherPath)
        ->and(Storage::disk('public')->exists($otherPath))->toBeTrue();
});

test('penghapusan tidak menyentuh file yang bukan dikelola fitur foto profil', function () {
    Storage::fake('public');
    $userA = profilePhotoUser();
    $userB = profilePhotoUser();

    Storage::disk('public')->put('banner/penting.jpg', 'isi penting');
    $userBPath = 'profile-photos/'.$userB->id.'/milik-bambang.jpg';
    Storage::disk('public')->put($userBPath, 'isi foto bambang');

    $userA->forceFill(['profile_photo_path' => $userBPath])->save();

    Livewire::actingAs($userA)
        ->test(Profile::class)
        ->call('removeProfilePhoto')
        ->assertHasNoErrors();

    expect($userA->fresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->exists($userBPath))->toBeTrue();

    $userA->forceFill(['profile_photo_path' => 'banner/penting.jpg'])->save();

    Livewire::actingAs($userA)
        ->test(Profile::class)
        ->call('removeProfilePhoto')
        ->assertHasNoErrors();

    expect($userA->fresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->exists('banner/penting.jpg'))->toBeTrue();
});

test('navbar dan halaman profil memakai foto yang sama dan kembali ke inisial setelah dihapus', function () {
    Storage::fake('public');
    $user = profilePhotoUser(['name' => 'Budi Santoso']);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image('foto.jpg', 48, 48))
        ->assertHasNoErrors();

    $user->refresh();
    $photoUrl = $user->profilePhotoUrl();

    $profileHtml = $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->getContent();

    expect($photoUrl)->not->toBeNull()
        ->and(substr_count($profileHtml, $photoUrl))->toBe(2);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->call('removeProfilePhoto')
        ->assertHasNoErrors();

    $this->actingAs($user->fresh())
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSee('BS')
        ->assertDontSee($photoUrl);
});

test('daftar pengguna super admin memakai foto profil yang sama', function () {
    Storage::fake('public');
    $this->seed(PermissionSeeder::class);

    $superAdmin = profilePhotoUser(['name' => 'Super Admin']);
    $superAdmin->assignRole('Super Admin');

    $managedUser = profilePhotoUser(['name' => 'Budi Santoso']);
    Livewire::actingAs($managedUser)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image('budi.jpg', 32, 32))
        ->assertHasNoErrors();

    $managedUser->refresh();
    $photoUrl = $managedUser->profilePhotoUrl();

    $this->actingAs($superAdmin)
        ->get(route('super-admin.users.index'))
        ->assertOk()
        ->assertSee($photoUrl);
});

test('pengguna wajib ganti sandi tetap dapat upload dan hapus foto profil', function () {
    Storage::fake('public');
    $user = profilePhotoUser(['must_change_password' => true]);

    Livewire::actingAs($user)
        ->test(Profile::class)
        ->set('profile_photo', UploadedFile::fake()->image('foto.jpg', 32, 32))
        ->assertHasNoErrors();

    $user->refresh();
    $path = $user->profile_photo_path;

    expect($path)->not->toBeNull()
        ->and(Storage::disk('public')->exists($path))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue();

    $this->actingAs($user);
    $snapshot = json_encode(Livewire::test(Profile::class)->snapshot);

    $this->withHeaders(['X-Livewire' => true])
        ->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [[
                    'path' => '',
                    'method' => 'removeProfilePhoto',
                    'params' => [],
                ]],
            ]],
        ])
        ->assertOk();

    expect($user->fresh()->profile_photo_path)->toBeNull()
        ->and(Storage::disk('public')->exists($path))->toBeFalse()
        ->and($user->fresh()->must_change_password)->toBeTrue();
});

test('pengguna wajib ganti sandi dapat memakai mekanisme temporary upload khusus foto profil', function () {
    $user = profilePhotoUser(['must_change_password' => true]);
    FileUploadConfiguration::storage();
    $this->actingAs($user);

    $snapshot = json_encode(Livewire::test(Profile::class)->snapshot);

    $this->withHeaders(['X-Livewire' => true])
        ->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [[
                    'path' => '',
                    'method' => '_startUpload',
                    'params' => [
                        'profile_photo',
                        [['name' => 'foto.jpg', 'size' => 1024, 'type' => 'image/jpeg']],
                        false,
                    ],
                ]],
            ]],
        ])
        ->assertOk();

    $signedUploadUrl = URL::temporarySignedRoute('livewire.upload-file', now()->addMinutes(5), [], false);

    $this->withHeaders(['Accept' => 'application/json'])
        ->post($signedUploadUrl, [
            'files' => [UploadedFile::fake()->image('foto.jpg', 16, 16)],
        ])
        ->assertOk()
        ->assertJsonStructure(['paths']);

    $otherSnapshot = json_encode(Livewire::test(Profile::class)->snapshot);

    $this->withHeaders(['X-Livewire' => true])
        ->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => $otherSnapshot,
                'updates' => [],
                'calls' => [[
                    'path' => '',
                    'method' => '_startUpload',
                    'params' => ['phone_number', [], false],
                ]],
            ]],
        ])
        ->assertRedirect(route('profile.show'))
        ->assertSessionHas('warning', 'Anda harus mengganti kata sandi sementara terlebih dahulu.');
});

test('pengguna wajib ganti sandi tetap tidak dapat melewati pembatasan fitur lain', function () {
    $user = profilePhotoUser(['must_change_password' => true]);
    $this->actingAs($user);
    $snapshot = json_encode(Livewire::test(Profile::class)->snapshot);

    $this->withHeaders(['X-Livewire' => true])
        ->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => ['phone_number' => '08123456789'],
                'calls' => [[
                    'path' => '',
                    'method' => 'updateProfile',
                    'params' => [],
                ]],
            ]],
        ])
        ->assertRedirect(route('profile.show'))
        ->assertSessionHas('warning', 'Anda harus mengganti kata sandi sementara terlebih dahulu.');

    $this->get(route('change-requests.index'))
        ->assertRedirect(route('profile.show'))
        ->assertSessionHas('warning', 'Anda harus mengganti kata sandi sementara terlebih dahulu.');
});
