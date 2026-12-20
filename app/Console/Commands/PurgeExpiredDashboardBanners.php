<?php

namespace App\Console\Commands;

use App\Models\DashboardBanner;
use App\Services\DashboardBannerService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('dashboard-banners:purge-expired {--dry-run : Tampilkan banner kedaluwarsa tanpa menghapusnya}')]
#[Description('Hapus otomatis banner dashboard yang masa tayangnya telah berakhir beserta file medianya')]
class PurgeExpiredDashboardBanners extends Command
{
    public function handle(DashboardBannerService $service): int
    {
        $now = now();

        $query = DashboardBanner::query()
            ->with('attachments')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now)
            ->orderBy('id');

        if ($this->option('dry-run')) {
            $banners = $query->get();

            if ($banners->isEmpty()) {
                $this->info('Tidak ada banner yang telah kedaluwarsa.');

                return self::SUCCESS;
            }

            $this->table(
                ['ID', 'Template', 'Judul', 'Berakhir', 'Jumlah Lampiran'],
                $banners->map(fn (DashboardBanner $banner): array => [
                    $banner->id,
                    $banner->template,
                    $banner->title,
                    $banner->ends_at?->format('Y-m-d H:i:s'),
                    $banner->attachments->count(),
                ])->all()
            );

            $this->warn(
                "Dry run: {$banners->count()} banner ditemukan. Tidak ada data atau file yang dihapus."
            );

            return self::SUCCESS;
        }

        $deletedCount = 0;
        $skippedCount = 0;

        try {
            $query->chunkById(100, function ($banners) use (
                $service,
                $now,
                &$deletedCount,
                &$skippedCount
            ): void {
                foreach ($banners as $banner) {
                    if ($service->deleteExpired($banner, $now)) {
                        $deletedCount++;
                    } else {
                        $skippedCount++;
                    }
                }
            });
        } catch (Throwable $exception) {
            $this->error(
                'Proses penghapusan dihentikan karena kegagalan: '.$exception->getMessage()
            );

            $this->line("Berhasil dihapus sebelum kegagalan: {$deletedCount}");
            $this->line("Dilewati: {$skippedCount}");

            return self::FAILURE;
        }

        $this->info("Banner berhasil dihapus: {$deletedCount}");
        $this->line("Banner dilewati karena sudah berubah atau terhapus: {$skippedCount}");

        return self::SUCCESS;
    }
}
