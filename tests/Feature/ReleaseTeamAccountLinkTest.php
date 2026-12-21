<?php

use App\Exceptions\ReleaseTeamAccountException;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\ReleaseTeamAccountLinker;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReleaseTeamSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function releaseTeamLinkUser(array $roles = [], array $attributes = []): User
{
    $user = User::factory()->create(array_merge([
        'password' => 'kata-sandi-lama',
        'is_active' => true,
    ], $attributes));

    if ($roles !== []) {
        $user->assignRole($roles);
    }

    return $user;
}

function releaseTeamLinkMember(array $attributes = []): ReleaseTeamMember
{
    return ReleaseTeamMember::factory()->create(array_merge([
        'is_active' => true,
        'user_id' => null,
    ], $attributes));
}

it('menautkan akun yang sudah ada tanpa membuat akun atau tugas baru', function () {
    $actor = releaseTeamLinkUser(['Super Admin']);
    $member = releaseTeamLinkMember();
    $target = releaseTeamLinkUser(['Pemohon']);

    $userCount = User::count();
    $taskCount = ReleaseTask::count();

    $linked = app(ReleaseTeamAccountLinker::class)->link($member, $target, $actor);

    expect($linked->user_id)->toBe($target->id)
        ->and($linked->user->is($target))->toBeTrue()
        ->and($linked->name)->toBe($target->name)
        ->and($target->fresh()->hasRole('Tim Rilis'))->toBeTrue()
        ->and($target->fresh()->hasRole('Pemohon'))->toBeFalse()
        ->and($target->fresh()->getRoleNames()->all())->toBe(['Tim Rilis'])
        ->and(User::count())->toBe($userCount)
        ->and(ReleaseTask::count())->toBe($taskCount);

    $this->assertDatabaseHas('activity_log', [
        'log_name' => 'release_team',
        'subject_type' => ReleaseTeamMember::class,
        'subject_id' => $member->id,
        'causer_id' => $actor->id,
    ]);
});

it('mengizinkan anggota yang akun sebelumnya sudah dihapus ditautkan ke akun pengganti', function () {
    $actor = releaseTeamLinkUser(['Super Admin']);
    $member = releaseTeamLinkMember();
    $previousAccount = releaseTeamLinkUser(['Tim Rilis']);
    $member->update(['user_id' => $previousAccount->id]);
    $previousAccount->delete();

    $replacement = releaseTeamLinkUser();

    $linked = app(ReleaseTeamAccountLinker::class)->link($member, $replacement, $actor);

    expect($linked->user_id)->toBe($replacement->id)
        ->and($linked->name)->toBe($replacement->name)
        ->and($replacement->fresh()->hasRole('Tim Rilis'))->toBeTrue()
        ->and($member->fresh()->user_id)->toBe($replacement->id);
});

it('menolak akun Change Manager dan Super Admin lain sebagai target', function (string $role) {
    $actor = releaseTeamLinkUser(['Super Admin']);
    $member = releaseTeamLinkMember();
    $target = releaseTeamLinkUser([$role]);

    expect(fn () => app(ReleaseTeamAccountLinker::class)->link($member, $target, $actor))
        ->toThrow(ReleaseTeamAccountException::class);

    expect($member->fresh()->user_id)->toBeNull()
        ->and($target->fresh()->hasRole('Tim Rilis'))->toBeFalse();
})->with([
    'change manager' => ['Change Manager'],
    'super admin' => ['Super Admin'],
]);

it('menolak akun sendiri sebagai target penautan', function () {
    $actor = releaseTeamLinkUser(['Super Admin']);
    $member = releaseTeamLinkMember();

    expect(fn () => app(ReleaseTeamAccountLinker::class)->link($member, $actor, $actor))
        ->toThrow(ReleaseTeamAccountException::class);

    expect($member->fresh()->user_id)->toBeNull();
});

it('menolak target yang tidak aktif', function () {
    $actor = releaseTeamLinkUser(['Super Admin']);
    $member = releaseTeamLinkMember();
    $target = releaseTeamLinkUser(attributes: ['is_active' => false]);

    expect(fn () => app(ReleaseTeamAccountLinker::class)->link($member, $target, $actor))
        ->toThrow(ReleaseTeamAccountException::class);

    expect($member->fresh()->user_id)->toBeNull();
});

it('menolak anggota Tim Rilis yang tidak aktif atau sudah tertaut', function () {
    $actor = releaseTeamLinkUser(['Super Admin']);
    $target = releaseTeamLinkUser();
    $inactiveMember = releaseTeamLinkMember(['is_active' => false]);
    $linkedTarget = releaseTeamLinkUser();
    $linkedMember = releaseTeamLinkMember(['user_id' => $linkedTarget->id]);

    expect(fn () => app(ReleaseTeamAccountLinker::class)->link($inactiveMember, $target, $actor))
        ->toThrow(ReleaseTeamAccountException::class);

    expect(fn () => app(ReleaseTeamAccountLinker::class)->link($linkedMember, $target, $actor))
        ->toThrow(ReleaseTeamAccountException::class);

    expect($inactiveMember->fresh()->user_id)->toBeNull()
        ->and($linkedMember->fresh()->user_id)->toBe($linkedTarget->id);
});

it('menolak akun yang sudah tertaut ke anggota Tim Rilis lain', function () {
    $actor = releaseTeamLinkUser(['Super Admin']);
    $target = releaseTeamLinkUser();
    $firstMember = releaseTeamLinkMember(['user_id' => $target->id]);
    $secondMember = releaseTeamLinkMember();

    expect(fn () => app(ReleaseTeamAccountLinker::class)->link($secondMember, $target, $actor))
        ->toThrow(ReleaseTeamAccountException::class);

    expect($firstMember->fresh()->user_id)->toBe($target->id)
        ->and($secondMember->fresh()->user_id)->toBeNull();
});

it('menjaga keunikan tautan akun pada tingkat database', function () {
    $firstUser = releaseTeamLinkUser();
    $secondUser = releaseTeamLinkUser();

    releaseTeamLinkMember(['user_id' => $firstUser->id]);

    expect(fn () => releaseTeamLinkMember(['user_id' => $firstUser->id]))
        ->toThrow(QueryException::class);

    releaseTeamLinkMember(['user_id' => $secondUser->id]);

    expect(ReleaseTeamMember::query()->whereNotNull('user_id')->count())->toBe(2);
});

it('menyemai tiga akun Tim Rilis dummy secara idempoten', function () {
    config(['seeding.release_team_password' => 'TestPassword-123!']);

    $this->seed(ReleaseTeamSeeder::class);
    $this->seed(ReleaseTeamSeeder::class);

    $members = ReleaseTeamMember::query()->whereNotNull('user_id')->get();

    expect($members)->toHaveCount(3)
        ->and($members->pluck('user_id')->unique())->toHaveCount(3)
        ->and($members->pluck('name')->sort()->values()->all())->toBe([
            'Tim Rilis Aplikasi',
            'Tim Rilis Infrastruktur Jaringan',
            'Tim Rilis Pusat Data',
        ])
        ->and($members->pluck('role_title')->sort()->values()->all())->toBe([
            'Aplikasi',
            'Infrastruktur Jaringan',
            'Pusat Data',
        ])
        ->and($members->every(fn (ReleaseTeamMember $member): bool => ! str_contains($member->role_title, 'Sample')))->toBeTrue();

    foreach ($members as $member) {
        $user = $member->user;

        expect($user)->not->toBeNull()
            ->and($user->is_active)->toBeTrue()
            ->and($user->hasRole('Tim Rilis'))->toBeTrue()
            ->and($user->password)->not->toBe('TestPassword-123!')
            ->and(Hash::check('TestPassword-123!', $user->password))->toBeTrue();
    }
});

it('menolak penautan oleh pengguna tanpa permission pengelolaan', function () {
    $actor = releaseTeamLinkUser(['Change Manager']);
    $member = releaseTeamLinkMember();
    $target = releaseTeamLinkUser();

    expect(fn () => app(ReleaseTeamAccountLinker::class)->link($member, $target, $actor))
        ->toThrow(ReleaseTeamAccountException::class);

    expect($member->fresh()->user_id)->toBeNull();
});
