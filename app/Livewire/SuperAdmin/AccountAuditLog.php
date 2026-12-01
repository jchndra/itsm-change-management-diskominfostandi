<?php

namespace App\Livewire\SuperAdmin;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.app')]
class AccountAuditLog extends Component
{
    use WithPagination;

    public string $logType = 'all';

    public string $eventFilter = '';

    public string $search = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public ?int $expandedId = null;

    public function boot(): void
    {
        if (! auth()->user() || ! auth()->user()->can('audit_log.view')) {
            abort(403);
        }
    }

    public function updatedLogType(): void
    {
        $this->resetPage();
    }

    public function updatedEventFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function toggleExpand(int $id): void
    {
        $this->expandedId = $this->expandedId === $id ? null : $id;
    }

    public function render(): View
    {
        $query = Activity::query()
            ->with(['causer', 'subject'])
            ->whereIn('log_name', ['account', 'auth'])
            ->when($this->logType !== 'all', function (Builder $q): void {
                $q->where('log_name', $this->logType);
            })
            ->when($this->eventFilter !== '', function (Builder $q): void {
                $q->where('properties->event', $this->eventFilter);
            })
            ->when($this->search !== '', function (Builder $q): void {
                $search = trim($this->search);
                $q->where(function (Builder $q) use ($search): void {
                    $q->whereHas('causer', function (Builder $c) use ($search): void {
                        $c->where('name', 'like', "%{$search}%");
                    })->orWhereHas('subject', function (Builder $s) use ($search): void {
                        $s->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->when($this->dateFrom !== '', function (Builder $q): void {
                $q->where('created_at', '>=', $this->dateFrom.' 00:00:00');
            })
            ->when($this->dateTo !== '', function (Builder $q): void {
                $q->where('created_at', '<=', $this->dateTo.' 23:59:59');
            })
            ->latest();

        $activities = $query->paginate(20);

        $events = Activity::query()
            ->whereIn('log_name', ['account', 'auth'])
            ->get()
            ->pluck('properties.event')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('livewire.super-admin.account-audit-log', [
            'activities' => $activities,
            'events' => $events,
        ])->title('Audit Log Akun');
    }
}
