<?php

namespace App\Services;

use App\Models\ReleaseTask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\LazyCollection;

class DispositionTaskQuery
{
    /**
     * @var array<int, string>
     */
    public const FILTER_STATUSES = [
        'pending',
        'in_progress',
        'successful',
        'rolled_back',
        'cancelled',
        'bermasalah',
    ];

    /**
     * @var array<int, string>
     */
    public const PERIODS = ['all', '7', '30', '90', 'this_month'];

    /**
     * @var array<int, string>
     */
    public const SORTS = ['newest', 'oldest'];

    public function __construct(private ReleaseTeamMonitoringService $monitoringService) {}

    /**
     * @param  array<int, int>  $memberIds
     * @return array{search: string, status: string, recipient_id: ?int, period: string, sort: string}
     */
    public function normalizeFilters(
        string $search,
        string $status,
        string $recipient,
        string $period,
        string $sort,
        array $memberIds,
    ): array {
        return [
            'search' => trim($search),
            'status' => in_array($status, self::FILTER_STATUSES, true) ? $status : '',
            'recipient_id' => $this->resolveRecipientId($recipient, $memberIds),
            'period' => in_array($period, self::PERIODS, true) ? $period : 'all',
            'sort' => in_array($sort, self::SORTS, true) ? $sort : 'newest',
        ];
    }

    /**
     * @param  array{search: string, status: string, recipient_id: ?int, period: string, sort: string}  $filters
     * @return Builder<ReleaseTask>
     */
    public function build(array $filters, ?Carbon $now = null): Builder
    {
        $now = $this->applicationNow($now);

        $query = ReleaseTask::query()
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

        $this->applyFilters($query, $filters, $now);
        $this->applySort($query, $filters['sort']);
        $this->monitoringService->withResponseUpdateFlag($query);

        return $query;
    }

    /**
     * Baris ekspor dibaca sebagai cursor agar tidak memuat seluruh hasil ke memori.
     *
     * @param  array{search: string, status: string, recipient_id: ?int, period: string, sort: string}  $filters
     * @return LazyCollection<int, object>
     */
    public function exportRows(array $filters, ?Carbon $now = null): LazyCollection
    {
        $now = $this->applicationNow($now);

        $query = ReleaseTask::query()
            ->join('change_requests as rfc', 'rfc.id', '=', 'release_tasks.change_request_id')
            ->leftJoin('users as requester', 'requester.id', '=', 'rfc.submitted_by_id')
            ->leftJoin('opds as requester_opd', 'requester_opd.id', '=', 'requester.opd_id')
            ->leftJoin('release_team_members as member', 'member.id', '=', 'release_tasks.release_team_member_id')
            ->leftJoin(
                'change_request_implementations as implementation',
                'implementation.change_request_id',
                '=',
                'rfc.id',
            )
            ->whereNull('rfc.deleted_at');

        $this->applyFilters($query, $filters, $now);
        $this->applySort($query, $filters['sort']);

        $query->select([
            'release_tasks.id as task_id',
            'rfc.id as rfc_id',
            'rfc.rfc_number as rfc_number',
            'rfc.title as rfc_title',
            'rfc.status as rfc_status',
            'requester.name as requester_name',
            'requester_opd.name as opd_name',
            'member.name as member_name',
            'member.role_title as member_role_title',
            'release_tasks.created_at as disposed_at',
            'release_tasks.execution_status as task_status',
            'release_tasks.scheduled_end as scheduled_end',
            'release_tasks.estimated_days as estimated_days',
            'implementation.implementation_result as implementation_result',
        ]);

        return $query->toBase()->cursor();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public function periodRange(string $period, ?Carbon $now = null): ?array
    {
        $now = $this->applicationNow($now);

        return match ($period) {
            '7' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            '30' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            '90' => [$now->copy()->subDays(89)->startOfDay(), $now->copy()->endOfDay()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
            default => null,
        };
    }

    /**
     * @param  array{search: string, status: string, recipient_id: ?int, period: string, sort: string}  $filters
     */
    private function applyFilters(Builder $query, array $filters, Carbon $now): void
    {
        if ($filters['status'] === 'bermasalah') {
            $this->monitoringService->applyProblematicFilter($query, $now);
        } elseif ($filters['status'] !== '') {
            $query->where('release_tasks.execution_status', $filters['status']);
        }

        if ($filters['recipient_id'] !== null) {
            $query->where('release_tasks.release_team_member_id', $filters['recipient_id']);
        }

        $periodRange = $this->periodRange($filters['period'], $now);

        if ($periodRange !== null) {
            $query->whereBetween('release_tasks.created_at', $periodRange);
        }

        if ($filters['search'] !== '') {
            $this->applySearch($query, $filters['search']);
        }
    }

    private function applySort(Builder $query, string $sort): void
    {
        if ($sort === 'oldest') {
            $query->orderBy('release_tasks.created_at')->orderBy('release_tasks.id');
        } else {
            $query->orderByDesc('release_tasks.created_at')->orderByDesc('release_tasks.id');
        }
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
    private function resolveRecipientId(string $recipient, array $memberIds): ?int
    {
        if (! ctype_digit($recipient)) {
            return null;
        }

        $recipientId = (int) $recipient;

        return in_array($recipientId, $memberIds, true) ? $recipientId : null;
    }

    private function applicationNow(?Carbon $now): Carbon
    {
        return ($now ?? now())->copy()->timezone(config('app.timezone'));
    }
}
