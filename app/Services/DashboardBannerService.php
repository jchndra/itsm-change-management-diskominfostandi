<?php

namespace App\Services;

use App\Exceptions\DashboardBannerException;
use App\Models\DashboardBanner;
use App\Models\DashboardBannerTarget;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DashboardBannerService
{
    private const CHANGE_MANAGER_AUDIENCES = [
        DashboardBannerTarget::AUDIENCE_PEMOHON,
        DashboardBannerTarget::AUDIENCE_CHANGE_MANAGER,
        DashboardBannerTarget::AUDIENCE_APLIKASI,
        DashboardBannerTarget::AUDIENCE_JARINGAN,
        DashboardBannerTarget::AUDIENCE_DATABASE,
    ];

    private const IMAGE_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const AUDIO_MIME_EXTENSIONS = [
        'audio/mpeg' => 'mp3',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/ogg' => 'ogg',
        'audio/webm' => 'webm',
        'audio/mp4' => 'm4a',
    ];

    private function resolveCreationContext(User $actor, array $requestedAudiences = []): array
    {
        if (! $actor->is_active) {
            throw new DashboardBannerException('Akun tidak aktif tidak dapat mengelola banner.');
        }

        if ($actor->hasAnyRole(['Admin', 'Super Admin'])) {
            throw new DashboardBannerException('Akun ini tidak memiliki akses pengelolaan banner.');
        }

        if (
            $actor->hasRole('Change Manager')
            && $actor->checkPermissionTo('banner.manage-any')
        ) {
            if ($requestedAudiences === []) {
                throw new DashboardBannerException('Pilih minimal satu audiens banner.');
            }

            foreach ($requestedAudiences as $audience) {
                if (
                    ! is_string($audience)
                    || ! in_array($audience, self::CHANGE_MANAGER_AUDIENCES, true)
                ) {
                    throw new DashboardBannerException('Terdapat audiens banner yang tidak valid.');
                }
            }

            return [
                'owner_user_id' => null,
                'audiences' => array_values(array_unique($requestedAudiences)),
                'is_change_manager' => true,
            ];
        }

        if (
            ! $actor->hasRole('Tim Rilis')
            || ! $actor->checkPermissionTo('banner.manage-own')
        ) {
            throw new DashboardBannerException('Anda tidak memiliki izin mengelola banner.');
        }

        $member = $actor->releaseTeamMember()
            ->where('is_active', true)
            ->whereIn('team_group', [
                DashboardBannerTarget::AUDIENCE_APLIKASI,
                DashboardBannerTarget::AUDIENCE_JARINGAN,
                DashboardBannerTarget::AUDIENCE_DATABASE,
            ])
            ->first();

        if ($member === null) {
            throw new DashboardBannerException('Akun belum terhubung dengan anggota Tim Rilis aktif yang valid.');
        }

        return [
            'owner_user_id' => (int) $actor->id,
            'audiences' => [$member->team_group],
            'is_change_manager' => false,
        ];
    }

    private function resolveUpdateContext(
        User $actor,
        DashboardBanner $banner,
        array $requestedAudiences = []
    ): array {
        $preservedAudiences = null;

        // Ambil target yang tersimpan sebelum validasi konteks CM,
        // karena CM tidak mengirim ulang audiens banner personal Tim Rilis.
        if (
            $actor->hasRole('Change Manager')
            && $actor->checkPermissionTo('banner.manage-any')
            && $banner->owner_user_id !== null
        ) {
            $preservedAudiences = $banner->targets()
                ->pluck('audience')
                ->all();

            if (
                $preservedAudiences === []
                || count(array_diff($preservedAudiences, [
                    DashboardBannerTarget::AUDIENCE_APLIKASI,
                    DashboardBannerTarget::AUDIENCE_JARINGAN,
                    DashboardBannerTarget::AUDIENCE_DATABASE,
                ])) > 0
            ) {
                throw new DashboardBannerException('Target banner personal Tim Rilis tidak valid.');
            }
        }

        $context = $this->resolveCreationContext(
            $actor,
            $preservedAudiences ?? $requestedAudiences
        );

        if ($preservedAudiences !== null) {
            $context['audiences'] = $preservedAudiences;
        }

        return $context;
    }

    private function validateContent(array $data): array
    {
        $validated = Validator::make($data, [
            'template' => ['required', 'string', Rule::in(['standard', 'highlight', 'quote'])],
            'label' => ['nullable', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:160'],
            'button_text' => ['nullable', 'string', 'max:30'],
            'button_url' => ['nullable', 'url:http,https', 'max:2048'],
            'highlight_text' => ['nullable', 'string', 'max:100'],
            'quote_text' => ['nullable', 'string', 'max:255'],
            'background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ])->validate();

        $contrastRatio = $this->contrastRatio(
            $validated['background_color'],
            $validated['text_color']
        );

        if ($contrastRatio < 4.5) {
            throw ValidationException::withMessages([
                'text_color' => 'Kombinasi warna teks dan latar harus memiliki rasio kontras minimal 4.5:1.',
            ]);
        }

        return $validated;
    }

    private function contrastRatio(string $background, string $text): float
    {
        $luminance = static function (string $hex): float {
            $hex = ltrim($hex, '#');

            $channels = [
                hexdec(substr($hex, 0, 2)) / 255,
                hexdec(substr($hex, 2, 2)) / 255,
                hexdec(substr($hex, 4, 2)) / 255,
            ];

            $linear = array_map(
                static fn (float $channel): float => $channel <= 0.04045
                    ? $channel / 12.92
                    : (($channel + 0.055) / 1.055) ** 2.4,
                $channels
            );

            return 0.2126 * $linear[0]
                + 0.7152 * $linear[1]
                + 0.0722 * $linear[2];
        };

        $backgroundLuminance = $luminance($background);
        $textLuminance = $luminance($text);

        $lighter = max($backgroundLuminance, $textLuminance);
        $darker = min($backgroundLuminance, $textLuminance);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @return array{image: UploadedFile|null, audio: UploadedFile|null, remove_image: bool, remove_audio: bool}
     */
    private function validateMediaInput(array $data): array
    {
        $validated = Validator::make($data, [
            'image' => ['nullable', 'file'],
            'audio' => ['nullable', 'file'],
            'remove_image' => ['sometimes', 'boolean'],
            'remove_audio' => ['sometimes', 'boolean'],
        ])->validate();

        $image = $validated['image'] ?? null;
        $audio = $validated['audio'] ?? null;
        $removeImage = (bool) ($validated['remove_image'] ?? false);
        $removeAudio = (bool) ($validated['remove_audio'] ?? false);

        if ($image !== null) {
            $mime = strtolower((string) $image->getMimeType());

            if (! isset(self::IMAGE_MIME_EXTENSIONS[$mime])) {
                throw new DashboardBannerException('Gambar harus berformat JPG, PNG, atau WEBP. SVG tidak diizinkan.');
            }

            $imageInfo = @getimagesize($image->getRealPath());

            $actualMime = $imageInfo !== false && isset($imageInfo['mime'])
                ? strtolower((string) $imageInfo['mime'])
                : null;

            if (
                $imageInfo === false
                || $actualMime !== $mime
                || ! isset($imageInfo[0], $imageInfo[1])
                || $imageInfo[0] < 1
                || $imageInfo[1] < 1
                || $imageInfo[0] > 1920
                || $imageInfo[1] > 1920
            ) {
                throw new DashboardBannerException('Dimensi gambar maksimal 1920 × 1920 piksel.');
            }

            if ($removeImage) {
                throw new DashboardBannerException('Pilih unggah gambar baru atau hapus gambar, bukan keduanya.');
            }
        }

        if ($audio !== null) {
            $mime = strtolower((string) $audio->getMimeType());

            if (! isset(self::AUDIO_MIME_EXTENSIONS[$mime])) {
                throw new DashboardBannerException('Audio harus berformat MP3, WAV, OGG, WEBM, atau M4A.');
            }

            if ($removeAudio) {
                throw new DashboardBannerException('Pilih unggah audio baru atau hapus audio, bukan keduanya.');
            }
        }

        return [
            'image' => $image,
            'audio' => $audio,
            'remove_image' => $removeImage,
            'remove_audio' => $removeAudio,
        ];
    }

    private function storeMedia(UploadedFile $file, string $type): string
    {
        $mime = strtolower((string) $file->getMimeType());

        $extensions = $type === 'image'
            ? self::IMAGE_MIME_EXTENSIONS
            : self::AUDIO_MIME_EXTENSIONS;

        if (! isset($extensions[$mime])) {
            throw new DashboardBannerException('Format media tidak diizinkan.');
        }

        $path = $file->storeAs(
            'dashboard-banners',
            Str::uuid()->toString().'.'.$extensions[$mime],
            'local'
        );

        if (! is_string($path)) {
            throw new DashboardBannerException('Media banner gagal disimpan.');
        }

        return $path;
    }

    private function storeUploadedMedia(array $media): array
    {
        $storedPaths = [];

        try {
            $imagePath = $media['image'] instanceof UploadedFile
                ? $this->storeMedia($media['image'], 'image')
                : null;

            if ($imagePath !== null) {
                $storedPaths[] = $imagePath;
            }

            $audioPath = $media['audio'] instanceof UploadedFile
                ? $this->storeMedia($media['audio'], 'audio')
                : null;

            if ($audioPath !== null) {
                $storedPaths[] = $audioPath;
            }

            return [
                'image_path' => $imagePath,
                'audio_path' => $audioPath,
                'stored_paths' => $storedPaths,
            ];
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }
    }

    public function create(User $actor, array $data): DashboardBanner
    {
        Gate::forUser($actor)->authorize('create', DashboardBanner::class);

        $context = $this->resolveCreationContext(
            $actor,
            is_array($data['audiences'] ?? null) ? $data['audiences'] : []
        );

        $validated = $this->validateContent($data);
        $media = $this->validateMediaInput($data);
        $stored = $this->storeUploadedMedia($media);

        try {
            return DB::transaction(function () use (
                $actor,
                $context,
                $validated,
                $stored
            ): DashboardBanner {
                $banner = DashboardBanner::create([
                    'owner_user_id' => $context['owner_user_id'],
                    'template' => $validated['template'],
                    'label' => $validated['label'] ?? null,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'button_text' => $validated['button_text'] ?? null,
                    'button_url' => $validated['button_url'] ?? null,
                    'highlight_text' => $validated['highlight_text'] ?? null,
                    'quote_text' => $validated['quote_text'] ?? null,
                    'background_color' => $validated['background_color'],
                    'text_color' => $validated['text_color'],
                    'image_path' => $stored['image_path'],
                    'audio_path' => $stored['audio_path'],
                    'starts_at' => $validated['starts_at'] ?? null,
                    'ends_at' => $validated['ends_at'] ?? null,
                    'position' => $validated['position'] ?? 0,
                    'is_active' => false,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $banner->targets()->createMany(
                    array_map(
                        fn (string $audience): array => ['audience' => $audience],
                        $context['audiences']
                    )
                );

                activity('dashboard-banner')
                    ->performedOn($banner)
                    ->causedBy($actor)
                    ->withProperties([
                        'action' => 'created',
                        'audiences' => $context['audiences'],
                        'owner_user_id' => $context['owner_user_id'],
                        'is_active' => false,
                        'has_image' => $stored['image_path'] !== null,
                        'has_audio' => $stored['audio_path'] !== null,
                    ])
                    ->log('Banner dashboard dibuat.');

                return $banner->load('targets');
            });
        } catch (Throwable $exception) {
            if ($stored['stored_paths'] !== []) {
                Storage::disk('local')->delete($stored['stored_paths']);
            }

            throw $exception;
        }
    }

    public function update(User $actor, DashboardBanner $banner, array $data): DashboardBanner
    {
        Gate::forUser($actor)->authorize('update', $banner);

        $context = $this->resolveUpdateContext(
            $actor,
            $banner,
            is_array($data['audiences'] ?? null) ? $data['audiences'] : []
        );

        $validated = $this->validateContent($data);
        $media = $this->validateMediaInput($data);
        $stored = $this->storeUploadedMedia($media);

        try {
            $result = DB::transaction(function () use (
                $actor,
                $banner,
                $context,
                $validated,
                $media,
                $stored
            ): array {
                $lockedBanner = DashboardBanner::query()
                    ->lockForUpdate()
                    ->findOrFail($banner->id);

                Gate::forUser($actor)->authorize('update', $lockedBanner);

                $oldPaths = [];

                if ($stored['image_path'] !== null || $media['remove_image']) {
                    if ($lockedBanner->image_path !== null) {
                        $oldPaths[] = $lockedBanner->image_path;
                    }

                    $lockedBanner->image_path = $stored['image_path'];
                }

                if ($stored['audio_path'] !== null || $media['remove_audio']) {
                    if ($lockedBanner->audio_path !== null) {
                        $oldPaths[] = $lockedBanner->audio_path;
                    }

                    $lockedBanner->audio_path = $stored['audio_path'];
                }

                $lockedBanner->fill([
                    'template' => $validated['template'],
                    'label' => $validated['label'] ?? null,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'button_text' => $validated['button_text'] ?? null,
                    'button_url' => $validated['button_url'] ?? null,
                    'highlight_text' => $validated['highlight_text'] ?? null,
                    'quote_text' => $validated['quote_text'] ?? null,
                    'background_color' => $validated['background_color'],
                    'text_color' => $validated['text_color'],
                    'starts_at' => $validated['starts_at'] ?? null,
                    'ends_at' => $validated['ends_at'] ?? null,
                    'position' => $validated['position'] ?? 0,
                    'updated_by' => $actor->id,
                ]);

                $lockedBanner->save();

                $lockedBanner->targets()->delete();
                $lockedBanner->targets()->createMany(
                    array_map(
                        fn (string $audience): array => ['audience' => $audience],
                        $context['audiences']
                    )
                );

                activity('dashboard-banner')
                    ->performedOn($lockedBanner)
                    ->causedBy($actor)
                    ->withProperties([
                        'action' => 'updated',
                        'audiences' => $context['audiences'],
                        'owner_user_id' => $lockedBanner->owner_user_id,
                        'is_active' => $lockedBanner->is_active,
                        'has_image' => $lockedBanner->image_path !== null,
                        'has_audio' => $lockedBanner->audio_path !== null,
                    ])
                    ->log('Banner dashboard diperbarui.');

                return [
                    'banner' => $lockedBanner->load('targets'),
                    'old_paths' => $oldPaths,
                ];
            });
        } catch (Throwable $exception) {
            if ($stored['stored_paths'] !== []) {
                Storage::disk('local')->delete($stored['stored_paths']);
            }

            throw $exception;
        }

        if ($result['old_paths'] !== []) {
            Storage::disk('local')->delete($result['old_paths']);
        }

        return $result['banner'];
    }

    public function activate(User $actor, DashboardBanner $banner): DashboardBanner
    {
        return DB::transaction(function () use ($actor, $banner): DashboardBanner {
            $lockedBanner = DashboardBanner::query()
                ->lockForUpdate()
                ->findOrFail($banner->id);

            Gate::forUser($actor)->authorize('update', $lockedBanner);

            if ($lockedBanner->is_active) {
                return $lockedBanner->load('targets');
            }

            $audiences = $lockedBanner->targets()
                ->pluck('audience')
                ->unique()
                ->values();

            if ($audiences->isEmpty()) {
                throw new DashboardBannerException(
                    'Banner harus memiliki minimal satu audiens sebelum diaktifkan.'
                );
            }

            if ($lockedBanner->owner_user_id !== null) {
                $activeOwnedCount = DashboardBanner::query()
                    ->where('owner_user_id', $lockedBanner->owner_user_id)
                    ->where('is_active', true)
                    ->count();

                if ($activeOwnedCount >= 2) {
                    throw new DashboardBannerException(
                        'Maksimal 2 banner aktif untuk setiap anggota Tim Rilis.'
                    );
                }
            }

            foreach ($audiences as $audience) {
                $activeAudienceCount = DashboardBanner::query()
                    ->where('is_active', true)
                    ->whereHas('targets', function ($query) use ($audience): void {
                        $query->where('audience', $audience);
                    })
                    ->count();

                if ($activeAudienceCount >= 5) {
                    throw new DashboardBannerException(
                        "Maksimal 5 banner aktif untuk audiens {$audience}."
                    );
                }
            }

            $lockedBanner->forceFill([
                'is_active' => true,
                'updated_by' => $actor->id,
            ])->save();

            activity('dashboard-banner')
                ->performedOn($lockedBanner)
                ->causedBy($actor)
                ->withProperties([
                    'action' => 'activated',
                    'audiences' => $audiences->all(),
                    'owner_user_id' => $lockedBanner->owner_user_id,
                    'is_active' => true,
                ])
                ->log('Banner dashboard diaktifkan.');

            return $lockedBanner->load('targets');
        });
    }

    public function deactivate(User $actor, DashboardBanner $banner): DashboardBanner
    {
        return DB::transaction(function () use ($actor, $banner): DashboardBanner {
            $lockedBanner = DashboardBanner::query()
                ->lockForUpdate()
                ->findOrFail($banner->id);

            Gate::forUser($actor)->authorize('update', $lockedBanner);

            if (! $lockedBanner->is_active) {
                return $lockedBanner->load('targets');
            }

            $lockedBanner->forceFill([
                'is_active' => false,
                'updated_by' => $actor->id,
            ])->save();

            activity('dashboard-banner')
                ->performedOn($lockedBanner)
                ->causedBy($actor)
                ->withProperties([
                    'action' => 'deactivated',
                    'owner_user_id' => $lockedBanner->owner_user_id,
                    'is_active' => false,
                ])
                ->log('Banner dashboard dinonaktifkan.');

            return $lockedBanner->load('targets');
        });
    }

    public function delete(User $actor, DashboardBanner $banner): void
    {
        Gate::forUser($actor)->authorize('delete', $banner);

        $mediaPaths = DB::transaction(function () use ($actor, $banner): array {
            $lockedBanner = DashboardBanner::query()
                ->lockForUpdate()
                ->findOrFail($banner->id);

            Gate::forUser($actor)->authorize('delete', $lockedBanner);

            $paths = array_filter([
                $lockedBanner->image_path,
                $lockedBanner->audio_path,
            ]);

            activity('dashboard-banner')
                ->performedOn($lockedBanner)
                ->causedBy($actor)
                ->withProperties([
                    'action' => 'deleted',
                    'owner_user_id' => $lockedBanner->owner_user_id,
                    'is_active' => $lockedBanner->is_active,
                ])
                ->log('Banner dashboard dihapus.');

            $lockedBanner->delete();

            return $paths;
        });

        if ($mediaPaths !== []) {
            Storage::disk('local')->delete($mediaPaths);
        }
    }
}
