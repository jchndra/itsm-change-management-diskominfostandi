<?php

namespace App\Livewire\Disposition;

use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Services\DispositionTaskQuery;
use App\Services\ReleaseTeamMonitoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'rfc_q')]
    public string $search = '';

    #[Url(as: 'rfc_status')]
    public string $status = '';

    #[Url(as: 'rfc_penerima')]
    public string $recipient = '';

    #[Url(as: 'rfc_periode')]
    public string $period = 'all';

    #[Url(as: 'rfc_urut')]
    public string $sort = 'newest';

    public function mount(): void
    {
        $this->authorize('viewDisposition');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'recipient', 'period', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function filterByStatus(string $status): void
    {
        $this->authorize('viewDisposition');

        if (! in_array($status, DispositionTaskQuery::FILTER_STATUSES, true)) {
            return;
        }

        $this->status = $status;
        $this->resetPage();
    }

    public function toggleStatus(string $status): void
    {
        $this->authorize('viewDisposition');

        if (! in_array($status, DispositionTaskQuery::FILTER_STATUSES, true)) {
            return;
        }

        $this->status = $this->status === $status ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->authorize('viewDisposition');

        $this->search = '';
        $this->status = '';
        $this->recipient = '';
        $this->period = 'all';
        $this->sort = 'newest';

        $this->resetPage();
    }

    public function refreshData(): void
    {
        $this->authorize('viewDisposition');
    }

    public function render(
        DispositionTaskQuery $dispositionTaskQuery,
        ReleaseTeamMonitoringService $monitoringService,
    ): View {
        // Otorisasi diulang agar request Livewire lanjutan tetap diperiksa.
        $this->authorize('viewDisposition');

        $members = ReleaseTeamMember::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'role_title']);

        $memberIds = $members->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $filters = $dispositionTaskQuery->normalizeFilters(
            $this->search,
            $this->status,
            $this->recipient,
            $this->period,
            $this->sort,
            $memberIds,
        );

        $searchTerm = $filters['search'];
        $resolvedStatus = $filters['status'];
        $resolvedPeriod = $filters['period'];
        $resolvedSort = $filters['sort'];
        $resolvedRecipientId = $filters['recipient_id'];
        $resolvedRecipientName = $resolvedRecipientId === null
            ? null
            : $members->firstWhere('id', $resolvedRecipientId)?->name;
        $now = now();

        $periodRange = $dispositionTaskQuery->periodRange($resolvedPeriod, $now);
        $summary = $this->summary($periodRange);

        $tasksQuery = $dispositionTaskQuery->build($filters, $now);
        $tasks = $tasksQuery->paginate(10);

        $tasks->getCollection()->transform(function (ReleaseTask $task) use ($monitoringService, $now): ReleaseTask {
            $task->setAttribute('is_overdue', $monitoringService->isTaskOverdue($task, $now));
            $task->setAttribute('waiting_tone', $monitoringService->waitingResponseTone($task, $now));
            $task->setAttribute('days_since_disposition', $task->created_at === null
                ? 0
                : max(0, (int) floor(($now->getTimestamp() - $task->created_at->getTimestamp()) / 86400)));

            return $task;
        });

        $baseQuery = [
            'rfc_q' => $searchTerm,
            'rfc_status' => $resolvedStatus,
            'rfc_penerima' => $resolvedRecipientId === null ? '' : (string) $resolvedRecipientId,
            'rfc_periode' => $resolvedPeriod === 'all' ? '' : $resolvedPeriod,
            'rfc_urut' => $resolvedSort === 'newest' ? '' : $resolvedSort,
        ];
        $filterChips = [];

        if ($resolvedRecipientId !== null) {
            $filterChips[] = [
                'label' => 'Penerima: '.($resolvedRecipientName ?? '-'),
                'url' => $this->monitoringUrl(array_merge($baseQuery, ['rfc_penerima' => ''])),
                'remove_label' => 'Hapus filter penerima',
            ];
        }

        if ($resolvedStatus === 'bermasalah') {
            $filterChips[] = [
                'label' => 'Status: Bermasalah',
                'url' => $this->monitoringUrl(array_merge($baseQuery, ['rfc_status' => ''])),
                'remove_label' => 'Hapus filter status bermasalah',
            ];
        }

        return view('livewire.disposition.index', [
            'tasks' => $tasks,
            'summary' => $summary,
            'distributionItems' => $this->statusDistributionItems($summary),
            'members' => $members,
            'periodLabel' => $this->periodLabel($resolvedPeriod),
            'filtersActive' => $searchTerm !== ''
                || $resolvedStatus !== ''
                || $resolvedRecipientId !== null
                || $resolvedPeriod !== 'all',
            'filterChips' => $filterChips,
            'resolvedStatus' => $resolvedStatus,
            'resolvedRecipientId' => $resolvedRecipientId,
            'resolvedSort' => $resolvedSort,
            'exportUrl' => route('disposition.export', array_filter(
                $baseQuery,
                fn (string $value): bool => $value !== '',
            )),
            'lastUpdatedAt' => $now->copy()->timezone(config('app.timezone'))->format('H.i'),
        ]);
    }

    /**
     * @param  array<string, string>  $query
     */
    private function monitoringUrl(array $query): string
    {
        return route('change-manager.monitoring', array_merge(
            ['tab' => 'rfc'],
            array_filter($query, fn (string $value): bool => $value !== ''),
        ));
    }

    private function periodLabel(string $period): string
    {
        return match ($period) {
            '7' => '7 hari terakhir',
            '30' => '30 hari terakhir',
            '90' => '90 hari terakhir',
            'this_month' => 'Bulan ini',
            default => 'Semua waktu',
        };
    }

    /**
     * @param  array{total: int, pending: int, in_progress: int, successful: int, rolled_back: int, cancelled: int}  $summary
     * @return array<int, array{key: string, label: string, count: int, color: string, pattern?: bool}>
     */
    private function statusDistributionItems(array $summary): array
    {
        return [
            [
                'key' => 'pending',
                'label' => 'Menunggu',
                'count' => $summary['pending'],
                'color' => 'bg-amber-300',
            ],
            [
                'key' => 'in_progress',
                'label' => 'Dikerjakan',
                'count' => $summary['in_progress'],
                'color' => 'bg-blue-500',
            ],
            [
                'key' => 'successful',
                'label' => 'Selesai berhasil',
                'count' => $summary['successful'],
                'color' => 'bg-emerald-500',
            ],
            [
                'key' => 'rolled_back',
                'label' => 'Belum berhasil',
                'count' => $summary['rolled_back'],
                'color' => 'bg-orange-700',
            ],
            [
                'key' => 'cancelled',
                'label' => 'Dibatalkan',
                'count' => $summary['cancelled'],
                'color' => 'bg-slate-300',
                'pattern' => true,
            ],
        ];
    }

    /**
     * @param  array{0: Carbon, 1: Carbon}|null  $periodRange
     * @return array{total: int, pending: int, in_progress: int, successful: int, rolled_back: int, cancelled: int}
     */
    private function summary(?array $periodRange): array
    {
        $query = DB::table('release_tasks')
            ->join('change_requests', 'change_requests.id', '=', 'release_tasks.change_request_id')
            ->whereNull('change_requests.deleted_at');

        if ($periodRange !== null) {
            $query->whereBetween('release_tasks.created_at', $periodRange);
        }

        $row = $query
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.execution_status = ? THEN 1 ELSE 0 END) as pending_count',
                ['pending'],
            )
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.execution_status = ? THEN 1 ELSE 0 END) as in_progress_count',
                ['in_progress'],
            )
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.execution_status = ? THEN 1 ELSE 0 END) as successful_count',
                ['successful'],
            )
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.execution_status = ? THEN 1 ELSE 0 END) as rolled_back_count',
                ['rolled_back'],
            )
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.execution_status = ? THEN 1 ELSE 0 END) as cancelled_count',
                ['cancelled'],
            )
            ->first();

        return [
            'total' => (int) ($row->total_count ?? 0),
            'pending' => (int) ($row->pending_count ?? 0),
            'in_progress' => (int) ($row->in_progress_count ?? 0),
            'successful' => (int) ($row->successful_count ?? 0),
            'rolled_back' => (int) ($row->rolled_back_count ?? 0),
            'cancelled' => (int) ($row->cancelled_count ?? 0),
        ];
    }
}
