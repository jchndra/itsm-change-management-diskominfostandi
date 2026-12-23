<?php

use App\Enums\RfcStatus;
use App\Livewire\Dashboard\ReleaseTeamDashboard;
use App\Models\ChangeRequest;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\DashboardMetricsService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * @return array{0: User, 1: ReleaseTeamMember}
 */
function releaseTeamDashboardUser(): array
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('Tim Rilis');

    $member = ReleaseTeamMember::factory()->create([
        'user_id' => $user->id,
        'is_active' => true,
    ]);

    return [$user, $member];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function releaseTeamDashboardRfc(array $attributes = []): ChangeRequest
{
    return ChangeRequest::factory()->create(array_merge([
        'status' => RfcStatus::APPROVED->value,
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function releaseTeamDashboardTask(ChangeRequest $rfc, ReleaseTeamMember $member, array $attributes = []): ReleaseTask
{
    return ReleaseTask::factory()
        ->forRfc($rfc)
        ->assignedTo($member)
        ->create(array_merge([
            'execution_status' => 'pending',
            'estimated_days' => null,
            'scheduled_start' => null,
            'scheduled_end' => null,
            'executed_at' => null,
        ], $attributes));
}

it('mengarahkan Tim Rilis ke dashboard baru tanpa mengubah perilaku peran lain', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 9, 0, 0, 'Asia/Jakarta'));

    [$releaseTeamUser] = releaseTeamDashboardUser();
    $pemohon = User::factory()->create(['is_active' => true]);
    $pemohon->assignRole('Pemohon');
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Change Manager');

    $this->actingAs($releaseTeamUser)
        ->get('/')
        ->assertRedirect(route('release-team.dashboard'));

    $this->actingAs($pemohon)
        ->get('/')
        ->assertRedirect(route('requester.dashboard'));

    $this->actingAs($manager)
        ->get('/')
        ->assertRedirect(route('change-manager.dashboard'));
});

it('menghitung ringkasan dan mengurutkan tugas aktif milik anggota sendiri', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    [, $otherMember] = releaseTeamDashboardUser();

    $pending = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'created_at' => now()->subDays(5),
    ]);

    $doing = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 5,
        'scheduled_start' => now()->subDays(2),
        'scheduled_end' => now()->addDays(2),
    ]);

    $late = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 4,
        'scheduled_start' => now()->subDays(10),
        'scheduled_end' => now()->subDays(3),
    ]);

    releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'successful',
        'executed_at' => now()->startOfMonth()->addDays(2),
    ]);

    releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'rolled_back',
        'executed_at' => now()->subMonthNoOverflow()->startOfMonth()->addDay(),
    ]);

    releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'cancelled',
        'executed_at' => null,
    ]);

    releaseTeamDashboardTask(releaseTeamDashboardRfc(), $otherMember);

    $trashedRfc = releaseTeamDashboardRfc();
    releaseTeamDashboardTask($trashedRfc, $member);
    $trashedRfc->delete();

    $overview = app(DashboardMetricsService::class)->releaseTeamOverview($user);

    expect($overview['counts'])->toBe([
        'pending' => 1,
        'doing' => 1,
        'late' => 1,
        'done_total' => 3,
        'needs_action' => 2,
    ])->and(collect($overview['tasks'])->pluck('task_id')->all())
        ->toBe([$late->id, $doing->id, $pending->id]);
});

it('menentukan aksi primer setiap status tugas', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();

    $late = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 3,
        'scheduled_start' => now()->subDays(6),
        'scheduled_end' => now()->subDay(),
    ]);
    $doing = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 3,
        'scheduled_start' => now()->subDay(),
        'scheduled_end' => now()->addDays(2),
    ]);
    $ready = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'estimated_days' => 2,
    ]);
    $needsEstimate = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member);

    $tasks = collect(app(DashboardMetricsService::class)->releaseTeamOverview($user)['tasks'])
        ->keyBy('task_id');

    expect($tasks[$late->id]['primary_action'])->toBe('finish')
        ->and($tasks[$late->id]['days_overdue'])->toBe(1)
        ->and($tasks[$doing->id]['primary_action'])->toBe('open')
        ->and($tasks[$ready->id]['primary_action'])->toBe('start')
        ->and($tasks[$ready->id]['has_estimate'])->toBeTrue()
        ->and($tasks[$needsEstimate->id]['primary_action'])->toBe('set_estimate')
        ->and($tasks[$needsEstimate->id]['has_estimate'])->toBeFalse();
});

it('memfilter daftar tugas berdasarkan status', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();

    releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Perbaikan Jaringan Kantor']), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 2,
        'scheduled_start' => now()->subDays(5),
        'scheduled_end' => now()->subDays(2),
    ]);
    releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Pembaruan Basis Data']), $member);

    $component = Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->assertSee('Perbaikan Jaringan Kantor')
        ->assertSee('Pembaruan Basis Data')
        ->set('filter', 'late')
        ->assertSet('filter', 'late')
        ->assertSee('Perbaikan Jaringan Kantor');

    expect(collect($component->viewData('visibleTasks'))->pluck('title')->all())
        ->toBe(['Perbaikan Jaringan Kantor']);
});

it('tidak menampilkan kontrol pin pada dashboard Tim Rilis tanpa menghapus data pin lama', function () {
    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Tugas tanpa pin']), $member);

    DB::table('release_task_pins')->insert([
        'user_id' => $user->id,
        'release_task_id' => $task->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->assertOk()
        ->assertSee('Tugas tanpa pin')
        ->assertSee('Daftar Tugas')
        ->assertDontSee('togglePin', false)
        ->assertDontSee('Pin tugas')
        ->assertDontSee('Lepas pin')
        ->assertDontSee('Dipin')
        ->assertDontSee('task-pin-updated');

    expect(method_exists(ReleaseTeamDashboard::class, 'togglePin'))->toBeFalse()
        ->and(DB::table('release_task_pins')
            ->where('user_id', $user->id)
            ->where('release_task_id', $task->id)
            ->exists())->toBeTrue();
});

it('memulai pengerjaan tugas dan mengubah status RFC', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $rfc = releaseTeamDashboardRfc();
    $task = releaseTeamDashboardTask($rfc, $member, ['estimated_days' => 3]);
    $task->riskAnalysis()->create([
        'submitted_by_id' => $user->id,
        'activity_plan' => 'Menyiapkan cadangan basis data sebelum pelaksanaan perubahan.',
        'change_plan' => 'Memperbarui konfigurasi layanan dan menjalankan pengujian fungsional.',
        'rollback_mechanism' => 'Memulihkan cadangan basis data dan konfigurasi sebelumnya.',
    ]);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('startTask', $task->id)
        ->assertSet('actionError', '');

    expect($task->fresh()->execution_status)->toBe('in_progress')
        ->and($task->fresh()->scheduled_start)->not->toBeNull()
        ->and($task->fresh()->scheduled_end)->not->toBeNull()
        ->and($rfc->fresh()->status)->toBe(RfcStatus::IN_PROGRESS->value);
});

it('menolak memulai tugas oleh anggota lain, pemohon, dan change manager', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$owner, $member] = releaseTeamDashboardUser();
    $rfc = releaseTeamDashboardRfc();
    $task = releaseTeamDashboardTask($rfc, $member, ['estimated_days' => 3]);

    [$otherMemberUser] = releaseTeamDashboardUser();
    $pemohon = User::factory()->create(['is_active' => true]);
    $pemohon->assignRole('Pemohon');
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Change Manager');

    $dashboard = Livewire::actingAs($owner)->test(ReleaseTeamDashboard::class);

    Livewire::actingAs($otherMemberUser);

    try {
        $dashboard->instance()->startTask($task->id);
        $this->fail('Anggota Tim Rilis lain seharusnya ditolak.');
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }

    Livewire::actingAs($pemohon)
        ->test(ReleaseTeamDashboard::class)
        ->assertForbidden();

    Livewire::actingAs($manager)
        ->test(ReleaseTeamDashboard::class)
        ->assertForbidden();

    expect($task->fresh()->execution_status)->toBe('pending')
        ->and($rfc->fresh()->status)->toBe(RfcStatus::APPROVED->value);
});

it('menampilkan pesan Indonesia saat tugas belum memiliki estimasi', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('startTask', $task->id)
        ->assertSet('actionError', 'Tetapkan estimasi pengerjaan sebelum memulai.');

    expect($task->fresh()->execution_status)->toBe('pending');
});

it('menampilkan banner sambutan tanpa tanggal dan tombol muat ulang', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();

    $this->actingAs($user)
        ->get(route('release-team.dashboard'))
        ->assertOk()
        ->assertSee('Selamat datang, '.$member->name)
        ->assertDontSee('Tugas saya')
        ->assertDontSee('Muat ulang');
});

it('menampilkan empty state saat belum ada tugas', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();

    $this->actingAs($user)
        ->get(route('release-team.dashboard'))
        ->assertOk()
        ->assertSee('Selamat datang, '.$member->name)
        ->assertSee('Belum ada tugas')
        ->assertSee('Tugas baru dari Change Manager akan muncul di sini.');
});

it('menolak pemohon dan change manager membuka dashboard Tim Rilis', function () {
    $pemohon = User::factory()->create(['is_active' => true]);
    $pemohon->assignRole('Pemohon');
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Change Manager');
    $viewer = User::factory()->create(['is_active' => true]);
    $viewer->givePermissionTo('rfc.view_assigned');

    $this->actingAs($pemohon)
        ->get(route('release-team.dashboard'))
        ->assertForbidden();

    $this->actingAs($manager)
        ->get(route('release-team.dashboard'))
        ->assertForbidden();

    $this->actingAs($viewer)
        ->get(route('release-team.dashboard'))
        ->assertForbidden();
});

it('menghitung due_in_days dari awal hari ini', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();

    $dueToday = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 3,
        'scheduled_start' => now()->subDay(),
        'scheduled_end' => now()->setTime(23, 0),
    ]);
    $dueTomorrow = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 3,
        'scheduled_start' => now()->subDay(),
        'scheduled_end' => now()->addDay()->setTime(9, 0),
    ]);
    $withoutTarget = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member);

    $tasks = collect(app(DashboardMetricsService::class)->releaseTeamOverview($user)['tasks'])
        ->keyBy('task_id');

    expect($tasks[$dueToday->id]['due_in_days'])->toBe(0)
        ->and($tasks[$dueTomorrow->id]['due_in_days'])->toBe(1)
        ->and($tasks[$withoutTarget->id]['due_in_days'])->toBeNull();
});

it('menyaring daftar tugas berdasarkan kata kunci pencarian', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();

    releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Perbaikan Jaringan Kantor']), $member);
    releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Pembaruan Basis Data']), $member);

    $component = Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->assertSee('Perbaikan Jaringan Kantor')
        ->assertSee('Pembaruan Basis Data')
        ->set('search', 'jaringan')
        ->assertSet('search', 'jaringan')
        ->assertSee('Perbaikan Jaringan Kantor');

    expect(collect($component->viewData('visibleTasks'))->pluck('title')->all())
        ->toBe(['Perbaikan Jaringan Kantor']);

    $component->set('search', 'tidak ditemukan')
        ->assertSee('Tidak ada tugas yang cocok')
        ->assertDontSee('Tugas baru dari Change Manager akan muncul di sini')
        ->assertDontSee('Tidak ada tugas pada filter ini');

    expect($component->viewData('visibleTasks'))->toBe([]);
});

it('membatasi riwayat pada tugas selesai, belum berhasil, atau dibatalkan milik sendiri maksimal 30', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    [, $otherMember] = releaseTeamDashboardUser();

    collect(range(1, 32))->each(function (int $index) use ($member): void {
        releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Tugas selesai '.$index]), $member, [
            'execution_status' => $index % 2 === 0 ? 'rolled_back' : 'successful',
            'executed_at' => now()->subDays($index),
        ]);
    });

    releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Tugas dibatalkan sendiri']), $member, [
        'execution_status' => 'cancelled',
        'updated_at' => now()->subHours(2),
    ]);
    releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Tugas dibatalkan orang lain']), $otherMember, [
        'execution_status' => 'cancelled',
        'updated_at' => now()->subHours(2),
    ]);

    releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Tugas berjalan']), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 2,
        'scheduled_start' => now()->subDay(),
        'scheduled_end' => now()->addDay(),
    ]);
    releaseTeamDashboardTask(releaseTeamDashboardRfc(['title' => 'Tugas anggota lain']), $otherMember, [
        'execution_status' => 'successful',
        'executed_at' => now()->subDay(),
    ]);

    $history = app(DashboardMetricsService::class)->releaseTeamHistory($user);
    $titles = collect($history)->pluck('title');

    expect($history)->toHaveCount(30)
        ->and($history[0]['result'])->toBe('cancelled')
        ->and(collect($history)->pluck('result')->unique()->sort()->values()->all())
        ->toBe(['cancelled', 'rolled_back', 'successful'])
        ->and($history[0]['executed_at']->greaterThan($history[29]['executed_at']))->toBeTrue()
        ->and($titles)->toContain('Tugas dibatalkan sendiri')
        ->and($titles)->not->toContain('Tugas berjalan')
        ->and($titles)->not->toContain('Tugas anggota lain')
        ->and($titles)->not->toContain('Tugas dibatalkan orang lain');

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->set('tab', 'history')
        ->assertSet('tab', 'history')
        ->assertSee('Riwayat Tugas')
        ->assertSee('Tugas selesai 1')
        ->assertSee('Tugas dibatalkan sendiri')
        ->assertSee('Dibatalkan')
        ->assertSee('Lihat detail')
        ->assertDontSee('Menunggu dimulai');
});

it('menampilkan pesan belum ada riwayat saat tab riwayat kosong', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();

    releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 2,
        'scheduled_start' => now()->subDay(),
        'scheduled_end' => now()->addDay(),
    ]);

    Livewire::actingAs($user)
        ->withQueryParams(['tab' => 'history'])
        ->test(ReleaseTeamDashboard::class)
        ->assertSet('tab', 'history')
        ->assertSee('Belum ada riwayat');
});

it('menyimpan estimasi langsung dari dashboard', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('openQuick', $task->id, 'estimate')
        ->assertSet('quickTaskId', $task->id)
        ->assertSet('quickMode', 'estimate')
        ->assertSee('Simpan estimasi')
        ->set('estimatedDays', '4')
        ->call('saveEstimate')
        ->assertHasNoErrors()
        ->assertSet('quickTaskId', null)
        ->assertSet('estimatedDays', '')
        ->assertSet('quickMessage', 'Estimasi pengerjaan berhasil disimpan.')
        ->assertSee('Estimasi pengerjaan berhasil disimpan.');

    expect($task->fresh()->estimated_days)->toBe(4);

    $this->assertDatabaseHas('release_task_updates', [
        'release_task_id' => $task->id,
        'user_id' => $user->id,
        'type' => 'estimate_set',
        'new_estimated_days' => 4,
    ]);
});

it('menyimpan rencana mulai hari ini bila default aksi cepat tidak diubah', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('openQuick', $task->id, 'estimate')
        ->assertSet('plannedStartOn', '2026-11-09')
        ->set('estimatedDays', '4')
        ->call('saveEstimate')
        ->assertHasNoErrors();

    expect($task->fresh()->planned_start_on->toDateString())->toBe('2026-11-09');
});

it('menyimpan rencana mulai valid dari aksi cepat dashboard', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('openQuick', $task->id, 'estimate')
        ->set('estimatedDays', '4')
        ->set('plannedStartOn', '2026-11-15')
        ->call('saveEstimate')
        ->assertHasNoErrors();

    expect($task->fresh()->planned_start_on->toDateString())->toBe('2026-11-15');
});

it('menolak rencana mulai tidak valid pada aksi cepat dashboard seperti panel', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('openQuick', $task->id, 'estimate')
        ->set('estimatedDays', '4')
        ->set('plannedStartOn', 'bukan-tanggal')
        ->call('saveEstimate')
        ->assertHasErrors(['quick']);

    expect($task->fresh()->estimated_days)->toBeNull()
        ->and($task->fresh()->planned_start_on)->toBeNull();
});

it('menyimpan catatan kegiatan langsung dari dashboard', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 3,
        'scheduled_start' => now()->subDay(),
        'scheduled_end' => now()->addDays(2),
    ]);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('openQuick', $task->id, 'note')
        ->assertSet('quickMode', 'note')
        ->assertSee('Terkendala')
        ->set('progressNote', 'Server produksi sudah dipindahkan.')
        ->set('progressBlocked', true)
        ->call('saveNote')
        ->assertHasNoErrors()
        ->assertSet('quickTaskId', null)
        ->assertSet('progressNote', '')
        ->assertSet('progressBlocked', false)
        ->assertSet('quickMessage', 'Rencana perubahan berhasil ditambahkan.');

    $this->assertDatabaseHas('release_task_updates', [
        'release_task_id' => $task->id,
        'user_id' => $user->id,
        'type' => 'blocked',
        'note' => 'Server produksi sudah dipindahkan.',
    ]);
});

it('menolak catatan kegiatan yang terlalu pendek dari dashboard', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, [
        'execution_status' => 'in_progress',
        'estimated_days' => 3,
        'scheduled_start' => now()->subDay(),
        'scheduled_end' => now()->addDays(2),
    ]);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('openQuick', $task->id, 'note')
        ->set('progressNote', 'ok')
        ->call('saveNote')
        ->assertHasErrors(['quick'])
        ->assertSet('quickTaskId', $task->id)
        ->assertSet('progressNote', 'ok');

    expect($task->updates()->count())->toBe(0);
});

it('menolak catatan kegiatan pada tugas yang masih pending', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$user, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, ['estimated_days' => 3]);

    Livewire::actingAs($user)
        ->test(ReleaseTeamDashboard::class)
        ->call('openQuick', $task->id, 'note')
        ->set('progressNote', 'Catatan saat tugas masih pending.')
        ->call('saveNote')
        ->assertHasErrors(['quick'])
        ->assertSet('quickTaskId', $task->id);

    expect($task->updates()->count())->toBe(0);
});

it('menolak aksi cepat dashboard untuk tugas milik anggota lain, pemohon, dan change manager', function () {
    Carbon::setTestNow(Carbon::create(2026, 11, 9, 10, 0, 0, 'Asia/Jakarta'));

    [$owner, $member] = releaseTeamDashboardUser();
    $task = releaseTeamDashboardTask(releaseTeamDashboardRfc(), $member, ['estimated_days' => 3]);

    [$otherMemberUser] = releaseTeamDashboardUser();
    $pemohon = User::factory()->create(['is_active' => true]);
    $pemohon->assignRole('Pemohon');
    $manager = User::factory()->create(['is_active' => true]);
    $manager->assignRole('Change Manager');

    $dashboard = Livewire::actingAs($otherMemberUser)->test(ReleaseTeamDashboard::class);
    $dashboard->set('quickTaskId', $task->id)->set('estimatedDays', '5');

    try {
        $dashboard->instance()->saveEstimate();
        $this->fail('Anggota Tim Rilis lain seharusnya ditolak.');
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }

    try {
        $dashboard->instance()->openQuick($task->id, 'note');
        $this->fail('Anggota Tim Rilis lain seharusnya tidak dapat membuka aksi cepat.');
    } catch (HttpException $exception) {
        expect($exception->getStatusCode())->toBe(403);
    }

    Livewire::actingAs($pemohon)
        ->test(ReleaseTeamDashboard::class)
        ->assertForbidden();

    Livewire::actingAs($manager)
        ->test(ReleaseTeamDashboard::class)
        ->assertForbidden();

    expect($task->fresh()->estimated_days)->toBe(3)
        ->and($task->updates()->count())->toBe(0);
});
