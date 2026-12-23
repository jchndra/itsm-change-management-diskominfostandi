<?php

namespace App\Services;

use App\Enums\ReleaseTeamDivision;
use App\Enums\RfcStatus;
use App\Exceptions\ReleaseTeamAccountException;
use App\Exceptions\UserAccountException;
use App\Models\ChangeRequest;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Support\ActivityPropertySanitizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserAccountService
{
    public function __construct(private readonly ReleaseTeamMemberService $releaseTeamMemberService) {}

    /**
     * Reset kata sandi pengguna dan kembalikan kata sandi sementara hanya
     * kepada pemanggil. Kata sandi tidak boleh masuk ke log atau session.
     */
    public function resetPassword(User $target, User $actor): string
    {
        return DB::transaction(function () use ($target, $actor): string {
            $this->ensureAllowed($target, $actor, 'resetPassword');
            $this->ensureNotSelf($target, $actor);

            $temporaryPassword = Str::password(12, symbols: false);

            $target->update([
                'password' => $temporaryPassword,
                'must_change_password' => true,
            ]);

            $target->setRememberToken(Str::random(60));
            $target->save();

            DB::table('sessions')->where('user_id', $target->id)->delete();

            activity('account')
                ->performedOn($target)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'password_reset_by_admin',
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} mereset kata sandi pengguna {$target->name}.");

            return $temporaryPassword;
        });
    }

    public function setActive(User $target, User $actor, bool $active, ?string $reason = null): void
    {
        DB::transaction(function () use ($target, $actor, $active, $reason): void {
            $this->ensureAllowed($target, $actor, 'toggleActive');
            $this->ensureNotSelf($target, $actor);
            $this->ensureNotTrashed($target, 'Akun yang sudah dihapus tidak dapat diubah status aktifnya. Pulihkan akun terlebih dahulu.');

            if (! $active) {
                $this->ensureLastSuperAdmin($target, $actor);
                $this->ensureLastChangeManager($target, $actor);
                $this->ensureNoActiveTasks($target);
            }

            if ($active) {
                $this->ensureReleaseTeamMemberLinked($target);
            }

            $target->update([
                'is_active' => $active,
                'deactivated_at' => $active ? null : now(),
                'deactivation_reason' => $active ? null : $reason,
            ]);

            if (! $active) {
                DB::table('sessions')->where('user_id', $target->id)->delete();

                $target->setRememberToken(Str::random(60));
                $target->save();
            }

            activity('account')
                ->performedOn($target)
                ->causedBy($actor)
                ->withProperties([
                    'event' => $active ? 'account_activated_by_admin' : 'account_deactivated_by_admin',
                    'reason' => $reason,
                    'ip' => request()->ip(),
                ])
                ->log(
                    $active
                        ? "{$actor->name} mengaktifkan akun pengguna {$target->name}."
                        : "{$actor->name} menonaktifkan akun pengguna {$target->name}."
                );
        });
    }

    public function softDelete(User $actor, User $target, string $reason): void
    {
        DB::transaction(function () use ($actor, $target, $reason): void {
            $this->ensureAllowed($target, $actor, 'delete');
            $this->ensureNotSelf($target, $actor);
            $this->ensureNotTrashed($target, 'Akun ini sudah dalam keadaan terhapus.');
            $this->ensureLastSuperAdmin($target, $actor);
            $this->ensureLastChangeManager($target, $actor);
            $this->ensureNoActiveTasks($target);
            $this->ensureNoUnfinalizedRfcs($target);

            $target->update([
                'is_active' => false,
                'deactivated_at' => now(),
                'deactivation_reason' => $reason,
            ]);

            $target->setRememberToken(Str::random(60));
            $target->save();

            $target->delete();

            DB::table('sessions')->where('user_id', $target->id)->delete();

            activity('account')
                ->performedOn($target)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'account_deleted',
                    'reason' => $reason,
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} menghapus (soft delete) akun pengguna {$target->name}.");
        });
    }

    public function restore(User $actor, User $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            $this->ensureAllowed($target, $actor, 'restore');

            if (! $target->trashed()) {
                throw new UserAccountException('Akun ini tidak dalam keadaan terhapus.');
            }

            if ($target->hasRole('Tim Rilis') && ! ReleaseTeamMember::query()->where('user_id', $target->id)->exists()) {
                throw new UserAccountException(
                    'Akun Tim Rilis ini tidak dapat dipulihkan karena data keanggotaannya sudah ditautkan ke akun lain.'
                );
            }

            $target->restore();

            $target->update([
                'is_active' => false,
                'deactivated_at' => null,
                'deactivation_reason' => null,
            ]);

            activity('account')
                ->performedOn($target)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'account_restored',
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} memulihkan akun pengguna {$target->name}.");
        });
    }

    public function unlinkReleaseTeamMember(User $actor, User $target): void
    {
        DB::transaction(function () use ($actor, $target): void {
            $this->ensureAllowed($target, $actor, 'update');
            $this->ensureNotSelf($target, $actor);
            $this->ensureNotTrashed($target, 'Akun yang sudah dihapus tidak dapat dilepas tautannya.');

            if (! $target->hasRole('Tim Rilis')) {
                throw new UserAccountException('Hanya akun Tim Rilis yang dapat dilepas tautan anggotanya.');
            }

            if ($target->is_active) {
                throw new UserAccountException('Nonaktifkan akun terlebih dahulu sebelum melepas tautan anggota Tim Rilis.');
            }

            $member = ReleaseTeamMember::query()
                ->where('user_id', $target->id)
                ->lockForUpdate()
                ->first();

            if (! $member) {
                throw new UserAccountException('Akun Tim Rilis ini belum tertaut ke data anggota Tim Rilis.');
            }

            try {
                app(ReleaseTeamAccountLinker::class)->unlink($member, $actor);
            } catch (ReleaseTeamAccountException $exception) {
                throw new UserAccountException($exception->getMessage(), previous: $exception);
            }

            activity('account')
                ->performedOn($target)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'release_team_account_unlinked',
                    'release_team_member_id' => $member->id,
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} melepas tautan akun {$target->name} dari anggota Tim Rilis {$member->name}.");
        });
    }

    public function changeRole(User $actor, User $target, string $role): User
    {
        $allowedRoles = ['Pemohon', 'Change Manager', 'Tim Rilis'];

        if (! in_array($role, $allowedRoles, true)) {
            throw new UserAccountException('Role yang dipilih tidak valid.');
        }

        return DB::transaction(function () use ($actor, $target, $role): User {
            $this->ensureAllowed($target, $actor, 'updateRole');
            $this->ensureNotSelf($target, $actor);

            if ($target->hasRole('Super Admin')) {
                throw new UserAccountException('Role akun Super Admin tidak dapat diubah.');
            }

            if ($role === 'Super Admin') {
                throw new UserAccountException('Role Super Admin tidak dapat diberikan lewat UI.');
            }

            if ($target->hasRole('Tim Rilis') || $role === 'Tim Rilis') {
                throw new UserAccountException('Perubahan role dari atau ke Tim Rilis tidak diizinkan lewat form edit.');
            }

            $this->ensureLastChangeManager($target, $actor);

            $oldRole = $target->getRoleNames()->first();

            $target->syncRoles([$role]);

            activity('account')
                ->performedOn($target)
                ->causedBy($actor)
                ->withProperties(ActivityPropertySanitizer::sanitize([
                    'event' => 'role_changed',
                    'old' => ['role' => $oldRole],
                    'new' => ['role' => $role],
                    'ip' => request()->ip(),
                ]))
                ->log("{$actor->name} mengubah role {$target->name} dari {$oldRole} menjadi {$role}.");

            return $target->fresh();
        });
    }

    public function updateAccount(User $actor, User $target, array $data): User
    {
        return DB::transaction(function () use ($actor, $target, $data): User {
            $this->ensureAllowed($target, $actor, 'update');
            $this->ensureNotSelf($target, $actor);

            $data = $this->normalizeIdentity($data);
            $this->ensureIdentityAvailable($data, $target);

            $old = [];
            $new = [];

            foreach (['name', 'nip', 'email', 'opd_id', 'position', 'phone_number'] as $field) {
                if (array_key_exists($field, $data) && (string) $target->{$field} !== (string) $data[$field]) {
                    $old[$field] = $target->{$field};
                    $new[$field] = $data[$field];
                }
            }

            $target->update(array_intersect_key($data, array_flip(['name', 'nip', 'email', 'opd_id', 'position', 'phone_number'])));

            $this->syncReleaseTeamMember($target, $actor, $data);

            if (! empty($new)) {
                activity('account')
                    ->performedOn($target)
                    ->causedBy($actor)
                    ->withProperties(ActivityPropertySanitizer::sanitize([
                        'event' => 'account_updated',
                        'old' => $old,
                        'new' => $new,
                        'ip' => request()->ip(),
                    ]))
                    ->log("{$actor->name} memperbarui akun pengguna {$target->name}.");
            }

            return $target->fresh();
        });
    }

    public function createAccount(User $actor, array $data): array
    {
        return DB::transaction(function () use ($actor, $data): array {
            if (! $actor->can('create', User::class)) {
                throw new UserAccountException('Anda tidak memiliki izin untuk membuat akun.');
            }

            $role = $data['role'] ?? null;
            $allowedRoles = ['Pemohon', 'Change Manager', 'Tim Rilis'];

            if (! in_array($role, $allowedRoles, true)) {
                throw new UserAccountException('Role yang dipilih tidak valid.');
            }

            $data = $this->normalizeIdentity($data);
            $this->ensureIdentityAvailable($data);

            $temporaryPassword = Str::password(config('account.temporary_password_length', 12), symbols: false);

            if ($role === 'Tim Rilis') {
                $member = $this->resolveReleaseTeamMember($data, $actor);

                $user = User::create([
                    'opd_id' => $data['opd_id'],
                    'name' => $data['name'],
                    'nip' => $data['nip'] ?? null,
                    'email' => Str::lower($data['email']),
                    'password' => $temporaryPassword,
                    'position' => $data['position'],
                    'phone_number' => $data['phone_number'] ?? null,
                    'is_active' => true,
                    'must_change_password' => true,
                    'created_by_id' => $actor->id,
                ]);

                try {
                    app(ReleaseTeamAccountLinker::class)->link($member, $user, $actor);
                } catch (ReleaseTeamAccountException $exception) {
                    throw new UserAccountException($exception->getMessage(), previous: $exception);
                }

                activity('account')
                    ->performedOn($user)
                    ->causedBy($actor)
                    ->withProperties([
                        'event' => 'release_team_account_created',
                        'ip' => request()->ip(),
                    ])
                    ->log("{$actor->name} membuat akun Tim Rilis {$user->name}.");

                return ['user' => $user->fresh(), 'temporary_password' => $temporaryPassword];
            }

            $user = User::create([
                'opd_id' => $data['opd_id'],
                'name' => $data['name'],
                'nip' => $data['nip'] ?? null,
                'email' => Str::lower($data['email']),
                'password' => $temporaryPassword,
                'position' => $data['position'],
                'phone_number' => $data['phone_number'] ?? null,
                'is_active' => true,
                'must_change_password' => true,
                'created_by_id' => $actor->id,
            ]);

            $user->assignRole($role);

            activity('account')
                ->performedOn($user)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'account_created',
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} membuat akun pengguna {$user->name}.");

            return ['user' => $user->fresh(), 'temporary_password' => $temporaryPassword];
        });
    }

    public function revokeSessions(User $actor, User $target): int
    {
        return DB::transaction(function () use ($actor, $target): int {
            $this->ensureAllowed($target, $actor, 'update');

            $count = DB::table('sessions')->where('user_id', $target->id)->count();

            DB::table('sessions')->where('user_id', $target->id)->delete();

            $target->setRememberToken(Str::random(60));
            $target->save();

            activity('account')
                ->performedOn($target)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'sessions_revoked',
                    'count' => $count,
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} memutus semua sesi pengguna {$target->name}.");

            return $count;
        });
    }

    public function revokeSession(User $actor, User $target, string $sessionId): void
    {
        DB::transaction(function () use ($actor, $target, $sessionId): void {
            $this->ensureAllowed($target, $actor, 'update');

            $deleted = DB::table('sessions')
                ->where('id', $sessionId)
                ->where('user_id', $target->id)
                ->delete();

            if ($deleted === 0) {
                throw new UserAccountException('Sesi yang dimaksud tidak ditemukan untuk akun ini.');
            }

            activity('account')
                ->performedOn($target)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'session_revoked',
                    'session_id' => $sessionId,
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} memutus satu sesi pengguna {$target->name}.");
        });
    }

    /**
     * Rapikan data identitas akun sebelum validasi dan penyimpanan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeIdentity(array $data): array
    {
        foreach (['name', 'nip', 'email', 'position', 'phone_number'] as $field) {
            if (array_key_exists($field, $data) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]);
            }
        }

        if (array_key_exists('email', $data) && is_string($data['email'])) {
            $data['email'] = Str::lower($data['email']);
        }

        if (array_key_exists('nip', $data) && $data['nip'] === '') {
            $data['nip'] = null;
        }

        return $data;
    }

    /**
     * Pastikan email dan NIP belum dipakai, termasuk oleh akun terhapus.
     *
     * @param  array<string, mixed>  $data
     */
    private function ensureIdentityAvailable(array $data, ?User $ignore = null): void
    {
        if (! empty($data['email'])) {
            $emailExists = User::withTrashed()
                ->where('email', Str::lower((string) $data['email']))
                ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
                ->exists();

            if ($emailExists) {
                throw new UserAccountException(
                    'Email sudah dipakai akun lain, termasuk akun yang sudah dihapus. Pulihkan akun tersebut atau gunakan email berbeda.'
                );
            }
        }

        if (! empty($data['nip'])) {
            $nipExists = User::withTrashed()
                ->where('nip', (string) $data['nip'])
                ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore->getKey()))
                ->exists();

            if ($nipExists) {
                throw new UserAccountException('NIP sudah dipakai akun lain, termasuk akun yang sudah dihapus.');
            }
        }
    }

    /**
     * Sinkronkan identitas dan bagian Tim Rilis ke data anggota yang tertaut.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncReleaseTeamMember(User $target, User $actor, array $data): void
    {
        if (! $target->hasRole('Tim Rilis')) {
            return;
        }

        $member = ReleaseTeamMember::query()
            ->where('user_id', $target->id)
            ->lockForUpdate()
            ->first();

        if (! $member) {
            if (array_key_exists('role_title', $data) && filled($data['role_title'])) {
                throw new UserAccountException('Akun Tim Rilis ini belum tertaut ke data anggota Tim Rilis.');
            }

            return;
        }

        $member->update([
            'name' => $target->name,
            'nip_or_nik' => $target->nip,
            'phone_number' => $target->phone_number,
        ]);

        $roleTitle = is_string($data['role_title'] ?? null) ? trim($data['role_title']) : '';

        if ($roleTitle === '') {
            return;
        }

        try {
            $this->releaseTeamMemberService->updateDivision($member, $roleTitle, $actor);
        } catch (ReleaseTeamAccountException $exception) {
            throw new UserAccountException($exception->getMessage(), previous: $exception);
        }
    }

    private function resolveReleaseTeamMember(array $data, User $actor): ReleaseTeamMember
    {
        if (! empty($data['release_team_member_id'])) {
            $member = ReleaseTeamMember::query()->findOrFail((int) $data['release_team_member_id']);

            if (! $member->is_active) {
                throw new UserAccountException('Anggota Tim Rilis yang dipilih tidak aktif.');
            }

            if ($member->user_id !== null) {
                $linkedUser = User::withTrashed()->find($member->user_id);
                $linkedUserIsAvailable = $linkedUser === null
                    || $linkedUser->trashed()
                    || ! $linkedUser->is_active;

                if (! $linkedUserIsAvailable) {
                    throw new UserAccountException('Anggota Tim Rilis ini sudah tertaut ke akun lain.');
                }
            }

            return $member;
        }

        $roleTitle = is_string($data['role_title'] ?? null)
            ? trim($data['role_title'])
            : '';

        if (! ReleaseTeamDivision::isValid($roleTitle)) {
            throw new UserAccountException('Bagian Tim Rilis tidak valid.');
        }

        return ReleaseTeamMember::create([
            'user_id' => null,
            'name' => $data['name'],
            'nip_or_nik' => $data['nip'] ?? null,
            'role_title' => $roleTitle,
            'phone_number' => $data['phone_number'] ?? null,
            'is_active' => true,
        ]);
    }

    private function ensureAllowed(User $target, User $actor, string $ability): void
    {
        if (! $actor->can($ability, $target)) {
            throw new UserAccountException('Anda tidak memiliki izin untuk mengelola akun pengguna ini.');
        }
    }

    private function ensureNotSelf(User $target, User $actor): void
    {
        if ($target->is($actor)) {
            throw new UserAccountException('Anda tidak dapat mengelola akun sendiri.');
        }
    }

    private function ensureNotTrashed(User $target, string $message): void
    {
        if ($target->trashed()) {
            throw new UserAccountException($message);
        }
    }

    private function ensureLastSuperAdmin(User $target, User $actor): void
    {
        if (! $target->hasRole('Super Admin') || ! $target->is_active) {
            return;
        }

        $activeSuperAdminIds = User::role('Super Admin')
            ->where('is_active', true)
            ->orderBy('users.id')
            ->lockForUpdate()
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id);

        $remaining = $activeSuperAdminIds
            ->reject(fn (int $id): bool => $id === (int) $target->getKey())
            ->count();

        if ($remaining < 1) {
            throw new UserAccountException('Super Admin aktif terakhir tidak dapat dinonaktifkan atau dihapus.');
        }
    }

    private function ensureLastChangeManager(User $target, User $actor): void
    {
        if (! $target->hasRole('Change Manager') || ! $target->is_active) {
            return;
        }

        $activeChangeManagerIds = User::role('Change Manager')
            ->where('is_active', true)
            ->orderBy('users.id')
            ->lockForUpdate()
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id);

        $remaining = $activeChangeManagerIds
            ->reject(fn (int $id): bool => $id === (int) $target->getKey())
            ->count();

        if ($remaining < 1) {
            throw new UserAccountException('Change Manager aktif terakhir tidak dapat dinonaktifkan, dihapus, atau diubah rolenya.');
        }
    }

    private function ensureNoActiveTasks(User $target): void
    {
        if (! $target->hasRole('Tim Rilis')) {
            return;
        }

        $member = $target->releaseTeamMember;

        if (! $member) {
            return;
        }

        $active = ReleaseTask::query()
            ->where('release_team_member_id', $member->id)
            ->whereIn('execution_status', ['pending', 'in_progress'])
            ->exists();

        if ($active) {
            throw new UserAccountException('Anggota Tim Rilis yang masih memiliki tugas aktif tidak dapat dinonaktifkan atau dihapus.');
        }
    }

    private function ensureReleaseTeamMemberLinked(User $target): void
    {
        if (! $target->hasRole('Tim Rilis')) {
            return;
        }

        $isLinked = ReleaseTeamMember::query()
            ->where('user_id', $target->id)
            ->exists();

        if (! $isLinked) {
            throw new UserAccountException('Akun Tim Rilis ini belum tertaut ke data anggota Tim Rilis dan tidak dapat diaktifkan.');
        }
    }

    private function ensureNoUnfinalizedRfcs(User $target): void
    {
        if (! $target->hasRole('Pemohon')) {
            return;
        }

        $unfinalized = ChangeRequest::query()
            ->where('submitted_by_id', $target->id)
            ->whereNotIn('status', RfcStatus::finalValues())
            ->exists();

        if ($unfinalized) {
            throw new UserAccountException('Pemohon yang masih memiliki RFC belum final hanya dapat dinonaktifkan, tidak dapat dihapus.');
        }
    }
}
