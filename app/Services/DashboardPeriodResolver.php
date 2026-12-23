<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class DashboardPeriodResolver
{
    /**
     * @return array{start: Carbon, end: Carbon, label: string, error: string}
     */
    public function resolve(string $period, string $dateFrom, string $dateTo, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->timezone(config('app.timezone'))->startOfDay();

        $default = [
            'start' => $today->copy()->subDays(29),
            'end' => $today->copy(),
            'label' => '30 Hari',
            'error' => '',
        ];

        $range = match ($period) {
            '7' => [
                'start' => $today->copy()->subDays(6),
                'end' => $today->copy(),
                'label' => '7 Hari',
            ],
            '30' => [],
            '90' => [
                'start' => $today->copy()->subDays(89),
                'end' => $today->copy(),
                'label' => '90 Hari',
            ],
            'this_month' => [
                'start' => $today->copy()->startOfMonth(),
                'end' => $today->copy(),
                'label' => 'Bulan Ini',
            ],
            'last_month' => [
                'start' => $today->copy()->subMonthNoOverflow()->startOfMonth(),
                'end' => $today->copy()->subMonthNoOverflow()->startOfMonth()->endOfMonth()->startOfDay(),
                'label' => 'Bulan Lalu',
            ],
            'custom' => $this->customRange($dateFrom, $dateTo, $today),
            default => [
                'error' => 'Periode tidak dikenal. Menampilkan 30 hari terakhir.',
            ],
        };

        return array_merge($default, $range);
    }

    /**
     * @return array{start?: Carbon, end?: Carbon, label?: string, error?: string}
     */
    private function customRange(string $dateFrom, string $dateTo, Carbon $today): array
    {
        $start = $this->parseDate($dateFrom);
        $end = $this->parseDate($dateTo);

        if ($start === null || $end === null) {
            return ['error' => 'Isi tanggal mulai dan akhir dengan format YYYY-MM-DD.'];
        }

        if ($start->greaterThan($end)) {
            return ['error' => 'Tanggal mulai tidak boleh melebihi tanggal akhir.'];
        }

        if ($end->greaterThan($today)) {
            return ['error' => 'Tanggal akhir tidak boleh melewati hari ini.'];
        }

        if ((int) $start->diffInDays($end) + 1 > 180) {
            return ['error' => 'Rentang kustom maksimal 180 hari.'];
        }

        return [
            'start' => $start,
            'end' => $end,
            'label' => $start->copy()->locale('id')->translatedFormat('d M')
                .' - '.$end->copy()->locale('id')->translatedFormat('d M Y'),
            'error' => '',
        ];
    }

    private function parseDate(string $value): ?Carbon
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }

        if (! $date instanceof Carbon || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date->startOfDay();
    }
}
