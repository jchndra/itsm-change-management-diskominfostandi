<?php

namespace App\Livewire\SuperAdmin;

use App\Exceptions\UserAccountException;
use App\Models\Opd;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Users extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    public bool $showResetModal = false;

    public bool $showCreateModal = false;

    public bool $showDeleteModal = false;

    public ?int $selectedUserId = null;

    public ?int $selectedDeleteId = null;

    public string $temporaryPassword = '';

    public bool $passwordGenerated = false;

    public string $statusMessage = '';

    // Create form
    public string $createName = '';

    public string $createNip = '';

    public string $createEmail = '';

    public string $createOpdId = '';

    public string $createPosition = '';

    public string $createPhoneNumber = '';

    public string $createRole = 'Pemohon';

    public string $createRoleTitle = '';

    public string $deleteReason = '';

    public string $deleteConfirmName = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openResetModal(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('resetPassword', $user);

        $this->selectedUserId = $user->id;
        $this->temporaryPassword = '';
        $this->passwordGenerated = false;
        $this->resetValidation();
        $this->showResetModal = true;
    }

    public function closeResetModal(): void
    {
        $this->showResetModal = false;
        $this->selectedUserId = null;
        $this->temporaryPassword = '';
        $this->passwordGenerated = false;
        $this->resetValidation();
    }

    public function resetPassword(UserAccountService $service): void
    {
        if ($this->selectedUserId === null) {
            return;
        }

        $user = User::query()->findOrFail($this->selectedUserId);

        Gate::authorize('resetPassword', $user);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $this->temporaryPassword = $service->resetPassword($user, $actor);
        } catch (UserAccountException $exception) {
            $this->addError('resetPassword', $exception->getMessage());

            return;
        }

        $this->passwordGenerated = true;
        $this->statusMessage = "Kata sandi {$user->name} berhasil direset.";
    }

    public function toggleActive(int $userId, UserAccountService $service): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('toggleActive', $user);

        /** @var User $actor */
        $actor = Auth::user();
        $willBeActive = ! $user->is_active;

        try {
            $service->setActive($user, $actor, $willBeActive);
        } catch (UserAccountException $exception) {
            $this->addError('toggleActive', $exception->getMessage());

            return;
        }

        $this->statusMessage = $willBeActive
            ? "Akun {$user->name} berhasil diaktifkan."
            : "Akun {$user->name} berhasil dinonaktifkan.";
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', User::class);

        $this->resetValidation();
        $this->createName = '';
        $this->createNip = '';
        $this->createEmail = '';
        $this->createOpdId = '';
        $this->createPosition = '';
        $this->createPhoneNumber = '';
        $this->createRole = 'Pemohon';
        $this->createRoleTitle = '';
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetValidation();
    }

    public function create(UserAccountService $service): void
    {
        Gate::authorize('create', User::class);

        $this->validate([
            'createName' => ['required', 'string', 'max:255'],
            'createNip' => ['required', 'digits:18'],
            'createEmail' => ['required', 'email', 'max:255'],
            'createOpdId' => ['required', 'integer', 'exists:opds,id'],
            'createPosition' => ['required', 'string', 'max:255'],
            'createPhoneNumber' => ['nullable', 'string', 'max:20'],
            'createRole' => ['required', 'in:Pemohon,Change Manager,Tim Rilis'],
            'createRoleTitle' => ['required_if:createRole,Tim Rilis', 'nullable', 'string', 'max:255'],
        ], [
            'createName.required' => 'Nama wajib diisi.',
            'createNip.required' => 'NIP wajib diisi.',
            'createNip.digits' => 'NIP harus 18 digit.',
            'createEmail.required' => 'Email wajib diisi.',
            'createEmail.email' => 'Format email tidak valid.',
            'createOpdId.required' => 'OPD wajib dipilih.',
            'createPosition.required' => 'Jabatan wajib diisi.',
            'createRole.required' => 'Role wajib dipilih.',
            'createRoleTitle.required_if' => 'Gelar/role title wajib untuk Tim Rilis.',
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $result = $service->createAccount($actor, [
                'name' => trim($this->createName),
                'nip' => trim($this->createNip),
                'email' => trim($this->createEmail),
                'opd_id' => (int) $this->createOpdId,
                'position' => trim($this->createPosition),
                'phone_number' => trim($this->createPhoneNumber) !== '' ? trim($this->createPhoneNumber) : null,
                'role' => $this->createRole,
                'role_title' => $this->createRoleTitle !== '' ? $this->createRoleTitle : null,
            ]);
        } catch (UserAccountException $exception) {
            $this->addError('create', $exception->getMessage());

            return;
        }

        $this->temporaryPassword = $result['temporary_password'];
        $this->passwordGenerated = true;
        $this->showCreateModal = true;
        $this->statusMessage = "Akun {$result['user']->name} berhasil dibuat.";
    }

    public function openDeleteModal(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('delete', $user);

        $this->selectedDeleteId = $user->id;
        $this->deleteReason = '';
        $this->deleteConfirmName = '';
        $this->resetValidation();
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->selectedDeleteId = null;
        $this->deleteReason = '';
        $this->deleteConfirmName = '';
        $this->resetValidation();
    }

    public function delete(UserAccountService $service): void
    {
        if ($this->selectedDeleteId === null) {
            return;
        }

        $user = User::query()->findOrFail($this->selectedDeleteId);

        Gate::authorize('delete', $user);

        if (trim($this->deleteConfirmName) !== $user->name) {
            $this->addError('deleteConfirmName', 'Ketik nama akun dengan benar untuk konfirmasi.');

            return;
        }

        if (trim($this->deleteReason) === '' || mb_strlen(trim($this->deleteReason)) < 5) {
            $this->addError('deleteReason', 'Alasan minimal 5 karakter.');

            return;
        }

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->softDelete($actor, $user, trim($this->deleteReason));
        } catch (UserAccountException $exception) {
            $this->addError('delete', $exception->getMessage());

            return;
        }

        $this->closeDeleteModal();
        $this->statusMessage = "Akun {$user->name} berhasil dihapus (soft delete).";
    }

    public function restore(int $userId, UserAccountService $service): void
    {
        $user = User::withTrashed()->findOrFail($userId);

        Gate::authorize('restore', $user);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->restore($actor, $user);
        } catch (UserAccountException $exception) {
            $this->addError('restore', $exception->getMessage());

            return;
        }

        $this->statusMessage = "Akun {$user->name} berhasil dipulihkan (nonaktif).";
    }

    public function render(): View
    {
        $users = User::query()
            ->with('roles')
            ->when($this->search !== '', function (Builder $query): void {
                $search = trim($this->search);

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($this->roleFilter !== '', function (Builder $query): void {
                $query->whereHas('roles', function (Builder $q): void {
                    $q->where('name', $this->roleFilter);
                });
            })
            ->when($this->statusFilter !== '', function (Builder $query): void {
                match ($this->statusFilter) {
                    'active' => $query->where('is_active', true)->whereNull('deleted_at'),
                    'inactive' => $query->where('is_active', false)->whereNull('deleted_at'),
                    'deleted' => $query->onlyTrashed(),
                    default => null,
                };
            })
            ->orderBy('name')
            ->paginate(15);

        $selectedUser = $this->selectedUserId === null
            ? null
            : User::query()->with('roles')->find($this->selectedUserId);

        $opds = Opd::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.super-admin.users', [
            'users' => $users,
            'selectedUser' => $selectedUser,
            'opds' => $opds,
        ])->title('Kelola Pengguna');
    }
}
