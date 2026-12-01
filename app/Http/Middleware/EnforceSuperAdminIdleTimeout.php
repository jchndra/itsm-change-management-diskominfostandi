<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSuperAdminIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->hasRole('Super Admin')) {
            $lastActivity = session('superadmin_last_activity');
            $idleMinutes = (int) config('account.super_admin_idle_minutes', 30);

            if ($lastActivity !== null && (now()->timestamp - (int) $lastActivity) > ($idleMinutes * 60)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('warning', 'Sesi berakhir karena tidak ada aktivitas.');
            }

            $isUnreadCount = $request->routeIs('notifications.unread-count')
                || $request->is('notifications/unread-count');

            if (! $isUnreadCount) {
                session(['superadmin_last_activity' => now()->timestamp]);
            }
        }

        return $next($request);
    }
}
