<?php

namespace App\Livewire\ChangeManager;

use App\Enums\ReleaseTeamDivision;
use App\Livewire\Concerns\ResolvesDashboardPeriod;
use App\Models\ReleaseTeamMember;
use App\Services\ReleaseTeamMonitoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class ReleaseTeamMonitor extends Component
{
    use ResolvesDashboardPeriod;

    /**
     * Kolom tabel yang dapat diurutkan melalui klik header.
     *
     * @var array<int, string>
     */
    public const SORTABLE_COLUMNS = ['received', 'successful', 'last_activity'];

    /**
     * Nilai filter severity yang diterima; attention adalah gabungan critical dan warning.
     *
     * @var array<int, string>
     */
    public const SEVERITY_FILTERS = ['attention', 'critical', 'warning', 'ok', 'neutral'];

    #[Url(as: 'urut')]
    public string $sortBy = '';

    #[Url(as: 'arah')]
    public string $sortDirection = 'desc';

    #[Url(as: 'anggota')]
    public string $selectedMember = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'bagian')]
    public string $division = '';

    #[Url(as: 'status')]
    public string $severity = '';

    /**
     * Periksa otorisasi pada setiap request Livewire, termasuk request lanjutan.
     */
    public function boot(): void
    {
        Gate::authorize('viewChangeManagerDashboard');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'division', 'severity'], true)) {
            $this->selectedMember = '';
        }
    }

    public function sort(string $column): void
    {
        if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'desc' ? 'asc' : 'desc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'desc';
        }
    }

    public function openMember(int $memberId): void
    {
        $this->selectedMember = (string) $memberId;
    }

    public function closeMember(): void
    {
        $this->selectedMember = '';
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->division = '';
        $this->severity = '';
        $this->selectedMember = '';
    }

    /**
     * Muat ulang data dengan merender ulang komponen.
     */
    public function refreshData(): void {}

    public function filterAttention(): void
    {
        $this->severity = 'attention';
        $this->selectedMember = '';
    }

    public function toggleSeverity(string $severity): void
    {
        if (! in_array($severity, self::SEVERITY_FILTERS, true)) {
            return;
        }

        $this->severity = $this->severity === $severity ? '' : $severity;
        $this->selectedMember = '';
    }

    public function render(): View
    {
        [$start, $end, $periodLabel] = $this->resolvePeriod();

        $service = app(ReleaseTeamMonitoringService::class);
        $overview = $service->overview($start, $end);
        $filteredMembers = $service->filterMembers($overview['members'], [
            'search' => $this->search,
            'division' => $this->division,
            'severity' => $this->severity,
        ]);

        $selectedMember = $this->selectedMemberId() === null
            ? null
            : ReleaseTeamMember::query()
                ->active()
                ->linked()
                ->find($this->selectedMemberId());

        $ranking = collect($overview['ranking'])
            ->filter(fn (array $member): bool => (int) $member['successful'] >= 1)
            ->take(5)
            ->values()
            ->all();

        $workloadScale = collect($overview['members'])
            ->map(fn (array $member): int => (int) $member['successful']
                + max(0, (int) $member['active'] - (int) $member['late'])
                + (int) $member['late']
                + (int) $member['rolled_back'])
            ->max() ?? 0;

        $allowedTabs = [ReleaseTeamMonitoring::TAB_MEMBERS];

        if (Gate::allows('viewDisposition')) {
            $allowedTabs[] = ReleaseTeamMonitoring::TAB_RFC;
        }

        return view('livewire.change-manager.release-team-monitor', [
            'allowedTabs' => $allowedTabs,
            'summary' => $overview['summary'],
            'conditionItems' => $this->memberConditionItems($overview['summary']),
            'members' => $this->sortedMembers($filteredMembers),
            'hasMembers' => $overview['members'] !== [],
            'ranking' => $ranking,
            'withoutTasksCount' => count($overview['without_tasks']),
            'followUpTasks' => array_slice($overview['follow_up_tasks'], 0, 10),
            'followUpTotal' => count($overview['follow_up_tasks']),
            'workloadScale' => $workloadScale,
            'periodLabel' => $periodLabel,
            'periodError' => $this->periodErrorMessage(),
            'sortBy' => $this->sortBy,
            'sortDirection' => $this->normalizedSortDirection(),
            'detailMember' => $selectedMember,
            'memberTasks' => $selectedMember === null ? [] : $service->memberDetail($selectedMember),
            'divisionOptions' => ReleaseTeamDivision::cases(),
            'filtersActive' => $this->filtersAreActive(),
            'problematicTasksUrl' => route('change-manager.monitoring', [
                'tab' => 'rfc',
                'rfc_status' => 'bermasalah',
            ]),
            'detailMemberUrl' => $selectedMember === null ? null : $this->memberDetailUrl($selectedMember),
            'exportUrl' => $this->exportUrl(),
            'lastUpdatedAt' => now()->timezone(config('app.timezone'))->format('H.i'),
        ]);
    }

    private function selectedMemberId(): ?int
    {
        return ctype_digit($this->selectedMember) ? (int) $this->selectedMember : null;
    }

    private function normalizedSortDirection(): string
    {
        return $this->sortDirection === 'asc' ? 'asc' : 'desc';
    }

    private function filtersAreActive(): bool
    {
        return trim($this->search) !== ''
            || $this->division !== ''
            || $this->severity !== '';
    }

    /**
     * @param  array{condition_counts: array{late: int, waiting: int, working: int, standby: int, never: int}}  $summary
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     count: int,
     *     color: string,
     *     interactive?: bool,
     *     pattern?: bool
     * }>
     */
    private function memberConditionItems(array $summary): array
    {
        return [
            [
                'key' => 'critical',
                'label' => 'Terlambat',
                'count' => $summary['condition_counts']['late'],
                'color' => 'bg-rose-500',
            ],
            [
                'key' => 'warning',
                'label' => 'Menunggu respons',
                'count' => $summary['condition_counts']['waiting'],
                'color' => 'bg-amber-400',
            ],
            [
                'key' => 'ok',
                'label' => 'Sedang bekerja',
                'count' => $summary['condition_counts']['working'],
                'color' => 'bg-blue-500',
            ],
            [
                'key' => 'standby',
                'label' => 'Siaga',
                'count' => $summary['condition_counts']['standby'],
                'color' => 'bg-slate-400',
                'interactive' => false,
            ],
            [
                'key' => 'never',
                'label' => 'Belum pernah menerima RFC',
                'count' => $summary['condition_counts']['never'],
                'color' => 'bg-slate-300',
                'interactive' => false,
                'pattern' => true,
            ],
        ];
    }

    private function memberDetailUrl(ReleaseTeamMember $member): string
    {
        $rfcPeriod = in_array($this->period, ['7', '30', '90', 'this_month'], true)
            ? $this->period
            : 'all';

        return route('change-manager.monitoring', [
            'tab' => 'rfc',
            'rfc_penerima' => (string) $member->getKey(),
            'rfc_periode' => $rfcPeriod,
        ]);
    }

    private function exportUrl(): string
    {
        return route('change-manager.release-team.export', $this->urlQuery());
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function urlQuery(array $overrides = []): array
    {
        $query = array_merge([
            'periode' => $this->period,
            'dari' => $this->dateFrom,
            'sampai' => $this->dateTo,
            'q' => trim($this->search),
            'bagian' => $this->division,
            'status' => $this->severity,
        ], $overrides);

        return array_filter($query, fn (string $value): bool => $value !== '');
    }

    /**
     * @param  array<int, array<string, mixed>>  $members
     * @return array<int, array<string, mixed>>
     */
    private function sortedMembers(array $members): array
    {
        if (! in_array($this->sortBy, self::SORTABLE_COLUMNS, true) || $members === []) {
            return $members;
        }

        $direction = $this->normalizedSortDirection() === 'asc' ? 1 : -1;
        $column = $this->sortBy;

        return collect($members)
            ->sort(function (array $left, array $right) use ($column, $direction): int {
                if ($column === 'last_activity') {
                    $leftValue = $left['last_activity'] instanceof Carbon ? $left['last_activity']->getTimestamp() : null;
                    $rightValue = $right['last_activity'] instanceof Carbon ? $right['last_activity']->getTimestamp() : null;

                    if ($leftValue === null || $rightValue === null) {
                        $nullOrder = ($leftValue === null) <=> ($rightValue === null);

                        return $nullOrder !== 0 ? $nullOrder : strcasecmp($left['name'], $right['name']);
                    }

                    return ($leftValue <=> $rightValue) * $direction
                        ?: strcasecmp($left['name'], $right['name']);
                }

                return ($left[$column] <=> $right[$column]) * $direction
                    ?: strcasecmp($left['name'], $right['name']);
            })
            ->values()
            ->all();
    }
}
