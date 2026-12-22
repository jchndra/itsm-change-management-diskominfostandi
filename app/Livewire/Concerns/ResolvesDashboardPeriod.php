<?php

namespace App\Livewire\Concerns;

use App\Services\DashboardPeriodResolver;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

trait ResolvesDashboardPeriod
{
    #[Url(as: 'periode')]
    public string $period = '30';

    #[Url(as: 'dari')]
    public string $dateFrom = '';

    #[Url(as: 'sampai')]
    public string $dateTo = '';

    /**
     * Rentang tren terpilih; nilai tidak valid dikembalikan ke 30 hari.
     *
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    public function resolvePeriod(): array
    {
        $range = $this->resolvedPeriodRange();

        return [$range['start'], $range['end'], $range['label']];
    }

    public function periodErrorMessage(): string
    {
        return $this->resolvedPeriodRange()['error'];
    }

    private function today(): Carbon
    {
        return now()->timezone(config('app.timezone'))->startOfDay();
    }

    /**
     * @return array{start: Carbon, end: Carbon, label: string, error: string}
     */
    private function resolvedPeriodRange(): array
    {
        return app(DashboardPeriodResolver::class)->resolve(
            $this->period,
            $this->dateFrom,
            $this->dateTo,
            $this->today(),
        );
    }
}
