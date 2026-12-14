<?php

namespace App\Livewire\Dashboard;

use App\Exceptions\InvalidRfcStatusTransitionException;
use App\Exceptions\ReleaseTaskProgressException;
use App\Models\ReleaseTask;
use App\Models\User;
use App\Services\DashboardBannerDisplayService;
use App\Services\DashboardMetricsService;
use App\Services\ReleaseTaskProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class ReleaseTeamDashboard extends Component
{
    #[Url(as: 'filter')]
    public string $filter = 'all';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $tab = 'active';

    public string $actionError = '';

    public ?int $quickTaskId = null;

    public string $quickMode = 'estimate';

    public string $estimatedDays = '';

    public string $plannedStartOn = '';

    public string $progressNote = '';

    public bool $progressBlocked = false;

    public string $quickMessage = '';

    /**
     * Periksa otorisasi pada setiap request Livewire, termasuk request lanjutan.
     */
    public function boot(): void
    {
        Gate::authorize('rfc.view_assigned');

        abort_unless(Auth::user()?->isReleaseTeam() === true, 403);
    }

    /**
     * Jaga nilai tab dari URL tetap pada pilihan yang dikenal.
     */
    public function mount(): void
    {
        if (! in_array($this->tab, ['active', 'history'], true)) {
            $this->tab = 'active';
        }
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $pinnedTaskIds = $user->releaseTaskPins()
            ->pluck('release_task_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $overview = app(DashboardMetricsService::class)->releaseTeamOverview($user);
        $tasks = $overview['tasks'];

        // Siapkan seluruh riwayat tugas terminal untuk popup.
        $donePopupTasks = $this->tab === 'active'
            ? ReleaseTask::query()
                ->with(['changeRequest.application'])
                ->whereHas('releaseTeamMember', function ($member) use ($user): void {
                    $member->where('user_id', $user->id)
                        ->where('is_active', true);
                })
                ->whereHas('changeRequest')
                ->where(function ($query): void {
                    $query->where(function ($completed): void {
                        $completed->whereIn('execution_status', ['successful', 'rolled_back'])
                            ->whereNotNull('executed_at');
                    })->orWhere('execution_status', 'cancelled');
                })
                ->orderByRaw('COALESCE(executed_at, updated_at) DESC')
                ->orderByDesc('id')
                ->get()
                ->map(fn (ReleaseTask $task): array => [
                    'task_id' => (int) $task->id,
                    'rfc_id' => (int) $task->change_request_id,
                    'rfc_number' => $task->changeRequest?->rfc_number,
                    'title' => (string) $task->changeRequest?->title,
                    'application_name' => $task->changeRequest?->application?->name,
                    'state' => $task->execution_status,
                ])
                ->all()
            : [];

        $keyword = trim($this->search);
        $matchingTasks = $keyword === ''
            ? $tasks
            : array_values(array_filter($tasks, function (array $task) use ($keyword): bool {
                foreach (['rfc_number', 'title', 'application_name', 'requester_unit'] as $field) {
                    $value = (string) ($task[$field] ?? '');

                    if ($value !== '' && mb_stripos($value, $keyword) !== false) {
                        return true;
                    }
                }

                return false;
            }));

        $visibleTasks = match ($this->filter) {
            'late' => array_values(array_filter($matchingTasks, fn (array $task): bool => $task['state'] === 'late')),
            'doing' => array_values(array_filter($matchingTasks, fn (array $task): bool => $task['state'] === 'doing')),
            'pending' => array_values(array_filter($matchingTasks, fn (array $task): bool => $task['state'] === 'pending')),
            default => $matchingTasks,
        };

        // Popup kartu status mengikuti filter dan kata kunci yang sedang aktif
        // agar isinya konsisten dengan daftar tugas yang tampil.
        $statusPopupTasks = [
            'pending' => array_values(array_filter(
                $visibleTasks,
                fn (array $task): bool => $task['state'] === 'pending'
            )),
            'doing' => array_values(array_filter(
                $visibleTasks,
                fn (array $task): bool => $task['state'] === 'doing'
            )),
            'late' => array_values(array_filter(
                $visibleTasks,
                fn (array $task): bool => $task['state'] === 'late'
            )),
            'done_total' => $donePopupTasks,
        ];

        return view('livewire.dashboard.release-team-dashboard', [
            'user' => $user,
            'dashboardBanners' => app(DashboardBannerDisplayService::class)->forUser($user),
            'teamName' => $user->releaseTeamMember?->name ?? $user->name,
            'dateTime' => now()->timezone(config('app.timezone'))->locale('id')->translatedFormat('l, j F Y'),
            'overview' => $overview,
            'pinnedTaskIds' => $pinnedTaskIds,
            'visibleTasks' => $visibleTasks,
            'statusPopupTasks' => $statusPopupTasks,
            'searchKeyword' => $keyword,
            'history' => $this->tab === 'history'
                ? app(DashboardMetricsService::class)->releaseTeamHistory($user)
                : [],
            'filterCounts' => [
                'all' => count($tasks),
                'late' => $overview['counts']['late'],
                'doing' => $overview['counts']['doing'],
                'pending' => $overview['counts']['pending'],
            ],
        ])->title('Tugas Saya');
    }

    public function togglePin(int $taskId): void
    {
        $this->actionError = '';

        $user = $this->currentReleaseTeamUser();
        $task = $this->ownedTask($taskId);

        abort_if($task === null, 403);

        if (! in_array($task->execution_status, ['pending', 'in_progress'], true)) {
            $this->actionError = 'Hanya tugas aktif yang dapat dipin.';

            return;
        }

        $pin = $task->pins()
            ->where('user_id', $user->id)
            ->first();

        if ($pin !== null) {
            $pin->delete();

            $this->dispatch('task-pin-updated', message: 'Pin tugas berhasil dilepas.', type: 'unpinned');

            return;
        }

        $task->pins()->create([
            'user_id' => $user->id,
        ]);

        $this->dispatch('task-pin-updated', message: 'Tugas berhasil dipin.', type: 'pinned');
    }

    public function startTask(int $taskId): void
    {
        $this->actionError = '';

        $user = $this->currentReleaseTeamUser();
        $task = $this->ownedTask($taskId);

        abort_if($task === null, 403);

        try {
            app(ReleaseTaskProgressService::class)->start($task, $user);
        } catch (ReleaseTaskProgressException $exception) {
            $this->actionError = $exception->getMessage();
        }
    }

    public function openQuick(int $taskId, string $mode): void
    {
        $this->actionError = '';
        $this->quickMessage = '';

        abort_unless(in_array($mode, ['estimate', 'note'], true), 403);

        $this->currentReleaseTeamUser();
        $task = $this->ownedTask($taskId);

        abort_if($task === null, 403);

        $this->quickTaskId = $task->id;
        $this->quickMode = $mode;
        $this->estimatedDays = '';
        $this->plannedStartOn = now('Asia/Jakarta')->toDateString();
        $this->progressNote = '';
        $this->progressBlocked = false;
        $this->resetValidation('quick');
    }

    public function closeQuick(): void
    {
        $this->quickTaskId = null;
        $this->quickMode = 'estimate';
        $this->estimatedDays = '';
        $this->plannedStartOn = '';
        $this->progressNote = '';
        $this->progressBlocked = false;
        $this->resetValidation('quick');
    }

    public function saveEstimate(): void
    {
        $this->actionError = '';
        $this->resetValidation('quick');

        $user = $this->currentReleaseTeamUser();

        if ($this->quickTaskId === null) {
            $this->addError('quick', 'Tugas Tim Rilis tidak ditemukan.');

            return;
        }

        $task = $this->ownedTask($this->quickTaskId);

        abort_if($task === null, 403);

        $plannedStart = null;

        if (filled($this->plannedStartOn)) {
            try {
                $plannedStart = Carbon::createFromFormat('Y-m-d', $this->plannedStartOn, 'Asia/Jakarta')->startOfDay();
            } catch (\Throwable) {
                $this->addError('quick', 'Format rencana mulai tidak valid.');

                return;
            }
        }

        try {
            app(ReleaseTaskProgressService::class)
                ->setEstimate($task, $user, (int) $this->estimatedDays, $plannedStart);
        } catch (ReleaseTaskProgressException|InvalidRfcStatusTransitionException $exception) {
            $this->addError('quick', $exception->getMessage());

            return;
        }

        $this->closeQuick();
        $this->quickMessage = 'Estimasi pengerjaan berhasil disimpan.';
    }

    public function saveNote(): void
    {
        $this->actionError = '';
        $this->resetValidation('quick');

        $user = $this->currentReleaseTeamUser();

        if ($this->quickTaskId === null) {
            $this->addError('quick', 'Tugas Tim Rilis tidak ditemukan.');

            return;
        }

        $task = $this->ownedTask($this->quickTaskId);

        abort_if($task === null, 403);

        try {
            app(ReleaseTaskProgressService::class)
                ->addNote($task, $user, $this->progressNote, $this->progressBlocked);
        } catch (ReleaseTaskProgressException|InvalidRfcStatusTransitionException $exception) {
            $this->addError('quick', $exception->getMessage());

            return;
        }

        $this->closeQuick();
        $this->quickMessage = 'Rencana perubahan berhasil ditambahkan.';
    }

    private function currentReleaseTeamUser(): User
    {
        /** @var User|null $user */
        $user = Auth::user();

        abort_unless($user !== null && $user->isReleaseTeam() && $user->can('rfc.view_assigned'), 403);

        return $user;
    }

    private function ownedTask(int $taskId): ?ReleaseTask
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user === null) {
            return null;
        }

        return ReleaseTask::query()
            ->whereKey($taskId)
            ->whereHas('releaseTeamMember', function ($member) use ($user): void {
                $member->where('user_id', $user->id)
                    ->where('is_active', true);
            })
            ->whereHas('changeRequest')
            ->first();
    }
}
