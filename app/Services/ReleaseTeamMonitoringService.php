<?php

namespace App\Services;

use App\Enums\ReleaseTeamDivision;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReleaseTeamMonitoringService
{
    public const WAITING_THRESHOLD_DAYS = 3;

    /**
     * Tipe pembaruan tugas yang dianggap sebagai respons Tim Rilis.
     *
     * @var array<int, string>
     */
    private const RESPONSE_UPDATE_TYPES = [
        'estimate_set',
        'risk_analysis_submitted',
        'started',
    ];

    /**
     * @var array<int, string>
     */
    public const ACTIVE_STATUSES = ['pending', 'in_progress'];

    /**
     * Status tugas yang dihitung terlambat bila scheduled_end sudah terlewati.
     */
    public const OVERDUE_STATUS = 'in_progress';

    /**
     * @var array<int, string>
     */
    private const COMPLETED_STATUSES = ['successful', 'rolled_back'];

    /**
     * Ringkasan kinerja anggota Tim Rilis aktif yang tertaut akun dalam periode.
     *
     * Definisi metrik per anggota:
     * - Diterima: tugas dengan release_tasks.created_at dalam periode.
     * - Selesai berhasil: tugas successful dengan executed_at dalam periode.
     * - Rollback: tugas rolled_back dengan executed_at dalam periode.
     * - Dibatalkan: tugas cancelled dengan updated_at dalam periode; tidak dihitung sebagai kinerja.
     * - Aktif sekarang: tugas pending + in_progress saat ini (tidak terpengaruh periode).
     * - Menunggu respons: tugas pending tanpa update bertipe estimate_set,
     *   risk_analysis_submitted, atau started, dengan umur sejak created_at
     *   lebih besar atau sama dengan WAITING_THRESHOLD_DAYS.
     * - Terlambat: tugas in_progress dengan scheduled_end lebih kecil dari sekarang.
     * - Ketepatan waktu (%): dari tugas selesai (successful + rolled_back) dalam
     *   periode yang memiliki scheduled_end, persentase executed_at <= scheduled_end.
     *   null bila tidak ada tugas pembagi.
     * - Rata-rata waktu respons: rata-rata selisih created_at tugas ke update
     *   respons pertama untuk tugas yang diterima dalam periode; null bila tidak ada.
     * - Aktivitas terakhir: waktu terbaru dari release_task_updates oleh user_id
     *   anggota atau executed_at tugasnya; null bila belum pernah.
     * - Total tugas sepanjang waktu: jumlah tugas non-terhapus untuk membedakan
     *   anggota yang belum pernah menerima RFC.
     *
     * Status per anggota (urutan prioritas): attention, working, idle, never.
     * Severity ditambahkan tanpa mengubah status: critical, warning, ok, neutral.
     * Kondisi anggota menghitung tiap anggota sekali menurut kondisi terburuk:
     * late (critical), waiting (warning), working (ok), standby (idle),
     * atau never.
     *
     * @return array{
     *     summary: array{
     *         members: int,
     *         received: int,
     *         successful: int,
     *         status_counts: array{attention: int, working: int, idle: int, never: int},
     *         condition_counts: array{late: int, waiting: int, working: int, standby: int, never: int},
     *         previous: array{
     *             received: int,
     *             successful: int,
     *             received_change_percentage: ?float,
     *             successful_change_percentage: ?float
     *         }
     *     },
     *     members: array<int, array{
     *         id: int,
     *         name: string,
     *         division: string,
     *         status: string,
     *         severity: string,
     *         received: int,
     *         active: int,
     *         successful: int,
     *         rolled_back: int,
     *         cancelled: int,
     *         late: int,
     *         waiting_response: int,
     *         oldest_waiting_days: int,
     *         on_time_percentage: ?float,
     *         on_time_count: int,
     *         on_time_total: int,
     *         avg_response_seconds: ?float,
     *         last_activity: ?Carbon,
     *         total_tasks: int
     *     }>,
     *     ranking: array<int, array<string, mixed>>,
     *     without_tasks: array<int, array{
     *         id: int,
     *         name: string,
     *         division: string,
     *         status: string,
     *         never: bool,
     *         total_tasks: int
     *     }>,
     *     follow_up_tasks: array<int, array{
     *         task_id: int,
     *         rfc_id: int,
     *         rfc_number: string,
     *         title: string,
     *         member_id: int,
     *         member_name: string,
     *         division: string,
     *         issue: string,
     *         issue_label: string,
     *         age_days: int,
     *         scheduled_end: ?Carbon
     *     }>
     * }
     */
    public function overview(Carbon $start, Carbon $end, ?Carbon $now = null): array
    {
        $timezone = config('app.timezone');
        $now = ($now ?? now())->copy()->timezone($timezone);
        $periodStart = $start->copy()->timezone($timezone)->startOfDay();
        $periodEnd = $end->copy()->timezone($timezone)->endOfDay();

        $members = ReleaseTeamMember::query()
            ->active()
            ->linked()
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'user_id', 'name', 'role_title']);

        if ($members->isEmpty()) {
            return $this->emptyOverview();
        }

        $memberIds = $members->pluck('id')->all();
        $tasks = $this->tasksForPeriod($memberIds, $periodStart, $periodEnd);
        $responseUpdates = $this->responseUpdatesFor($tasks, $periodStart, $periodEnd);
        $totals = $this->allTimeTotals($memberIds);
        $lastUpdates = $this->lastUpdateTimes($memberIds);
        $waitingCutoff = $now->copy()->subDays(self::WAITING_THRESHOLD_DAYS);
        [$previousStart, $previousEnd] = $this->previousPeriodRange($periodStart, $periodEnd);
        $previousCounts = $this->periodTotals($memberIds, $previousStart, $previousEnd);
        $followUpTasks = [];

        $rows = $members
            ->map(function (ReleaseTeamMember $member) use (
                $tasks,
                $responseUpdates,
                $totals,
                $lastUpdates,
                $periodStart,
                $periodEnd,
                $now,
                $waitingCutoff,
                $timezone,
                &$followUpTasks,
            ): array {
                $memberTasks = $tasks->get($member->id, collect());
                $totalsRow = $totals->get($member->id);
                $lastUpdateAt = $lastUpdates->get($member->id);
                $lastExecutedAt = $totalsRow?->last_executed_at;
                $lastActivity = $this->latestTimestamp([
                    $lastUpdateAt !== null ? Carbon::parse($lastUpdateAt, $timezone) : null,
                    $lastExecutedAt !== null ? Carbon::parse($lastExecutedAt, $timezone) : null,
                ]);

                $metrics = [
                    'received' => 0,
                    'successful' => 0,
                    'rolled_back' => 0,
                    'cancelled' => 0,
                    'active' => 0,
                    'late' => 0,
                    'waiting_response' => 0,
                    'on_time_percentage' => null,
                    'on_time_count' => 0,
                    'on_time_total' => 0,
                    'avg_response_seconds' => null,
                ];
                $onTimeCount = 0;
                $responseDurations = [];
                $oldestWaitingDays = 0;

                foreach ($memberTasks as $task) {
                    $isReceivedInPeriod = $task->created_at !== null
                        && $task->created_at->betweenIncluded($periodStart, $periodEnd);
                    $isExecutedInPeriod = $task->executed_at !== null
                        && $task->executed_at->betweenIncluded($periodStart, $periodEnd);
                    $isCancelledInPeriod = $task->execution_status === 'cancelled'
                        && $task->updated_at !== null
                        && $task->updated_at->betweenIncluded($periodStart, $periodEnd);

                    if ($isReceivedInPeriod) {
                        $metrics['received']++;

                        $firstResponse = $responseUpdates->get($task->id);

                        if ($firstResponse !== null && $task->created_at !== null) {
                            $responseDurations[] = $firstResponse->getTimestamp() - $task->created_at->getTimestamp();
                        }
                    }

                    if (in_array($task->execution_status, self::ACTIVE_STATUSES, true)) {
                        $metrics['active']++;
                    }

                    if ($task->execution_status === 'successful' && $isExecutedInPeriod) {
                        $metrics['successful']++;
                    }

                    if ($task->execution_status === 'rolled_back' && $isExecutedInPeriod) {
                        $metrics['rolled_back']++;
                    }

                    if ($isCancelledInPeriod) {
                        $metrics['cancelled']++;
                    }

                    $isLate = $this->isTaskOverdue($task, $now);

                    if ($isLate) {
                        $metrics['late']++;
                    }

                    $isWaiting = $task->execution_status === 'pending'
                        && $task->created_at !== null
                        && $task->created_at->lte($waitingCutoff)
                        && ! $responseUpdates->has($task->id);

                    if ($isWaiting) {
                        $metrics['waiting_response']++;
                        $waitingDays = $this->elapsedDays($task->created_at, $now);
                        $oldestWaitingDays = max($oldestWaitingDays, $waitingDays);
                    }

                    if ($isLate || $isWaiting) {
                        $rfc = $task->changeRequest;
                        $scheduledEnd = $task->scheduled_end?->copy()->timezone($timezone);
                        $issue = $isLate ? 'critical' : 'warning';

                        $followUpTasks[] = [
                            'task_id' => (int) $task->id,
                            'rfc_id' => (int) $task->change_request_id,
                            'rfc_number' => $rfc?->displayIdentifier() ?? 'RFC #'.$task->change_request_id,
                            'title' => (string) ($rfc?->title ?? ''),
                            'member_id' => (int) $member->id,
                            'member_name' => (string) $member->name,
                            'division' => (string) ($member->role_title ?? ''),
                            'issue' => $issue,
                            'issue_label' => $isLate ? 'Terlambat' : 'Menunggu respons',
                            'age_days' => $isLate
                                ? max(1, $this->elapsedDays($scheduledEnd, $now))
                                : $waitingDays,
                            'scheduled_end' => $scheduledEnd,
                        ];
                    }

                    if (in_array($task->execution_status, self::COMPLETED_STATUSES, true)
                        && $isExecutedInPeriod
                        && $task->scheduled_end !== null) {
                        $metrics['on_time_total']++;

                        if ($task->executed_at !== null && $task->executed_at->lte($task->scheduled_end)) {
                            $onTimeCount++;
                        }
                    }
                }

                if ($metrics['on_time_total'] > 0) {
                    $metrics['on_time_count'] = $onTimeCount;
                    $metrics['on_time_percentage'] = round(
                        ($onTimeCount / $metrics['on_time_total']) * 100,
                        1,
                    );
                }

                if ($responseDurations !== []) {
                    $metrics['avg_response_seconds'] = round(array_sum($responseDurations) / count($responseDurations), 1);
                }

                $totalTasks = (int) ($totalsRow?->total_tasks ?? 0);
                $status = $this->memberStatus($metrics, $totalTasks);

                return [
                    'id' => (int) $member->id,
                    'name' => (string) $member->name,
                    'division' => (string) ($member->role_title ?? ''),
                    'status' => $status,
                    'severity' => $this->memberSeverity($metrics, $status),
                    ...$metrics,
                    'oldest_waiting_days' => $oldestWaitingDays,
                    'last_activity' => $lastActivity,
                    'total_tasks' => $totalTasks,
                ];
            })
            ->values();

        usort($followUpTasks, function (array $left, array $right): int {
            $severityOrder = ['critical' => 0, 'warning' => 1];

            return ($severityOrder[$left['issue']] <=> $severityOrder[$right['issue']])
                ?: ($right['age_days'] <=> $left['age_days'])
                ?: strcmp($left['rfc_number'], $right['rfc_number'])
                ?: ($left['task_id'] <=> $right['task_id']);
        });

        $ranking = $rows
            ->sort(function (array $left, array $right): int {
                return [$right['successful'], $right['received']] <=> [$left['successful'], $left['received']]
                    ?: strcasecmp($left['name'], $right['name']);
            })
            ->values();

        $withoutTasks = $rows
            ->filter(fn (array $row): bool => $row['received'] === 0)
            ->sort(function (array $left, array $right): int {
                return [$left['status'] === 'never', $left['name']] <=> [$right['status'] === 'never', $right['name']];
            })
            ->map(fn (array $row): array => [
                'id' => $row['id'],
                'name' => $row['name'],
                'division' => $row['division'],
                'status' => $row['status'],
                'never' => $row['status'] === 'never',
                'total_tasks' => $row['total_tasks'],
            ])
            ->values();

        $statusCounts = [
            'attention' => 0,
            'working' => 0,
            'idle' => 0,
            'never' => 0,
        ];
        $conditionCounts = [
            'late' => 0,
            'waiting' => 0,
            'working' => 0,
            'standby' => 0,
            'never' => 0,
        ];

        foreach ($rows as $row) {
            $statusCounts[$row['status']]++;

            $condition = match (true) {
                $row['severity'] === 'critical' => 'late',
                $row['severity'] === 'warning' => 'waiting',
                $row['severity'] === 'ok' => 'working',
                $row['status'] === 'idle' => 'standby',
                default => 'never',
            };

            $conditionCounts[$condition]++;
        }

        $receivedTotal = (int) $rows->sum('received');
        $successfulTotal = (int) $rows->sum('successful');
        $previousReceived = (int) ($previousCounts['received'] ?? 0);
        $previousSuccessful = (int) ($previousCounts['successful'] ?? 0);

        return [
            'summary' => [
                'members' => $rows->count(),
                'received' => $receivedTotal,
                'successful' => $successfulTotal,
                'status_counts' => $statusCounts,
                'condition_counts' => $conditionCounts,
                'previous' => [
                    'received' => $previousReceived,
                    'successful' => $previousSuccessful,
                    'received_change_percentage' => $this->percentageChange($receivedTotal, $previousReceived),
                    'successful_change_percentage' => $this->percentageChange($successfulTotal, $previousSuccessful),
                ],
            ],
            'members' => $ranking->all(),
            'ranking' => $ranking->all(),
            'without_tasks' => $withoutTasks->all(),
            'follow_up_tasks' => $followUpTasks,
        ];
    }

    /**
     * Beban tugas aktif dan terlambat saat ini per anggota dalam satu query agregat.
     *
     * @param  array<int, int|string>  $memberIds
     * @return array<int, array{active: int, late: int}>
     */
    public function currentLoadByMember(array $memberIds, ?Carbon $now = null): array
    {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map('intval', $memberIds),
            fn (int $memberId): bool => $memberId > 0,
        )));

        $loads = [];

        foreach ($normalizedIds as $memberId) {
            $loads[$memberId] = ['active' => 0, 'late' => 0];
        }

        if ($normalizedIds === []) {
            return $loads;
        }

        $timezone = config('app.timezone');
        $now = ($now ?? now())->copy()->timezone($timezone);

        $rows = DB::table('release_tasks')
            ->join('change_requests', 'change_requests.id', '=', 'release_tasks.change_request_id')
            ->whereNull('change_requests.deleted_at')
            ->whereIn('release_tasks.release_team_member_id', $normalizedIds)
            ->groupBy('release_tasks.release_team_member_id')
            ->select('release_tasks.release_team_member_id as member_id')
            ->selectRaw(
                "SUM(CASE WHEN release_tasks.execution_status IN ('pending', 'in_progress') THEN 1 ELSE 0 END) as active_count"
            )
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.execution_status = ? AND release_tasks.scheduled_end IS NOT NULL AND release_tasks.scheduled_end < ? THEN 1 ELSE 0 END) as late_count',
                [self::OVERDUE_STATUS, $now],
            )
            ->get();

        foreach ($rows as $row) {
            $memberId = (int) $row->member_id;

            $loads[$memberId] = [
                'active' => (int) $row->active_count,
                'late' => (int) $row->late_count,
            ];
        }

        return $loads;
    }

    /**
     * Apakah tugas sedang dikerjakan dan sudah melewati tenggat.
     */
    public function isTaskOverdue(ReleaseTask $task, ?Carbon $now = null): bool
    {
        if ($task->execution_status !== self::OVERDUE_STATUS || $task->scheduled_end === null) {
            return false;
        }

        $timezone = config('app.timezone');
        $now = ($now ?? now())->copy()->timezone($timezone);
        $scheduledEnd = $task->scheduled_end->copy()->timezone($timezone);

        return $scheduledEnd->lt($now);
    }

    /**
     * Batasi query tugas menjadi tugas bermasalah: terlambat atau menunggu
     * respons pada atau melewati ambang tanpa update respons.
     *
     * @param  Builder<ReleaseTask>  $query
     */
    public function applyProblematicFilter(Builder $query, ?Carbon $now = null): Builder
    {
        $timezone = config('app.timezone');
        $now = ($now ?? now())->copy()->timezone($timezone);

        return $query->where(function (Builder $problematic) use ($now): void {
            $problematic
                ->where(function (Builder $late) use ($now): void {
                    $late->where('release_tasks.execution_status', self::OVERDUE_STATUS)
                        ->whereNotNull('release_tasks.scheduled_end')
                        ->where('release_tasks.scheduled_end', '<', $now);
                })
                ->orWhere(function (Builder $waiting) use ($now): void {
                    $this->applyWaitingResponseFilter($waiting, $now);
                });
        });
    }

    /**
     * Ringkasan tugas bermasalah untuk lencana header halaman dalam satu query agregat.
     *
     * @return array{count: int, has_overdue: bool}
     */
    public function problematicTaskSummary(?Carbon $now = null): array
    {
        $timezone = config('app.timezone');
        $now = ($now ?? now())->copy()->timezone($timezone);

        $row = $this->applyProblematicFilter(
            ReleaseTask::query()
                ->join('change_requests', 'change_requests.id', '=', 'release_tasks.change_request_id')
                ->whereNull('change_requests.deleted_at'),
            $now,
        )
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.execution_status = ? AND release_tasks.scheduled_end IS NOT NULL AND release_tasks.scheduled_end < ? THEN 1 ELSE 0 END) as overdue_count',
                [self::OVERDUE_STATUS, $now],
            )
            ->first();

        return [
            'count' => (int) ($row->total_count ?? 0),
            'has_overdue' => (int) ($row->overdue_count ?? 0) > 0,
        ];
    }

    /**
     * Batasi query ke tugas pending yang mencapai ambang tanpa update respons.
     *
     * @param  Builder<ReleaseTask>  $query
     */
    public function applyWaitingResponseFilter(Builder $query, ?Carbon $now = null): Builder
    {
        $timezone = config('app.timezone');
        $now = ($now ?? now())->copy()->timezone($timezone);
        $waitingCutoff = $now->copy()->subDays(self::WAITING_THRESHOLD_DAYS);

        return $query->where('release_tasks.execution_status', 'pending')
            ->whereNotNull('release_tasks.created_at')
            ->where('release_tasks.created_at', '<=', $waitingCutoff)
            ->whereDoesntHave('updates', function (Builder $updates): void {
                $updates->whereIn('type', self::RESPONSE_UPDATE_TYPES);
            });
    }

    /**
     * Tambahkan penanda keberadaan update respons pada query tugas.
     *
     * @param  Builder<ReleaseTask>  $query
     */
    public function withResponseUpdateFlag(Builder $query): Builder
    {
        return $query->withExists([
            'updates as has_response_update' => function (Builder $updates): void {
                $updates->whereIn('type', self::RESPONSE_UPDATE_TYPES);
            },
        ]);
    }

    /**
     * Tentukan warna penanda tugas pending: warning bila mencapai ambang tanpa
     * respons, selain itu netral.
     */
    public function waitingResponseTone(ReleaseTask $task, ?Carbon $now = null): string
    {
        if ($task->execution_status !== 'pending' || $task->created_at === null) {
            return 'neutral';
        }

        $timezone = config('app.timezone');
        $now = ($now ?? now())->copy()->timezone($timezone);
        $createdAt = $task->created_at->copy()->timezone($timezone);
        $waitingCutoff = $now->copy()->subDays(self::WAITING_THRESHOLD_DAYS);
        $hasResponseUpdate = (bool) ($task->getAttribute('has_response_update') ?? false);

        return $createdAt->lte($waitingCutoff) && ! $hasResponseUpdate
            ? 'warning'
            : 'neutral';
    }

    /**
     * Urutkan anggota dari beban aktif paling ringan lalu nama, serta tentukan
     * satu anggota disarankan yang beban aktifnya paling sedikit dan tanpa tugas terlambat.
     *
     * @param  Collection<int, ReleaseTeamMember>  $members
     * @param  array<int, array{active: int, late: int}>  $memberLoads
     * @return array{members: Collection<int, ReleaseTeamMember>, suggested_member_id: ?int}
     */
    public function rankMembersByLoad(Collection $members, array $memberLoads): array
    {
        $sortedMembers = $members
            ->sort(function (ReleaseTeamMember $left, ReleaseTeamMember $right) use ($memberLoads): int {
                $leftLoad = $memberLoads[(int) $left->id] ?? ['active' => 0, 'late' => 0];
                $rightLoad = $memberLoads[(int) $right->id] ?? ['active' => 0, 'late' => 0];

                return ($leftLoad['active'] <=> $rightLoad['active'])
                    ?: strcasecmp($left->name, $right->name)
                    ?: ((int) $left->id <=> (int) $right->id);
            })
            ->values();

        $suggestedMember = $sortedMembers->first(
            fn (ReleaseTeamMember $member): bool => ($memberLoads[(int) $member->id]['late'] ?? 0) === 0
        );

        return [
            'members' => $sortedMembers,
            'suggested_member_id' => $suggestedMember?->id,
        ];
    }

    /**
     * Terapkan pencarian nama, bagian, dan severity pada baris anggota.
     *
     * @param  array<int, array<string, mixed>>  $members
     * @param  array{search?: string, division?: string, severity?: string}  $filters
     * @return array<int, array<string, mixed>>
     */
    public function filterMembers(array $members, array $filters): array
    {
        $search = mb_substr(trim((string) ($filters['search'] ?? '')), 0, 200);
        $division = (string) ($filters['division'] ?? '');
        $severity = (string) ($filters['severity'] ?? '');

        if (! ReleaseTeamDivision::isValid($division)) {
            $division = '';
        }

        if (! in_array($severity, ['critical', 'warning', 'ok', 'neutral', 'attention'], true)) {
            $severity = '';
        }

        return array_values(array_filter($members, function (array $member) use ($search, $division, $severity): bool {
            if ($search !== '' && mb_stripos((string) $member['name'], $search) === false) {
                return false;
            }

            if ($division !== '' && $member['division'] !== $division) {
                return false;
            }

            if ($severity === 'attention') {
                return in_array($member['severity'], ['critical', 'warning'], true);
            }

            if ($severity !== '' && $member['severity'] !== $severity) {
                return false;
            }

            return true;
        }));
    }

    /**
     * Daftar tugas terbaru seorang anggota, diurutkan dari yang terakhir diterima.
     *
     * @return array<int, array{
     *     task_id: int,
     *     rfc_id: int,
     *     rfc_number: string,
     *     title: string,
     *     status: string,
     *     received_at: ?Carbon,
     *     scheduled_end: ?Carbon,
     *     executed_at: ?Carbon,
     *     is_late: bool
     * }>
     */
    public function memberDetail(ReleaseTeamMember $member, int $limit = 20, ?Carbon $now = null): array
    {
        $timezone = config('app.timezone');
        $now = ($now ?? now())->copy()->timezone($timezone);

        return ReleaseTask::query()
            ->with(['changeRequest:id,rfc_number,title,status'])
            ->where('release_team_member_id', $member->getKey())
            ->whereHas('changeRequest')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get([
                'id',
                'change_request_id',
                'execution_status',
                'created_at',
                'scheduled_end',
                'executed_at',
            ])
            ->map(function (ReleaseTask $task) use ($now, $timezone): array {
                $rfc = $task->changeRequest;
                $scheduledEnd = $task->scheduled_end?->copy()->timezone($timezone);
                $executedAt = $task->executed_at?->copy()->timezone($timezone);

                return [
                    'task_id' => (int) $task->id,
                    'rfc_id' => (int) $task->change_request_id,
                    'rfc_number' => $rfc?->displayIdentifier() ?? 'RFC #'.$task->change_request_id,
                    'title' => (string) ($rfc?->title ?? ''),
                    'status' => (string) $task->execution_status,
                    'received_at' => $task->created_at?->copy()->timezone($timezone),
                    'scheduled_end' => $scheduledEnd,
                    'executed_at' => $executedAt,
                    'is_late' => $this->isTaskLate($task, $scheduledEnd, $executedAt, $now),
                ];
            })
            ->all();
    }

    /**
     * Tugas yang relevan untuk metrik periode: diterima, dieksekusi, atau
     * dibatalkan dalam periode, serta yang masih aktif saat ini.
     *
     * @param  array<int, int>  $memberIds
     * @return Collection<int, Collection<int, ReleaseTask>>
     */
    private function tasksForPeriod(array $memberIds, Carbon $start, Carbon $end): Collection
    {
        return ReleaseTask::query()
            ->with(['changeRequest:id,rfc_number,title'])
            ->whereIn('release_team_member_id', $memberIds)
            ->whereHas('changeRequest')
            ->where(function (Builder $query) use ($start, $end): void {
                $query->whereBetween('created_at', [$start, $end])
                    ->orWhereBetween('executed_at', [$start, $end])
                    ->orWhere(function (Builder $cancelled) use ($start, $end): void {
                        $cancelled->where('execution_status', 'cancelled')
                            ->whereBetween('updated_at', [$start, $end]);
                    })
                    ->orWhereIn('execution_status', self::ACTIVE_STATUSES);
            })
            ->get([
                'id',
                'change_request_id',
                'release_team_member_id',
                'execution_status',
                'created_at',
                'updated_at',
                'executed_at',
                'scheduled_end',
            ])
            ->groupBy('release_team_member_id');
    }

    /**
     * Waktu respons pertama per tugas untuk tugas yang membutuhkan deteksi
     * menunggu respons atau perhitungan rata-rata respons.
     *
     * @param  Collection<int, Collection<int, ReleaseTask>>  $tasks
     * @return Collection<int, Carbon>
     */
    private function responseUpdatesFor(Collection $tasks, Carbon $start, Carbon $end): Collection
    {
        $taskIds = [];

        foreach ($tasks as $memberTasks) {
            foreach ($memberTasks as $task) {
                $isReceivedInPeriod = $task->created_at !== null
                    && $task->created_at->betweenIncluded($start, $end);

                if ($task->execution_status === 'pending' || $isReceivedInPeriod) {
                    $taskIds[] = $task->id;
                }
            }
        }

        if ($taskIds === []) {
            return collect();
        }

        return DB::table('release_task_updates')
            ->whereIn('release_task_id', $taskIds)
            ->whereIn('type', self::RESPONSE_UPDATE_TYPES)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['release_task_id', 'created_at'])
            ->groupBy('release_task_id')
            ->map(fn (Collection $updates): Carbon => Carbon::parse($updates->first()->created_at, config('app.timezone')));
    }

    /**
     * Total tugas sepanjang waktu dan eksekusi terakhir per anggota.
     *
     * @param  array<int, int>  $memberIds
     * @return Collection<int, object{member_id: int, total_tasks: int, last_executed_at: ?string}>
     */
    private function allTimeTotals(array $memberIds): Collection
    {
        return DB::table('release_tasks')
            ->join('change_requests', 'change_requests.id', '=', 'release_tasks.change_request_id')
            ->whereNull('change_requests.deleted_at')
            ->whereIn('release_tasks.release_team_member_id', $memberIds)
            ->groupBy('release_tasks.release_team_member_id')
            ->select('release_tasks.release_team_member_id as member_id')
            ->selectRaw('COUNT(*) as total_tasks')
            ->selectRaw('MAX(release_tasks.executed_at) as last_executed_at')
            ->get()
            ->keyBy('member_id');
    }

    /**
     * Pembaruan terakhir per anggota atas tugasnya sendiri oleh akun anggotanya.
     *
     * @param  array<int, int>  $memberIds
     * @return Collection<int, string>
     */
    private function lastUpdateTimes(array $memberIds): Collection
    {
        return DB::table('release_task_updates')
            ->join('release_tasks', 'release_tasks.id', '=', 'release_task_updates.release_task_id')
            ->join('change_requests', 'change_requests.id', '=', 'release_tasks.change_request_id')
            ->join('release_team_members', 'release_team_members.id', '=', 'release_tasks.release_team_member_id')
            ->whereNull('change_requests.deleted_at')
            ->whereIn('release_team_members.id', $memberIds)
            ->whereColumn('release_task_updates.user_id', 'release_team_members.user_id')
            ->groupBy('release_team_members.id')
            ->select('release_team_members.id as member_id')
            ->selectRaw('MAX(release_task_updates.created_at) as last_update_at')
            ->pluck('last_update_at', 'member_id');
    }

    /**
     * @param  array{late: int, waiting_response: int, active: int}  $metrics
     */
    private function memberStatus(array $metrics, int $totalTasks): string
    {
        if ($metrics['late'] > 0 || $metrics['waiting_response'] > 0) {
            return 'attention';
        }

        if ($metrics['active'] > 0) {
            return 'working';
        }

        if ($totalTasks > 0) {
            return 'idle';
        }

        return 'never';
    }

    /**
     * @param  array{late: int, waiting_response: int, active: int}  $metrics
     */
    private function memberSeverity(array $metrics, string $status): string
    {
        if ($metrics['late'] > 0) {
            return 'critical';
        }

        if ($metrics['waiting_response'] > 0) {
            return 'warning';
        }

        if ($status === 'working') {
            return 'ok';
        }

        return 'neutral';
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function previousPeriodRange(Carbon $periodStart, Carbon $periodEnd): array
    {
        $days = (int) $periodStart->copy()->startOfDay()->diffInDays($periodEnd->copy()->startOfDay()) + 1;
        $previousEnd = $periodStart->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd->copy()->startOfDay()->subDays($days - 1)->startOfDay();

        return [$previousStart, $previousEnd];
    }

    /**
     * @param  array<int, int>  $memberIds
     * @return array{received: int, successful: int}
     */
    private function periodTotals(array $memberIds, Carbon $start, Carbon $end): array
    {
        $row = DB::table('release_tasks')
            ->join('change_requests', 'change_requests.id', '=', 'release_tasks.change_request_id')
            ->whereNull('change_requests.deleted_at')
            ->whereIn('release_tasks.release_team_member_id', $memberIds)
            ->where(function (QueryBuilder $query) use ($start, $end): void {
                $query->whereBetween('release_tasks.created_at', [$start, $end])
                    ->orWhere(function (QueryBuilder $successful) use ($start, $end): void {
                        $successful->where('release_tasks.execution_status', 'successful')
                            ->whereBetween('release_tasks.executed_at', [$start, $end]);
                    });
            })
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as received_count',
                [$start, $end],
            )
            ->selectRaw(
                'SUM(CASE WHEN release_tasks.execution_status = ? AND release_tasks.executed_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as successful_count',
                ['successful', $start, $end],
            )
            ->first();

        return [
            'received' => (int) ($row->received_count ?? 0),
            'successful' => (int) ($row->successful_count ?? 0),
        ];
    }

    private function percentageChange(int $current, int $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function elapsedDays(Carbon $from, Carbon $to): int
    {
        return max(0, (int) floor(($to->getTimestamp() - $from->getTimestamp()) / 86400));
    }

    /**
     * @param  array<int, ?Carbon>  $timestamps
     */
    private function latestTimestamp(array $timestamps): ?Carbon
    {
        $latest = null;

        foreach ($timestamps as $timestamp) {
            if ($timestamp !== null && ($latest === null || $timestamp->gt($latest))) {
                $latest = $timestamp;
            }
        }

        return $latest;
    }

    private function isTaskLate(ReleaseTask $task, ?Carbon $scheduledEnd, ?Carbon $executedAt, Carbon $now): bool
    {
        if ($scheduledEnd === null) {
            return false;
        }

        if ($task->execution_status === 'in_progress') {
            return $scheduledEnd->lt($now);
        }

        if (in_array($task->execution_status, self::COMPLETED_STATUSES, true) && $executedAt !== null) {
            return $executedAt->gt($scheduledEnd);
        }

        return false;
    }

    /**
     * @return array{
     *     summary: array{
     *         members: int,
     *         received: int,
     *         successful: int,
     *         status_counts: array{attention: int, working: int, idle: int, never: int},
     *         condition_counts: array{late: int, waiting: int, working: int, standby: int, never: int},
     *         previous: array{
     *             received: int,
     *             successful: int,
     *             received_change_percentage: ?float,
     *             successful_change_percentage: ?float
     *         }
     *     },
     *     members: array<int, array<string, mixed>>,
     *     ranking: array<int, array<string, mixed>>,
     *     without_tasks: array<int, array<string, mixed>>,
     *     follow_up_tasks: array<int, array<string, mixed>>
     * }
     */
    private function emptyOverview(): array
    {
        return [
            'summary' => [
                'members' => 0,
                'received' => 0,
                'successful' => 0,
                'status_counts' => [
                    'attention' => 0,
                    'working' => 0,
                    'idle' => 0,
                    'never' => 0,
                ],
                'condition_counts' => [
                    'late' => 0,
                    'waiting' => 0,
                    'working' => 0,
                    'standby' => 0,
                    'never' => 0,
                ],
                'previous' => [
                    'received' => 0,
                    'successful' => 0,
                    'received_change_percentage' => null,
                    'successful_change_percentage' => null,
                ],
            ],
            'members' => [],
            'ranking' => [],
            'without_tasks' => [],
            'follow_up_tasks' => [],
        ];
    }
}
