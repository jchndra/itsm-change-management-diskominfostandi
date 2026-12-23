<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProfilePhotoService
{
    public const DISK = 'public';

    public const DIRECTORY = 'profile-photos';

    public const MAX_KILOBYTES = 5120;

    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/gif' => ['gif'],
    ];

    /**
     * @var array<string, string>
     */
    private const EXTENSION_BY_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * @var array<string, int>
     */
    private const IMAGE_TYPES = [
        'image/jpeg' => IMAGETYPE_JPEG,
        'image/png' => IMAGETYPE_PNG,
        'image/webp' => IMAGETYPE_WEBP,
        'image/gif' => IMAGETYPE_GIF,
    ];

    /**
     * Ganti foto profil pengguna: simpan file baru, perbarui database, lalu hapus file lama.
     */
    public function replace(User $user, UploadedFile $file): string
    {
        $extension = $this->validateUpload($file);
        $newPath = $this->storeFile($user, $file, $extension);
        $oldPath = $user->getAttribute('profile_photo_path');

        try {
            $user->forceFill(['profile_photo_path' => $newPath])->save();
        } catch (Throwable $exception) {
            $this->deleteManagedFile($newPath, $user);

            throw $exception;
        }

        $this->deleteManagedFile($oldPath, $user);

        return $newPath;
    }

    /**
     * Hapus foto profil pengguna: kosongkan database lalu bersihkan file lama.
     */
    public function remove(User $user): void
    {
        $oldPath = $user->getAttribute('profile_photo_path');

        $user->forceFill(['profile_photo_path' => null])->save();

        $this->deleteManagedFile($oldPath, $user);
    }

    /**
     * Validasi ukuran, ekstensi, MIME aktual, dan isi file; kembalikan ekstensi kanonik.
     */
    public function validateUpload(UploadedFile $file): string
    {
        if (! $file->isValid()) {
            $this->fail('File foto gagal diunggah. Silakan coba lagi.');
        }

        $size = $file->getSize();

        if ($size === false || $size <= 0) {
            $this->fail('File foto kosong atau tidak dapat dibaca.');
        }

        if ($size > self::MAX_KILOBYTES * 1024) {
            $this->fail('Ukuran foto maksimal 5 MB.');
        }

        $extension = strtolower(pathinfo((string) $file->getClientOriginalName(), PATHINFO_EXTENSION));

        if ($extension === '') {
            $this->fail('Format foto tidak didukung. Gunakan file JPG, JPEG, PNG, WEBP, atau GIF.');
        }

        $mime = $this->detectActualMime($file);

        if ($mime === null || ! array_key_exists($mime, self::ALLOWED_EXTENSIONS)) {
            $this->fail('Format foto tidak didukung. Gunakan file JPG, JPEG, PNG, WEBP, atau GIF.');
        }

        if (! in_array($extension, self::ALLOWED_EXTENSIONS[$mime], true)) {
            $this->fail('Ekstensi file tidak sesuai dengan format foto sebenarnya.');
        }

        $clientMime = strtolower(trim((string) $file->getClientMimeType()));

        if ($clientMime !== '' && $clientMime !== 'application/octet-stream' && $clientMime !== $mime) {
            $this->fail('Jenis MIME file tidak sesuai dengan format foto sebenarnya.');
        }

        $this->validateImageContents($file, $mime);

        return self::EXTENSION_BY_MIME[$mime];
    }

    private function storeFile(User $user, UploadedFile $file, string $extension): string
    {
        $directory = self::DIRECTORY.'/'.$user->getKey();
        $filename = Str::uuid()->toString().'.'.$extension;
        $path = $directory.'/'.$filename;

        try {
            $storedPath = $file->storeAs($directory, $filename, ['disk' => self::DISK]);

            if ($storedPath === false || ! Storage::disk(self::DISK)->exists($path)) {
                throw new RuntimeException('Gagal menyimpan foto profil.');
            }
        } catch (Throwable $exception) {
            $this->deleteManagedFile($path, $user);

            if ($exception instanceof RuntimeException) {
                throw $exception;
            }

            throw new RuntimeException('Gagal menyimpan foto profil.', 0, $exception);
        }

        return $path;
    }

    private function detectActualMime(UploadedFile $file): ?string
    {
        $path = $file->getRealPath();

        if (! is_string($path) || $path === '' || ! is_file($path)) {
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path);

        if (! is_string($mime)) {
            return null;
        }

        $mime = strtolower(trim(explode(';', $mime)[0]));

        return $mime !== '' ? $mime : null;
    }

    private function validateImageContents(UploadedFile $file, string $mime): void
    {
        $path = $file->getRealPath();

        if (! is_string($path) || $path === '' || ! is_file($path)) {
            $this->fail('File foto tidak dapat dibaca.');
        }

        $imageInfo = @getimagesize($path);

        if (
            $imageInfo === false
            || ($imageInfo[0] ?? 0) < 1
            || ($imageInfo[1] ?? 0) < 1
            || ($imageInfo[2] ?? null) !== self::IMAGE_TYPES[$mime]
            || strtolower((string) ($imageInfo['mime'] ?? '')) !== $mime
        ) {
            $this->fail('Isi file bukan gambar yang valid.');
        }
    }

    private function deleteManagedFile(mixed $path, User $user): void
    {
        if (! is_string($path) || ! $this->isManagedPhotoPathForUser($path, $user)) {
            return;
        }

        try {
            $disk = Storage::disk(self::DISK);

            if ($disk->exists($path)) {
                $disk->delete($path);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function isManagedPhotoPathForUser(string $path, User $user): bool
    {
        $prefix = self::DIRECTORY.'/'.$user->getKey().'/';

        if (! str_starts_with($path, $prefix) || str_contains($path, '\\')) {
            return false;
        }

        $filename = substr($path, strlen($prefix));

        return $filename !== ''
            && ! str_contains($filename, '/')
            && ! str_contains($filename, '..')
            && preg_match('/^[A-Za-z0-9._-]+$/', $filename) === 1;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'profile_photo' => $message,
        ]);
    }
}
