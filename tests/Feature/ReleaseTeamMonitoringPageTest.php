<?php

use App\Enums\RfcStatus;
use App\Livewire\ChangeManager\ReleaseTeamMonitor;
use App\Livewire\ChangeManager\ReleaseTeamMonitoring;
use App\Livewire\Disposition\Index as DispositionIndex;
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
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Carbon::setTestNow(Carbon::create(2026, 10, 26, 14, 5, 0, 'Asia/Jakarta'));
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * @param  array<int, string>  $roles
 * @param  array<int, string>  $permissions
 */
function monitoringPageUser(array $roles = [], array $permissions = []): User
{
    $user = User::factory()->create(['is_active' => true]);

    if ($roles !== []) {
        $user->assignRole($roles);
    }

    foreach ($permissions as $permission) {
        $user->givePermissionTo($permission);
    }

    return $user;
}

function monitoringPageMember(string $name, ?User $user = null, string $division = 'Aplikasi'): ReleaseTeamMember
{
    $user ??= User::factory()->create(['is_active' => true]);

    return ReleaseTeamMember::factory()
        ->linkedTo($user)
        ->create([
            'name' => $name,
            'role_title' => $division,
            'is_active' => true,
        ]);
}

/**
 * @param  array<string, mixed>  $attributes
 */
function monitoringPageRfc(array $attributes = []): ChangeRequest
{
    return ChangeRequest::factory()->create(array_merge([
        'rfc_number' => 'RFC-MON-'.fake()->unique()->numerify('####'),
        'status' => RfcStatus::APPROVED->value,
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $rfcAttributes
 */
function monitoringPageTask(ReleaseTeamMember $member, array $attributes = [], array $rfcAttributes = []): ReleaseTask
{
    $rfc = monitoringPageRfc($rfcAttributes);

    return ReleaseTask::factory()
        ->forRfc($rfc)
        ->assignedTo($member)
        ->create($attributes);
}

function monitoringPageUpdate(ReleaseTask $task, User $actor, string $type, Carbon $at): ReleaseTaskUpdate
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

function monitoringPageSidebar(string $html): string
{
    $start = strpos($html, '<aside');
    $end = strpos($html, '</aside>');

    return $start === false || $end === false
        ? ''
        : substr($html, $start, $end - $start);
}

function monitoringPageSidebarActive(string $html, string $url): bool
{
    return (bool) preg_match(
        '/<a href="'.preg_quote($url, '/').'"[^>]*aria-current="page"/',
        $html
    );
}

it('membatasi akses halaman pemantauan dan tab sesuai gate masing-masing', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $releaseTeam = monitoringPageUser(['Tim Rilis']);
    $requester = monitoringPageUser(['Pemohon']);
    $admin = monitoringPageUser(['Super Admin']);
    $unassigned = monitoringPageRfc(['title' => 'RFC Belum Disposisi Akses']);

    $response = $this->actingAs($manager)
        ->get(route('change-manager.monitoring'))
        ->assertOk()
        ->assertSee('Pemantauan Tim Rilis')
        ->assertSee('Per Anggota')
        ->assertSee('Per RFC')
        ->assertSee('1 RFC disetujui tetapi belum didisposisikan');

    expect(substr_count($response->getContent(), 'aria-current="page"'))->toBe(1);

    foreach ([$releaseTeam, $requester, $admin] as $user) {
        $this->actingAs($user)
            ->get(route('change-manager.monitoring'))
            ->assertForbidden();
    }

    auth()->logout();

    $this->get(route('change-manager.monitoring'))
        ->assertRedirect(route('login'));

    $dashboardOnly = monitoringPageUser([], ['rfc.assess_risk']);

    $this->actingAs($dashboardOnly)
        ->get(route('change-manager.monitoring', ['tab' => 'rfc']))
        ->assertOk()
        ->assertSee('Per Anggota')
        ->assertDontSee('Per RFC')
        ->assertDontSee('Ringkasan Disposisi')
        ->assertDontSee('disetujui tetapi belum didisposisikan')
        ->assertDontSee($unassigned->title);

    Role::findByName('Change Manager')->syncPermissions(['rfc.assign_release']);
    $dispositionOnly = monitoringPageUser(['Change Manager']);

    $this->actingAs($dispositionOnly)
        ->get(route('change-manager.monitoring', ['tab' => 'anggota']))
        ->assertOk()
        ->assertSee('Per RFC')
        ->assertSee('Ringkasan Disposisi')
        ->assertDontSee('Per Anggota')
        ->assertDontSee('Periode pemantauan')
        ->assertSee('1 RFC disetujui tetapi belum didisposisikan');
});

it('menampilkan tab yang dapat difokus dengan semantik dan keterangan yang benar', function () {
    $manager = monitoringPageUser(['Change Manager']);

    $this->actingAs($manager);

    foreach (['anggota', 'rfc'] as $activeTab) {
        $response = $this->get(route('change-manager.monitoring', ['tab' => $activeTab]))
            ->assertOk()
            ->assertSee('Pilih tampilan: per anggota Tim Rilis atau per RFC.')
            ->assertSee('kinerja tiap orang')
            ->assertSee('daftar tugas per RFC');

        $html = $response->getContent();
        $document = new DOMDocument;
        @$document->loadHTML($html);
        $xpath = new DOMXPath($document);

        $tablist = $xpath->query('//*[@role="tablist"]');
        $tabs = $xpath->query('.//*[@role="tab"]', $tablist->item(0));

        expect($tablist->length)->toBe(1)
            ->and($tabs->length)->toBe(2)
            ->and($xpath->query('.//*[@aria-current]', $tablist->item(0))->length)->toBe(0)
            ->and(substr_count($html, 'aria-current="page"'))->toBe(1);

        $selectedTabs = [];

        foreach ($tabs as $tab) {
            $tabId = $tab->getAttribute('id');
            $controls = $tab->getAttribute('aria-controls');

            expect($tab->hasAttribute('tabindex'))->toBeFalse()
                ->and($tab->hasAttribute('aria-current'))->toBeFalse()
                ->and($tab->hasAttribute('wire:navigate'))->toBeTrue()
                ->and($controls)->toBe('panel-'.($tabId === 'tab-anggota' ? 'anggota' : 'rfc'));

            if ($tab->getAttribute('aria-selected') === 'true') {
                $selectedTabs[] = $tabId;
            }
        }

        expect($selectedTabs)->toBe(['tab-'.$activeTab])
            ->and($xpath->query('//*[@id="panel-'.$activeTab.'" and @role="tabpanel" and @aria-labelledby="tab-'.$activeTab.'"]')->length)->toBe(1);
    }
});

it('hanya merender dan menjalankan query tab yang aktif', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $member = monitoringPageMember('Anggota Aktif Query');

    monitoringPageTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => now()->subDay(),
        'scheduled_end' => now()->addDay(),
    ], [
        'title' => 'RFC Query Tab Aktif',
    ]);

    $this->actingAs($manager);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get(route('change-manager.monitoring', ['tab' => 'anggota']))
        ->assertOk()
        ->assertSee('Periode pemantauan')
        ->assertDontSee('Ringkasan Disposisi');

    $memberQueries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    expect($memberQueries->contains(fn (string $sql): bool => str_contains($sql, 'as pending_count')))->toBeFalse()
        ->and($memberQueries->contains(fn (string $sql): bool => str_contains($sql, 'as last_executed_at')))->toBeTrue();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))
        ->assertOk()
        ->assertSee('Ringkasan Disposisi')
        ->assertDontSee('Periode pemantauan');

    $rfcQueries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    expect($rfcQueries->contains(fn (string $sql): bool => str_contains($sql, 'as pending_count')))->toBeTrue()
        ->and($rfcQueries->contains(fn (string $sql): bool => str_contains($sql, 'as last_executed_at')))->toBeFalse()
        ->and($rfcQueries->contains(fn (string $sql): bool => str_contains($sql, 'as last_update_at')))->toBeFalse();
});

it('menampilkan banner RFC belum didisposisikan di kedua tab dengan batas lima', function () {
    $manager = monitoringPageUser(['Change Manager']);

    foreach (range(1, 6) as $index) {
        monitoringPageRfc(['title' => 'RFC Banner Monitoring '.$index]);
    }

    $this->actingAs($manager);

    $firstBannerRfc = ChangeRequest::query()->where('title', 'RFC Banner Monitoring 1')->firstOrFail();

    foreach (['anggota', 'rfc'] as $tab) {
        $this->get(route('change-manager.monitoring', ['tab' => $tab]))
            ->assertOk()
            ->assertSee('6 RFC disetujui tetapi belum didisposisikan')
            ->assertSee('RFC Banner Monitoring 1')
            ->assertSee('RFC Banner Monitoring 5')
            ->assertDontSee('RFC Banner Monitoring 6')
            ->assertSee(route('disposition.assign', $firstBannerRfc))
            ->assertSee('Disposisikan');
    }

    Livewire::actingAs($manager)
        ->test(ReleaseTeamMonitoring::class)
        ->assertViewHas('unassignedCount', 6)
        ->assertViewHas('unassignedRfcs', fn ($rfcs): bool => $rfcs->count() === 5);

    ChangeRequest::query()->where('status', RfcStatus::APPROVED->value)->delete();

    $member = monitoringPageMember('Anggota Banner Selesai');
    $assigned = monitoringPageRfc(['title' => 'RFC Banner Sudah Disposisi']);
    ReleaseTask::factory()->forRfc($assigned)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'pending',
        'created_at' => now(),
        'scheduled_end' => null,
    ]);

    $this->get(route('change-manager.monitoring', ['tab' => 'anggota']))
        ->assertOk()
        ->assertDontSee('disetujui tetapi belum didisposisikan');

    Livewire::actingAs($manager)
        ->test(ReleaseTeamMonitoring::class)
        ->assertViewHas('unassignedCount', 0)
        ->assertViewHas('unassignedRfcs', fn ($rfcs): bool => $rfcs->isEmpty());

    $dashboardOnly = monitoringPageUser([], ['rfc.assess_risk']);
    $hiddenUnassigned = monitoringPageRfc(['title' => 'RFC Banner Tanpa Gate Disposisi']);

    $this->actingAs($dashboardOnly)
        ->get(route('change-manager.monitoring', ['tab' => 'anggota']))
        ->assertOk()
        ->assertDontSee('disetujui tetapi belum didisposisikan')
        ->assertDontSee($hiddenUnassigned->title);
});

it('tidak menghitung RFC terhapus di banner', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $active = monitoringPageRfc(['title' => 'RFC Banner Aktif Terhitung']);
    $deleted = monitoringPageRfc(['title' => 'RFC Banner Terhapus Tidak Dihitung']);
    $deleted->delete();

    $this->actingAs($manager);

    foreach (['anggota', 'rfc'] as $tab) {
        $this->get(route('change-manager.monitoring', ['tab' => $tab]))
            ->assertOk()
            ->assertSee('1 RFC disetujui tetapi belum didisposisikan')
            ->assertSee($active->title)
            ->assertDontSee($deleted->title);
    }

    Livewire::actingAs($manager)
        ->test(ReleaseTeamMonitoring::class)
        ->assertViewHas('unassignedCount', 1)
        ->assertViewHas('unassignedRfcs', fn ($rfcs): bool => $rfcs->pluck('id')->all() === [$active->id]);
});

it('menyembunyikan banner dari pengguna tanpa hak viewDisposition', function () {
    $dashboardOnly = monitoringPageUser([], ['rfc.assess_risk']);
    $unassigned = monitoringPageRfc(['title' => 'RFC Banner Tanpa Hak Disposisi']);

    $this->actingAs($dashboardOnly)
        ->get(route('change-manager.monitoring', ['tab' => 'anggota']))
        ->assertOk()
        ->assertDontSee('disetujui tetapi belum didisposisikan')
        ->assertDontSee($unassigned->title);

    Livewire::actingAs($dashboardOnly)
        ->test(ReleaseTeamMonitoring::class)
        ->assertViewHas('unassignedCount', 0)
        ->assertViewHas('unassignedRfcs', fn ($rfcs): bool => $rfcs->isEmpty());
});

it('mengalihkan rute lama ke rute kanonik dengan whitelist parameter dan menolak tanpa hak', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $requester = monitoringPageUser(['Pemohon']);
    $releaseTeam = monitoringPageUser(['Tim Rilis']);
    $admin = monitoringPageUser(['Super Admin']);

    $dispositionResponse = $this->actingAs($manager)->get(route('disposition.index', [
        'q' => 'Penerima 100%',
        'status' => 'bermasalah',
        'penerima' => '5',
        'periode' => '30',
        'urut' => 'oldest',
        'page' => '3',
        'tab' => 'assigned',
        'extra' => 'abaikan',
    ]));

    $dispositionResponse->assertStatus(302);

    $dispositionLocation = (string) $dispositionResponse->headers->get('Location');
    parse_str((string) parse_url($dispositionLocation, PHP_URL_QUERY), $dispositionQuery);

    expect(parse_url($dispositionLocation, PHP_URL_PATH))
        ->toBe(parse_url(route('change-manager.monitoring'), PHP_URL_PATH))
        ->and($dispositionQuery)->toEqual([
            'tab' => 'rfc',
            'rfc_q' => 'Penerima 100%',
            'rfc_status' => 'bermasalah',
            'rfc_penerima' => '5',
            'rfc_periode' => '30',
            'rfc_urut' => 'oldest',
        ]);

    $this->actingAs($manager)
        ->get(route('disposition.index', ['tab' => 'assigned']))
        ->assertRedirect(route('change-manager.monitoring', ['tab' => 'rfc']));

    $memberResponse = $this->actingAs($manager)->get(route('change-manager.release-team', [
        'q' => 'Anggota',
        'bagian' => 'Aplikasi',
        'status' => 'warning',
        'periode' => '7',
        'dari' => '2026-10-01',
        'sampai' => '2026-10-26',
        'urut' => 'received',
        'arah' => 'asc',
        'anggota' => '5',
        'page' => '2',
        'tab' => 'waiting',
        'extra' => 'abaikan',
    ]));

    $memberResponse->assertStatus(302);

    $memberLocation = (string) $memberResponse->headers->get('Location');
    parse_str((string) parse_url($memberLocation, PHP_URL_QUERY), $memberQuery);

    expect(parse_url($memberLocation, PHP_URL_PATH))
        ->toBe(parse_url(route('change-manager.monitoring'), PHP_URL_PATH))
        ->and($memberQuery)->toEqual([
            'tab' => 'anggota',
            'q' => 'Anggota',
            'bagian' => 'Aplikasi',
            'status' => 'warning',
            'periode' => '7',
            'dari' => '2026-10-01',
            'sampai' => '2026-10-26',
            'urut' => 'received',
            'arah' => 'asc',
            'anggota' => '5',
        ]);

    $this->actingAs($manager)
        ->get(route('change-manager.release-team', ['tab' => 'waiting']))
        ->assertRedirect(route('change-manager.monitoring', ['tab' => 'anggota']));

    foreach ([$requester, $releaseTeam, $admin] as $user) {
        $this->actingAs($user)
            ->get(route('disposition.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('change-manager.release-team'))
            ->assertForbidden();
    }

    auth()->logout();

    $this->get(route('disposition.index'))->assertRedirect(route('login'));
    $this->get(route('change-manager.release-team'))->assertRedirect(route('login'));

    Role::findByName('Change Manager')->syncPermissions(['rfc.assign_release']);
    $dispositionOnly = monitoringPageUser(['Change Manager']);

    $this->actingAs($dispositionOnly)
        ->get(route('change-manager.release-team'))
        ->assertForbidden();

    $dashboardOnly = monitoringPageUser([], ['rfc.assess_risk']);

    $this->actingAs($dashboardOnly)
        ->get(route('disposition.index'))
        ->assertForbidden();
});

it('memfilter tugas bermasalah memakai definisi bersama dan sama dengan tindak lanjut overview', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $member = monitoringPageMember('Anggota Bermasalah Filter');
    $now = now();

    $late = monitoringPageTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => $now->copy()->subDays(12),
        'scheduled_end' => $now->copy()->subDay(),
    ], ['title' => 'RFC Terlambat Filter']);

    monitoringPageTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => $now->copy()->subDays(2),
        'scheduled_end' => $now->copy(),
    ], ['title' => 'RFC Batas Terlambat Filter']);

    monitoringPageTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => $now->copy()->subDays(2),
        'scheduled_end' => $now->copy()->addDay(),
    ], ['title' => 'RFC Belum Terlambat Filter']);

    $waiting = monitoringPageTask($member, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(3),
        'scheduled_end' => null,
    ], ['title' => 'RFC Menunggu Ambang Filter']);

    monitoringPageTask($member, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(3)->addMinute(),
        'scheduled_end' => null,
    ], ['title' => 'RFC Menunggu Baru Filter']);

    $responded = monitoringPageTask($member, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(6),
        'scheduled_end' => null,
    ], ['title' => 'RFC Sudah Direspons Filter']);

    monitoringPageUpdate($responded, $member->user, 'estimate_set', $now->copy()->subDays(6)->addHour());

    $started = monitoringPageTask($member, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(6),
        'scheduled_end' => null,
    ], ['title' => 'RFC Sudah Dimulai Filter']);

    monitoringPageUpdate($started, $member->user, 'started', $now->copy()->subDays(6)->addHour());

    $nonResponseOnly = monitoringPageTask($member, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(6),
        'scheduled_end' => null,
    ], ['title' => 'RFC Progres Saja Filter']);

    monitoringPageUpdate($nonResponseOnly, $member->user, 'progress', $now->copy()->subDays(6)->addHour());

    monitoringPageTask($member, [
        'execution_status' => 'successful',
        'created_at' => $now->copy()->subDays(6),
        'executed_at' => $now->copy()->subDays(2),
        'scheduled_end' => $now->copy()->subDays(3),
    ], ['title' => 'RFC Selesai Terlambat Filter']);

    $expectedTaskIds = collect([$late->id, $waiting->id, $nonResponseOnly->id])
        ->map(fn (int $id): int => $id)
        ->sort()
        ->values()
        ->all();
    $expectedRfcIds = collect([$late->change_request_id, $waiting->change_request_id, $nonResponseOnly->change_request_id])
        ->map(fn (int $id): int => $id)
        ->sort()
        ->values()
        ->all();

    $service = app(ReleaseTeamMonitoringService::class);
    $filteredTaskIds = $service->applyProblematicFilter(
        ReleaseTask::query()->whereHas('changeRequest'),
        $now,
    )
        ->pluck('id')
        ->map(fn (int $id): int => $id)
        ->sort()
        ->values()
        ->all();

    $followUpTaskIds = collect(
        $service->overview($now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay(), $now)['follow_up_tasks']
    )
        ->pluck('task_id')
        ->map(fn (int $id): int => $id)
        ->sort()
        ->values()
        ->all();

    expect($filteredTaskIds)->toBe($followUpTaskIds)
        ->and($filteredTaskIds)->toBe($expectedTaskIds);

    $this->actingAs($manager);

    $indexRfcIds = collect(
        Livewire::test(DispositionIndex::class)
            ->set('status', 'bermasalah')
            ->viewData('tasks')
            ->items()
    )
        ->pluck('change_request_id')
        ->map(fn (int $id): int => $id)
        ->sort()
        ->values()
        ->all();

    expect($indexRfcIds)->toBe($expectedRfcIds);
});

it('menyediakan tautan drill-down dan chip filter yang dapat dihapus', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $member = monitoringPageMember('Anggota Drilldown Chip');

    $rolledBack = monitoringPageTask($member, [
        'execution_status' => 'rolled_back',
        'created_at' => now()->subDay(),
        'executed_at' => now()->subHour(),
        'scheduled_end' => now()->addDay(),
    ], ['title' => 'RFC Drilldown Anggota']);

    $overdueTask = monitoringPageTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => now()->subDays(2),
        'scheduled_end' => now()->subDay(),
    ], ['title' => 'RFC Drilldown Terlambat']);

    $this->actingAs($manager);

    foreach (['7' => '7', '30' => '30', '90' => '90', 'this_month' => 'this_month', 'last_month' => 'all', 'custom' => 'all'] as $period => $expectedPeriod) {
        Livewire::withQueryParams(['periode' => $period])
            ->test(ReleaseTeamMonitor::class)
            ->call('openMember', $member->id)
            ->assertSee('Lihat semua tugasnya')
            ->assertSee(route('change-manager.monitoring', [
                'tab' => 'rfc',
                'rfc_penerima' => (string) $member->id,
                'rfc_periode' => $expectedPeriod,
            ]));
    }

    Livewire::test(ReleaseTeamMonitor::class)
        ->assertSee('Lihat semua tugas bermasalah')
        ->assertSee(route('change-manager.monitoring', [
            'tab' => 'rfc',
            'rfc_status' => 'bermasalah',
        ]))
        ->assertSee(route('change-requests.show', $overdueTask->change_request_id));

    $filteredResponse = $this->get(route('change-manager.monitoring', [
        'tab' => 'rfc',
        'rfc_status' => 'bermasalah',
        'rfc_penerima' => (string) $member->id,
        'rfc_periode' => '30',
        'rfc_urut' => 'oldest',
    ]));

    $filteredResponse->assertOk()
        ->assertSee($overdueTask->changeRequest->title)
        ->assertDontSee($rolledBack->changeRequest->title)
        ->assertSee('Penerima: '.$member->name)
        ->assertSee('Status: Bermasalah')
        ->assertSee(route('change-manager.monitoring', [
            'tab' => 'anggota',
            'q' => $member->name,
        ]))
        ->assertSee(route('change-manager.monitoring', [
            'tab' => 'rfc',
            'rfc_status' => 'bermasalah',
            'rfc_periode' => '30',
            'rfc_urut' => 'oldest',
        ]))
        ->assertSee(route('change-manager.monitoring', [
            'tab' => 'rfc',
            'rfc_penerima' => (string) $member->id,
            'rfc_periode' => '30',
            'rfc_urut' => 'oldest',
        ]));

    $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))
        ->assertOk()
        ->assertDontSee('aria-label="Filter aktif"', false)
        ->assertDontSee('Status: Bermasalah');
});

it('memisahkan alias parameter URL kedua tab dan tautan tab menghapus filter', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $memberA = monitoringPageMember('Anggota Alias A');
    $memberB = monitoringPageMember('Anggota Alias B');
    $rfcA = monitoringPageRfc(['title' => 'RFC Alias Alpha', 'rfc_number' => 'RFC-MON-ALPHA']);
    $rfcB = monitoringPageRfc(['title' => 'RFC Alias Beta', 'rfc_number' => 'RFC-MON-BETA']);

    ReleaseTask::factory()->forRfc($rfcA)->assignedTo($memberA)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'pending',
        'created_at' => now(),
        'scheduled_end' => null,
    ]);

    ReleaseTask::factory()->forRfc($rfcB)->assignedTo($memberB)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'pending',
        'created_at' => now(),
        'scheduled_end' => null,
    ]);

    $this->actingAs($manager);

    $this->get(route('change-manager.monitoring', [
        'tab' => 'rfc',
        'rfc_q' => 'RFC-MON-ALPHA',
        'q' => 'Anggota Alias B',
    ]))
        ->assertOk()
        ->assertSee('RFC Alias Alpha')
        ->assertDontSee('RFC Alias Beta')
        ->assertSee('href="'.route('change-manager.monitoring', ['tab' => 'anggota']).'"', false)
        ->assertSee('href="'.route('change-manager.monitoring', ['tab' => 'rfc']).'"', false);

    $this->get(route('change-manager.monitoring', [
        'tab' => 'anggota',
        'q' => 'Anggota Alias A',
        'rfc_q' => 'RFC-MON-BETA',
    ]))
        ->assertOk()
        ->assertSee('Anggota Alias A')
        ->assertDontSee('Anggota Alias B');

    Livewire::withQueryParams(['rfc_q' => 'RFC-MON-ALPHA'])
        ->test(ReleaseTeamMonitor::class)
        ->assertSet('search', '');

    Livewire::withQueryParams(['q' => 'Anggota Alias A'])
        ->test(DispositionIndex::class)
        ->assertSet('search', '');
});

it('menyeragamkan label dan palet status tugas di kedua tab', function () {
    expect(ReleaseTaskStatus::options())->toBe([
        'pending' => 'Menunggu',
        'in_progress' => 'Dikerjakan',
        'successful' => 'Selesai',
        'rolled_back' => 'Belum Berhasil',
        'cancelled' => 'Dibatalkan',
    ])
        ->and(ReleaseTaskStatus::classes('rolled_back'))->toBe('bg-amber-100 text-amber-800')
        ->and(ReleaseTaskStatus::classes('rolled_back'))->not->toContain('rose')
        ->and(ReleaseTaskStatus::classes('in_progress'))->toBe('bg-blue-100 text-blue-700')
        ->and(ReleaseTaskStatus::classes('successful'))->toBe('bg-emerald-100 text-emerald-700')
        ->and(ReleaseTaskStatus::classes('pending'))->toBe('bg-amber-100 text-amber-700')
        ->and(ReleaseTaskStatus::classes('cancelled'))->toBe('bg-slate-100 text-slate-600');

    $manager = monitoringPageUser(['Change Manager']);
    $member = monitoringPageMember('Anggota Label Status');
    $rfc = monitoringPageRfc(['title' => 'RFC Label Status', 'rfc_number' => 'RFC-MON-LABEL']);

    ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'rolled_back',
        'created_at' => now()->subDay(),
        'executed_at' => now()->subHour(),
        'scheduled_end' => now()->addDay(),
    ]);

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitor::class)
        ->call('openMember', $member->id)
        ->assertSee('Belum Berhasil')
        ->assertSee('bg-amber-100 text-amber-800');

    $this->get(route('change-manager.monitoring', ['tab' => 'anggota']))
        ->assertOk()
        ->assertSee('Belum Berhasil')
        ->assertSee('title="dikembalikan (rollback)"', false);

    $this->get(route('change-manager.monitoring', [
        'tab' => 'rfc',
        'rfc_q' => 'RFC-MON-LABEL',
    ]))
        ->assertOk()
        ->assertSee('Belum Berhasil')
        ->assertSee('bg-amber-100 text-amber-800')
        ->assertDontSee('>Rollback<', false);
});

it('menyamakan jumlah lencana tugas bermasalah dengan baris tabel saat filter bermasalah dipilih', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $memberA = monitoringPageMember('Anggota Lencana A');
    $memberB = monitoringPageMember('Anggota Lencana B');
    $now = now();

    monitoringPageTask($memberA, [
        'execution_status' => 'in_progress',
        'created_at' => $now->copy()->subDays(2),
        'scheduled_end' => $now->copy()->subHour(),
    ], ['title' => 'RFC Lencana Terlambat']);

    monitoringPageTask($memberB, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(3),
        'scheduled_end' => null,
    ], ['title' => 'RFC Lencana Menunggu']);

    monitoringPageTask($memberA, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(200),
        'scheduled_end' => null,
    ], ['title' => 'RFC Lencana Lama']);

    monitoringPageTask($memberB, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDay(),
        'scheduled_end' => null,
    ], ['title' => 'RFC Bukan Bermasalah']);

    $responded = monitoringPageTask($memberA, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(5),
        'scheduled_end' => null,
    ], ['title' => 'RFC Sudah Direspons Lencana']);

    monitoringPageUpdate($responded, $memberA->user, 'estimate_set', $now->copy()->subDays(4));

    $completedLate = monitoringPageTask($memberB, [
        'execution_status' => 'successful',
        'created_at' => $now->copy()->subDays(6),
        'executed_at' => $now->copy()->subDays(2),
        'scheduled_end' => $now->copy()->subDays(3),
    ], ['title' => 'RFC Selesai Terlambat Lencana']);

    expect($completedLate->execution_status)->toBe('successful');

    $deletedRfc = monitoringPageRfc(['title' => 'RFC Lencana Terhapus']);
    ReleaseTask::factory()->forRfc($deletedRfc)->assignedTo($memberA)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'in_progress',
        'created_at' => $now->copy()->subDays(2),
        'scheduled_end' => $now->copy()->subHour(),
    ]);
    $deletedRfc->delete();

    $this->actingAs($manager);

    $wrapper = Livewire::test(ReleaseTeamMonitoring::class)
        ->assertViewHas('problematicTaskCount', 3)
        ->assertViewHas('problematicTasksHaveOverdue', true)
        ->assertSee('3 tugas bermasalah')
        ->assertSee(route('change-manager.monitoring', [
            'tab' => 'rfc',
            'rfc_status' => 'bermasalah',
        ]))
        ->assertSeeHtml('border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100');

    $badgeCount = $wrapper->viewData('problematicTaskCount');
    $filteredTasks = Livewire::test(DispositionIndex::class)
        ->set('status', 'bermasalah')
        ->viewData('tasks');

    expect($badgeCount)->toBe(3)
        ->and($filteredTasks->total())->toBe($badgeCount)
        ->and($filteredTasks->count())->toBe($badgeCount)
        ->and(
            collect($filteredTasks->items())
                ->pluck('changeRequest.title')
                ->sort()
                ->values()
                ->all()
        )->toBe([
            'RFC Lencana Lama',
            'RFC Lencana Menunggu',
            'RFC Lencana Terlambat',
        ]);
});

it('menampilkan lencana tugas bermasalah kuning saat hanya menunggu respons', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $member = monitoringPageMember('Anggota Lencana Kuning');

    monitoringPageTask($member, [
        'execution_status' => 'pending',
        'created_at' => now()->subDays(3),
        'scheduled_end' => null,
    ], ['title' => 'RFC Lencana Menunggu Saja']);

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitoring::class)
        ->assertViewHas('problematicTaskCount', 1)
        ->assertViewHas('problematicTasksHaveOverdue', false)
        ->assertSee('1 tugas bermasalah')
        ->assertSeeHtml('border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100')
        ->assertDontSeeHtml('border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100');
});

it('menyembunyikan lencana tugas bermasalah saat jumlahnya nol', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $member = monitoringPageMember('Anggota Tanpa Masalah');

    monitoringPageTask($member, [
        'execution_status' => 'pending',
        'created_at' => now()->subDay(),
        'scheduled_end' => null,
    ], ['title' => 'RFC Tanpa Masalah Lencana']);

    $this->actingAs($manager);

    Livewire::test(ReleaseTeamMonitoring::class)
        ->assertViewHas('problematicTaskCount', 0)
        ->assertViewHas('problematicTasksHaveOverdue', false)
        ->assertDontSee('tugas bermasalah');
});

it('tidak menampilkan atau menghitung lencana tugas bermasalah tanpa viewDisposition', function () {
    $dashboardOnly = monitoringPageUser([], ['rfc.assess_risk']);
    $member = monitoringPageMember('Anggota Lencana Tanpa Hak');

    monitoringPageTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => now()->subDays(2),
        'scheduled_end' => now()->subDay(),
    ], ['title' => 'RFC Lencana Tanpa Hak']);

    $this->actingAs($dashboardOnly);

    DB::flushQueryLog();
    DB::enableQueryLog();

    Livewire::test(ReleaseTeamMonitoring::class)
        ->assertViewHas('problematicTaskCount', 0)
        ->assertViewHas('problematicTasksHaveOverdue', false)
        ->assertDontSee('1 tugas bermasalah')
        ->assertDontSeeHtml('border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100');

    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();

    expect($queries->contains(fn (string $sql): bool => str_contains($sql, 'as overdue_count')))->toBeFalse();
});

it('menghitung lencana tugas bermasalah dengan satu query tetap saat data bertambah', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $member = monitoringPageMember('Anggota Lencana Query');
    $now = now();

    monitoringPageTask($member, [
        'execution_status' => 'pending',
        'created_at' => $now->copy()->subDays(3),
        'scheduled_end' => null,
    ], ['title' => 'RFC Lencana Query 0']);

    $service = app(ReleaseTeamMonitoringService::class);

    $countWithSingleQuery = function () use ($service, $now): array {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $summary = $service->problematicTaskSummary($now);
        $queries = collect(DB::getQueryLog());
        DB::disableQueryLog();

        return [$summary, $queries];
    };

    [$initialSummary, $initialQueries] = $countWithSingleQuery();

    expect($initialQueries)->toHaveCount(1)
        ->and($initialSummary)->toBe(['count' => 1, 'has_overdue' => false])
        ->and($initialQueries->first()['query'])->toContain('as overdue_count');

    foreach (range(1, 8) as $index) {
        $isOverdue = $index % 2 === 0;

        monitoringPageTask($member, [
            'execution_status' => $isOverdue ? 'in_progress' : 'pending',
            'created_at' => $now->copy()->subDays(4),
            'scheduled_end' => $isOverdue ? $now->copy()->subDay() : null,
        ], ['title' => 'RFC Lencana Query '.$index]);
    }

    [$grownSummary, $grownQueries] = $countWithSingleQuery();

    expect($grownQueries)->toHaveCount(1)
        ->and($grownSummary)->toBe(['count' => 9, 'has_overdue' => true])
        ->and($grownQueries->first()['query'])->toContain('as overdue_count');
});

it('menampilkan waktu pembaruan aplikasi tanpa polling di kedua tab', function () {
    Carbon::setTestNow(Carbon::create(2026, 10, 26, 7, 5, 0, 'UTC'));
    $manager = monitoringPageUser(['Change Manager']);

    $this->actingAs($manager);

    foreach (['anggota', 'rfc'] as $tab) {
        $this->get(route('change-manager.monitoring', ['tab' => $tab]))
            ->assertOk()
            ->assertSee('Diperbarui 14.05')
            ->assertSee('Muat ulang')
            ->assertDontSee('wire:poll');
    }
});

it('memuat ulang data kedua tab lewat aksi Livewire biasa', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $member = monitoringPageMember('Anggota Muat Ulang');

    $this->actingAs($manager);

    $index = Livewire::test(DispositionIndex::class)
        ->assertDontSee('RFC Muat Ulang Per RFC');

    monitoringPageTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => now()->subDays(2),
        'scheduled_end' => now()->addDay(),
    ], ['title' => 'RFC Muat Ulang Per RFC']);

    $index->call('refreshData')
        ->assertSee('RFC Muat Ulang Per RFC');

    $monitor = Livewire::test(ReleaseTeamMonitor::class)
        ->assertViewHas('followUpTotal', 0)
        ->assertDontSee('RFC Muat Ulang Anggota');

    monitoringPageTask($member, [
        'execution_status' => 'in_progress',
        'created_at' => now()->subDays(2),
        'scheduled_end' => now()->subDay(),
    ], ['title' => 'RFC Muat Ulang Anggota']);

    Carbon::setTestNow(Carbon::create(2026, 10, 26, 15, 7, 0, 'Asia/Jakarta'));

    $monitor->call('refreshData')
        ->assertViewHas('followUpTotal', 1)
        ->assertSee('RFC Muat Ulang Anggota')
        ->assertSee('Diperbarui 15.07');
});

it('menampilkan satu menu Pemantauan Tim Rilis dan aktif di halaman penugasan', function () {
    $manager = monitoringPageUser(['Change Manager']);
    $requester = monitoringPageUser(['Pemohon']);
    $releaseTeam = monitoringPageUser(['Tim Rilis']);
    $admin = monitoringPageUser(['Super Admin']);
    $rfc = monitoringPageRfc(['title' => 'RFC Sidebar Penugasan']);

    $html = $this->actingAs($manager)
        ->get(route('change-manager.monitoring'))
        ->assertOk()
        ->getContent();

    $sidebar = monitoringPageSidebar($html);

    expect(substr_count($sidebar, 'href="'.route('change-manager.monitoring').'"'))->toBe(1)
        ->and($sidebar)->toContain('Pemantauan Tim Rilis')
        ->and($sidebar)->not->toContain('Ringkasan Disposisi')
        ->and($sidebar)->not->toContain('Pantau Tim Rilis')
        ->and(monitoringPageSidebarActive($html, route('change-manager.monitoring')))->toBeTrue()
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1);

    $assignHtml = $this->actingAs($manager)
        ->get(route('disposition.assign', $rfc))
        ->assertOk()
        ->getContent();

    expect(monitoringPageSidebarActive($assignHtml, route('change-manager.monitoring')))->toBeTrue()
        ->and(substr_count($assignHtml, 'aria-current="page"'))->toBe(1);

    foreach ([$requester, $releaseTeam, $admin] as $user) {
        $hiddenSidebar = monitoringPageSidebar(
            $this->actingAs($user)
                ->get(route('notifications.index'))
                ->assertOk()
                ->getContent()
        );

        expect($hiddenSidebar)->not->toContain('Pemantauan Tim Rilis');
    }
});
