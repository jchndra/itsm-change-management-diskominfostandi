<?php

namespace App\Services;

use App\Exceptions\ReleaseTeamAccountException;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ReleaseTeamAccountLinker
{
    /**
     * Tautkan akun ke anggota Tim Rilis dan pastikan akun hanya memiliki role
     * Tim Rilis dalam satu transaksi. Service ini tidak membuat atau menghapus akun.
     */
    public function link(ReleaseTeamMember $member, User $targetUser, User $actor): ReleaseTeamMember
    {
        if (! $actor->hasPermissionTo('release_team.manage')) {
            throw new ReleaseTeamAccountException('Anda tidak berwenang menautkan akun Tim Rilis.');
        }

        if ($actor->is($targetUser)) {
            throw new ReleaseTeamAccountException('Anda tidak dapat menautkan akun sendiri sebagai Tim Rilis.');
        }

        try {
            return DB::transaction(function () use ($member, $targetUser, $actor): ReleaseTeamMember {
                $lockedMember = ReleaseTeamMember::query()
                    ->whereKey($member->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $lockedMember) {
                    throw new ReleaseTeamAccountException('Anggota Tim Rilis tidak ditemukan.');
                }

                if (! $lockedMember->is_active) {
                    throw new ReleaseTeamAccountException('Anggota Tim Rilis tidak aktif dan tidak dapat ditautkan.');
                }

                if ($lockedMember->user_id !== null) {
                    $currentLinkedUser = User::withTrashed()->find($lockedMember->user_id);
                    $currentLinkedUserIsAvailable = $currentLinkedUser === null
                        || $currentLinkedUser->trashed()
                        || ! $currentLinkedUser->is_active;

                    if (! $currentLinkedUserIsAvailable) {
                        throw new ReleaseTeamAccountException('Anggota Tim Rilis ini sudah tertaut ke akun lain.');
                    }
                }

                $lockedUser = User::query()
                    ->whereKey($targetUser->getKey())
                    ->lockForUpdate()
                    ->first();

                if (! $lockedUser) {
                    throw new ReleaseTeamAccountException('Akun yang dipilih tidak ditemukan.');
                }

                if (! $lockedUser->is_active) {
                    throw new ReleaseTeamAccountException('Akun yang dipilih tidak aktif.');
                }

                if ($lockedUser->hasAnyRole(['Admin', 'Change Manager', 'Super Admin'])) {
                    throw new ReleaseTeamAccountException(
                        'Akun dengan role Admin, Change Manager, atau Super Admin tidak dapat ditautkan sebagai Tim Rilis.'
                    );
                }

                $alreadyLinked = ReleaseTeamMember::query()
                    ->where('user_id', $lockedUser->id)
                    ->whereKeyNot($lockedMember->getKey())
                    ->exists();

                if ($alreadyLinked) {
                    throw new ReleaseTeamAccountException('Akun ini sudah tertaut ke anggota Tim Rilis lain.');
                }

                $lockedMember->update([
                    'user_id' => $lockedUser->id,
                    'name' => $lockedUser->name,
                    'nip_or_nik' => $lockedUser->nip,
                    'phone_number' => $lockedUser->phone_number,
                ]);

                $lockedUser->syncRoles(['Tim Rilis']);

                activity('release_team')
                    ->performedOn($lockedMember)
                    ->causedBy($actor)
                    ->withProperties([
                        'event' => 'release_team_account_linked',
                        'release_team_member_id' => $lockedMember->id,
                        'user_id' => $lockedUser->id,
                        'user_email' => $lockedUser->email,
                        'role' => 'Tim Rilis',
                    ])
                    ->log("Akun {$lockedUser->name} ditautkan ke anggota Tim Rilis {$lockedMember->name}.");

                return $lockedMember->fresh(['user']);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw new ReleaseTeamAccountException('Akun ini sudah tertaut ke anggota Tim Rilis lain.', previous: $exception);
            }

            throw $exception;
        }
    }

    /**
     * Lepas tautan anggota dari akun yang sudah tidak aktif atau terhapus.
     * Akun aktif harus dinonaktifkan atau dihapus terlebih dahulu.
     */
    public function unlink(ReleaseTeamMember $member, User $actor): ReleaseTeamMember
    {
        if (! $actor->hasPermissionTo('release_team.manage')) {
            throw new ReleaseTeamAccountException('Anda tidak berwenang melepas tautan akun Tim Rilis.');
        }

        return DB::transaction(function () use ($member, $actor): ReleaseTeamMember {
            $lockedMember = ReleaseTeamMember::query()
                ->whereKey($member->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedMember) {
                throw new ReleaseTeamAccountException('Anggota Tim Rilis tidak ditemukan.');
            }

            if ($lockedMember->user_id === null) {
                throw new ReleaseTeamAccountException('Anggota Tim Rilis ini belum tertaut ke akun.');
            }

            $linkedUser = User::withTrashed()->find($lockedMember->user_id);

            if ($linkedUser !== null && ! $linkedUser->trashed() && $linkedUser->is_active) {
                throw new ReleaseTeamAccountException(
                    'Akun Tim Rilis masih aktif. Nonaktifkan atau hapus akun terlebih dahulu sebelum melepas tautan.'
                );
            }

            $previousUserId = $lockedMember->user_id;
            $previousUserName = $linkedUser?->name ?? 'Akun';
            $previousUserEmail = $linkedUser?->email;

            $lockedMember->update(['user_id' => null]);

            activity('release_team')
                ->performedOn($lockedMember)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'release_team_account_unlinked',
                    'release_team_member_id' => $lockedMember->id,
                    'user_id' => $previousUserId,
                    'user_email' => $previousUserEmail,
                ])
                ->log("Tautan akun {$previousUserName} dilepas dari anggota Tim Rilis {$lockedMember->name}.");

            return $lockedMember->fresh();
        });
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        return $sqlState === '23000'
            || $driverCode === 1062
            || str_contains(strtolower($exception->getMessage()), 'unique constraint')
            || str_contains(strtolower($exception->getMessage()), 'duplicate entry')
            || str_contains(strtolower($exception->getMessage()), 'duplicate key');
    }
}
