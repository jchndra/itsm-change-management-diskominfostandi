<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardPeriodResolver;
use App\Services\ReleaseTeamMonitoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReleaseTeamExportController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'attention' => 'Perlu Perhatian',
        'working' => 'Sedang Bekerja',
        'idle' => 'Siaga',
        'never' => 'Belum Pernah Menerima RFC',
    ];

    /**
     * @var array<string, string>
     */
    private const SEVERITY_LABELS = [
        'critical' => 'Kritis',
        'warning' => 'Peringatan',
        'ok' => 'Baik',
        'neutral' => 'Netral',
    ];

    public function __invoke(
        Request $request,
        ReleaseTeamMonitoringService $monitoringService,
        DashboardPeriodResolver $periodResolver,
    ): StreamedResponse {
        Gate::authorize('viewChangeManagerDashboard');

        $period = $this->queryString($request, 'periode', '30');
        $dateFrom = $this->queryString($request, 'dari');
        $dateTo = $this->queryString($request, 'sampai');
        $filters = [
            'search' => $this->queryString($request, 'q'),
            'division' => $this->queryString($request, 'bagian'),
            'severity' => $this->queryString($request, 'status'),
        ];

        $range = $periodResolver->resolve($period, $dateFrom, $dateTo);
        $overview = $monitoringService->overview($range['start'], $range['end']);
        $members = $monitoringService->filterMembers($overview['members'], $filters);

        $rows = [];

        foreach ($members as $member) {
            $lastActivity = $member['last_activity'];

            $rows[] = array_map(
                fn (mixed $value): mixed => $this->sanitizeCell($value),
                [
                    $member['name'],
                    $member['division'],
                    self::STATUS_LABELS[$member['status']] ?? $member['status'],
                    self::SEVERITY_LABELS[$member['severity']] ?? $member['severity'],
                    $member['received'],
                    $member['successful'],
                    $member['rolled_back'],
                    $member['active'],
                    $member['late'],
                    $member['waiting_response'],
                    $member['on_time_percentage'],
                    $member['on_time_total'],
                    $member['avg_response_seconds'],
                    $lastActivity?->copy()->timezone(config('app.timezone'))->format('Y-m-d H:i:s') ?? '',
                ],
            );
        }

        /** @var User $user */
        $user = $request->user();

        activity()
            ->causedBy($user)
            ->withProperties([
                'event' => 'release_team_report_exported',
                'period' => $period,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'period_start' => $range['start']->toDateString(),
                'period_end' => $range['end']->toDateString(),
                'filters' => $filters,
                'row_count' => count($rows),
            ])
            ->log('Pantau Tim Rilis diekspor.');

        $fileName = 'pantau-tim-rilis-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $this->headers(), ';');

            foreach ($rows as $row) {
                fputcsv($handle, $row, ';');
            }

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<int, string>
     */
    private function headers(): array
    {
        return [
            'Nama',
            'Bagian',
            'Status',
            'Tingkat',
            'Diterima',
            'Selesai',
            'Belum Berhasil',
            'Aktif',
            'Terlambat',
            'Menunggu Respons',
            'Ketepatan (%)',
            'Tugas Pembanding Ketepatan',
            'Respons Rata-rata (detik)',
            'Aktivitas Terakhir',
        ];
    }

    private function queryString(Request $request, string $key, string $default = ''): string
    {
        $value = $request->query($key, $default);

        return is_string($value) ? trim($value) : $default;
    }

    private function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
