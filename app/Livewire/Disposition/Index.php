<?php

namespace App\Livewire\Disposition;

use App\Enums\DecisionStatus;
use App\Enums\RfcStatus;
use App\Models\ChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $tab = 'waiting';

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewDisposition');

        $this->tab = request()->query('tab') === 'assigned' ? 'assigned' : 'waiting';
    }

    public function setTab(string $tab): void
    {
        $this->authorize('viewDisposition');

        $this->tab = $tab === 'assigned' ? 'assigned' : 'waiting';
        $this->resetPage('waitingPage');
        $this->resetPage('assignedPage');
    }

    public function updatedSearch(): void
    {
        $this->resetPage('waitingPage');
        $this->resetPage('assignedPage');
    }

    public function render(): View
    {
        // Otorisasi diulang agar request Livewire lanjutan tetap diperiksa.
        $this->authorize('viewDisposition');

        $waitingBase = ChangeRequest::query()
            ->where('status', RfcStatus::APPROVED->value)
            ->whereDoesntHave('releaseTasks');

        $assignedBase = ChangeRequest::query()->whereHas('releaseTasks');

        $waitingCount = (clone $waitingBase)->count();
        $assignedCount = (clone $assignedBase)->count();

        $waitingRfcs = $this->applySearch(clone $waitingBase, false)
            ->with([
                'submittedBy.opd',
                'decisions' => fn ($query) => $query
                    ->where('decision_status', DecisionStatus::APPROVED->value)
                    ->orderByDesc('decision_date'),
            ])
            ->oldest('change_requests.created_at')
            ->paginate(10, ['*'], 'waitingPage');

        $assignedRfcs = $this->applySearch(clone $assignedBase, true)
            ->with([
                'releaseTasks' => fn ($query) => $query
                    ->with('releaseTeamMember')
                    ->orderBy('release_tasks.id'),
            ])
            ->withMax('releaseTasks as latest_disposition_at', 'created_at')
            ->orderByDesc('latest_disposition_at')
            ->paginate(10, ['*'], 'assignedPage');

        return view('livewire.disposition.index', [
            'waitingRfcs' => $waitingRfcs,
            'assignedRfcs' => $assignedRfcs,
            'waitingCount' => $waitingCount,
            'assignedCount' => $assignedCount,
        ])->title('Disposisi RFC');
    }

    private function applySearch(Builder $query, bool $includeRecipient): Builder
    {
        if ($this->search === '') {
            return $query;
        }

        $term = '%'.$this->search.'%';

        return $query->where(function (Builder $sub) use ($term, $includeRecipient): void {
            $sub->where('rfc_number', 'like', $term)
                ->orWhere('title', 'like', $term)
                ->orWhereHas('submittedBy', fn (Builder $user) => $user->where('name', 'like', $term));

            if ($includeRecipient) {
                $sub->orWhereHas(
                    'releaseTasks.releaseTeamMember',
                    fn (Builder $member) => $member->where('name', 'like', $term)
                );
            }
        });
    }
}
