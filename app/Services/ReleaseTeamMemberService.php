<?php

namespace App\Services;

use App\Enums\ReleaseTeamDivision;
use App\Exceptions\ReleaseTeamAccountException;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReleaseTeamMemberService
{
    public function updateDivision(ReleaseTeamMember $member, string $division, User $actor): ReleaseTeamMember
    {
        if (! $actor->hasPermissionTo('release_team.manage')) {
            throw new ReleaseTeamAccountException('Anda tidak berwenang mengubah bagian anggota Tim Rilis.');
        }

        $division = trim($division);

        if (! ReleaseTeamDivision::isValid($division)) {
            throw new ReleaseTeamAccountException('Bagian Tim Rilis tidak valid.');
        }

        return DB::transaction(function () use ($member, $division, $actor): ReleaseTeamMember {
            $lockedMember = ReleaseTeamMember::query()
                ->whereKey($member->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedMember) {
                throw new ReleaseTeamAccountException('Anggota Tim Rilis tidak ditemukan.');
            }

            $oldDivision = $lockedMember->role_title;

            $teamGroup = ReleaseTeamDivision::from($division)->teamGroup();

            if ($oldDivision === $division) {
                if ($lockedMember->team_group !== $teamGroup) {
                    $lockedMember->update(['team_group' => $teamGroup]);
                }

                return $lockedMember->fresh(['user']);
            }

            $lockedMember->update([
                'role_title' => $division,
                'team_group' => $teamGroup,
            ]);

            activity('release_team')
                ->performedOn($lockedMember)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'release_team_division_updated',
                    'release_team_member_id' => $lockedMember->id,
                    'old_division' => $oldDivision,
                    'new_division' => $division,
                    'ip' => request()->ip(),
                ])
                ->log("Bagian Tim Rilis {$lockedMember->name} diubah dari {$oldDivision} menjadi {$division}.");

            return $lockedMember->fresh(['user']);
        });
    }
}
