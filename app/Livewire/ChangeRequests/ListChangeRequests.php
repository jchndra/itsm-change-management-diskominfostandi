<?php

namespace App\Livewire\ChangeRequests;

use App\Enums\RfcStatus;
use App\Models\Application;
use App\Models\ChangeRequest;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class ListChangeRequests extends Component
{
    use WithPagination;

    public ?ChangeRequest $selectedRfc = null;

    public string $activeTab = 'informasi';

    public string $search = '';

    public string $statusFilter = '';

    public string $statusGroupFilter = '';

    public string $categoryFilter = '';

    public string $applicationFilter = '';

    public string $opdFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $statusMessage = '';

    #[On('rfc-deleted')]
    public function handleRfcDeleted(string $message = ''): void
    {
        $this->statusMessage = $message !== ''
            ? $message
            : 'RFC berhasil dihapus dan dipindahkan ke Riwayat Penghapusan.';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusGroupFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedApplicationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedOpdFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->validate(['dateFrom' => 'nullable|date']);
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->validate(['dateTo' => 'nullable|date']);
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(
            'search',
            'statusFilter',
            'statusGroupFilter',
            'categoryFilter',
            'applicationFilter',
            'opdFilter',
            'dateFrom',
            'dateTo',
        );

        $this->resetPage();
    }

    public function clearFilter(string $property): void
    {
        $allowedProperties = [
            'statusGroupFilter',
            'statusFilter',
            'categoryFilter',
            'applicationFilter',
            'opdFilter',
            'dateFrom',
            'dateTo',
        ];

        if (! in_array($property, $allowedProperties, true)) {
            return;
        }

        $this->{$property} = '';

        $this->resetPage();
    }

    /**
     * Unduh daftar RFC mengikuti filter yang sedang aktif.
     */
    public function export(string $format): void
    {
        $this->authorize('exportList', ChangeRequest::class);

        abort_unless(in_array($format, ['xlsx', 'csv'], true), 422);

        $this->redirect(route('change-requests.export', array_filter([
            'format' => $format,
            'basis' => 'created',
            'q' => $this->search,
            'status' => $this->statusFilter,
            'status_group' => $this->statusGroupFilter,
            'change_type' => $this->categoryFilter,
            'application_id' => $this->applicationFilter,
            'opd_id' => $this->opdFilter,
            'from' => $this->dateFrom,
            'to' => $this->dateTo,
        ], fn (mixed $value) => filled($value))), navigate: false);
    }

    public function mount(?ChangeRequest $rfc = null): void
    {
        $this->authorize('viewAny', ChangeRequest::class);

        $this->search = (string) request()->query('q', '');

        $allowedStatuses = array_map(
            fn (RfcStatus $status): string => $status->value,
            RfcStatus::cases()
        );

        $status = (string) request()->query('status', '');

        if (in_array($status, $allowedStatuses, true)) {
            $this->statusFilter = $status;
        }

        $statuses = request()->query('statuses', '');

        if (is_string($statuses) && $statuses !== '') {
            $selectedStatuses = array_values(array_unique(array_filter(
                array_map('trim', explode(',', $statuses)),
                fn (string $value): bool => in_array($value, $allowedStatuses, true)
            )));

            if ($selectedStatuses !== []) {
                $this->statusFilter = implode(',', $selectedStatuses);
            }
        }

        if ($this->statusFilter !== '') {
            $this->statusGroupFilter = '';
        }

        $group = (string) request()->query('grup', '');

        if ($group !== '' && array_key_exists($group, RfcStatus::groups())) {
            $this->statusGroupFilter = $group;
        }

        if ($rfc && $rfc->exists) {
            $this->authorize('view', $rfc);
            $this->selectedRfc = $rfc->load([
                'submittedBy',
                'application',
                'riskAssessment',
                'decisions',
                'releaseTasks',
                'evidences',
                'comments.user',
            ]);
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function render()
    {
        $this->authorize('viewAny', ChangeRequest::class);

        /** @var User $user */
        $user = Auth::user();

        // Jika rute mengakses detail RFC ($selectedRfc terisi)
        if ($this->selectedRfc) {
            return view('livewire.change-requests.show-change-request', [
                'rfc' => $this->selectedRfc,
            ])->title('Detail RFC - '.$this->selectedRfc->displayIdentifier());
        }

        // Opsi filter dipakai oleh seluruh tampilan peran.
        $filterOptions = [
            'applications' => Application::orderBy('name')->get(['id', 'name']),
            'opds' => Opd::orderBy('name')->get(['id', 'name', 'category']),
            'statuses' => collect(RfcStatus::cases())->mapWithKeys(
                fn (RfcStatus $status) => [$status->value => $status->filterLabel()]
            ),
            'groups' => collect(RfcStatus::groups())->mapWithKeys(
                fn (array $group, string $key) => [$key => $group['label']]
            ),
            'changeTypes' => [
                'standard' => 'Standard',
                'normal' => 'Normal',
                'emergency' => 'Darurat (Emergency)',
            ],
        ];

        // 1. Tampilan staf: seluruh RFC hanya untuk pengguna dengan izin view_all.
        if ($user->can('rfc.view_all')) {
            // Tampilan Dashboard Change Manager
            $stats = [
                'total' => ChangeRequest::count(),
                'pending_approval' => ChangeRequest::whereIn('status', [
                    RfcStatus::TICKET_CREATED->value,
                ])->count(),
                'approved' => ChangeRequest::inStatusGroup('approved')->count(),
                'not_successful' => ChangeRequest::inStatusGroup('not_successful')->count(),
                'rejected' => ChangeRequest::inStatusGroup('rejected')->count(),
                'emergency' => ChangeRequest::where('change_type', 'emergency')->count(),
                'standard' => ChangeRequest::where('change_type', 'standard')->count(),
                'normal' => ChangeRequest::where('change_type', 'normal')->count(),
            ];

            $rfcs = $this->orderFilteredRfcs($this->applyFilters(ChangeRequest::query()->with([
                'riskAssessment',
                'application',
                'implementation',
                'submittedBy.opd',
            ])))->paginate(10);

            return view('livewire.change-requests.list-change-requests', [
                'roleView' => 'change_manager',
                'stats' => $stats,
                'rfcs' => $rfcs,
                'notifications' => $user->unreadNotifications()->take(5)->get(),
            ] + $filterOptions)->title('Daftar Permintaan Perubahan');
        }

        // 2. Tampilan Tim Rilis: hanya RFC yang ditugaskan ke akunnya.
        if ($user->can('rfc.view_assigned') && $user->isReleaseTeam()) {
            $baseQuery = ChangeRequest::query()->assignedToReleaseTeamMember($user);

            $stats = [
                'assigned' => (clone $baseQuery)->count(),
                'pending' => (clone $baseQuery)
                    ->where('status', RfcStatus::APPROVED->value)
                    ->whereHas('releaseTasks', function (Builder $task) use ($user): void {
                        $task->where('execution_status', 'pending')
                            ->whereHas('releaseTeamMember', function (Builder $member) use ($user): void {
                                $member->where('user_id', $user->id)
                                    ->where('is_active', true);
                            });
                    })->count(),
                'in_progress' => (clone $baseQuery)->where('status', RfcStatus::IN_PROGRESS->value)->count(),
                'waiting_evaluation' => (clone $baseQuery)->whereIn('status', [
                    RfcStatus::IMPLEMENTED->value,
                    RfcStatus::FAILED->value,
                ])->count(),
                'closed' => (clone $baseQuery)->whereIn('status', [
                    RfcStatus::CLOSED->value,
                    RfcStatus::REJECTED->value,
                ])->count(),
            ];

            $rfcs = $this->orderFilteredRfcs($this->applyFilters((clone $baseQuery)->with([
                'application',
                'submittedBy.opd',
                'implementation',
                'releaseTasks',
            ]), includeTicketNumber: false, includeOpdFilter: false))->paginate(10);

            return view('livewire.change-requests.list-change-requests', [
                'roleView' => 'release_team',
                'stats' => $stats,
                'rfcs' => $rfcs,
                'notifications' => $user->unreadNotifications()->take(5)->get(),
            ] + $filterOptions)->title('Tugas Saya');
        }

        // 3. Tampilan Pemohon: hanya RFC milik pengguna dengan izin view_own.
        $baseQuery = ChangeRequest::query()->where('submitted_by_id', $user->id);

        $stats = [
            'my_rfc' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->whereIn('status', RfcStatus::valuesForGroup('draft'))->count(),
            'in_process' => (clone $baseQuery)->whereIn('status', RfcStatus::valuesForGroup('in_process'))->count(),
            'needs_revision' => (clone $baseQuery)->whereIn('status', RfcStatus::valuesForGroup('needs_revision'))->count(),
            'approved' => (clone $baseQuery)->inStatusGroup('approved')->count(),
            'not_successful' => (clone $baseQuery)->inStatusGroup('not_successful')->count(),
            'rejected' => (clone $baseQuery)->inStatusGroup('rejected')->count(),
            'cancelled' => (clone $baseQuery)->whereIn('status', ['cancelled'])->count(),
            'standard' => (clone $baseQuery)->where('change_type', 'standard')->count(),
            'normal' => (clone $baseQuery)->where('change_type', 'normal')->count(),
            'emergency' => (clone $baseQuery)->where('change_type', 'emergency')->count(),
        ];

        $rfcs = $this->orderFilteredRfcs($this->applyFilters((clone $baseQuery)->with([
            'riskAssessment',
            'application',
            'implementation',
            'submittedBy.opd',
        ])->withExists('satisfaction')))->paginate(10);

        return view('livewire.change-requests.list-change-requests', [
            'roleView' => 'pemohon',
            'stats' => $stats,
            'rfcs' => $rfcs,
            'notifications' => $user->unreadNotifications()->take(5)->get(),
        ] + $filterOptions)->title('RFC Saya');
    }

    private function orderFilteredRfcs(Builder $query): Builder
    {
        return $query->latest();
    }

    private function applyFilters(Builder $query, bool $includeTicketNumber = true, bool $includeOpdFilter = true): Builder
    {
        $statusValues = array_values(array_filter(
            array_map('trim', explode(',', $this->statusFilter)),
            fn (string $value): bool => $value !== ''
        ));

        return $query
            ->when($this->search !== '', function (Builder $query) use ($includeTicketNumber): void {
                $draftId = ChangeRequest::draftIdFromSearch($this->search);

                $query->where(function (Builder $sub) use ($draftId, $includeTicketNumber): void {
                    $sub->where('title', 'like', "%{$this->search}%")
                        ->orWhere('rfc_number', 'like', "%{$this->search}%")
                        ->orWhereHas(
                            'submittedBy',
                            fn (Builder $user) => $user->where('name', 'like', "%{$this->search}%")
                        );

                    if ($includeTicketNumber) {
                        $sub->orWhere('ticket_number', 'like', "%{$this->search}%");
                    }

                    if ($draftId !== null) {
                        $sub->orWhere(fn (Builder $draft) => $draft
                            ->whereKey($draftId)
                            ->where('status', RfcStatus::DRAFT->value));
                    }
                });
            })
            ->when(count($statusValues) === 1, fn (Builder $q) => $q->where('status', $statusValues[0]))
            ->when(count($statusValues) > 1, fn (Builder $q) => $q->whereIn('status', $statusValues))
            ->when($statusValues === [] && $this->statusGroupFilter !== '', fn (Builder $q) => $q->inStatusGroup($this->statusGroupFilter))
            ->when($this->categoryFilter !== '', fn (Builder $q) => $q->where('change_type', $this->categoryFilter))
            ->when($this->applicationFilter !== '', fn (Builder $q) => $q->where('application_id', $this->applicationFilter))
            ->when($includeOpdFilter && $this->opdFilter !== '', fn (Builder $q) => $q->whereHas(
                'submittedBy',
                fn (Builder $sub) => $sub->where('opd_id', $this->opdFilter)
            ))
            ->when($this->dateFrom !== '', fn (Builder $q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $q) => $q->whereDate('created_at', '<=', $this->dateTo));
    }
}
