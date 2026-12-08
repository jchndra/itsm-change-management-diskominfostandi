<?php

namespace App\Http\Controllers;

use App\Models\DashboardBanner;
use App\Models\User;
use App\Services\DashboardBannerDisplayService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardBannerMediaController extends Controller
{
    private const ALLOWED_MEDIA = [
        'image' => [
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
        'audio' => [
            'audio/mpeg',
            'audio/wav',
            'audio/x-wav',
            'audio/ogg',
            'audio/webm',
            'audio/mp4',
        ],
    ];

    public function show(
        DashboardBanner $banner,
        string $type,
        DashboardBannerDisplayService $displayService
    ): BinaryFileResponse {
        abort_unless(array_key_exists($type, self::ALLOWED_MEDIA), 404);

        $user = auth()->user();

        abort_unless($user instanceof User, 404);

        $isVisible = $displayService
            ->forUser($user)
            ->contains('id', $banner->id);

        $canPreview = Gate::allows('update', $banner);

        abort_unless($isVisible || $canPreview, 404);

        $relativePath = $type === 'image'
            ? $banner->image_path
            : $banner->audio_path;

        abort_unless(
            is_string($relativePath)
                && str_starts_with($relativePath, 'dashboard-banners/'),
            404
        );

        $disk = Storage::disk('local');
        $path = $disk->path($relativePath);

        abort_unless(is_file($path), 404);

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        abort_unless(
            is_string($mimeType)
                && in_array($mimeType, self::ALLOWED_MEDIA[$type], true),
            404
        );

        $response = response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
