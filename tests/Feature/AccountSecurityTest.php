<?php

use App\Exceptions\UserAccountException;
use App\Livewire\SuperAdmin\UserDetail;
use App\Models\User;
use App\Services\UserAccountService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function secUser(string $role): User
{
    $user = User::factory()->create([
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ]);
    $user->assignRole($role);

    return $user;
}

test('revokeOne gagal tanpa password yang benar dan berhasil dengan password benar', function () {
    $superAdmin = secUser('Super Admin');
    $target = secUser('Pemohon');

    DB::table('sessions')->insert([
        'id' => 'sess-1',
        'user_id' => $target->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $component = Livewire::actingAs($superAdmin)
        ->test(UserDetail::class, ['user' => $target->id]);

    $component->set('sessionToRevoke', 'sess-1')
        ->set('confirmPassword', 'salah')
        ->call('revokeOne');

    expect(DB::table('sessions')->where('id', 'sess-1')->exists())->toBeTrue();

    $component->set('sessionToRevoke', 'sess-1')
        ->set('confirmPassword', 'kata-sandi-lama')
        ->call('revokeOne');

    expect(DB::table('sessions')->where('id', 'sess-1')->exists())->toBeFalse();
});

test('salah password 5 kali terkena rate limit dan dicatat reauth_failed', function () {
    $superAdmin = secUser('Super Admin');
    $target = secUser('Pemohon');

    DB::table('sessions')->insert([
        'id' => 'sess-rl',
        'user_id' => $target->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $component = Livewire::actingAs($superAdmin)
        ->test(UserDetail::class, ['user' => $target->id]);

    for ($i = 0; $i < 5; $i++) {
        $component->set('sessionToRevoke', 'sess-rl')
            ->set('confirmPassword', 'salah')
            ->call('revokeOne');
    }

    $component->set('sessionToRevoke', 'sess-rl')
        ->set('confirmPassword', 'kata-sandi-lama')
        ->call('revokeOne');

    // setelah 5x salah, rate limit aktif → password benar pun ditolak
    expect(DB::table('sessions')->where('id', 'sess-rl')->exists())->toBeTrue();

    $log = Activity::query()
        ->where('properties->event', 'reauth_failed')
        ->first();

    expect($log)->not->toBeNull();
});

test('force logout menghapus sesi target dan akun lain tidak terpengaruh', function () {
    $superAdmin = secUser('Super Admin');
    $target = secUser('Pemohon');
    $other = secUser('Pemohon');

    DB::table('sessions')->insert([
        ['id' => 't1', 'user_id' => $target->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 'o1', 'user_id' => $other->id, 'payload' => '', 'last_activity' => now()->timestamp],
    ]);

    app(UserAccountService::class)->revokeSessions($superAdmin, $target);

    expect(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $other->id)->count())->toBe(1);
});

test('pelaksana tidak bisa memutus sesi dengan id milik user lain', function () {
    $superAdmin = secUser('Super Admin');
    $target = secUser('Pemohon');
    $other = secUser('Pemohon');

    DB::table('sessions')->insert([
        'id' => 'sx', 'user_id' => $other->id, 'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    expect(fn () => app(UserAccountService::class)->revokeSession($superAdmin, $target, 'sx'))
        ->toThrow(UserAccountException::class);
});

test('idle timeout memaksa Super Admin keluar setelah batas waktu', function () {
    $superAdmin = secUser('Super Admin');

    $this->actingAs($superAdmin);

    session(['superadmin_last_activity' => now()->subMinutes(31)->timestamp]);

    $response = $this->get(route('super-admin.dashboard'));

    $response->assertRedirect(route('login'));
    expect(auth()->check())->toBeFalse();
});

test('idle timeout tidak mempengaruhi role lain', function () {
    $manager = secUser('Change Manager');

    $this->actingAs($manager);

    session(['superadmin_last_activity' => now()->subMinutes(31)->timestamp]);

    $response = $this->get(route('change-manager.dashboard'));

    $response->assertOk();
    expect(auth()->check())->toBeTrue();
});

test('polling unread-count tidak memperpanjang sesi Super Admin', function () {
    $superAdmin = secUser('Super Admin');

    $this->actingAs($superAdmin);

    // Set last activity to 25 minutes ago (within limit but close)
    $old = now()->subMinutes(25)->timestamp;
    session(['superadmin_last_activity' => $old]);

    $this->get(route('notifications.unread-count'));

    // Should NOT have updated
    expect(session('superadmin_last_activity'))->toBe($old);
});
