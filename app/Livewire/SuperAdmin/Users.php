<?php

namespace App\Livewire\SuperAdmin;

use App\Enums\ReleaseTeamDivision;
use App\Exceptions\ReleaseTeamAccountException;
use App\Exceptions\UserAccountException;
use App\Livewire\Concerns\ConfirmsActorPassword;
use App\Models\Opd;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\ReleaseTeamAccountLinker;
use App\Services\UserAccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

#[Layout('layouts.app')]
class Users extends Component
{
    use ConfirmsActorPassword;
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'role', history: true)]
    public string $roleFilter = '';

    #[Url(as: 'status', history: true)]
    public string $statusFilter = '';

    #[Url(as: 'opd', history: true)]
    public string $opdFilter = '';

    public bool $showCreateModal = false;

    public bool $showLinkModal = false;

    public bool $showEditModal = false;

    public bool $showRoleModal = false;

    public bool $showDeactivateModal = false;

    public bool $showDeleteModal = false;

    public bool $showResetModal = false;

    public ?int $selectedUserId = null;

    public ?int $selectedEditId = null;

    public ?int $selectedRoleId = null;

    public ?int $selectedDeactivateId = null;

    public ?int $selectedDeleteId = null;

    public string $temporaryPassword = '';

    public bool $passwordGenerated = false;

    public string $statusMessage = '';

    // Form buat akun
    public string $createName = '';

    public string $createNip = '';

    public string $createEmail = '';

    public string $createOpdId = '';

    public string $createPosition = '';

    public string $createPhoneNumber = '';

    public string $createRole = 'Pemohon';

    public string $createRoleTitle = '';

    public string $createReleaseTeamMemberId = '';

    // Form tautkan akun Tim Rilis yang sudah ada
    public string $linkMemberId = '';

    public string $linkUserId = '';

    // Form edit akun
    public string $editName = '';

    public string $editNip = '';

    public string $editEmail = '';

    public string $editOpdId = '';

    public string $editPosition = '';

    public string $editPhoneNumber = '';

    public string $editRoleTitle = '';

    // Form ubah role
    public string $newRole = '';

    // Form nonaktif dan hapus
    public string $deactivateReason = '';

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

    public function updatedOpdFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', User::class);

        $this->resetValidation();
        $this->clearConfirmPassword();
        $this->temporaryPassword = '';
        $this->passwordGenerated = false;
        $this->createName = '';
        $this->createNip = '';
        $this->createEmail = '';
        $this->createOpdId = '';
        $this->createPosition = '';
        $this->createPhoneNumber = '';
        $this->createRole = 'Pemohon';
        $this->createRoleTitle = '';
        $this->createReleaseTeamMemberId = '';
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->createReleaseTeamMemberId = '';
        $this->temporaryPassword = '';
        $this->passwordGenerated = false;
        $this->resetValidation();
        $this->clearConfirmPassword();
    }

    public function create(UserAccountService $service): void
    {
        Gate::authorize('create', User::class);

        $this->createName = trim($this->createName);
        $this->createNip = trim($this->createNip);
        $this->createEmail = Str::lower(trim($this->createEmail));
        $this->createPosition = trim($this->createPosition);
        $this->createPhoneNumber = trim($this->createPhoneNumber);
        $this->createReleaseTeamMemberId = trim($this->createReleaseTeamMemberId);

        $usesExistingReleaseTeamMember = $this->createRole === 'Tim Rilis'
            && $this->createReleaseTeamMemberId !== '';

        $this->validate([
            'createName' => ['required', 'string', 'max:255'],
            'createNip' => ['required', 'digits:18', Rule::unique('users', 'nip')],
            'createEmail' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'createOpdId' => ['required', 'integer', Rule::exists('opds', 'id')->where('is_active', true)],
            'createPosition' => ['required', 'string', 'max:255'],
            'createPhoneNumber' => ['nullable', 'string', 'max:20'],
            'createRole' => ['required', 'in:Pemohon,Change Manager,Tim Rilis'],
            'createReleaseTeamMemberId' => $this->createRole === 'Tim Rilis'
                ? ['nullable', 'integer', Rule::exists('release_team_members', 'id')->where('is_active', true)]
                : ['nullable'],
            'createRoleTitle' => [
                Rule::requiredIf(fn (): bool => $this->createRole === 'Tim Rilis' && ! $usesExistingReleaseTeamMember),
                'nullable',
                'string',
                Rule::in(ReleaseTeamDivision::values()),
            ],
        ], [
            'createName.required' => 'Nama wajib diisi.',
            'createNip.required' => 'NIP wajib diisi.',
            'createNip.digits' => 'NIP harus 18 digit.',
            'createNip.unique' => 'NIP sudah dipakai akun lain, termasuk akun terhapus.',
            'createEmail.required' => 'Email wajib diisi.',
            'createEmail.email' => 'Format email tidak valid.',
            'createEmail.unique' => 'Email sudah dipakai akun lain, termasuk akun terhapus.',
            'createOpdId.required' => 'OPD wajib dipilih.',
            'createOpdId.exists' => 'OPD yang dipilih tidak aktif atau tidak ditemukan.',
            'createPosition.required' => 'Jabatan wajib diisi.',
            'createRole.required' => 'Role wajib dipilih.',
            'createReleaseTeamMemberId.integer' => 'Anggota Tim Rilis yang dipilih tidak valid.',
            'createReleaseTeamMemberId.exists' => 'Anggota Tim Rilis yang dipilih tidak ditemukan atau tidak aktif.',
            'createRoleTitle.required' => 'Bagian Tim Rilis wajib dipilih.',
            'createRoleTitle.in' => 'Bagian Tim Rilis harus Aplikasi, Infrastruktur Jaringan, atau Pusat Data.',
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $result = $service->createAccount($actor, [
                'name' => $this->createName,
                'nip' => $this->createNip,
                'email' => $this->createEmail,
                'opd_id' => (int) $this->createOpdId,
                'position' => $this->createPosition,
                'phone_number' => $this->createPhoneNumber !== '' ? $this->createPhoneNumber : null,
                'role' => $this->createRole,
                'release_team_member_id' => $usesExistingReleaseTeamMember
                    ? (int) $this->createReleaseTeamMemberId
                    : null,
                'role_title' => $usesExistingReleaseTeamMember || $this->createRoleTitle === ''
                    ? null
                    : trim($this->createRoleTitle),
            ]);
        } catch (UserAccountException $exception) {
            $this->addError('create', $exception->getMessage());

            return;
        }

        $this->temporaryPassword = $result['temporary_password'];
        $this->passwordGenerated = true;
        $this->statusMessage = "Akun {$result['user']->name} berhasil dibuat.";
    }

    public function openLinkModal(): void
    {
        Gate::authorize('create', User::class);

        $this->resetValidation();
        $this->clearConfirmPassword();
        $this->linkMemberId = '';
        $this->linkUserId = '';
        $this->showLinkModal = true;
    }

    public function closeLinkModal(): void
    {
        $this->showLinkModal = false;
        $this->linkMemberId = '';
        $this->linkUserId = '';
        $this->resetValidation();
        $this->clearConfirmPassword();
    }

    public function linkExistingAccount(ReleaseTeamAccountLinker $linker): void
    {
        Gate::authorize('create', User::class);

        $this->linkMemberId = trim($this->linkMemberId);
        $this->linkUserId = trim($this->linkUserId);

        $this->validate([
            'linkMemberId' => ['required', 'integer', Rule::exists('release_team_members', 'id')->where('is_active', true)],
            'linkUserId' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'linkMemberId.required' => 'Pilih anggota Tim Rilis yang akan ditautkan.',
            'linkMemberId.integer' => 'Anggota Tim Rilis yang dipilih tidak valid.',
            'linkMemberId.exists' => 'Anggota Tim Rilis yang dipilih tidak ditemukan atau tidak aktif.',
            'linkUserId.required' => 'Pilih akun yang akan ditautkan.',
            'linkUserId.integer' => 'Akun yang dipilih tidak valid.',
            'linkUserId.exists' => 'Akun yang dipilih tidak ditemukan atau tidak aktif.',
        ]);

        $member = ReleaseTeamMember::query()->findOrFail((int) $this->linkMemberId);
        $targetUser = User::query()->findOrFail((int) $this->linkUserId);

        Gate::authorize('updateRole', $targetUser);

        if (! $this->confirmActorPassword()) {
            return;
        }

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $linkedMember = $linker->link($member, $targetUser, $actor);
        } catch (ReleaseTeamAccountException $exception) {
            $this->addError('link', $exception->getMessage());

            return;
        }

        $this->closeLinkModal();
        $this->statusMessage = "Akun {$linkedMember->user->name} berhasil ditautkan ke anggota Tim Rilis {$linkedMember->name}.";
    }

    public function openEditModal(int $userId): void
    {
        $user = User::query()->with(['roles', 'releaseTeamMember'])->findOrFail($userId);

        Gate::authorize('update', $user);

        $this->selectedEditId = $user->id;
        $this->editName = $user->name;
        $this->editNip = (string) $user->nip;
        $this->editEmail = $user->email;
        $this->editOpdId = (string) $user->opd_id;
        $this->editPosition = $user->position ?? '';
        $this->editPhoneNumber = $user->phone_number ?? '';
        $this->editRoleTitle = $user->hasRole('Tim Rilis')
            ? (string) ($user->releaseTeamMember?->role_title ?? '')
            : '';
        $this->resetValidation();
        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->selectedEditId = null;
        $this->editRoleTitle = '';
        $this->resetValidation();
    }

    public function saveEdit(UserAccountService $service): void
    {
        if ($this->selectedEditId === null) {
            return;
        }

        $user = User::query()->findOrFail($this->selectedEditId);

        Gate::authorize('update', $user);

        $this->editName = trim($this->editName);
        $this->editNip = trim($this->editNip);
        $this->editEmail = Str::lower(trim($this->editEmail));
        $this->editPosition = trim($this->editPosition);
        $this->editPhoneNumber = trim($this->editPhoneNumber);

        $isReleaseTeam = $user->hasRole('Tim Rilis');
        $isLinkedReleaseTeam = $isReleaseTeam && $user->releaseTeamMember()->exists();
        $editRules = [
            'editName' => ['required', 'string', 'max:255'],
            'editNip' => ['nullable', 'digits:18', Rule::unique('users', 'nip')->ignore($user->id)],
            'editEmail' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'editOpdId' => ['required', 'integer', Rule::exists('opds', 'id')->where('is_active', true)],
            'editPosition' => ['required', 'string', 'max:255'],
            'editPhoneNumber' => ['nullable', 'string', 'max:20'],
        ];

        if ($isLinkedReleaseTeam) {
            $editRules['editRoleTitle'] = ['required', 'string', Rule::in(ReleaseTeamDivision::values())];
        }

        $this->validate($editRules, [
            'editName.required' => 'Nama wajib diisi.',
            'editNip.digits' => 'NIP harus 18 digit.',
            'editNip.unique' => 'NIP sudah dipakai akun lain, termasuk akun terhapus.',
            'editEmail.required' => 'Email wajib diisi.',
            'editEmail.email' => 'Format email tidak valid.',
            'editEmail.unique' => 'Email sudah dipakai akun lain, termasuk akun terhapus.',
            'editOpdId.required' => 'OPD wajib dipilih.',
            'editOpdId.exists' => 'OPD yang dipilih tidak aktif atau tidak ditemukan.',
            'editPosition.required' => 'Jabatan wajib diisi.',
            'editRoleTitle.required' => 'Bagian Tim Rilis wajib dipilih.',
            'editRoleTitle.in' => 'Bagian Tim Rilis harus Aplikasi, Infrastruktur Jaringan, atau Pusat Data.',
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        $updateData = [
            'name' => $this->editName,
            'nip' => $this->editNip !== '' ? $this->editNip : null,
            'email' => $this->editEmail,
            'opd_id' => (int) $this->editOpdId,
            'position' => $this->editPosition,
            'phone_number' => $this->editPhoneNumber !== '' ? $this->editPhoneNumber : null,
        ];

        if ($isLinkedReleaseTeam) {
            $updateData['role_title'] = trim($this->editRoleTitle);
        }

        try {
            $service->updateAccount($actor, $user, $updateData);
        } catch (UserAccountException $exception) {
            $this->addError('update', $exception->getMessage());

            return;
        }

        $this->closeEditModal();
        $this->statusMessage = "Akun {$user->name} berhasil diperbarui.";
    }

    public function unlinkReleaseTeamMember(int $userId, UserAccountService $service): void
    {
        $user = User::query()->with('releaseTeamMember')->findOrFail($userId);

        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->unlinkReleaseTeamMember($actor, $user);
        } catch (UserAccountException $exception) {
            $this->addError('unlink', $exception->getMessage());

            return;
        }

        $this->closeEditModal();
        $this->statusMessage = "Tautan anggota Tim Rilis dari akun {$user->name} berhasil dilepas.";
    }

    public function openRoleModal(int $userId): void
    {
        $user = User::query()->with('roles')->findOrFail($userId);

        Gate::authorize('updateRole', $user);

        $this->selectedRoleId = $user->id;
        $this->newRole = $user->getRoleNames()->first() ?? '';
        $this->resetValidation();
        $this->clearConfirmPassword();
        $this->showRoleModal = true;
    }

    public function closeRoleModal(): void
    {
        $this->showRoleModal = false;
        $this->selectedRoleId = null;
        $this->newRole = '';
        $this->resetValidation();
        $this->clearConfirmPassword();
    }

    public function changeRole(UserAccountService $service): void
    {
        if ($this->selectedRoleId === null) {
            return;
        }

        $user = User::query()->findOrFail($this->selectedRoleId);

        Gate::authorize('updateRole', $user);

        $this->validate([
            'newRole' => ['required', 'in:Pemohon,Change Manager'],
        ], [
            'newRole.required' => 'Role baru wajib dipilih.',
            'newRole.in' => 'Role yang dipilih tidak dapat diberikan lewat form ini.',
        ]);

        if (! $this->confirmActorPassword()) {
            return;
        }

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->changeRole($actor, $user, $this->newRole);
        } catch (UserAccountException $exception) {
            $this->addError('changeRole', $exception->getMessage());

            return;
        }

        $this->closeRoleModal();
        $this->statusMessage = "Role {$user->name} berhasil diubah menjadi {$this->newRole}.";
    }

    public function openDeactivateModal(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('toggleActive', $user);

        $this->selectedDeactivateId = $user->id;
        $this->deactivateReason = '';
        $this->resetValidation();
        $this->clearConfirmPassword();
        $this->showDeactivateModal = true;
    }

    public function closeDeactivateModal(): void
    {
        $this->showDeactivateModal = false;
        $this->selectedDeactivateId = null;
        $this->deactivateReason = '';
        $this->resetValidation();
        $this->clearConfirmPassword();
    }

    public function deactivate(UserAccountService $service): void
    {
        if ($this->selectedDeactivateId === null) {
            return;
        }

        $user = User::query()->findOrFail($this->selectedDeactivateId);

        Gate::authorize('toggleActive', $user);

        $this->validate([
            'deactivateReason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'deactivateReason.required' => 'Alasan nonaktif wajib diisi.',
            'deactivateReason.min' => 'Alasan minimal 5 karakter.',
        ]);

        if (! $this->confirmActorPassword()) {
            return;
        }

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->setActive($user, $actor, false, trim($this->deactivateReason));
        } catch (UserAccountException $exception) {
            $this->addError('deactivate', $exception->getMessage());

            return;
        }

        $this->closeDeactivateModal();
        $this->statusMessage = "Akun {$user->name} berhasil dinonaktifkan.";
    }

    public function activate(int $userId, UserAccountService $service): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('toggleActive', $user);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->setActive($user, $actor, true);
        } catch (UserAccountException $exception) {
            $this->addError('toggleActive', $exception->getMessage());

            return;
        }

        $this->statusMessage = "Akun {$user->name} berhasil diaktifkan.";
    }

    public function openDeleteModal(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('delete', $user);

        $this->selectedDeleteId = $user->id;
        $this->deleteReason = '';
        $this->deleteConfirmName = '';
        $this->resetValidation();
        $this->clearConfirmPassword();
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->selectedDeleteId = null;
        $this->deleteReason = '';
        $this->deleteConfirmName = '';
        $this->resetValidation();
        $this->clearConfirmPassword();
    }

    public function delete(UserAccountService $service): void
    {
        if ($this->selectedDeleteId === null) {
            return;
        }

        $user = User::query()->findOrFail($this->selectedDeleteId);

        Gate::authorize('delete', $user);

        $this->validate([
            'deleteReason' => ['required', 'string', 'min:5', 'max:255'],
            'deleteConfirmName' => ['required', 'string'],
        ], [
            'deleteReason.required' => 'Alasan hapus wajib diisi.',
            'deleteReason.min' => 'Alasan minimal 5 karakter.',
            'deleteConfirmName.required' => 'Ketik nama akun untuk konfirmasi.',
        ]);

        if (trim($this->deleteConfirmName) !== $user->name) {
            $this->addError('deleteConfirmName', 'Ketik nama akun dengan benar untuk konfirmasi.');

            return;
        }

        if (! $this->confirmActorPassword()) {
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

    public function openResetModal(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('resetPassword', $user);

        $this->selectedUserId = $user->id;
        $this->temporaryPassword = '';
        $this->passwordGenerated = false;
        $this->resetValidation();
        $this->clearConfirmPassword();
        $this->showResetModal = true;
    }

    public function closeResetModal(): void
    {
        $this->showResetModal = false;
        $this->selectedUserId = null;
        $this->temporaryPassword = '';
        $this->passwordGenerated = false;
        $this->resetValidation();
        $this->clearConfirmPassword();
    }

    public function resetPassword(UserAccountService $service): void
    {
        if ($this->selectedUserId === null) {
            return;
        }

        $user = User::query()->findOrFail($this->selectedUserId);

        Gate::authorize('resetPassword', $user);

        if (! $this->confirmActorPassword()) {
            return;
        }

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

    public function render(): View
    {
        $users = User::query()
            ->with(['roles', 'opd'])
            ->when($this->statusFilter === 'deleted', fn (Builder $query) => $query->onlyTrashed())
            ->when($this->search !== '', function (Builder $query): void {
                $search = trim($this->search);

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($this->roleFilter !== '', function (Builder $query): void {
                $query->whereHas('roles', function (Builder $roleQuery): void {
                    $roleQuery->where('name', $this->roleFilter);
                });
            })
            ->when($this->opdFilter !== '', function (Builder $query): void {
                $query->where('opd_id', (int) $this->opdFilter);
            })
            ->when($this->statusFilter === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->when($this->statusFilter === 'never_login', fn (Builder $query) => $query
                ->where('is_active', true)
                ->whereNull('last_login_at'))
            ->when($this->statusFilter === 'must_change', fn (Builder $query) => $query
                ->where('is_active', true)
                ->where('must_change_password', true))
            ->when($this->statusFilter === 'dormant', fn (Builder $query) => $query
                ->where('is_active', true)
                ->whereRaw(
                    'COALESCE(last_login_at, created_at) < ?',
                    [now()->subDays((int) config('account.dormant_days', 60))]
                ))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('livewire.super-admin.users', [
            'users' => $users,
            'opds' => Opd::query()->where('is_active', true)->orderBy('name')->get(),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'releaseTeamDivisions' => ReleaseTeamDivision::cases(),
            'availableReleaseTeamMembers' => ReleaseTeamMember::query()
                ->where('is_active', true)
                ->where(function (Builder $query): void {
                    $query->whereDoesntHave('user')
                        ->orWhereHas('user', function (Builder $userQuery): void {
                            $userQuery->where('is_active', false);
                        });
                })
                ->orderBy('name')
                ->get(['id', 'name', 'role_title']),
            'linkableUsers' => $this->linkableUsers(),
            'selectedUser' => $this->selectedUserId === null
                ? null
                : User::query()->with('roles')->find($this->selectedUserId),
            'editingUser' => $this->selectedEditId === null
                ? null
                : User::query()->with(['roles', 'releaseTeamMember'])->find($this->selectedEditId),
            'roleUser' => $this->selectedRoleId === null
                ? null
                : User::query()->with('roles')->find($this->selectedRoleId),
            'deactivatingUser' => $this->selectedDeactivateId === null
                ? null
                : User::query()->find($this->selectedDeactivateId),
            'deletingUser' => $this->selectedDeleteId === null
                ? null
                : User::query()->find($this->selectedDeleteId),
        ])->title('Kelola Pengguna');
    }

    /**
     * Akun aktif yang dapat ditautkan ke anggota Tim Rilis. Pemeriksaan final
     * tetap dilakukan ulang oleh ReleaseTeamAccountLinker.
     *
     * @return Collection<int, User>
     */
    private function linkableUsers(): Collection
    {
        /** @var User $actor */
        $actor = Auth::user();

        return User::query()
            ->with('roles')
            ->where('is_active', true)
            ->whereKeyNot($actor->id)
            ->whereDoesntHave('roles', function (Builder $query): void {
                $query->whereIn('name', ['Admin', 'Change Manager', 'Super Admin']);
            })
            ->whereDoesntHave('releaseTeamMember')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }
}
