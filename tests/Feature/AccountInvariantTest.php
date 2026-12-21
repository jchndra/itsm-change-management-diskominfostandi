<?php

use App\Livewire\SuperAdmin\Users;
use App\Services\UserAccountService;
use Illuminate\Support\Facades\Route;

test('tidak ada rute atau aksi impersonation yang terdaftar (R13)', function () {
    $impersonationRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(function ($route): bool {
            $needle = strtolower($route->uri().' '.(string) $route->getName());

            return str_contains($needle, 'impersonat') || str_contains($needle, 'login-as');
        });

    expect($impersonationRoutes)->toHaveCount(0);

    foreach ([UserAccountService::class, Users::class] as $class) {
        expect(method_exists($class, 'impersonate'))->toBeFalse()
            ->and(method_exists($class, 'loginAs'))->toBeFalse();
    }
});
