<?php

namespace App\Livewire\Dashboard;

use App\Services\SuperAdminMetricsService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class SuperAdminDashboard extends Component
{
    public function boot(): void
    {
        Gate::authorize('viewSuperAdminDashboard');
    }

    public function render(): View
    {
        $user = Auth::user();

        return view('livewire.dashboard.super-admin-dashboard', [
            'user' => $user,
            'now' => now()->locale('id'),
            'overview' => app(SuperAdminMetricsService::class)->overview(),
        ])->title('Ringkasan Akun');
    }
}
