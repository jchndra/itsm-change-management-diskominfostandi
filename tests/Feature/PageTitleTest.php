<?php

use App\Enums\ImplementationResult;
use App\Enums\RfcStatus;
use App\Models\ChangeRequest;
use App\Models\ChangeRequestImplementation;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array{
 *     users: array<string, User>,
 *     targetUser: User,
 *     submitted: ChangeRequest,
 *     draft: ChangeRequest,
 *     approved: ChangeRequest,
 *     inProgress: ChangeRequest,
 *     implemented: ChangeRequest,
 *     deleted: ChangeRequest
 * }
 */
function pageTitleFixtures(): array
{
    $requester = User::factory()->create(['is_active' => true]);
    $requester->assignRole('Pemohon');

    $changeManager = User::factory()->create(['is_active' => true]);
    $changeManager->assignRole('Change Manager');

    $releaseTeam = User::factory()->create(['is_active' => true]);
    $releaseTeam->assignRole('Tim Rilis');

    $member = ReleaseTeamMember::factory()->create([
        'user_id' => $releaseTeam->id,
        'role_title' => 'Aplikasi',
        'team_group' => 'aplikasi',
        'is_active' => true,
    ]);

    $superAdmin = User::factory()->create(['is_active' => true]);
    $superAdmin->assignRole('Super Admin');

    $targetUser = User::factory()->create(['is_active' => true]);

    $submitted = ChangeRequest::factory()->create([
        'rfc_number' => 'RFC-TITLE-0001',
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::SUBMITTED->value,
    ]);

    $draft = ChangeRequest::factory()->create([
        'rfc_number' => 'RFC-TITLE-0002',
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::DRAFT->value,
    ]);

    $approved = ChangeRequest::factory()->create([
        'rfc_number' => 'RFC-TITLE-0003',
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::APPROVED->value,
    ]);

    $inProgress = ChangeRequest::factory()->create([
        'rfc_number' => 'RFC-TITLE-0004',
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::IN_PROGRESS->value,
    ]);

    ReleaseTask::factory()->create([
        'change_request_id' => $inProgress->id,
        'release_team_member_id' => $member->id,
        'assigned_by_id' => $changeManager->id,
        'execution_status' => 'in_progress',
        'estimated_days' => 5,
    ]);

    $implemented = ChangeRequest::factory()->create([
        'rfc_number' => 'RFC-TITLE-0005',
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::IMPLEMENTED->value,
    ]);

    ChangeRequestImplementation::create([
        'change_request_id' => $implemented->id,
        'recorded_by_id' => $releaseTeam->id,
        'implementation_result' => ImplementationResult::SUCCESS->value,
        'started_at' => now()->subHour(),
        'finished_at' => now(),
        'executor_name' => 'Tim Rilis',
        'report_source' => 'Laporan tertulis',
        'summary' => 'Implementasi selesai.',
        'test_results' => 'Pengujian lulus.',
    ]);

    $deleted = ChangeRequest::factory()->create([
        'rfc_number' => 'RFC-TITLE-0006',
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::DRAFT->value,
    ]);
    $deleted->delete();

    return [
        'users' => [
            'Pemohon' => $requester,
            'Change Manager' => $changeManager,
            'Tim Rilis' => $releaseTeam,
            'Super Admin' => $superAdmin,
        ],
        'targetUser' => $targetUser,
        'submitted' => $submitted,
        'draft' => $draft,
        'approved' => $approved,
        'inProgress' => $inProgress,
        'implemented' => $implemented,
        'deleted' => $deleted,
    ];
}

/**
 * @param  array<string, mixed>  $fixtures
 * @return array<int, string>
 */
function pageTitleUrls(string $role, array $fixtures): array
{
    return match ($role) {
        'Pemohon' => [
            route('requester.dashboard'),
            route('profile.show'),
            route('notifications.index'),
            route('change-requests.index'),
            route('change-requests.create'),
            route('change-requests.deletions.index'),
            route('change-requests.show', $fixtures['submitted']),
            route('change-requests.edit', $fixtures['draft']),
            route('change-requests.deletions.show', $fixtures['deleted']),
        ],
        'Change Manager' => [
            route('change-manager.dashboard'),
            route('change-manager.monitoring', ['tab' => 'anggota']),
            route('release-calendar.index'),
            route('change-manager.monitoring', ['tab' => 'rfc']),
            route('disposition.assign', $fixtures['approved']),
            route('dashboard-banners.index'),
            route('profile.show'),
            route('notifications.index'),
            route('change-requests.index'),
            route('change-requests.deletions.index'),
            route('change-requests.deletions.show', $fixtures['deleted']),
            route('change-requests.show', $fixtures['submitted']),
            route('change-requests.cm-review', $fixtures['submitted']),
            route('change-requests.assess-risk', $fixtures['submitted']),
            route('change-requests.record-decision', $fixtures['submitted']),
            route('change-requests.reject', $fixtures['approved']),
            route('change-requests.evaluate-and-close', $fixtures['implemented']),
        ],
        'Tim Rilis' => [
            route('release-team.dashboard'),
            route('release-calendar.index'),
            route('dashboard-banners.index'),
            route('profile.show'),
            route('notifications.index'),
            route('change-requests.index'),
            route('change-requests.show', $fixtures['inProgress']),
            route('change-requests.implement', $fixtures['inProgress']),
        ],
        'Super Admin' => [
            route('super-admin.dashboard'),
            route('super-admin.users.index'),
            route('super-admin.users.show', $fixtures['targetUser']),
            route('super-admin.audit-log.index'),
            route('super-admin.roles.index'),
            route('super-admin.opds.index'),
            route('profile.show'),
            route('notifications.index'),
        ],
    };
}

dataset('peran halaman aplikasi', [
    'Pemohon' => ['Pemohon'],
    'Change Manager' => ['Change Manager'],
    'Tim Rilis' => ['Tim Rilis'],
    'Super Admin' => ['Super Admin'],
]);

it('menampilkan judul tab sesuai nama halaman tanpa akhiran ITSM di semua halaman yang dapat dibuka peran', function (string $role) {
    $fixtures = pageTitleFixtures();

    $this->actingAs($fixtures['users'][$role]);

    foreach (pageTitleUrls($role, $fixtures) as $url) {
        $response = $this->get($url)->assertOk();

        preg_match('/<title>(.*?)<\/title>/s', $response->getContent(), $matches);
        $title = $matches[1] ?? '';

        expect($title)->not->toBe('');
        expect($title)->not->toContain(' — ITSM', "Halaman {$url} memiliki judul tab: {$title}");
        expect($title)->not->toContain('Laravel');
    }
})->with('peran halaman aplikasi');

it('menampilkan judul tab yang tepat untuk dashboard dan daftar RFC Tim Rilis', function (string $role, string $routeName, string $expectedTitle) {
    $fixtures = pageTitleFixtures();

    $this->actingAs($fixtures['users'][$role])
        ->get(route($routeName))
        ->assertOk()
        ->assertSeeHtml("<title>{$expectedTitle}</title>");
})->with([
    'dashboard Pemohon' => ['Pemohon', 'requester.dashboard', 'Dashboard'],
    'dashboard Change Manager' => ['Change Manager', 'change-manager.dashboard', 'Dashboard'],
    'dashboard Tim Rilis' => ['Tim Rilis', 'release-team.dashboard', 'Dashboard'],
    'daftar RFC Tim Rilis' => ['Tim Rilis', 'change-requests.index', 'Tugas Saya'],
    'dashboard Super Admin' => ['Super Admin', 'super-admin.dashboard', 'Ringkasan Akun'],
]);

it('menampilkan judul tab Pemantauan Tim Rilis pada kedua tab', function (string $tab) {
    $fixtures = pageTitleFixtures();

    $this->actingAs($fixtures['users']['Change Manager'])
        ->get(route('change-manager.monitoring', ['tab' => $tab]))
        ->assertOk()
        ->assertSeeHtml('<title>Pemantauan Tim Rilis</title>');
})->with([
    'tab anggota' => ['anggota'],
    'tab rfc' => ['rfc'],
]);

it('menampilkan judul tab Profil Saya pada halaman profil', function () {
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole('Pemohon');

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertSeeHtml('<title>Profil Saya</title>');
});

it('menampilkan judul tab ITSM – Manajemen Perubahan Kota Bekasi pada halaman login', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSeeHtml('<title>ITSM – Manajemen Perubahan Kota Bekasi</title>')
        ->assertDontSeeHtml('<title>ITSM – Manajemen Perubahan Kota Bekasi — ITSM</title>')
        ->assertDontSeeHtml('<title>Masuk — ITSM</title>');
});

it('menampilkan nomor RFC pada judul tab halaman detail RFC', function () {
    $requester = User::factory()->create(['is_active' => true]);
    $requester->assignRole('Pemohon');

    $rfc = ChangeRequest::factory()->create([
        'rfc_number' => 'RFC-TITLE-DETAIL',
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::SUBMITTED->value,
    ]);

    $this->actingAs($requester)
        ->get(route('change-requests.show', $rfc))
        ->assertOk()
        ->assertSeeHtml('<title>Detail RFC - RFC-TITLE-DETAIL</title>');
});

it('meng-escape tanda & pada judul halaman evaluasi dan penutupan RFC', function () {
    $requester = User::factory()->create(['is_active' => true]);
    $requester->assignRole('Pemohon');

    $changeManager = User::factory()->create(['is_active' => true]);
    $changeManager->assignRole('Change Manager');

    $rfc = ChangeRequest::factory()->create([
        'rfc_number' => 'RFC-TITLE-ESCAPE',
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::IMPLEMENTED->value,
    ]);

    ChangeRequestImplementation::create([
        'change_request_id' => $rfc->id,
        'recorded_by_id' => $requester->id,
        'implementation_result' => ImplementationResult::SUCCESS->value,
        'started_at' => now()->subHour(),
        'finished_at' => now(),
        'executor_name' => 'Tim Rilis',
        'report_source' => 'Laporan tertulis',
        'summary' => 'Implementasi selesai.',
        'test_results' => 'Pengujian lulus.',
    ]);

    $this->actingAs($changeManager)
        ->get(route('change-requests.evaluate-and-close', $rfc))
        ->assertOk()
        ->assertSeeHtml('<title>Evaluasi &amp; Tutup RFC - RFC-TITLE-ESCAPE</title>')
        ->assertDontSeeHtml('<title>Evaluasi & Tutup RFC - RFC-TITLE-ESCAPE</title>');
});

it('menampilkan judul kosong saat judul halaman tidak tersedia', function (string $template) {
    $html = Blade::render($template);

    expect($html)->toContain('<title></title>');
    expect($html)->not->toContain('ITSM');
})->with([
    'tanpa atribut' => ['<x-app-title />'],
    'string kosong' => ['<x-app-title title="" />'],
    'spasi saja' => ['<x-app-title title="   " />'],
]);
