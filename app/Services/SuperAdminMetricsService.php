<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

class SuperAdminMetricsService
{
    public function overview(?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy()->timezone(config('app.timezone'));
        $dormantCutoff = $now->copy()->subDays((int) config('account.dormant_days', 60));
        $failedSince = $now->copy()->subDay();

        $totalUsers = User::query()->count();
        $activeUsers = User::query()->where('is_active', true)->count();
        $inactiveUsers = User::query()->where('is_active', false)->count();
        $deletedUsers = User::onlyTrashed()->count();
        $mustChangePassword = User::query()->where('is_active', true)->where('must_change_password', true)->count();
        $neverLoggedIn = User::query()->where('is_active', true)->whereNull('last_login_at')->count();

        $dormantUsers = User::query()
            ->where('is_active', true)
            ->whereRaw('COALESCE(last_login_at, created_at) < ?', [$dormantCutoff])
            ->count();

        $loginFailed24h = Activity::query()
            ->where('log_name', 'auth')
            ->where('created_at', '>=', $failedSince)
            ->where('properties->event', 'login_failed')
            ->count();

        $roleDistribution = User::query()
            ->join('model_has_roles', function ($join): void {
                $join->on('users.id', '=', 'model_has_roles.model_id')
                    ->where('model_has_roles.model_type', '=', User::class);
            })
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->selectRaw('roles.name as role_name, COUNT(*) as total')
            ->groupBy('roles.name')
            ->orderBy('roles.name')
            ->get()
            ->map(fn ($row): array => [
                'role' => $row->role_name,
                'total' => (int) $row->total,
            ])
            ->all();

        $latestUsers = User::query()
            ->with('roles')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->implode(', '),
                'is_active' => $user->is_active,
                'created_at' => $user->created_at,
            ])
            ->all();

        $latestAccountActivities = Activity::query()
            ->where('log_name', 'account')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Activity $activity): array => [
                'description' => $activity->description,
                'causer' => $activity->causer?->name,
                'occurred_at' => $activity->created_at,
            ])
            ->all();

        return [
            'total_users' => $totalUsers,
            'active_users' => $activeUsers,
            'inactive_users' => $inactiveUsers,
            'deleted_users' => $deletedUsers,
            'must_change_password' => $mustChangePassword,
            'never_logged_in' => $neverLoggedIn,
            'dormant_users' => $dormantUsers,
            'login_failed_24h' => $loginFailed24h,
            'new_users' => User::query()->where('created_at', '>=', $now->copy()->subDays(30))->count(),
            'role_distribution' => $roleDistribution,
            'latest_users' => $latestUsers,
            'latest_activities' => $latestAccountActivities,
        ];
    }
}
