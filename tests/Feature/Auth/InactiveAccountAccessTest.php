<?php

use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('sesi aktif akun yang dinonaktifkan diputus saat request berikutnya', function () {
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->actingAs($user);

    $user->update(['is_active' => false]);

    $this->get('/profile')
        ->assertRedirect(route('login'))
        ->assertSessionHas(
            'error',
            'Akun Anda sedang tidak aktif. Silakan hubungi administrator.'
        );

    $this->assertGuest();
});

test('deaktivasi merotasi remember token dan menghapus sesi tersimpan', function () {
    $actor = User::factory()->create();
    $target = User::factory()->create([
        'is_active' => true,
        'remember_token' => Str::random(60),
    ]);

    $oldToken = $target->getRememberToken();

    Gate::before(function ($user, $ability) {
        return $ability === 'toggleActive' ? true : null;
    });

    DB::table('sessions')->insert([
        'id' => Str::random(40),
        'user_id' => $target->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    app(UserAccountService::class)->setActive($target, $actor, false);

    $freshTarget = $target->fresh();

    $restoredUser = Auth::guard('web')
        ->getProvider()
        ->retrieveByToken($target->getAuthIdentifier(), $oldToken);

    expect($freshTarget->is_active)->toBeFalse()
        ->and($freshTarget->getRememberToken())->not->toBe($oldToken)
        ->and($restoredUser)->toBeNull()
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
});

test('akun aktif tetap dapat mengakses halaman profil', function () {
    $user = User::factory()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk();
});
