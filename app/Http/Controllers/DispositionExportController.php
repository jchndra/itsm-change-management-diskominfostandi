<?php

namespace App\Http\Controllers;

use App\Enums\ImplementationResult;
use App\Enums\RfcStatus;
use App\Models\ChangeRequest;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\DispositionTaskQuery;
use App\Services\ReleaseTeamMonitoringService;
use App\Support\ReleaseTaskStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DispositionExportController extends Controller
{
    public function __invoke(Request $request, DispositionTaskQuery $dispositionTaskQuery): StreamedResponse
    {
        Gate::authorize('viewDisposition');

        /** @var User $user */
        $user = $request->user();

        $memberIds = ReleaseTeamMember::query()
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $filters = $dispositionTaskQuery->normalizeFilters(
            $this->queryString($request, 'rfc_q'),
            $this->queryString($request, 'rfc_status'),
            $this->queryString($request, 'rfc_penerima'),
            $this->queryString($request, 'rfc_periode', 'all'),
            $this->queryString($request, 'rfc_urut', 'newest'),
            $memberIds,
        );
        $normalizedFilters = [
            'rfc_q' => $filters['search'],
            'rfc_status' => $filters['status'],
            'rfc_penerima' => $filters['recipient_id'] === null ? '' : (string) $filters['recipient_id'],
            'rfc_periode' => $filters['period'],
            'rfc_urut' => $filters['sort'],
        ];
        $now = now()->copy()->timezone(config('app.timezone'));
        $fileName = 'ringkasan-disposisi-'.$now->format('Ymd').'.csv';

        return response()->streamDownload(
            function () use ($dispositionTaskQuery, $filters, $normalizedFilters, $now, $user): void {
                $handle = fopen('php://output', 'w');
                $rowCount = 0;

                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, $this->headers(), ';');

                foreach ($dispositionTaskQuery->exportRows($filters, $now) as $row) {
                    fputcsv($handle, array_map(
                        fn (mixed $value): mixed => $this->sanitizeCell($value),
                        $this->row($row, $now),
                    ), ';');
                    $rowCount++;
                }

                activity()
                    ->causedBy($user)
                    ->withProperties([
                        'event' => 'disposition_report_exported',
                        'filters' => $normalizedFilters,
                        'row_count' => $rowCount,
                    ])
                    ->log('Ringkasan disposisi diekspor.');

                fclose($handle);
            },
            $fileName,
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * @return array<int, string>
     */
    private function headers(): array
    {
        return [
            'No. RFC',
            'Judul',
            'Pemohon',
            'OPD',
            'Penerima',
            'Bagian',
            'Tanggal Disposisi',
            'Status Tugas',
            'Penanda',
            'Estimasi/Tenggat',
            'Status RFC',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function row(object $row, Carbon $now): array
    {
        $timezone = config('app.timezone');
        $taskStatus = (string) $row->task_status;
        $marker = '';

        if ($taskStatus === 'pending') {
            $disposedAt = $row->disposed_at === null ? null : (string) $row->disposed_at;
            $marker = 'Belum dimulai · '.$this->daysSince($disposedAt, $now, $timezone).' hari';
        } elseif ($this->isOverdue($taskStatus, $row->scheduled_end, $now, $timezone)) {
            $marker = 'Terlambat';
        }

        return [
            ChangeRequest::formatIdentifier($row->rfc_number, $row->rfc_id, $row->rfc_status),
            (string) ($row->rfc_title ?? ''),
            (string) ($row->requester_name ?? ''),
            (string) ($row->opd_name ?? ''),
            (string) ($row->member_name ?? ''),
            (string) ($row->member_role_title ?? ''),
            $this->formatDateTime($row->disposed_at, $timezone),
            ReleaseTaskStatus::label($taskStatus),
            $marker,
            $this->deadlineLabel($row->scheduled_end, $row->estimated_days, $timezone),
            $this->rfcStatusLabel($row->rfc_status, $row->implementation_result),
        ];
    }

    private function deadlineLabel(mixed $scheduledEnd, mixed $estimatedDays, string $timezone): string
    {
        if ($scheduledEnd !== null && $scheduledEnd !== '') {
            return $this->formatDateTime($scheduledEnd, $timezone);
        }

        if ($estimatedDays !== null && $estimatedDays !== '') {
            return ((int) $estimatedDays).' hari';
        }

        return '';
    }

    private function formatDateTime(mixed $value, string $timezone): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return Carbon::parse((string) $value, $timezone)->timezone($timezone)->format('Y-m-d H:i:s');
    }

    private function daysSince(?string $value, Carbon $now, string $timezone): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        $createdAt = Carbon::parse($value, $timezone)->timezone($timezone);

        return max(0, (int) floor(($now->getTimestamp() - $createdAt->getTimestamp()) / 86400));
    }

    private function isOverdue(string $taskStatus, mixed $scheduledEnd, Carbon $now, string $timezone): bool
    {
        if ($taskStatus !== ReleaseTeamMonitoringService::OVERDUE_STATUS
            || $scheduledEnd === null
            || $scheduledEnd === '') {
            return false;
        }

        return Carbon::parse((string) $scheduledEnd, $timezone)->timezone($timezone)->lt($now);
    }

    private function rfcStatusLabel(?string $status, ?string $implementationResult): string
    {
        $rfcStatus = RfcStatus::fromValue($status);

        if ($rfcStatus === null) {
            return RfcStatus::labelFor($status);
        }

        if ($rfcStatus === RfcStatus::CLOSED) {
            $outcome = match ($implementationResult) {
                ImplementationResult::SUCCESS->value => 'successful',
                ImplementationResult::FAILED->value,
                ImplementationResult::ROLLED_BACK->value => 'unsuccessful',
                default => null,
            };

            return match ($outcome) {
                'successful' => 'Ditutup - Berhasil',
                'unsuccessful' => 'Ditutup - Tidak Berhasil',
                default => 'Ditutup',
            };
        }

        return $rfcStatus->label();
    }

    private function queryString(Request $request, string $key, string $default = ''): string
    {
        $value = $request->query($key, $default);

        return is_string($value) ? $value : $default;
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
