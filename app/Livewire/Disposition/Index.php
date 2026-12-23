<?php

namespace App\Livewire\Disposition;

use App\Enums\RfcStatus;
use App\Models\ChangeRequest;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Services\ReleaseTeamMonitoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    /**
     * @var array<int, string>
     */
    private const TASK_STATUSES = [
        'pending',
        'in_progress',
        'successful',
        'rolled_back',
        'cancelled',
    ];

    /**
     * @var array<int, string>
     */
    private const PERIODS = ['all', '7', '30', '90', 'this_month'];

    /**
     * @var array<int, string>
     */
    private const SORTS = ['newest', 'oldest'];

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'status')]
    public string $status = '';

    #[Url(as: 'penerima')]
    public string $recipient = '';

    #[Url(as: 'periode')]
    public string $period = 'all';

    #[Url(as: 'urut')]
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

        if (! in_array($status, self::TASK_STATUSES, true)) {
            return;
        }

        $this->status = $status;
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

    public function render(ReleaseTeamMonitoringService $monitoringService): View
    {
        // Otorisasi diulang agar request Livewire lanjutan tetap diperiksa.
        $this->authorize('viewDisposition');

        $resolvedStatus = in_array($this->status, self::TASK_STATUSES, true) ? $this->status : '';
        $resolvedPeriod = in_array($this->period, self::PERIODS, true) ? $this->period : 'all';
        $resolvedSort = in_array($this->sort, self::SORTS, true) ? $this->sort : 'newest';
        $searchTerm = trim($this->search);

        $members = ReleaseTeamMember::query()
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'role_title']);

        $resolvedRecipientId = $this->resolveRecipientId(
            $members->pluck('id')->map(fn ($id): int => (int) $id)->all()
        );

        $unassignedQuery = ChangeRequest::query()
            ->where('status', RfcStatus::APPROVED->value)
            ->whereDoesntHave('releaseTasks');

        $unassignedCount = (clone $unassignedQuery)->count();
        $unassignedRfcs = $unassignedCount > 0
            ? (clone $unassignedQuery)
                ->orderBy('created_at')
                ->orderBy('id')
                ->limit(5)
                ->get(['id', 'rfc_number', 'title', 'status'])
            : collect();

        $periodRange = $this->periodRange($resolvedPeriod);
        $summary = $this->summary($periodRange);

        $tasksQuery = ReleaseTask::query()
            ->whereHas('changeRequest')
            ->with([
                'changeRequest:id,rfc_number,title,status,submitted_by_id',
                'changeRequest.submittedBy:id,name,opd_id',
                'changeRequest.submittedBy.opd:id,name',
                'changeRequest.implementation:id,change_request_id,implementation_result',
                'releaseTeamMember:id,name,role_title',
            ])
            ->select([
                'id',
                'change_request_id',
                'release_team_member_id',
                'execution_status',
                'created_at',
                'scheduled_end',
                'estimated_days',
            ]);

        if ($resolvedStatus !== '') {
            $tasksQuery->where('release_tasks.execution_status', $resolvedStatus);
        }

        if ($resolvedRecipientId !== null) {
            $tasksQuery->where('release_tasks.release_team_member_id', $resolvedRecipientId);
        }

        if ($periodRange !== null) {
            $tasksQuery->whereBetween('release_tasks.created_at', $periodRange);
        }

        if ($searchTerm !== '') {
            $this->applySearch($tasksQuery, $searchTerm);
        }

        if ($resolvedSort === 'oldest') {
            $tasksQuery->orderBy('release_tasks.created_at')->orderBy('release_tasks.id');
        } else {
            $tasksQuery->orderByDesc('release_tasks.created_at')->orderByDesc('release_tasks.id');
        }

        $tasks = $tasksQuery->paginate(10);
        $now = now();

        $tasks->getCollection()->transform(function (ReleaseTask $task) use ($monitoringService, $now): ReleaseTask {
            $task->setAttribute('is_overdue', $monitoringService->isTaskOverdue($task, $now));
            $task->setAttribute('days_since_disposition', $task->created_at === null
                ? 0
                : max(0, (int) floor(($now->getTimestamp() - $task->created_at->getTimestamp()) / 86400)));

            return $task;
        });

        return view('livewire.disposition.index', [
            'tasks' => $tasks,
            'summary' => $summary,
            'members' => $members,
            'unassignedCount' => $unassignedCount,
            'unassignedRfcs' => $unassignedRfcs,
            'periodLabel' => $this->periodLabel($resolvedPeriod),
            'filtersActive' => $searchTerm !== ''
                || $resolvedStatus !== ''
                || $resolvedRecipientId !== null
                || $resolvedPeriod !== 'all',
            'resolvedStatus' => $resolvedStatus,
            'resolvedRecipientId' => $resolvedRecipientId,
            'resolvedSort' => $resolvedSort,
        ])->title('Ringkasan Disposisi');
    }

    /**
     * @param  Builder<ReleaseTask>  $query
     */
    private function applySearch(Builder $query, string $searchTerm): void
    {
        $pattern = $this->likePattern($searchTerm);

        $query->where(function (Builder $sub) use ($pattern): void {
            $sub->whereHas('changeRequest', function (Builder $rfc) use ($pattern): void {
                $rfc->where(function (Builder $fields) use ($pattern): void {
                    $fields->whereRaw("change_requests.rfc_number LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("change_requests.title LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereHas('submittedBy', function (Builder $user) use ($pattern): void {
                            $user->whereRaw("users.name LIKE ? ESCAPE '!'", [$pattern]);
                        });
                });
            })->orWhereHas('releaseTeamMember', function (Builder $member) use ($pattern): void {
                $member->whereRaw("release_team_members.name LIKE ? ESCAPE '!'", [$pattern]);
            });
        });
    }

    private function likePattern(string $value): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);

        return '%'.$escaped.'%';
    }

    /**
     * @param  array<int, int>  $memberIds
     */
    private function resolveRecipientId(array $memberIds): ?int
    {
        if (! ctype_digit($this->recipient)) {
            return null;
        }

        $recipientId = (int) $this->recipient;

        return in_array($recipientId, $memberIds, true) ? $recipientId : null;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}|null
     */
    private function periodRange(string $period): ?array
    {
        $now = now();

        return match ($period) {
            '7' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            '30' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            '90' => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            default => null,
        };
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
     * @param  array{0: Carbon, 1: Carbon}|null  $periodRange
     * @return array{total: int, pending: int, in_progress: int, successful: int, rolled_back: int}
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
            ->first();

        return [
            'total' => (int) ($row->total_count ?? 0),
            'pending' => (int) ($row->pending_count ?? 0),
            'in_progress' => (int) ($row->in_progress_count ?? 0),
            'successful' => (int) ($row->successful_count ?? 0),
            'rolled_back' => (int) ($row->rolled_back_count ?? 0),
        ];
    }
}
