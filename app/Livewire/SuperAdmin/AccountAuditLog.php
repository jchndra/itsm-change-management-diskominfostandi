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

    /**
     * Jenis log yang ditampilkan pada halaman audit.
     *
     * @var array<int, string>
     */
    private const LOG_NAMES = ['account', 'auth', 'release_team', 'master_data'];

    /**
     * Label bahasa Indonesia untuk event audit yang dikenal.
     *
     * @var array<string, string>
     */
    private const EVENT_LABELS = [
        'login_success' => 'Login berhasil',
        'login_failed' => 'Login gagal',
        'login_denied_inactive' => 'Login ditolak (nonaktif)',
        'password_reset_by_admin' => 'Reset kata sandi',
        'account_activated_by_admin' => 'Akun diaktifkan',
        'account_deactivated_by_admin' => 'Akun dinonaktifkan',
        'account_created' => 'Akun dibuat',
        'account_updated' => 'Akun diperbarui',
        'role_changed' => 'Role akun diubah',
        'account_deleted' => 'Akun dihapus',
        'account_restored' => 'Akun dipulihkan',
        'sessions_revoked' => 'Semua sesi diputus',
        'session_revoked' => 'Sesi diputus',
        'reauth_failed' => 'Konfirmasi sandi gagal',
        'superadmin_created_via_cli' => 'Super Admin dibuat via CLI',
        'release_team_account_created' => 'Akun Tim Rilis dibuat',
        'release_team_account_linked' => 'Akun Tim Rilis ditautkan',
        'release_team_account_unlinked' => 'Tautan akun Tim Rilis dilepas',
        'release_team_division_updated' => 'Bagian Tim Rilis diubah',
        'role_created' => 'Role dibuat',
        'role_updated' => 'Role diperbarui',
        'role_deleted' => 'Role dihapus',
        'opd_created' => 'OPD dibuat',
        'opd_updated' => 'OPD diperbarui',
        'opd_activated' => 'OPD diaktifkan',
        'opd_deactivated' => 'OPD dinonaktifkan',
        'opd_deleted' => 'OPD dihapus',
    ];

    public static function labelFor(?string $event): string
    {
        if ($event === null || $event === '') {
            return '-';
        }

        return self::EVENT_LABELS[$event] ?? $event;
    }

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
            ->whereIn('log_name', self::LOG_NAMES)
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
            ->whereIn('log_name', self::LOG_NAMES)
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
