<?php

namespace App\Http\Middleware;

use App\Livewire\Profile;
use Closure;
use Illuminate\Http\Request;
use Livewire\Exceptions\ComponentNotFoundException;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * @var list<string>
     */
    private const ALLOWED_PROFILE_ACTIONS = ['updatePassword'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && ! $this->isAllowedRequest($request)) {
            return redirect()
                ->route('profile.show')
                ->with('warning', 'Anda harus mengganti kata sandi sementara terlebih dahulu.');
        }

        return $next($request);
    }

    private function isAllowedRequest(Request $request): bool
    {
        if ($request->routeIs('profile.show', 'logout')) {
            return true;
        }

        if (! str_ends_with((string) $request->route()?->getName(), 'livewire.update')) {
            return false;
        }

        return $this->onlyAllowsProfilePasswordUpdate($request);
    }

    private function onlyAllowsProfilePasswordUpdate(Request $request): bool
    {
        $components = $request->json('components');

        if (! is_array($components) || $components === []) {
            return false;
        }

        foreach ($components as $component) {
            if (! is_array($component) || ! is_string($component['snapshot'] ?? null) || ! is_array($component['calls'] ?? null)) {
                return false;
            }

            $snapshot = json_decode($component['snapshot'], true);

            if (! is_array($snapshot) || $this->resolveComponentClass($snapshot['memo']['name'] ?? null) !== Profile::class) {
                return false;
            }

            foreach ($component['calls'] as $call) {
                $method = is_array($call) ? ($call['method'] ?? null) : null;

                if (! in_array($method, self::ALLOWED_PROFILE_ACTIONS, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function resolveComponentClass(mixed $name): ?string
    {
        if (! is_string($name) || $name === '') {
            return null;
        }

        try {
            return app('livewire.factory')->resolveComponentClass($name);
        } catch (ComponentNotFoundException) {
            return null;
        }
    }
}
