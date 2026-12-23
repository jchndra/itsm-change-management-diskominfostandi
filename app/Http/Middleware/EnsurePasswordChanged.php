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
    private const ALLOWED_PROFILE_ACTIONS = [
        'updatePassword',
        'uploadProfilePhoto',
        'removeProfilePhoto',
    ];

    /**
     * @var list<string>
     */
    private const ALLOWED_PROFILE_UPLOAD_ACTIONS = [
        '_startUpload',
        '_finishUpload',
        '_removeUpload',
        '_uploadErrored',
    ];

    /**
     * @var list<string>
     */
    private const ALLOWED_PROFILE_PROPERTIES = [
        'phone_number',
        'current_password',
        'password',
        'password_confirmation',
        'profile_photo',
    ];

    private const PROFILE_PHOTO_PROPERTY = 'profile_photo';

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

        if ($request->routeIs('livewire.upload-file')) {
            return $request->hasValidRelativeSignature();
        }

        if (! str_ends_with((string) $request->route()?->getName(), 'livewire.update')) {
            return false;
        }

        return $this->onlyAllowsProfileActions($request);
    }

    private function onlyAllowsProfileActions(Request $request): bool
    {
        $components = $request->json('components');

        if (! is_array($components) || $components === []) {
            return false;
        }

        foreach ($components as $component) {
            if (! is_array($component) || ! is_string($component['snapshot'] ?? null)) {
                return false;
            }

            $snapshot = json_decode($component['snapshot'], true);

            if (! is_array($snapshot) || $this->resolveComponentClass($snapshot['memo']['name'] ?? null) !== Profile::class) {
                return false;
            }

            $updates = $component['updates'] ?? [];

            if (! is_array($updates)) {
                return false;
            }

            foreach (array_keys($updates) as $property) {
                $root = explode('.', (string) $property)[0];

                if (! in_array($root, self::ALLOWED_PROFILE_PROPERTIES, true)) {
                    return false;
                }
            }

            $calls = $component['calls'] ?? null;

            if (! is_array($calls) || $calls === []) {
                return false;
            }

            foreach ($calls as $call) {
                if (! is_array($call)) {
                    return false;
                }

                $method = $call['method'] ?? null;

                if (in_array($method, self::ALLOWED_PROFILE_ACTIONS, true)) {
                    continue;
                }

                $params = $call['params'] ?? [];

                if (
                    in_array($method, self::ALLOWED_PROFILE_UPLOAD_ACTIONS, true)
                    && is_array($params)
                    && ($params[0] ?? null) === self::PROFILE_PHOTO_PROPERTY
                ) {
                    continue;
                }

                return false;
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
