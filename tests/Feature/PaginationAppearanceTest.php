<?php

use App\Enums\RfcStatus;
use App\Livewire\ChangeRequests\DeletionHistory;
use App\Livewire\ChangeRequests\ListChangeRequests;
use App\Livewire\DashboardBanners\Index as DashboardBannerIndex;
use App\Livewire\Disposition\Index as DispositionIndex;
use App\Livewire\Notifications;
use App\Livewire\SuperAdmin\AccountAuditLog;
use App\Livewire\SuperAdmin\Opds;
use App\Livewire\SuperAdmin\Users;
use App\Models\ChangeRequest;
use App\Models\Opd;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Notifications\RfcCommentNotification;
use App\Notifications\RfcStatusChangedNotification;
use App\Services\DashboardBannerService;
use App\Services\RfcDeletionService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function paginationTestUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

/**
 * @return array<int, string>
 */
function paginationTestNavs(string $html): array
{
    preg_match_all('/<nav role="navigation" aria-label="Navigasi halaman".*?<\/nav>/s', $html, $matches);

    return $matches[0] ?? [];
}

function paginationTestPlainText(string $html): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return trim((string) preg_replace('/\s+/', ' ', $text));
}

function paginationTestAssertPage(string $html, string $summary, bool $summaryInNav = true): void
{
    expect($html)->not->toContain('Showing')
        ->and($html)->not->toContain('results')
        ->and(substr_count($html, 'Menampilkan'))->toBe(1)
        ->and(paginationTestPlainText($html))->toContain($summary);

    $navs = paginationTestNavs($html);

    expect($navs)->toHaveCount(1)
        ->and($navs[0])->not->toContain('dark:')
        ->and($navs[0])->toContain('border-blue-200')
        ->and($navs[0])->toContain('bg-white')
        ->and($navs[0])->toContain('text-blue-700')
        ->and($navs[0])->toContain('hover:bg-blue-50')
        ->and($navs[0])->toContain('focus-visible:ring-2')
        ->and($navs[0])->toContain('aria-current="page"')
        ->and($navs[0])->toContain('bg-blue-600')
        ->and($navs[0])->toContain('text-white')
        ->and($navs[0])->toContain('aria-disabled="true"')
        ->and($navs[0])->toContain('cursor-not-allowed')
        ->and($navs[0])->toContain('bg-slate-50')
        ->and($navs[0])->toContain('text-slate-300');

    if ($summaryInNav) {
        expect(paginationTestPlainText($navs[0]))->toContain($summary);
    } else {
        expect($navs[0])->not->toContain('Menampilkan');
    }
}

it('menampilkan paginasi biru tanpa teks Inggris dan tanpa ringkasan ganda di daftar RFC', function () {
    $pemohon = paginationTestUser('Pemohon');

    ChangeRequest::factory()->count(11)->create([
        'submitted_by_id' => $pemohon->id,
        'created_by_id' => $pemohon->id,
    ]);

    $component = Livewire::actingAs($pemohon)->test(ListChangeRequests::class);

    paginationTestAssertPage($component->html(), 'Menampilkan 1–10 dari 11 RFC', false);

    $component->call('gotoPage', 2);

    paginationTestAssertPage($component->html(), 'Menampilkan 11–11 dari 11 RFC', false);
});

it('menampilkan paginasi biru tanpa ringkasan ganda di riwayat penghapusan', function () {
    $pemohon = paginationTestUser('Pemohon');
    $staff = paginationTestUser('Change Manager');

    ChangeRequest::factory()->count(11)->create([
        'submitted_by_id' => $pemohon->id,
        'created_by_id' => $pemohon->id,
        'status' => RfcStatus::DRAFT->value,
    ])->each(fn (ChangeRequest $rfc) => RfcDeletionService::delete($rfc, $pemohon, 'Alasan penghapusan uji.'));

    $component = Livewire::actingAs($staff)->test(DeletionHistory::class);

    paginationTestAssertPage($component->html(), 'Menampilkan 10 dari 11 RFC terhapus.', false);

    $component->call('gotoPage', 2);

    paginationTestAssertPage($component->html(), 'Menampilkan 1 dari 11 RFC terhapus.', false);
});

it('menampilkan paginasi biru dan ringkasan sekali di audit log akun', function () {
    $admin = paginationTestUser('Super Admin');

    for ($i = 0; $i < 21; $i++) {
        activity('auth')->log('Login berhasil '.$i);
    }

    $component = Livewire::actingAs($admin)->test(AccountAuditLog::class);

    paginationTestAssertPage($component->html(), 'Menampilkan 1–20 dari 21 data');

    $component->call('gotoPage', 2);

    paginationTestAssertPage($component->html(), 'Menampilkan 21–21 dari 21 data');
});

it('menampilkan paginasi biru dan ringkasan sekali di kelola pengguna', function () {
    $admin = paginationTestUser('Super Admin');

    User::factory()->count(15)->create();

    $component = Livewire::actingAs($admin)->test(Users::class);

    paginationTestAssertPage($component->html(), 'Menampilkan 1–15 dari 16 data');

    $component->call('gotoPage', 2);

    paginationTestAssertPage($component->html(), 'Menampilkan 16–16 dari 16 data');
});

it('menampilkan paginasi biru dan ringkasan sekali di kelola OPD', function () {
    $admin = paginationTestUser('Super Admin');

    Opd::factory()->count(16)->create();

    $component = Livewire::actingAs($admin)->test(Opds::class);

    paginationTestAssertPage($component->html(), 'Menampilkan 1–15 dari 16 data');

    $component->call('gotoPage', 2);

    paginationTestAssertPage($component->html(), 'Menampilkan 16–16 dari 16 data');
});

it('menampilkan satu ringkasan untuk setiap paginasi terpisah di notifikasi', function () {
    $pemohon = paginationTestUser('Pemohon');
    $cm = paginationTestUser('Change Manager');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $pemohon->id,
        'created_by_id' => $pemohon->id,
    ]);

    for ($i = 0; $i < 11; $i++) {
        $pemohon->notify(new RfcCommentNotification($rfc, $cm));
        $pemohon->notify(new RfcStatusChangedNotification($rfc, RfcStatus::APPROVED));
    }

    $component = Livewire::actingAs($pemohon)->test(Notifications::class);

    $assertTwoPaginations = function (string $html, string $firstSummary, string $secondSummary): void {
        expect($html)->not->toContain('Showing')
            ->and($html)->not->toContain('results')
            ->and(substr_count($html, 'Menampilkan'))->toBe(2);

        $navs = paginationTestNavs($html);

        expect($navs)->toHaveCount(2)
            ->and(paginationTestPlainText($navs[0]))->toContain($firstSummary)
            ->and(paginationTestPlainText($navs[1]))->toContain($secondSummary);

        foreach ($navs as $nav) {
            expect($nav)->not->toContain('dark:')
                ->and($nav)->toContain('aria-current="page"')
                ->and($nav)->toContain('bg-blue-600')
                ->and($nav)->toContain('text-white');
        }
    };

    $assertTwoPaginations(
        $component->html(),
        'Menampilkan 1–10 dari 11 data',
        'Menampilkan 1–10 dari 11 data',
    );

    $component->call('gotoPage', 2, 'diskusiPage');

    $assertTwoPaginations(
        $component->html(),
        'Menampilkan 11–11 dari 11 data',
        'Menampilkan 1–10 dari 11 data',
    );

    $component->call('gotoPage', 2, 'lainnyaPage');

    $assertTwoPaginations(
        $component->html(),
        'Menampilkan 11–11 dari 11 data',
        'Menampilkan 11–11 dari 11 data',
    );
});

it('menampilkan paginasi biru dan ringkasan standar sekali di disposisi', function () {
    $manager = paginationTestUser('Change Manager');
    $pemohon = paginationTestUser('Pemohon');
    $memberUser = paginationTestUser('Tim Rilis');
    $member = ReleaseTeamMember::factory()->create([
        'user_id' => $memberUser->id,
        'name' => $memberUser->name,
        'is_active' => true,
    ]);

    for ($i = 0; $i < 11; $i++) {
        $rfc = ChangeRequest::factory()->create([
            'submitted_by_id' => $pemohon->id,
            'created_by_id' => $pemohon->id,
            'status' => RfcStatus::APPROVED->value,
        ]);

        ReleaseTask::factory()
            ->forRfc($rfc)
            ->assignedTo($member)
            ->create([
                'assigned_by_id' => $manager->id,
                'execution_status' => 'in_progress',
                'scheduled_start' => now()->subDay(),
                'scheduled_end' => now()->addDay(),
                'executed_at' => null,
            ]);
    }

    $component = Livewire::actingAs($manager)->test(DispositionIndex::class);

    paginationTestAssertPage($component->html(), 'Menampilkan 1–10 dari 11 data');

    $component->call('gotoPage', 2);

    paginationTestAssertPage($component->html(), 'Menampilkan 11–11 dari 11 data');
});

it('menampilkan paginasi biru dan ringkasan sekali di kelola banner', function () {
    Storage::fake('local');

    $manager = paginationTestUser('Change Manager');

    for ($i = 1; $i <= 11; $i++) {
        app(DashboardBannerService::class)->create($manager, [
            'template' => DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
            'title' => 'Banner Uji '.$i,
            'description' => 'Deskripsi banner uji '.$i,
            'background_color' => '#1D4ED8',
            'text_color' => '#FFFFFF',
            'audiences' => ['jaringan'],
        ]);
    }

    $component = Livewire::actingAs($manager)->test(DashboardBannerIndex::class);

    paginationTestAssertPage($component->html(), 'Menampilkan 1–10 dari 11 data');

    $component->call('gotoPage', 2);

    paginationTestAssertPage($component->html(), 'Menampilkan 11–11 dari 11 data');
});
