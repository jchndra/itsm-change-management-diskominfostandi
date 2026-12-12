<?php

namespace App\Services;

use App\Models\DashboardBanner;
use App\Models\DashboardBannerTarget;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardBannerDisplayService
{
    public function forUser(User $user): Collection
    {
        if (
            ! $user->is_active
            || $user->hasAnyRole(['Admin', 'Super Admin'])
        ) {
            return collect();
        }

        $audience = $this->resolveAudience($user);

        if ($audience === null) {
            return collect();
        }

        $now = now();

        $query = DashboardBanner::query()
            ->with(['targets', 'detail', 'attachments', 'creator'])
            ->whereIn('template', DashboardBannerService::TEMPLATES)
            ->where('is_active', true)
            ->whereHas('targets', function (Builder $targetQuery) use ($audience): void {
                $targetQuery->where('audience', $audience);
            })
            ->where(function (Builder $scheduleQuery) use ($now): void {
                $scheduleQuery
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $scheduleQuery) use ($now): void {
                $scheduleQuery
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            });

        if ($user->hasRole('Tim Rilis')) {
            $query
                ->orderByRaw('CASE WHEN owner_user_id IS NULL THEN 0 ELSE 1 END')
                ->orderBy('position')
                ->orderBy('id');
        } else {
            $query
                ->orderBy('position')
                ->orderBy('id');
        }

        return $query->limit(5)->get();
    }

    private function resolveAudience(User $user): ?string
    {
        if ($user->hasRole('Change Manager')) {
            return DashboardBannerTarget::AUDIENCE_CHANGE_MANAGER;
        }

        if ($user->hasRole('Tim Rilis')) {
            $member = $user->releaseTeamMember()
                ->where('is_active', true)
                ->first();

            if (
                $member === null
                || ! in_array($member->team_group, [
                    DashboardBannerTarget::AUDIENCE_APLIKASI,
                    DashboardBannerTarget::AUDIENCE_JARINGAN,
                    DashboardBannerTarget::AUDIENCE_DATABASE,
                ], true)
            ) {
                return null;
            }

            return $member->team_group;
        }

        if ($user->hasRole('Pemohon')) {
            return DashboardBannerTarget::AUDIENCE_PEMOHON;
        }

        return null;
    }
}
