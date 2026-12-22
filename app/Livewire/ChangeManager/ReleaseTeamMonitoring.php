<?php

namespace App\Livewire\ChangeManager;

use App\Enums\RfcStatus;
use App\Models\ChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class ReleaseTeamMonitoring extends Component
{
    public const TAB_MEMBERS = 'anggota';

    public const TAB_RFC = 'rfc';

    #[Url(as: 'tab')]
    public string $tab = self::TAB_MEMBERS;

    public function boot(): void
    {
        Gate::authorize('viewReleaseTeamMonitoring');
    }

    public function mount(): void
    {
        $this->tab = $this->normalizedTab($this->tab);
    }

    public function render(): View
    {
        $this->tab = $this->normalizedTab($this->tab);

        $allowedTabs = $this->allowedTabs();
        $canViewDisposition = Gate::allows('viewDisposition');
        $unassignedCount = 0;
        $unassignedRfcs = collect();

        if ($canViewDisposition) {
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
        }

        return view('livewire.change-manager.release-team-monitoring', [
            'allowedTabs' => $allowedTabs,
            'unassignedCount' => $unassignedCount,
            'unassignedRfcs' => $unassignedRfcs,
        ])->title('Pemantauan Tim Rilis');
    }

    private function normalizedTab(string $tab): string
    {
        $allowedTabs = $this->allowedTabs();

        return in_array($tab, $allowedTabs, true)
            ? $tab
            : ($allowedTabs[0] ?? self::TAB_MEMBERS);
    }

    /**
     * @return array<int, string>
     */
    private function allowedTabs(): array
    {
        $tabs = [];

        if (Gate::allows('viewChangeManagerDashboard')) {
            $tabs[] = self::TAB_MEMBERS;
        }

        if (Gate::allows('viewDisposition')) {
            $tabs[] = self::TAB_RFC;
        }

        return $tabs;
    }
}
