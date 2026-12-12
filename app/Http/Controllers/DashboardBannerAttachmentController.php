<?php

namespace App\Http\Controllers;

use App\Models\DashboardBanner;
use App\Models\DashboardBannerAttachment;
use App\Models\User;
use App\Services\DashboardBannerDisplayService;
use App\Services\DashboardBannerService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardBannerAttachmentController extends Controller
{
    public function show(
        DashboardBanner $banner,
        DashboardBannerAttachment $attachment,
        DashboardBannerDisplayService $displayService
    ): BinaryFileResponse {
        $user = auth()->user();

        abort_unless($user instanceof User, 404);
        abort_unless((int) $attachment->dashboard_banner_id === (int) $banner->id, 404);

        $isVisible = $displayService
            ->forUser($user)
            ->contains('id', $banner->id);

        $canPreview = Gate::allows('update', $banner);

        abort_unless($isVisible || $canPreview, 404);

        $relativePath = (string) $attachment->file_path;

        abort_unless(
            str_starts_with($relativePath, 'dashboard-banners/attachments/')
                && ! str_contains($relativePath, '..'),
            404
        );

        $disk = Storage::disk('local');
        $path = $disk->path($relativePath);

        abort_unless(is_file($path), 404);

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $allowedMimeTypes = array_merge(
            array_keys(DashboardBannerService::ATTACHMENT_MIME_EXTENSIONS),
            array_keys(DashboardBannerService::IMAGE_MIME_EXTENSIONS),
            array_keys(DashboardBannerService::AUDIO_MIME_EXTENSIONS),
        );

        abort_unless(
            is_string($mimeType)
                && in_array(strtolower($mimeType), $allowedMimeTypes, true)
                && strtolower($mimeType) === strtolower((string) $attachment->mime_type),
            404
        );

        $safeName = $this->safeDownloadName($attachment);

        $response = request()->boolean('download')
            ? response()->download($path, $safeName, [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
            ])
            : response()->file($path, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="'.$safeName.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);

        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    private function safeDownloadName(DashboardBannerAttachment $attachment): string
    {
        $extension = strtolower(pathinfo($attachment->file_path, PATHINFO_EXTENSION));
        $baseName = pathinfo($attachment->original_name, PATHINFO_FILENAME);
        $baseName = Str::ascii((string) $baseName);
        $baseName = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $baseName);
        $baseName = trim($baseName, '.-_');

        if ($baseName === '') {
            $baseName = 'lampiran-'.$attachment->id;
        }

        return Str::limit($baseName, 150, '').'.'.$extension;
    }
}
