<?php

namespace App\Livewire\SuperAdmin;

use App\Livewire\Concerns\ConfirmsActorPassword;
use App\Models\User;
use App\Services\UserAccountService;
use App\Support\ActivityPropertySanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.app')]
class UserDetail extends Component
{
    use ConfirmsActorPassword;

    public ?int $userId = null;

    public ?User $account = null;

    public string $statusMessage = '';

    public ?string $sessionToRevoke = null;

    public bool $showRevokeAll = false;

    public function mount(int $user): void
    {
        $this->userId = $user;
        $this->account = User::withTrashed()->with('roles', 'opd')->findOrFail($user);

        Gate::authorize('update', $this->account);
    }

    public function boot(): void
    {
        if ($this->account !== null) {
            Gate::authorize('update', $this->account);
        }
    }

    public function getAuditLogsProperty(): array
    {
        return Activity::query()
            ->where('subject_type', $this->account->getMorphClass())
            ->where('subject_id', $this->account->id)
            ->latest()
            ->limit(20)
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'time' => $a->created_at?->timezone(config('app.timezone')),
                    'event' => $a->properties['event'] ?? $a->description,
                    'causer' => $a->causer?->name ?? 'Sistem',
                    'properties' => ActivityPropertySanitizer::sanitize(is_array($a->properties) ? $a->properties : ($a->properties?->toArray() ?? [])),
                ];
            })
            ->all();
    }

    public function getSessionsProperty(): array
    {
        return DB::table('sessions')
            ->where('user_id', $this->account->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($session) {
                $current = session()->getId() === $session->id;

                return [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address,
                    'user_agent' => Str::limit((string) $session->user_agent, 60),
                    'last_activity' => Carbon::createFromTimestamp((int) $session->last_activity)->timezone(config('app.timezone')),
                    'is_current' => $current,
                ];
            })
            ->all();
    }

    public function revokeOne(UserAccountService $service): void
    {
        if ($this->sessionToRevoke === null) {
            return;
        }

        if (! $this->confirmActorPassword()) {
            return;
        }

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->revokeSession($actor, $this->account, $this->sessionToRevoke);
        } catch (\Throwable $exception) {
            $this->addError('revoke', $exception->getMessage());

            return;
        }

        $this->sessionToRevoke = null;
        $this->statusMessage = 'Sesi berhasil diakhiri.';
    }

    public function revokeAll(UserAccountService $service): void
    {
        if (! $this->confirmActorPassword()) {
            return;
        }

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->revokeSessions($actor, $this->account);
        } catch (\Throwable $exception) {
            $this->addError('revoke', $exception->getMessage());

            return;
        }

        $this->showRevokeAll = false;
        $this->statusMessage = 'Semua sesi berhasil diakhiri.';
    }

    public function render(): View
    {
        return view('livewire.super-admin.user-detail', [
            'user' => $this->account,
        ])->title('Detail Akun');
    }
}
