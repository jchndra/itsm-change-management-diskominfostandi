<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

class AccountOverviewService
{
    public function overview(?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy()->timezone(config('app.timezone'));
        $periodStart = $now->copy()->subDays(30);

        $totalUsers = User::query()->count();
        $activeUsers = User::query()->where('is_active', true)->count();
        $inactiveUsers = $totalUsers - $activeUsers;
        $mustChangePassword = User::query()->where('must_change_password', true)->count();
        $newUsers = User::query()->where('created_at', '>=', $periodStart)->count();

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

        $latestActivities = Activity::query()
            ->latest()
            ->limit(5)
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
            'must_change_password' => $mustChangePassword,
            'new_users' => $newUsers,
            'role_distribution' => $roleDistribution,
            'latest_users' => $latestUsers,
            'latest_activities' => $latestActivities,
        ];
    }
}
