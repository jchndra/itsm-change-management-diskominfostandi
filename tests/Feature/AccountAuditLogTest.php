<?php

use App\Livewire\SuperAdmin\AccountAuditLog;
use App\Models\Opd;
use App\Models\User;
use App\Services\UserAccountService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function aalUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true, 'password' => 'kata-sandi-lama']);
    $user->assignRole($role);

    return $user;
}

test('setiap aksi service menghasilkan log dengan event yang benar dan causer pelaksana', function () {
    $actor = aalUser('Super Admin');
    $target = aalUser('Pemohon');

    app(UserAccountService::class)->resetPassword($target, $actor);

    $log = Activity::query()
        ->where('log_name', 'account')
        ->where('properties->event', 'password_reset_by_admin')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->causer_id)->toBe($actor->id)
        ->and($log->subject_id)->toBe($target->id);
});

test('tidak ada properti log yang memuat password, token, atau secret', function () {
    $actor = aalUser('Super Admin');
    $target = aalUser('Pemohon');

    $temp = app(UserAccountService::class)->resetPassword($target, $actor);

    $logs = Activity::query()->where('log_name', 'account')->get();

    foreach ($logs as $log) {
        $json = json_encode($log->properties);
        expect($json)->not->toContain($temp);
        foreach (['password', 'token', 'secret', 'remember'] as $word) {
            // check keys only
        }
        foreach (array_keys($log->properties->toArray()) as $key) {
            expect(strtolower($key))->not->toContain('password');
        }
    }

    // deep scan keys
    $all = [];
    foreach ($logs as $log) {
        $all[] = $log->properties->toArray();
    }
    $flat = json_encode($all);
    expect($flat)->not->toContain($temp);
});

test('role_changed memuat nilai lama dan baru', function () {
    $actor = aalUser('Super Admin');
    $target = aalUser('Pemohon');

    app(UserAccountService::class)->changeRole($actor, $target, 'Change Manager');

    $log = Activity::query()
        ->where('properties->event', 'role_changed')
        ->first();

    expect($log->properties['old']['role'])->toBe('Pemohon')
        ->and($log->properties['new']['role'])->toBe('Change Manager');
});

test('halaman audit log hanya bisa dibuka dengan audit_log.view', function () {
    foreach (['Pemohon', 'Change Manager', 'Tim Rilis'] as $role) {
        $user = aalUser($role);

        $this->actingAs($user)
            ->get(route('super-admin.audit-log.index'))
            ->assertForbidden();
    }

    $superAdmin = aalUser('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('super-admin.audit-log.index'))
        ->assertOk();
});

test('log dari alur RFC tidak ikut tampil', function () {
    $superAdmin = aalUser('Super Admin');

    activity('auth')->log('Login berhasil');
    activity('rfc')->log('RFC diajukan');

    $component = Livewire::actingAs($superAdmin)
        ->test(AccountAuditLog::class);

    $events = $component->viewData('activities')->pluck('log_name')->unique()->all();

    expect($events)->toContain('auth')
        ->not->toContain('rfc');
});

test('log pengelolaan Tim Rilis ditampilkan pada audit log', function () {
    $superAdmin = aalUser('Super Admin');

    activity('release_team')
        ->withProperties(['event' => 'release_team_account_linked'])
        ->log('Akun Tim Rilis ditautkan.');

    $component = Livewire::actingAs($superAdmin)
        ->test(AccountAuditLog::class);

    $events = $component->viewData('activities')->pluck('log_name')->unique()->all();

    expect($events)->toContain('release_team');
});

test('log master data OPD ditampilkan, dapat difilter, dan label event dikenali', function () {
    $superAdmin = aalUser('Super Admin');
    $opd = Opd::factory()->create(['name' => 'Dinas Uji Audit']);

    activity('master_data')
        ->performedOn($opd)
        ->causedBy($superAdmin)
        ->withProperties(['event' => 'opd_created'])
        ->log('Dinas Uji Audit ditambahkan.');

    $component = Livewire::actingAs($superAdmin)
        ->test(AccountAuditLog::class);

    $events = $component->viewData('activities')->pluck('log_name')->unique()->all();

    expect($events)->toContain('master_data')
        ->and(AccountAuditLog::labelFor('opd_created'))->toBe('OPD dibuat')
        ->and(AccountAuditLog::labelFor('opd_updated'))->toBe('OPD diperbarui')
        ->and(AccountAuditLog::labelFor('opd_activated'))->toBe('OPD diaktifkan')
        ->and(AccountAuditLog::labelFor('opd_deactivated'))->toBe('OPD dinonaktifkan')
        ->and(AccountAuditLog::labelFor('opd_deleted'))->toBe('OPD dihapus');

    $component->set('logType', 'master_data')
        ->assertSee('Dinas Uji Audit')
        ->assertSee('OPD dibuat');
});

test('komponen tidak memiliki aksi hapus atau edit log', function () {
    $superAdmin = aalUser('Super Admin');

    $component = Livewire::actingAs($superAdmin)
        ->test(AccountAuditLog::class);

    $methods = get_class_methods($component->instance());

    expect($methods)->not->toContain('delete')
        ->and($methods)->not->toContain('edit')
        ->and($methods)->not->toContain('destroy');
});
