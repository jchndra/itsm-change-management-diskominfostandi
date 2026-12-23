<?php

use App\Exceptions\UserAccountException;
use App\Models\ChangeRequest;
use App\Models\Evidence;
use App\Models\Opd;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\UserAccountService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function amUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge([
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ], $attributes));

    $user->assignRole($role);

    return $user;
}

function amTask(ReleaseTeamMember $member): ReleaseTask
{
    return ReleaseTask::factory()->create([
        'release_team_member_id' => $member->id,
        'execution_status' => 'pending',
    ]);
}

test('membuat akun Pemohon menghasilkan password sementara dan must_change_password', function () {
    $actor = amUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);

    $result = app(UserAccountService::class)->createAccount($actor, [
        'name' => 'Pemohon Baru',
        'nip' => '123456789012345678',
        'email' => 'pemohon.baru@example.test',
        'opd_id' => $opd->id,
        'position' => 'Staf',
        'role' => 'Pemohon',
    ]);

    $user = $result['user'];

    expect($result['temporary_password'])->toHaveLength(config('account.temporary_password_length'))
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->is_active)->toBeTrue()
        ->and($user->created_by_id)->toBe($actor->id)
        ->and($user->hasRole('Pemohon'))->toBeTrue();

    $log = Activity::query()
        ->where('subject_type', $user->getMorphClass())
        ->where('subject_id', $user->id)
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->properties['event'])->toBe('account_created')
        ->and(json_encode($log->properties))->not->toContain($result['temporary_password']);
});

test('membuat akun Tim Rilis menautkan anggota dan memberi role Tim Rilis', function () {
    $actor = amUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);

    $member = ReleaseTeamMember::factory()->create([
        'user_id' => null,
        'is_active' => true,
        'name' => 'Anggota Baru',
        'role_title' => 'Aplikasi',
    ]);

    $result = app(UserAccountService::class)->createAccount($actor, [
        'name' => 'Tim Rilis Baru',
        'nip' => '999999999999999999',
        'email' => 'timrilis.baru@example.test',
        'opd_id' => $opd->id,
        'position' => 'Pelaksana',
        'role' => 'Tim Rilis',
        'release_team_member_id' => $member->id,
        'role_title' => 'Aplikasi',
    ]);

    $user = $result['user'];

    expect($user->hasRole('Tim Rilis'))->toBeTrue()
        ->and($member->fresh()->user_id)->toBe($user->id);

    $log = Activity::query()
        ->where('subject_type', $user->getMorphClass())
        ->where('subject_id', $user->id)
        ->first();

    expect($log->properties['event'])->toBe('release_team_account_created');
});

test('gagal membuat akun Tim Rilis di tengah tidak meninggalkan User baru', function () {
    $actor = amUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);

    $member = ReleaseTeamMember::factory()->create([
        'user_id' => null,
        'is_active' => true,
        'name' => 'Anggota Gagal',
        'role_title' => 'Aplikasi',
    ]);

    // Tautkan member ke user lain dulu agar link gagal
    $existing = amUser('Pemohon');
    $member->update(['user_id' => $existing->id]);

    $before = User::count();

    try {
        app(UserAccountService::class)->createAccount($actor, [
            'name' => 'Tim Rilis Gagal',
            'nip' => '888888888888888888',
            'email' => 'gagal@example.test',
            'opd_id' => $opd->id,
            'position' => 'Pelaksana',
            'role' => 'Tim Rilis',
            'release_team_member_id' => $member->id,
            'role_title' => 'Aplikasi',
        ]);
    } catch (Throwable $e) {
        // expected
    }

    expect(User::count())->toBe($before);
});

test('membuat akun menolak role yang tidak valid', function () {
    $actor = amUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);

    expect(fn () => app(UserAccountService::class)->createAccount($actor, [
        'name' => 'X',
        'email' => 'x@example.test',
        'opd_id' => $opd->id,
        'position' => 'Staf',
        'role' => 'Super Admin',
    ]))->toThrow(UserAccountException::class);
});

test('softDelete menolak akun sendiri (R6)', function () {
    $actor = amUser('Super Admin');

    expect(fn () => app(UserAccountService::class)->softDelete($actor, $actor, 'alasan'))
        ->toThrow(UserAccountException::class);
});

test('softDelete menolak Super Admin aktif terakhir (R7)', function () {
    $actor = amUser('Super Admin');

    $target = amUser('Super Admin');

    // nonaktifkan actor? actor stays active; target is the only other. Remove actor from active count by deactivating? Instead make actor non-super.
    // Simpler: only one active super admin total
    $only = amUser('Super Admin');
    $caller = amUser('Super Admin');

    // deactivate all but one
    User::role('Super Admin')->where('id', '!=', $only->id)->update(['is_active' => false]);

    expect(fn () => app(UserAccountService::class)->softDelete($caller, $only, 'alasan'))
        ->toThrow(UserAccountException::class);
});

test('softDelete menolak Tim Rilis dengan tugas aktif (R10)', function () {
    $actor = amUser('Super Admin');
    $member = amUser('Tim Rilis');
    $rtm = ReleaseTeamMember::factory()->linkedTo($member)->create(['is_active' => true]);
    amTask($rtm);

    expect(fn () => app(UserAccountService::class)->softDelete($actor, $member, 'alasan'))
        ->toThrow(UserAccountException::class);
});

test('softDelete menolak Pemohon dengan RFC belum final (R11)', function () {
    $actor = amUser('Super Admin');
    $pemohon = amUser('Pemohon');

    ChangeRequest::factory()->create([
        'submitted_by_id' => $pemohon->id,
        'status' => 'draft',
    ]);

    expect(fn () => app(UserAccountService::class)->softDelete($actor, $pemohon, 'alasan'))
        ->toThrow(UserAccountException::class);
});

test('softDelete berhasil untuk akun tanpa kendala dan mencatat log', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon', ['name' => 'Target Hapus']);

    app(UserAccountService::class)->softDelete($actor, $target, 'Tidak aktif lagi');

    $fresh = $target->fresh();

    expect($fresh->trashed())->toBeTrue()
        ->and($fresh->is_active)->toBeFalse()
        ->and($fresh->deactivation_reason)->toBe('Tidak aktif lagi');

    $log = Activity::query()
        ->where('subject_type', $target->getMorphClass())
        ->where('subject_id', $target->id)
        ->where('properties->event', 'account_deleted')
        ->first();

    expect($log)->not->toBeNull()
        ->and($log->properties['reason'])->toBe('Tidak aktif lagi');
});

test('softDelete menolak akun yang sudah terhapus', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon');

    app(UserAccountService::class)->softDelete($actor, $target, 'Hapus pertama');

    expect(fn () => app(UserAccountService::class)->softDelete($actor, $target->fresh(), 'Hapus kedua'))
        ->toThrow(UserAccountException::class, 'Akun ini sudah dalam keadaan terhapus.');
});

test('softDelete akun tidak menghapus histori RFC, activity log, dan bukti (R12)', function () {
    $actor = amUser('Super Admin');
    $pemohon = amUser('Pemohon');
    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $pemohon->id,
        'status' => 'closed',
    ]);

    $evidence = Evidence::create([
        'change_request_id' => $rfc->id,
        'uploaded_by_id' => $pemohon->id,
        'evidence_type' => 'test_result',
        'file_path' => 'evidences/contoh.pdf',
        'original_filename' => 'contoh.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 1024,
        'checksum_sha256' => str_repeat('a', 64),
    ]);

    $logCountBefore = Activity::query()->count();

    app(UserAccountService::class)->softDelete($actor, $pemohon, 'Tidak aktif lagi');

    expect(ChangeRequest::query()->whereKey($rfc->id)->exists())->toBeTrue()
        ->and(Evidence::query()->whereKey($evidence->id)->exists())->toBeTrue()
        ->and(Activity::query()->count())->toBe($logCountBefore + 1);
});

test('akun Tim Rilis yang dihapus dapat digantikan akun baru pada anggota yang sama', function () {
    $actor = amUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);
    $member = ReleaseTeamMember::factory()->create([
        'user_id' => null,
        'is_active' => true,
        'name' => 'Anggota Lama',
        'role_title' => 'Aplikasi',
    ]);
    $first = amUser('Tim Rilis', [
        'name' => 'Akun Lama',
        'email' => 'lama.rilis@example.test',
        'nip' => '111111111111111111',
    ]);
    $member->update(['user_id' => $first->id]);

    app(UserAccountService::class)->softDelete($actor, $first, 'Diganti personel baru');

    expect($first->fresh()->trashed())->toBeTrue()
        ->and($member->fresh()->user_id)->toBe($first->id);

    $replacement = app(UserAccountService::class)->createAccount($actor, [
        'name' => 'Akun Pengganti',
        'nip' => '222222222222222222',
        'email' => 'pengganti.rilis@example.test',
        'opd_id' => $opd->id,
        'position' => 'Staf',
        'role' => 'Tim Rilis',
        'release_team_member_id' => $member->id,
        'role_title' => null,
    ])['user'];

    expect($replacement->hasRole('Tim Rilis'))->toBeTrue()
        ->and($replacement->getRoleNames()->all())->toBe(['Tim Rilis'])
        ->and($member->fresh()->user_id)->toBe($replacement->id)
        ->and($member->fresh()->name)->toBe('Akun Pengganti');

    expect(fn () => app(UserAccountService::class)->restore($actor, $first->fresh()))
        ->toThrow(UserAccountException::class, 'Akun Tim Rilis ini tidak dapat dipulihkan karena data keanggotaannya sudah ditautkan ke akun lain.');
});

test('akun Tim Rilis yang dinonaktifkan dapat digantikan akun baru pada anggota yang sama', function () {
    $actor = amUser('Super Admin');
    $opd = Opd::factory()->create(['is_active' => true]);
    $member = ReleaseTeamMember::factory()->create([
        'user_id' => null,
        'is_active' => true,
        'name' => 'Anggota Lama',
        'role_title' => 'Aplikasi',
    ]);
    $first = amUser('Tim Rilis', [
        'name' => 'Akun Lama',
        'email' => 'lama.nonaktif.rilis@example.test',
        'nip' => '111111111111111112',
        'is_active' => false,
    ]);
    $member->update(['user_id' => $first->id]);

    $replacement = app(UserAccountService::class)->createAccount($actor, [
        'name' => 'Akun Pengganti Nonaktif',
        'nip' => '222222222222222223',
        'email' => 'pengganti.nonaktif.rilis@example.test',
        'opd_id' => $opd->id,
        'position' => 'Staf',
        'role' => 'Tim Rilis',
        'release_team_member_id' => $member->id,
        'role_title' => null,
    ])['user'];

    expect($replacement->hasRole('Tim Rilis'))->toBeTrue()
        ->and($member->fresh()->user_id)->toBe($replacement->id)
        ->and($member->fresh()->name)->toBe('Akun Pengganti Nonaktif');

    expect(fn () => app(UserAccountService::class)->setActive($first->fresh(), $actor, true))
        ->toThrow(UserAccountException::class, 'Akun Tim Rilis ini belum tertaut ke data anggota Tim Rilis dan tidak dapat diaktifkan.');
});

test('setActive(true) menolak akun Tim Rilis yang belum tertaut ke anggota', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Tim Rilis', ['is_active' => false]);

    expect(fn () => app(UserAccountService::class)->setActive($target, $actor, true))
        ->toThrow(UserAccountException::class, 'Akun Tim Rilis ini belum tertaut ke data anggota Tim Rilis dan tidak dapat diaktifkan.');
});

test('setActive(true) mengizinkan akun Tim Rilis yang masih tertaut ke anggota', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Tim Rilis', ['is_active' => false]);
    ReleaseTeamMember::factory()->linkedTo($target)->create(['is_active' => true]);

    app(UserAccountService::class)->setActive($target, $actor, true);

    expect($target->fresh()->is_active)->toBeTrue();
});

test('unlinkReleaseTeamMember menolak akun aktif dan melepas tautan akun nonaktif', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Tim Rilis');
    $member = ReleaseTeamMember::factory()->linkedTo($target)->create(['is_active' => true]);

    expect(fn () => app(UserAccountService::class)->unlinkReleaseTeamMember($actor, $target))
        ->toThrow(UserAccountException::class, 'Nonaktifkan akun terlebih dahulu sebelum melepas tautan anggota Tim Rilis.');

    app(UserAccountService::class)->setActive($target, $actor, false, 'Tidak aktif');
    app(UserAccountService::class)->unlinkReleaseTeamMember($actor, $target->fresh());

    expect($member->fresh()->user_id)->toBeNull()
        ->and($target->fresh()->hasRole('Tim Rilis'))->toBeTrue();

    $this->assertDatabaseHas('activity_log', [
        'log_name' => 'account',
        'subject_type' => User::class,
        'subject_id' => $target->id,
        'causer_id' => $actor->id,
    ]);
});

test('restore mengembalikan akun Tim Rilis nonaktif selama anggota masih tertaut', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Tim Rilis');
    $member = ReleaseTeamMember::factory()->linkedTo($target)->create(['is_active' => true]);

    app(UserAccountService::class)->softDelete($actor, $target, 'alasan');
    app(UserAccountService::class)->restore($actor, $target->fresh());

    $fresh = $target->fresh();

    expect($fresh->trashed())->toBeFalse()
        ->and($fresh->is_active)->toBeFalse()
        ->and($member->fresh()->user_id)->toBe($target->id);
});

test('restore mengembalikan akun dalam keadaan nonaktif (R16)', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon');

    app(UserAccountService::class)->softDelete($actor, $target, 'alasan');

    app(UserAccountService::class)->restore($actor, $target->fresh());

    $fresh = $target->fresh();

    expect($fresh->trashed())->toBeFalse()
        ->and($fresh->is_active)->toBeFalse();
});

test('changeRole menolak role Super Admin (R8) dan dari/ke Tim Rilis (R14)', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon');

    expect(fn () => app(UserAccountService::class)->changeRole($actor, $target, 'Super Admin'))
        ->toThrow(UserAccountException::class);

    $timRilis = amUser('Tim Rilis');
    expect(fn () => app(UserAccountService::class)->changeRole($actor, $timRilis, 'Pemohon'))
        ->toThrow(UserAccountException::class);

    $pemohon = amUser('Pemohon');
    expect(fn () => app(UserAccountService::class)->changeRole($actor, $pemohon, 'Tim Rilis'))
        ->toThrow(UserAccountException::class);
});

test('changeRole menolak akun sendiri (R6) dan Super Admin target (R8)', function () {
    $actor = amUser('Super Admin');

    expect(fn () => app(UserAccountService::class)->changeRole($actor, $actor, 'Pemohon'))
        ->toThrow(UserAccountException::class);

    $super = amUser('Super Admin');
    expect(fn () => app(UserAccountService::class)->changeRole($actor, $super, 'Pemohon'))
        ->toThrow(UserAccountException::class);
});

test('changeRole berhasil dan mencatat role_changed dengan nilai lama/baru', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon');

    $updated = app(UserAccountService::class)->changeRole($actor, $target, 'Change Manager');

    expect($updated->hasRole('Change Manager'))->toBeTrue()
        ->and($updated->hasRole('Pemohon'))->toBeFalse();

    $log = Activity::query()
        ->where('subject_type', $target->getMorphClass())
        ->where('subject_id', $target->id)
        ->where('properties->event', 'role_changed')
        ->first();

    expect($log->properties['old']['role'])->toBe('Pemohon')
        ->and($log->properties['new']['role'])->toBe('Change Manager');
});

test('changeRole menolak Change Manager aktif terakhir (R15)', function () {
    $actor = amUser('Super Admin');

    $only = amUser('Change Manager');
    User::role('Change Manager')->where('id', '!=', $only->id)->update(['is_active' => false]);

    $caller = amUser('Super Admin');

    expect(fn () => app(UserAccountService::class)->changeRole($caller, $only, 'Pemohon'))
        ->toThrow(UserAccountException::class);
});

test('changeRole mengizinkan akun Change Manager tidak aktif meski menjadi terakhir Change Manager', function () {
    $actor = amUser('Super Admin');
    $inactiveChangeManager = amUser('Change Manager', ['is_active' => false]);

    $updated = app(UserAccountService::class)->changeRole($actor, $inactiveChangeManager, 'Pemohon');

    expect($updated->hasRole('Change Manager'))->toBeFalse()
        ->and($updated->fresh()->is_active)->toBeFalse();
});

test('softDelete mengizinkan akun Change Manager tidak aktif meski menjadi terakhir Change Manager', function () {
    $actor = amUser('Super Admin');
    $inactiveChangeManager = amUser('Change Manager', ['is_active' => false]);

    app(UserAccountService::class)->softDelete($actor, $inactiveChangeManager, 'alasan');

    expect($inactiveChangeManager->fresh()->trashed())->toBeTrue();
});

test('setActive(false) menolak akun sendiri (R6) dan mencatat deactivation_reason', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon');

    app(UserAccountService::class)->setActive($target, $actor, false, 'Tidak aktif');

    $fresh = $target->fresh();

    expect($fresh->is_active)->toBeFalse()
        ->and($fresh->deactivated_at)->not->toBeNull()
        ->and($fresh->deactivation_reason)->toBe('Tidak aktif');
});

test('setActive menolak akun yang sudah terhapus', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon');

    app(UserAccountService::class)->softDelete($actor, $target, 'alasan');

    expect(fn () => app(UserAccountService::class)->setActive($target->fresh(), $actor, true))
        ->toThrow(UserAccountException::class, 'Akun yang sudah dihapus tidak dapat diubah status aktifnya. Pulihkan akun terlebih dahulu.');
});

test('setActive(false) menolak Tim Rilis dengan tugas aktif (R10)', function () {
    $actor = amUser('Super Admin');
    $member = amUser('Tim Rilis');
    $rtm = ReleaseTeamMember::factory()->linkedTo($member)->create(['is_active' => true]);
    amTask($rtm);

    expect(fn () => app(UserAccountService::class)->setActive($member, $actor, false))
        ->toThrow(UserAccountException::class);
});

test('updateAccount mencatat nilai lama dan baru hanya field yang berubah', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon', ['name' => 'Lama', 'position' => 'Staf']);

    $opd = Opd::factory()->create(['is_active' => true]);

    app(UserAccountService::class)->updateAccount($actor, $target, [
        'name' => 'Baru',
        'opd_id' => $opd->id,
    ]);

    $log = Activity::query()
        ->where('subject_type', $target->getMorphClass())
        ->where('subject_id', $target->id)
        ->where('properties->event', 'account_updated')
        ->first();

    expect($log->properties['old'])->toHaveKey('name')
        ->and($log->properties['old'])->not->toHaveKey('position')
        ->and($log->properties['new']['name'])->toBe('Baru');
});

test('revokeSessions menghapus semua sesi target dan mengembalikan jumlah', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon');

    DB::table('sessions')->insert([
        ['id' => 's1', 'user_id' => $target->id, 'payload' => '', 'last_activity' => now()->timestamp],
        ['id' => 's2', 'user_id' => $target->id, 'payload' => '', 'last_activity' => now()->timestamp],
    ]);

    $count = app(UserAccountService::class)->revokeSessions($actor, $target);

    expect($count)->toBe(2)
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0);
});

test('revokeSession menolak session id milik user lain', function () {
    $actor = amUser('Super Admin');
    $target = amUser('Pemohon');
    $other = amUser('Pemohon');

    DB::table('sessions')->insert([
        'id' => 'sx', 'user_id' => $other->id, 'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    expect(fn () => app(UserAccountService::class)->revokeSession($actor, $target, 'sx'))
        ->toThrow(UserAccountException::class);
});
