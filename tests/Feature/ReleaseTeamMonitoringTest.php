<?php

use App\Enums\RfcStatus;
use App\Livewire\ChangeManager\ReleaseTeamMonitor;
use App\Models\ChangeRequest;
use App\Models\ReleaseTask;
use App\Models\ReleaseTaskUpdate;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\ReleaseTeamMonitoringService;
use App\Support\ReleaseTaskStatus;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Carbon::setTestNow(Carbon::create(2026, 10, 26, 14, 5, 0, 'Asia/Jakarta'));
});

afterEach(function () {
    Carbon::setTestNow();
});

function rtmAt(string $value): Carbon
{
    return Carbon::parse($value, 'Asia/Jakarta');
}

/**
 * @param  array<int, string>  $roles
 */
function rtmUser(array $roles = ['Change Manager']): User
{
    $user = User::factory()->create(['is_active' => true]);

    if ($roles !== []) {
        $user->assignRole($roles);
    }

    return $user;
}

function rtmMember(string $name, ?User $user = null, bool $active = true, string $division = 'Aplikasi'): ReleaseTeamMember
{
    $user ??= User::factory()->create(['is_active' => true]);

    return ReleaseTeamMember::factory()
        ->linkedTo($user)
        ->create([
            'name' => $name,
            'role_title' => $division,
            'is_active' => $active,
        ]);
}

/**
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $rfcAttributes
 */
function rtmTask(ReleaseTeamMember $member, array $attributes = [], array $rfcAttributes = []): ReleaseTask
{
    $rfc = ChangeRequest::factory()->create(array_merge([
        'rfc_number' => 'RFC-RTM-'.fake()->unique()->numerify('####'),
        'status' => RfcStatus::APPROVED->value,
    ], $rfcAttributes));

    return ReleaseTask::factory()
        ->forRfc($rfc)
        ->assignedTo($member)
        ->create($attributes);
}

function rtmUpdate(ReleaseTask $task, User $actor, string $type, Carbon $at): ReleaseTaskUpdate
{
    return ReleaseTaskUpdate::factory()->create([
        'release_task_id' => $task->id,
        'change_request_id' => $task->change_request_id,
        'user_id' => $actor->id,
        'type' => $type,
        'created_at' => $at,
        'updated_at' => $at,
    ]);
}

/**
 * @return array{
 *     summary: array<string, mixed>,
 *     members: array<int, array<string, mixed>>,
 *     ranking: array<int, array<string, mixed>>,
 *     without_tasks: array<int, array<string, mixed>>
 * }
 */
function rtmOverview(Carbon $start, Carbon $end): array
{
    return app(ReleaseTeamMonitoringService::class)->overview($start, $end);
}

/**
 * @param  array<int, array<string, mixed>>  $rows
 * @return array<string, mixed>
 */
function rtmRow(array $rows, ReleaseTeamMember $member): array
{
    $row = collect($rows)->firstWhere('id', $member->id);

    expect($row)->not->toBeNull();

    return $row;
}

/**
 * @return array<int, array<int, string|null>>
 */
function rtmCsvRows(string $content): array
{
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

    $handle = fopen('php://temp', 'r+');
    fwrite($handle, $content);
    rewind($handle);

    $rows = [];

    while (($row = fgetcsv($handle, 0, ';')) !== false) {
        $rows[] = $row;
    }

    fclose($handle);

    return $rows;
}

it('membatasi akses pantau tim rilis untuk change manager', function () {
    $manager = rtmUser(['Change Manager']);
    $releaseTeam = rtmUser(['Tim Rilis']);
    $requester = rtmUser(['Pemohon']);

    $this->actingAs($manager)
        ->get(route('change-manager.dashboard'))
        ->assertOk()
        ->assertSee('Lihat detail Tim Rilis')
        ->assertSee(route('change-manager.monitoring', ['tab' => 'anggota']));

    $response = $this->actingAs($manager)
        ->get(route('change-manager.monitoring', ['tab' => 'anggota']))
        ->assertOk()
        ->assertSee('Pemantauan Tim Rilis')
        ->assertSee('Per Anggota')
        ->assertSee(route('change-manager.monitoring'));

    expect(substr_count($response->getContent(), 'aria-current="page"'))->toBe(1);

    $this->actingAs($releaseTeam)
        ->get(route('change-manager.monitoring'))
        ->assertForbidden();

    $this->actingAs($requester)
        ->get(route('change-manager.monitoring'))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('change-manager.monitoring'))
        ->assertRedirect(route('login'));
});

it('menghitung metrik kinerja anggota tim rilis dalam periode', function () {
    $member = rtmMember('Anggota Kinerja');

    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-12 09:00'),
        'scheduled_end' => rtmAt('2026-10-13 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'rolled_back',
        'created_at' => rtmAt('2026-10-11 09:00'),
        'executed_at' => rtmAt('2026-10-15 09:00'),
        'scheduled_end' => rtmAt('2026-10-14 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'cancelled',
        'created_at' => rtmAt('2026-10-05 09:00'),
        'updated_at' => rtmAt('2026-10-06 09:00'),
        'executed_at' => null,
        'scheduled_end' => rtmAt('2026-10-08 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => rtmAt('2026-10-28 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => rtmAt('2026-10-25 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-09-01 09:00'),
        'executed_at' => rtmAt('2026-09-10 09:00'),
        'scheduled_end' => rtmAt('2026-09-11 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ]);

    $overview = rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'));
    $row = rtmRow($overview['members'], $member);

    expect($row['received'])->toBe(6)
        ->and($row['successful'])->toBe(1)
        ->and($row['rolled_back'])->toBe(1)
        ->and($row['cancelled'])->toBe(1)
        ->and($row['active'])->toBe(3)
        ->and($row['late'])->toBe(1)
        ->and($row['waiting_response'])->toBe(1)
        ->and($row['on_time_total'])->toBe(2)
        ->and($row['on_time_count'])->toBe(1)
        ->and($row['on_time_percentage'])->toBe(50.0)
        ->and($row['avg_response_seconds'])->toBeNull()
        ->and($row['last_activity']?->equalTo(rtmAt('2026-10-15 09:00')))->toBeTrue()
        ->and($row['total_tasks'])->toBe(7)
        ->and($row['status'])->toBe('attention')
        ->and($overview['summary']['members'])->toBe(1)
        ->and($overview['summary']['received'])->toBe(6)
        ->and($overview['summary']['successful'])->toBe(1)
        ->and($overview['summary']['status_counts'])->toBe([
            'attention' => 1,
            'working' => 0,
            'idle' => 0,
            'never' => 0,
        ]);
});

it('menandai menunggu respons pada batas ambang tanpa respons', function () {
    $member = rtmMember('Anggota Ambang');

    rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-23 14:05'),
        'scheduled_end' => null,
    ]);
    rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-23 14:06'),
        'scheduled_end' => null,
    ]);
    $responded = rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => null,
    ]);
    rtmUpdate($responded, $member->user, 'estimate_set', rtmAt('2026-10-20 10:00'));

    $nonResponseOnly = rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-21 09:00'),
        'scheduled_end' => null,
    ]);
    rtmUpdate($nonResponseOnly, $member->user, 'progress', rtmAt('2026-10-21 10:00'));

    $row = rtmRow(rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'))['members'], $member);

    expect($row['waiting_response'])->toBe(2)
        ->and($row['active'])->toBe(4)
        ->and($row['status'])->toBe('attention');
});

it('menghitung ketepatan waktu dari tugas selesai yang memiliki jadwal selesai', function () {
    $member = rtmMember('Anggota Ketepatan');

    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-12 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'rolled_back',
        'created_at' => rtmAt('2026-10-11 09:00'),
        'executed_at' => rtmAt('2026-10-11 08:00'),
        'scheduled_end' => rtmAt('2026-10-13 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-12 09:00'),
        'executed_at' => rtmAt('2026-10-15 09:00'),
        'scheduled_end' => rtmAt('2026-10-14 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-13 09:00'),
        'executed_at' => rtmAt('2026-10-14 09:00'),
        'scheduled_end' => null,
    ]);

    $row = rtmRow(rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'))['members'], $member);

    expect($row['on_time_total'])->toBe(3)
        ->and($row['on_time_count'])->toBe(2)
        ->and($row['on_time_percentage'])->toBe(66.7);
});

it('menghitung rata-rata waktu respons dari update respons pertama', function () {
    $member = rtmMember('Anggota Respons');
    $outsider = rtmUser([]);

    $first = rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-20 10:00'),
        'scheduled_end' => null,
    ]);
    rtmUpdate($first, $member->user, 'progress', rtmAt('2026-10-20 10:05'));
    rtmUpdate($first, $member->user, 'estimate_set', rtmAt('2026-10-20 12:00'));
    rtmUpdate($first, $member->user, 'started', rtmAt('2026-10-21 10:00'));

    $second = rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-21 10:00'),
        'scheduled_end' => null,
    ]);
    rtmUpdate($second, $member->user, 'risk_analysis_submitted', rtmAt('2026-10-22 10:00'));

    $third = rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 10:00'),
        'scheduled_end' => null,
    ]);
    rtmUpdate($third, $member->user, 'started', rtmAt('2026-10-22 11:00'));
    rtmUpdate($third, $outsider, 'progress', rtmAt('2026-10-25 10:00'));

    $row = rtmRow(rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'))['members'], $member);

    expect($row['avg_response_seconds'])->toBe(32400.0)
        ->and($row['waiting_response'])->toBe(0)
        ->and($row['status'])->toBe('working')
        ->and($row['last_activity']?->equalTo(rtmAt('2026-10-22 11:00')))->toBeTrue();
});

it('memisahkan anggota tanpa tugas dan belum pernah menerima rfc serta mengabaikan anggota nonaktif', function () {
    $never = rtmMember('Anggota Baru');
    $idle = rtmMember('Anggota Lama');
    $onlyDeleted = rtmMember('Anggota Terhapus');
    $inactive = rtmMember('Anggota Nonaktif', active: false);
    $unlinked = ReleaseTeamMember::factory()->create([
        'name' => 'Anggota Tanpa Akun',
        'is_active' => true,
        'user_id' => null,
    ]);

    rtmTask($idle, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-08-01 09:00'),
        'executed_at' => rtmAt('2026-08-02 09:00'),
        'scheduled_end' => rtmAt('2026-08-03 09:00'),
    ]);
    rtmTask($inactive, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => null,
    ]);
    $deletedRfcTask = rtmTask($onlyDeleted, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'executed_at' => rtmAt('2026-10-21 09:00'),
        'scheduled_end' => rtmAt('2026-10-22 09:00'),
    ]);
    $deletedRfcTask->changeRequest->delete();

    $overview = rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'));
    $memberIds = collect($overview['members'])->pluck('id');

    expect($memberIds)->not->toContain($inactive->id)
        ->and($memberIds)->not->toContain($unlinked->id)
        ->and($overview['summary']['members'])->toBe(3);

    $neverRow = rtmRow($overview['members'], $never);
    $idleRow = rtmRow($overview['members'], $idle);
    $deletedRow = rtmRow($overview['members'], $onlyDeleted);

    expect($neverRow['status'])->toBe('never')
        ->and($neverRow['received'])->toBe(0)
        ->and($neverRow['total_tasks'])->toBe(0)
        ->and($idleRow['status'])->toBe('idle')
        ->and($idleRow['received'])->toBe(0)
        ->and($idleRow['total_tasks'])->toBe(1)
        ->and($deletedRow['status'])->toBe('never')
        ->and($deletedRow['received'])->toBe(0)
        ->and($deletedRow['successful'])->toBe(0)
        ->and($deletedRow['total_tasks'])->toBe(0)
        ->and($overview['summary']['status_counts'])->toBe([
            'attention' => 0,
            'working' => 0,
            'idle' => 1,
            'never' => 2,
        ]);

    $withoutTasks = collect($overview['without_tasks'])->keyBy('id');

    expect($withoutTasks)->toHaveCount(3)
        ->and($withoutTasks[$never->id]['never'])->toBeTrue()
        ->and($withoutTasks[$onlyDeleted->id]['never'])->toBeTrue()
        ->and($withoutTasks[$idle->id]['never'])->toBeFalse();
});

it('mengurutkan ranking berdasarkan selesai berhasil lalu diterima lalu nama', function () {
    $memberA = rtmMember('A Anggota Satu');
    $memberB = rtmMember('B Anggota Dua');
    $memberC = rtmMember('C Anggota Tiga');
    $memberD = rtmMember('D Anggota Empat');

    $completedTask = fn (ReleaseTeamMember $member): ReleaseTask => rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-11 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);

    foreach (range(1, 3) as $index) {
        $completedTask($memberC);
    }

    foreach (range(1, 2) as $index) {
        $completedTask($memberB);
        $completedTask($memberA);
        $completedTask($memberD);
    }

    rtmTask($memberB, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => null,
    ]);

    $overview = rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'));

    expect(array_column($overview['ranking'], 'id'))->toBe([
        $memberC->id,
        $memberB->id,
        $memberA->id,
        $memberD->id,
    ])
        ->and($overview['summary']['successful'])->toBe(9);
});

it('menghitung periode bulan lalu dan kustom yang valid', function () {
    $member = rtmMember('Anggota Periode');
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-09-15 09:00'),
        'executed_at' => rtmAt('2026-09-16 09:00'),
        'scheduled_end' => rtmAt('2026-09-17 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-15 09:00'),
        'executed_at' => rtmAt('2026-10-16 09:00'),
        'scheduled_end' => rtmAt('2026-10-17 09:00'),
    ]);

    $lastMonth = rtmOverview(rtmAt('2026-09-01'), rtmAt('2026-09-30'));
    $october = rtmOverview(rtmAt('2026-10-01'), rtmAt('2026-10-26'));

    expect(rtmRow($lastMonth['members'], $member)['received'])->toBe(1)
        ->and(rtmRow($lastMonth['members'], $member)['successful'])->toBe(1)
        ->and(rtmRow($october['members'], $member)['received'])->toBe(1)
        ->and(rtmRow($october['members'], $member)['successful'])->toBe(1);

    $this->actingAs(rtmUser());

    Livewire::test(ReleaseTeamMonitor::class)
        ->set('period', 'last_month')
        ->assertSee('pada periode Bulan Lalu')
        ->set('period', 'custom')
        ->set('dateFrom', '2026-10-01')
        ->set('dateTo', '2026-10-12')
        ->assertSee('01 Okt - 12 Okt 2026')
        ->assertDontSee('pada periode Bulan Lalu');

    Livewire::withQueryParams(['periode' => 'last_month'])
        ->test(ReleaseTeamMonitor::class)
        ->assertSet('period', 'last_month')
        ->assertSee('pada periode Bulan Lalu');
});

it('mengurutkan tabel berdasarkan kolom yang dipilih', function () {
    $manager = rtmUser(['Change Manager']);
    $lower = rtmMember('Anggota Rendah');
    $higher = rtmMember('Anggota Tinggi');

    $completedTask = fn (ReleaseTeamMember $member): ReleaseTask => rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-11 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);

    $completedTask($lower);

    foreach (range(1, 2) as $index) {
        $completedTask($higher);
    }

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->call('sort', 'successful')
        ->assertSeeInOrder(['Anggota Tinggi', 'Anggota Rendah'])
        ->call('sort', 'successful')
        ->assertSeeInOrder(['Anggota Rendah', 'Anggota Tinggi'])
        ->call('sort', 'kolom_tidak_dikenal')
        ->assertSet('sortBy', 'successful');
});

it('menolak rentang kustom yang tidak valid', function () {
    $this->actingAs(rtmUser());

    Livewire::test(ReleaseTeamMonitor::class)
        ->set('period', 'custom')
        ->set('dateFrom', '2026-10-20')
        ->set('dateTo', '2026-10-10')
        ->assertSee('Tanggal mulai tidak boleh melebihi tanggal akhir.')
        ->assertSeeHtml('role="alert"')
        ->assertSee('pada periode 30 Hari');

    Livewire::test(ReleaseTeamMonitor::class)
        ->set('period', 'custom')
        ->set('dateFrom', '2026-04-01')
        ->set('dateTo', '2026-10-26')
        ->assertSee('Rentang kustom maksimal 180 hari.');

    Livewire::test(ReleaseTeamMonitor::class)
        ->set('period', 'custom')
        ->set('dateFrom', '2026-10-01')
        ->set('dateTo', '2026-12-01')
        ->assertSee('Tanggal akhir tidak boleh melewati hari ini.');
});

it('membuka detail maksimal dua puluh tugas terbaru hanya untuk change manager', function () {
    $manager = rtmUser(['Change Manager']);
    $releaseTeam = rtmUser(['Tim Rilis']);
    $member = rtmMember('Anggota Detail');

    foreach (range(1, 22) as $index) {
        rtmTask($member, [
            'execution_status' => 'successful',
            'created_at' => rtmAt('2026-10-26 09:00')->subDays($index - 1),
            'executed_at' => rtmAt('2026-10-26 10:00')->subDays($index - 1),
            'scheduled_end' => rtmAt('2026-10-27 09:00')->subDays($index - 1),
        ], [
            'rfc_number' => 'RFC-RTM-DETAIL-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
        ]);
    }

    $newest = ReleaseTask::query()->orderBy('id')->first();

    $this->actingAs($manager);

    $component = Livewire::test(ReleaseTeamMonitor::class)
        ->call('openMember', $member->id)
        ->assertSee('role="dialog"', false)
        ->assertSee('Tugas '.$member->name)
        ->assertSee('RFC-RTM-DETAIL-01')
        ->assertSee('RFC-RTM-DETAIL-20')
        ->assertSee(route('change-requests.show', $newest->change_request_id))
        ->assertDontSee('RFC-RTM-DETAIL-21')
        ->assertDontSee('RFC-RTM-DETAIL-22')
        ->call('closeMember')
        ->assertDontSee('role="dialog"', false);

    $this->actingAs($releaseTeam);

    $component->refresh()->assertForbidden();
});

it('menjaga jumlah query tetap saat anggota bertambah', function () {
    $manager = rtmUser(['Change Manager']);
    rtmTask(rtmMember('Anggota Satu'), [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => null,
    ]);

    $this->actingAs($manager)
        ->get(route('change-manager.monitoring', ['tab' => 'anggota']))
        ->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get(route('change-manager.monitoring', ['tab' => 'anggota']))->assertOk();

    $queriesWithOneMember = count(DB::getQueryLog());
    DB::disableQueryLog();

    foreach (range(2, 8) as $index) {
        rtmTask(rtmMember('Anggota '.$index), [
            'execution_status' => 'successful',
            'created_at' => rtmAt('2026-10-20 09:00'),
            'executed_at' => rtmAt('2026-10-21 09:00'),
            'scheduled_end' => rtmAt('2026-10-22 09:00'),
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get(route('change-manager.monitoring', ['tab' => 'anggota']))->assertOk();

    $queriesWithEightMembers = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesWithEightMembers)->toBe($queriesWithOneMember);
});

it('menentukan severity tanpa mengubah status anggota', function () {
    $critical = rtmMember('Anggota Kritis');
    rtmTask($critical, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => rtmAt('2026-10-25 09:00'),
    ]);
    rtmTask($critical, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ]);

    $warning = rtmMember('Anggota Peringatan');
    rtmTask($warning, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ]);

    $ok = rtmMember('Anggota Baik');
    rtmTask($ok, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-25 09:00'),
        'scheduled_end' => rtmAt('2026-10-28 09:00'),
    ]);

    $idle = rtmMember('Anggota Siaga');
    rtmTask($idle, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-08-01 09:00'),
        'executed_at' => rtmAt('2026-08-02 09:00'),
        'scheduled_end' => rtmAt('2026-08-03 09:00'),
    ]);

    $never = rtmMember('Anggota Belum Pernah');

    $overview = rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'));

    $criticalRow = rtmRow($overview['members'], $critical);
    $warningRow = rtmRow($overview['members'], $warning);
    $okRow = rtmRow($overview['members'], $ok);
    $idleRow = rtmRow($overview['members'], $idle);
    $neverRow = rtmRow($overview['members'], $never);

    expect($criticalRow['severity'])->toBe('critical')
        ->and($criticalRow['status'])->toBe('attention')
        ->and($criticalRow['late'])->toBe(1)
        ->and($criticalRow['oldest_waiting_days'])->toBe(4)
        ->and($warningRow['severity'])->toBe('warning')
        ->and($warningRow['status'])->toBe('attention')
        ->and($warningRow['oldest_waiting_days'])->toBe(4)
        ->and($okRow['severity'])->toBe('ok')
        ->and($okRow['status'])->toBe('working')
        ->and($idleRow['severity'])->toBe('neutral')
        ->and($idleRow['status'])->toBe('idle')
        ->and($neverRow['severity'])->toBe('neutral')
        ->and($neverRow['status'])->toBe('never');
});

it('menghitung kondisi anggota sekali menurut kondisi terburuk', function () {
    $critical = rtmMember('Anggota Kritis Sekali');
    rtmTask($critical, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => rtmAt('2026-10-25 09:00'),
    ]);
    rtmTask($critical, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ]);

    $warning = rtmMember('Anggota Menunggu');
    rtmTask($warning, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ]);

    $working = rtmMember('Anggota Bekerja');
    rtmTask($working, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-25 09:00'),
        'scheduled_end' => rtmAt('2026-10-28 09:00'),
    ]);

    $standby = rtmMember('Anggota Siaga');
    rtmTask($standby, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-08-01 09:00'),
        'executed_at' => rtmAt('2026-08-02 09:00'),
        'scheduled_end' => rtmAt('2026-08-03 09:00'),
    ]);

    rtmMember('Anggota Belum Pernah');

    $summary = rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'))['summary'];

    expect($summary['condition_counts'])->toBe([
        'late' => 1,
        'waiting' => 1,
        'working' => 1,
        'standby' => 1,
        'never' => 1,
    ])->and($summary['status_counts'])->toBe([
        'attention' => 2,
        'working' => 1,
        'idle' => 1,
        'never' => 1,
    ])->and(array_sum($summary['condition_counts']))->toBe($summary['members']);
});

it('membandingkan ringkasan dengan periode sebelumnya yang sama panjang', function () {
    $member = rtmMember('Anggota Pembanding');

    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-09-04 09:00'),
        'executed_at' => rtmAt('2026-09-04 12:00'),
        'scheduled_end' => rtmAt('2026-09-05 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-09-05 09:00'),
        'executed_at' => rtmAt('2026-09-06 09:00'),
        'scheduled_end' => rtmAt('2026-09-07 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'rolled_back',
        'created_at' => rtmAt('2026-09-10 09:00'),
        'executed_at' => rtmAt('2026-09-11 09:00'),
        'scheduled_end' => rtmAt('2026-09-12 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-05 09:00'),
        'executed_at' => rtmAt('2026-10-06 09:00'),
        'scheduled_end' => rtmAt('2026-10-07 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-11 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);
    rtmTask($member, [
        'execution_status' => 'rolled_back',
        'created_at' => rtmAt('2026-10-15 09:00'),
        'executed_at' => rtmAt('2026-10-16 09:00'),
        'scheduled_end' => rtmAt('2026-10-17 09:00'),
    ]);

    $summary = rtmOverview(rtmAt('2026-10-01'), rtmAt('2026-10-26'))['summary'];

    expect($summary['received'])->toBe(3)
        ->and($summary['successful'])->toBe(2)
        ->and($summary['previous']['received'])->toBe(2)
        ->and($summary['previous']['successful'])->toBe(1)
        ->and($summary['previous']['received_change_percentage'])->toBe(50.0)
        ->and($summary['previous']['successful_change_percentage'])->toBe(100.0);
});

it('menampilkan pembanding kosong saat periode sebelumnya tidak memiliki data', function () {
    $member = rtmMember('Anggota Tanpa Pembanding');
    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-11 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);

    $summary = rtmOverview(rtmAt('2026-10-01'), rtmAt('2026-10-26'))['summary'];

    expect($summary['previous'])->toBe([
        'received' => 0,
        'successful' => 0,
        'received_change_percentage' => null,
        'successful_change_percentage' => null,
    ]);
});

it('menampilkan teks pembanding kosong tanpa pil minus pada kartu pemantauan', function () {
    $manager = rtmUser(['Change Manager']);
    $member = rtmMember('Anggota Tanpa Pembanding');

    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-11 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->assertSee('Belum ada pembanding')
        ->assertDontSee('Belum ada data pembanding')
        ->assertDontSeeHtml('inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500 ring-1 ring-slate-200/80')
        ->assertSeeHtml('text-[11px] leading-relaxed text-slate-600');
});

it('menampilkan persentase pembanding saat periode sebelumnya memiliki data', function () {
    $manager = rtmUser(['Change Manager']);
    $member = rtmMember('Anggota Dengan Pembanding');

    rtmTask($member, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-09-04 09:00'),
        'executed_at' => rtmAt('2026-09-05 09:00'),
        'scheduled_end' => rtmAt('2026-09-06 09:00'),
    ]);

    foreach (['2026-10-10', '2026-10-15'] as $date) {
        rtmTask($member, [
            'execution_status' => 'successful',
            'created_at' => rtmAt($date.' 09:00'),
            'executed_at' => rtmAt($date.' 10:00'),
            'scheduled_end' => rtmAt($date.' 11:00'),
        ]);
    }

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->assertSee('+100,0%')
        ->assertSee('dibanding periode sebelumnya')
        ->assertDontSee('Belum ada pembanding');
});

it('mempertahankan pil pembanding kosong default kartu dashboard Admin', function () {
    $html = Blade::render(
        '<x-dashboard.stat-card label="Tiket Dibuat" :value="0" hint="Tiket change dibuat dalam 30 hari" tone="emerald" :change="null" :show-comparison="true" />'
    );

    expect($html)
        ->toContain('Belum ada data pembanding')
        ->toContain('inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500 ring-1 ring-slate-200/80')
        ->toContain('d="M5 12h14"')
        ->not->toContain('text-[11px] leading-relaxed text-slate-600');
});

it('mengurutkan tugas perlu ditindaklanjuti dari masalah paling parah', function () {
    $member = rtmMember('Anggota Tindak Lanjut');

    rtmTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-15 09:00'),
        'scheduled_end' => rtmAt('2026-10-24 09:00'),
    ], ['rfc_number' => 'RFC-LATE-BARU']);
    rtmTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-15 09:00'),
        'scheduled_end' => rtmAt('2026-10-20 09:00'),
    ], ['rfc_number' => 'RFC-LATE-LAMA']);
    rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ], ['rfc_number' => 'RFC-WAIT-BARU']);
    rtmTask($member, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => null,
    ], ['rfc_number' => 'RFC-WAIT-LAMA']);

    $tasks = rtmOverview(rtmAt('2026-09-27'), rtmAt('2026-10-26'))['follow_up_tasks'];

    expect(array_map(
        fn (array $task): array => [$task['rfc_number'], $task['issue'], $task['age_days']],
        $tasks,
    ))->toBe([
        ['RFC-LATE-LAMA', 'critical', 6],
        ['RFC-LATE-BARU', 'critical', 2],
        ['RFC-WAIT-LAMA', 'warning', 6],
        ['RFC-WAIT-BARU', 'warning', 4],
    ]);
});

it('menampilkan maksimal sepuluh tugas tindak lanjut dengan tautan rfc', function () {
    $manager = rtmUser(['Change Manager']);
    $member = rtmMember('Anggota Banyak Tugas');
    $tasks = [];

    foreach (range(1, 12) as $index) {
        $tasks[] = rtmTask($member, [
            'execution_status' => 'in_progress',
            'created_at' => rtmAt('2026-10-20 09:00'),
            'scheduled_end' => rtmAt('2026-10-25 09:00'),
        ], [
            'rfc_number' => 'RFC-TL-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
        ]);
    }

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->assertSee('Lihat semua')
        ->assertSee('RFC-TL-01')
        ->assertSee('RFC-TL-10')
        ->assertDontSee('RFC-TL-11')
        ->assertDontSee('RFC-TL-12')
        ->assertSee(route('change-requests.show', $tasks[0]->change_request_id))
        ->call('filterAttention')
        ->assertSet('severity', 'attention');
});

it('menampilkan keadaan kosong panel tindak lanjut', function () {
    $manager = rtmUser(['Change Manager']);
    rtmMember('Anggota Aman');

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->assertSee('Tidak ada tugas yang perlu ditindaklanjuti');
});

it('tidak menampilkan anggota tanpa tugas selesai pada panel paling banyak menyelesaikan', function () {
    $manager = rtmUser(['Change Manager']);
    $withoutSuccess = rtmMember('Anggota Tanpa Selesai');
    rtmTask($withoutSuccess, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-25 09:00'),
        'scheduled_end' => null,
    ]);

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->assertSee('Belum ada anggota yang menyelesaikan tugas');

    $withSuccess = rtmMember('Anggota Dengan Selesai');
    rtmTask($withSuccess, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-11 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);

    Livewire::test(ReleaseTeamMonitor::class)
        ->assertViewHas('ranking', fn (array $ranking): bool => array_column($ranking, 'id') === [$withSuccess->id]);
});

it('menampilkan kelompok header bar beban kerja penanda aktivitas dan format respons', function () {
    $manager = rtmUser(['Change Manager']);
    $busy = rtmMember('Anggota Sibuk');
    $quick = rtmMember('Anggota Cepat');
    $never = rtmMember('Anggota Belum');

    $lateTask = rtmTask($busy, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-15 09:00'),
        'scheduled_end' => rtmAt('2026-10-25 09:00'),
    ]);
    rtmUpdate($lateTask, $busy->user, 'progress', rtmAt('2026-10-17 09:00'));

    $successfulTask = rtmTask($quick, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-11 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);
    rtmUpdate($successfulTask, $quick->user, 'started', rtmAt('2026-10-10 09:00:30'));

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->assertSee('Pada periode ini')
        ->assertSee('Saat ini')
        ->assertSee('Aktivitas terakhir')
        ->assertSee('Beban kerja Anggota Sibuk: 0 selesai, 1 aktif, 1 terlambat, 0 Belum Berhasil')
        ->assertSee('1 terlambat')
        ->assertSee('9 hari lalu')
        ->assertSee('Tidak aktif 9 hari')
        ->assertSee('data sedikit')
        ->assertSee('< 1 menit')
        ->assertSee('1 anggota belum menerima RFC pada periode ini')
        ->assertDontSee('Belum ada data pembanding');
});

it('menampilkan garis kondisi anggota dengan chip interaktif dan noninteraktif yang benar', function () {
    $manager = rtmUser(['Change Manager']);

    $critical = rtmMember('Anggota Garis Kritis');
    rtmTask($critical, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => rtmAt('2026-10-25 09:00'),
    ]);
    rtmTask($critical, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ]);

    $warning = rtmMember('Anggota Garis Menunggu');
    rtmTask($warning, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ]);

    $working = rtmMember('Anggota Garis Bekerja');
    rtmTask($working, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-25 09:00'),
        'scheduled_end' => rtmAt('2026-10-28 09:00'),
    ]);

    $standby = rtmMember('Anggota Garis Siaga');
    rtmTask($standby, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-08-01 09:00'),
        'executed_at' => rtmAt('2026-08-02 09:00'),
        'scheduled_end' => rtmAt('2026-08-03 09:00'),
    ]);

    $never = rtmMember('Anggota Garis Belum Pernah');

    $this->actingAs($manager);

    $component = Livewire::test(ReleaseTeamMonitor::class)
        ->assertSee('Kondisi anggota')
        ->assertSee('Setiap anggota dihitung sekali menurut kondisi terburuknya.')
        ->assertSee('RFC diterima')
        ->assertSee('RFC selesai')
        ->assertSee('Belum ada pembanding');

    $parse = function (string $html): DOMXPath {
        $document = new DOMDocument;
        @$document->loadHTML($html);

        return new DOMXPath($document);
    };

    $xpath = $parse($component->html());
    $bar = $xpath->query('//*[@data-distribution-bar]')->item(0);
    $segments = $xpath->query('.//*[@data-distribution-segment]', $bar);
    $segmentCounts = [];

    foreach ($segments as $segment) {
        $segmentCounts[$segment->getAttribute('data-distribution-segment')] = (int) $segment->getAttribute('data-count');
    }

    expect($bar->getAttribute('role'))->toBe('img')
        ->and($bar->getAttribute('aria-label'))->toBe('Kondisi anggota: total 5. Terlambat 1, Menunggu respons 1, Sedang bekerja 1, Siaga 1, Belum pernah menerima RFC 1.')
        ->and($segmentCounts)->toBe([
            'critical' => 1,
            'warning' => 1,
            'ok' => 1,
            'standby' => 1,
            'never' => 1,
        ]);

    foreach (['critical', 'warning', 'ok'] as $key) {
        $chip = $xpath->query('//*[@data-distribution-chip="'.$key.'"]')->item(0);

        expect($chip->nodeName)->toBe('button')
            ->and($chip->getAttribute('wire:click'))->toBe("toggleSeverity('{$key}')")
            ->and($chip->getAttribute('aria-pressed'))->toBe('false')
            ->and($chip->getAttribute('class'))->toContain('hover:bg-slate-50');
    }

    foreach (['standby', 'never'] as $key) {
        $chip = $xpath->query('//*[@data-distribution-chip="'.$key.'"]')->item(0);

        expect($chip->nodeName)->toBe('span')
            ->and($chip->hasAttribute('wire:click'))->toBeFalse()
            ->and($chip->hasAttribute('aria-pressed'))->toBeFalse()
            ->and($chip->getAttribute('class'))->not->toContain('hover:');
    }

    $criticalSegment = $xpath->query('//*[@data-distribution-segment="critical"]')->item(0);
    $standbySegment = $xpath->query('//*[@data-distribution-segment="standby"]')->item(0);
    $neverSegment = $xpath->query('//*[@data-distribution-segment="never"]')->item(0);
    $neverChip = $xpath->query('//*[@data-distribution-chip="never"]')->item(0);
    $standbyChip = $xpath->query('//*[@data-distribution-chip="standby"]')->item(0);
    $attentionButton = $xpath->query('//*[@data-attention-filter]')->item(0);

    expect($criticalSegment->getAttribute('wire:click'))->toBe("toggleSeverity('critical')")
        ->and($standbySegment->hasAttribute('wire:click'))->toBeFalse()
        ->and($neverSegment->getAttribute('class'))->toContain('distribution-hatch')
        ->and($neverChip->getAttribute('class'))->toContain('distribution-hatch')
        ->and($standbyChip->getAttribute('class'))->not->toContain('distribution-hatch')
        ->and($attentionButton->nodeName)->toBe('button')
        ->and($attentionButton->getAttribute('wire:click'))->toBe("toggleSeverity('attention')")
        ->and($attentionButton->getAttribute('aria-pressed'))->toBe('false')
        ->and($attentionButton->getAttribute('class'))->not->toContain('ring-offset-1')
        ->and(preg_replace('/\s+/u', ' ', trim($attentionButton->textContent)))->toContain('Perlu perhatian · 2 anggota');

    $visibleMemberIds = fn (): array => collect($component->viewData('members'))
        ->pluck('id')
        ->sort()
        ->values()
        ->all();
    $allMemberIds = $visibleMemberIds();

    expect($allMemberIds)->toHaveCount(5);

    $component->call('toggleSeverity', 'critical')->assertSet('severity', 'critical');
    expect($visibleMemberIds())->toBe([$critical->id]);

    $xpath = $parse($component->html());
    expect($xpath->query('//*[@data-distribution-chip="critical"]')->item(0)->getAttribute('aria-pressed'))->toBe('true')
        ->and($xpath->query('//*[@data-distribution-chip="warning"]')->item(0)->getAttribute('aria-pressed'))->toBe('false')
        ->and($xpath->query('//*[@data-attention-filter]')->item(0)->getAttribute('aria-pressed'))->toBe('false');

    $component->call('toggleSeverity', 'critical')->assertSet('severity', '');
    expect($visibleMemberIds())->toBe($allMemberIds);

    $component->call('toggleSeverity', 'warning')->assertSet('severity', 'warning');
    expect($visibleMemberIds())->toBe([$warning->id]);

    $component->call('toggleSeverity', 'warning')->assertSet('severity', '');
    expect($visibleMemberIds())->toBe($allMemberIds);

    $component->call('toggleSeverity', 'ok')->assertSet('severity', 'ok');
    expect($visibleMemberIds())->toBe([$working->id]);

    $component->call('toggleSeverity', 'ok')->assertSet('severity', '');
    expect($visibleMemberIds())->toBe($allMemberIds);

    $component->call('toggleSeverity', 'attention')->assertSet('severity', 'attention');
    expect($visibleMemberIds())->toBe(collect([$critical->id, $warning->id])->sort()->values()->all());

    $xpath = $parse($component->html());
    $activeAttentionButton = $xpath->query('//*[@data-attention-filter]')->item(0);

    expect($activeAttentionButton->getAttribute('aria-pressed'))->toBe('true')
        ->and($activeAttentionButton->getAttribute('class'))->toContain('ring-offset-1')
        ->and($activeAttentionButton->getAttribute('class'))->toContain('font-bold')
        ->and($activeAttentionButton->getElementsByTagName('path')->item(0)->getAttribute('d'))
        ->toContain('M9 12.75 11.25 15 15 9.75')
        ->and($xpath->query('//*[@data-distribution-chip="critical"]')->item(0)->getAttribute('aria-pressed'))->toBe('false')
        ->and($xpath->query('//*[@data-distribution-chip="warning"]')->item(0)->getAttribute('aria-pressed'))->toBe('false');

    $component->call('toggleSeverity', 'attention')->assertSet('severity', '');
    expect($visibleMemberIds())->toBe($allMemberIds);
});

it('memakai aksen oranye untuk belum berhasil tanpa mengubah kelas badge', function () {
    expect(ReleaseTaskStatus::accent('rolled_back'))->toBe('bg-orange-700')
        ->and(ReleaseTaskStatus::classes('rolled_back'))->toBe('bg-amber-100 text-amber-800');
});

it('memfilter tabel berdasarkan nama bagian dan status tanpa mengubah ringkasan', function () {
    $manager = rtmUser(['Change Manager']);
    $application = rtmMember('Budi Aplikasi', division: 'Aplikasi');
    $network = rtmMember('Siti Jaringan', division: 'Infrastruktur Jaringan');
    $dataCenter = rtmMember('Andi Data', division: 'Pusat Data');

    rtmTask($application, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-20 09:00'),
        'scheduled_end' => rtmAt('2026-10-25 09:00'),
    ]);
    rtmTask($network, [
        'execution_status' => 'pending',
        'created_at' => rtmAt('2026-10-22 09:00'),
        'scheduled_end' => null,
    ]);
    rtmTask($dataCenter, [
        'execution_status' => 'in_progress',
        'created_at' => rtmAt('2026-10-25 09:00'),
        'scheduled_end' => rtmAt('2026-10-28 09:00'),
    ]);

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->set('search', 'sItI')
        ->assertViewHas('members', fn (array $members): bool => array_column($members, 'id') === [$network->id])
        ->assertViewHas('summary', fn (array $summary): bool => $summary['members'] === 3)
        ->call('resetFilters')
        ->set('division', 'Pusat Data')
        ->assertViewHas('members', fn (array $members): bool => array_column($members, 'id') === [$dataCenter->id])
        ->call('resetFilters')
        ->set('severity', 'warning')
        ->assertViewHas('members', fn (array $members): bool => array_column($members, 'id') === [$network->id])
        ->call('resetFilters')
        ->set('severity', 'attention')
        ->assertViewHas('members', function (array $members) use ($application, $network): bool {
            $ids = collect($members)->pluck('id')->sort()->values()->all();
            $expected = collect([$application->id, $network->id])->sort()->values()->all();

            return $ids === $expected;
        });
});

it('mengabaikan filter tidak valid dan menutup modal saat filter berubah', function () {
    $manager = rtmUser(['Change Manager']);
    $member = rtmMember('Anggota Filter Valid');

    $this->actingAs($manager);

    Livewire::withQueryParams([
        'status' => 'tidak-valid',
        'bagian' => 'Bagian Tidak Ada',
        'q' => '',
    ])->test(ReleaseTeamMonitor::class)
        ->assertViewHas('members', fn (array $members): bool => array_column($members, 'id') === [$member->id]);

    Livewire::test(ReleaseTeamMonitor::class)
        ->call('openMember', $member->id)
        ->assertSet('selectedMember', (string) $member->id)
        ->set('search', 'valid')
        ->assertSet('selectedMember', '');
});

it('mengekspor csv sesuai filter dengan bom dan sel formula dinetralkan', function () {
    $manager = rtmUser(['Change Manager']);
    $releaseTeam = rtmUser(['Tim Rilis']);
    $requester = rtmUser(['Pemohon']);
    $formulaMember = rtmMember('=HYPERLINK("http://contoh.test","klik")', division: 'Aplikasi');
    rtmMember('Anggota Pusat Data', division: 'Pusat Data');

    rtmTask($formulaMember, [
        'execution_status' => 'successful',
        'created_at' => rtmAt('2026-10-10 09:00'),
        'executed_at' => rtmAt('2026-10-11 09:00'),
        'scheduled_end' => rtmAt('2026-10-12 09:00'),
    ]);

    $this->get(route('change-manager.release-team.export'))->assertRedirect(route('login'));

    foreach ([$releaseTeam, $requester] as $user) {
        $this->actingAs($user)
            ->get(route('change-manager.release-team.export'))
            ->assertForbidden();
    }

    $response = $this->actingAs($manager)
        ->get(route('change-manager.release-team.export', [
            'periode' => '30',
            'bagian' => 'Aplikasi',
        ]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $content = $response->streamedContent();
    $rows = rtmCsvRows($content);

    expect($content)->toStartWith("\xEF\xBB\xBF")
        ->and($rows[0][0])->toBe('Nama')
        ->and($rows[0][6])->toBe('Belum Berhasil')
        ->and($rows[1][0])->toBe("'=HYPERLINK(\"http://contoh.test\",\"klik\")")
        ->and($rows[1][1])->toBe('Aplikasi')
        ->and($content)->not->toContain('Anggota Pusat Data')
        ->and($response->headers->get('Content-Disposition'))
        ->toContain('pantau-tim-rilis-20261026.csv');

    $activity = Activity::query()
        ->where('description', 'Pantau Tim Rilis diekspor.')
        ->first();

    expect($activity)->not->toBeNull()
        ->and(data_get($activity->properties, 'row_count'))->toBe(1)
        ->and(data_get($activity->properties, 'filters.division'))->toBe('Aplikasi');
});
