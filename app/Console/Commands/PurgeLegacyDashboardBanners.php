<?php

namespace App\Console\Commands;

use App\Models\DashboardBanner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('dashboard-banners:purge-legacy-templates {--force : Hapus banner template lama beserta file medianya} {--dry-run : Tampilkan daftar banner tanpa menghapus apa pun (default)}')]
#[Description('Hapus banner dashboard dengan template lama standard, highlight, dan quote')]
class PurgeLegacyDashboardBanners extends Command
{
    /**
     * Template lama yang datanya dibersihkan. Template baru lain
     * (invitation, system_update, quote_motivation, announcement,
     * maintenance, dan seterusnya) tidak pernah tersentuh command ini.
     *
     * @var array<int, string>
     */
    private const LEGACY_TEMPLATES = [
        'standard',
        'highlight',
        'quote',
    ];

    private const STORAGE_DIRECTORY = 'dashboard-banners/';

    public function handle(): int
    {
        $force = (bool) $this->option('force') && ! $this->option('dry-run');

        $banners = DashboardBanner::query()
            ->with(['attachments'])
            ->whereIn('template', self::LEGACY_TEMPLATES)
            ->orderBy('id')
            ->get();

        if ($banners->isEmpty()) {
            $this->info('Tidak ada banner dengan template lama (standard, highlight, quote) yang ditemukan.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Template', 'Judul', 'Media'],
            $banners->map(fn (DashboardBanner $banner): array => [
                $banner->id,
                $banner->template,
                $banner->title,
                $this->mediaDescription($banner),
            ])->all()
        );

        if (! $force) {
            $this->warn("Dry run: {$banners->count()} banner template lama di atas tidak dihapus. Jalankan dengan --force untuk menghapusnya.");

            return self::SUCCESS;
        }

        $deletedCount = 0;
        $mediaPaths = [];

        try {
            DB::transaction(function () use ($banners, &$deletedCount, &$mediaPaths): void {
                foreach ($banners as $candidate) {
                    $banner = DashboardBanner::query()
                        ->with(['attachments'])
                        ->lockForUpdate()
                        ->find($candidate->id);

                    // Periksa ulang di dalam transaksi: template bisa saja
                    // sudah berubah menjadi template baru oleh proses lain.
                    if ($banner === null || ! in_array($banner->template, self::LEGACY_TEMPLATES, true)) {
                        continue;
                    }

                    $mediaPaths = array_merge(
                        $mediaPaths,
                        $this->collectDeletablePaths($banner)
                    );

                    $banner->targets()->delete();
                    $banner->detail()->delete();
                    $banner->attachments()->delete();
                    $banner->delete();

                    $deletedCount++;
                }
            });
        } catch (Throwable $exception) {
            // Transaksi gagal total: tidak ada file yang boleh ikut terhapus.
            $this->error('Penghapusan dibatalkan karena kegagalan transaksi: '.$exception->getMessage());

            return self::FAILURE;
        }

        $mediaPaths = array_values(array_unique($mediaPaths));

        if ($mediaPaths !== []) {
            Storage::disk('local')->delete($mediaPaths);
        }

        $this->info("Selesai: {$deletedCount} banner template lama dihapus. ".count($mediaPaths).' file media dihapus dari storage privat.');

        return self::SUCCESS;
    }

    private function mediaDescription(DashboardBanner $banner): string
    {
        $entries = [];

        if (filled($banner->image_path)) {
            $entries[] = 'image: '.$this->displayPath($banner->image_path);
        }

        if (filled($banner->audio_path)) {
            $entries[] = 'audio: '.$this->displayPath($banner->audio_path);
        }

        foreach ($banner->attachments as $attachment) {
            $entries[] = 'attachment: '.$this->displayPath($attachment->file_path);
        }

        return $entries === [] ? '-' : implode(', ', $entries);
    }

    private function displayPath(mixed $path): string
    {
        $path = is_string($path) ? $path : '';

        if ($path !== '' && ! $this->isSafeDashboardBannerPath($path)) {
            return $path.' [diabaikan: di luar direktori dashboard-banners]';
        }

        return $path;
    }

    /**
     * @return array<int, string>
     */
    private function collectDeletablePaths(DashboardBanner $banner): array
    {
        $paths = array_filter([
            $banner->image_path,
            $banner->audio_path,
        ]);

        $paths = array_merge(
            $paths,
            $banner->attachments->pluck('file_path')->all()
        );

        return array_values(array_unique(array_filter(
            $paths,
            fn (mixed $path): bool => $this->isSafeDashboardBannerPath($path)
        )));
    }

    private function isSafeDashboardBannerPath(mixed $path): bool
    {
        if (! is_string($path) || trim($path) === '' || str_contains($path, "\0")) {
            return false;
        }

        $normalized = str_replace('\\', '/', $path);

        if (
            str_starts_with($normalized, '/')
            || preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $normalized) === 1
            || ! str_starts_with($normalized, self::STORAGE_DIRECTORY)
        ) {
            return false;
        }

        $segments = explode('/', $normalized);

        if (count($segments) < 2) {
            return false;
        }

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }
}
