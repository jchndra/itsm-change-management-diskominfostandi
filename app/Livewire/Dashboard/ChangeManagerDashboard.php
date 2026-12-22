<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\ResolvesDashboardPeriod;
use App\Models\User;
use App\Services\DashboardBannerDisplayService;
use App\Services\DashboardMetricsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ChangeManagerDashboard extends Component
{
    use ResolvesDashboardPeriod;

    /**
     * Periksa otorisasi pada setiap request Livewire, termasuk request lanjutan.
     */
    public function boot(): void
    {
        Gate::authorize('viewChangeManagerDashboard');
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        [$trendStart, $trendEnd, $periodLabel] = $this->resolvePeriod();

        return view('livewire.dashboard.change-manager-dashboard', [
            'user' => $user,
            'dashboardBanners' => app(DashboardBannerDisplayService::class)->forUser($user),
            'overview' => app(DashboardMetricsService::class)
                ->changeManagerOverview(null, $trendStart, $trendEnd),
            'periodLabel' => $periodLabel,
            'periodError' => $this->periodErrorMessage(),
        ])->title('Dashboard Change Manager');
    }
}
