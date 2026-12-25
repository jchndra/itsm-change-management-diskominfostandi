<?php

use App\Enums\DecisionStatus;
use App\Enums\RfcStatus;
use App\Exceptions\RfcDispositionException;
use App\Livewire\ChangeRequests\ReviewByChangeManager;
use App\Livewire\ChangeRequests\ShowChangeRequest;
use App\Livewire\Disposition\Assign;
use App\Livewire\Disposition\Index;
use App\Models\Authority;
use App\Models\ChangeRequest;
use App\Models\Decision;
use App\Models\Opd;
use App\Models\ReleaseTask;
use App\Models\ReleaseTaskUpdate;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Notifications\RfcDispositionNotification;
use App\Services\RfcDispositionService;
use App\Services\RfcHistoryService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

/**
 * @param  array<int, string>  $roles
 * @param  array<string, mixed>  $attributes
 */
function dispositionUser(array $roles = [], array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['is_active' => true], $attributes));

    if ($roles !== []) {
        $user->assignRole($roles);
    }

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function dispositionMember(User $user, array $attributes = []): ReleaseTeamMember
{
    return ReleaseTeamMember::factory()->create(array_merge([
        'user_id' => $user->id,
        'name' => $user->name,
        'is_active' => true,
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function dispositionRfc(User $requester, array $attributes = []): ChangeRequest
{
    return ChangeRequest::factory()->create(array_merge([
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::APPROVED->value,
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function dispositionTask(
    User $manager,
    User $requester,
    ReleaseTeamMember $member,
    array $attributes = [],
): ReleaseTask {
    $rfc = dispositionRfc($requester);

    return ReleaseTask::factory()
        ->forRfc($rfc)
        ->assignedTo($member)
        ->create(array_merge([
            'assigned_by_id' => $manager->id,
            'execution_status' => 'in_progress',
            'scheduled_start' => now()->subDay(),
            'scheduled_end' => now()->addDay(),
            'executed_at' => null,
        ], $attributes));
}

function dispositionApprovedDecision(ChangeRequest $rfc, User $recorder, ?Carbon $date = null): Decision
{
    $authority = Authority::factory()->create();

    return Decision::create([
        'change_request_id' => $rfc->id,
        'authority_id' => $authority->id,
        'recorded_by_id' => $recorder->id,
        'snapshot_authority_name' => $authority->name,
        'snapshot_authority_position' => $authority->position,
        'decision_status' => DecisionStatus::APPROVED->value,
        'decision_date' => $date ?? now(),
        'reason' => 'Keputusan persetujuan untuk pengujian disposisi.',
    ]);
}

function dispositionSidebarHtml(string $html): string
{
    $start = strpos($html, '<aside');
    $end = strpos($html, '</aside>');

    return $start === false || $end === false
        ? ''
        : substr($html, $start, $end - $start);
}

function dispositionSidebarActive(string $html, string $url): bool
{
    return (bool) preg_match(
        '/<a href="'.preg_quote($url, '/').'"[^>]*aria-current="page"/',
        $html
    );
}

/**
 * @return array<int, array<int, string>>
 */
function dispositionCsvRows(string $content): array
{
    $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);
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

it('menolak Pemohon, Super Admin, dan Tim Rilis di halaman disposisi serta mengizinkan Change Manager', function () {
    $requester = dispositionUser(['Pemohon']);
    $admin = dispositionUser(['Super Admin']);
    $releaseTeam = dispositionUser(['Tim Rilis']);
    $manager = dispositionUser(['Change Manager']);

    $rfc = dispositionRfc($requester);

    foreach ([$requester, $admin, $releaseTeam] as $user) {
        $this->actingAs($user);

        $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))->assertForbidden();
        $this->get(route('disposition.assign', $rfc))->assertForbidden();

        Livewire::actingAs($user)
            ->test(Assign::class, ['rfc' => $rfc])
            ->assertForbidden();
    }

    $this->actingAs($manager);

    $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))->assertOk();
    $this->get(route('disposition.assign', $rfc))->assertOk();

    Livewire::actingAs($manager)
        ->test(Assign::class, ['rfc' => $rfc])
        ->assertOk();
});

it('menyembunyikan peran anggota pada pilihan penerima disposisi', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Tim Rilis Uji']),
        ['role_title' => 'Pusat Data'],
    );
    $rfc = dispositionRfc($requester);

    $this->actingAs($manager)
        ->get(route('disposition.assign', $rfc))
        ->assertOk()
        ->assertSee($member->name)
        ->assertDontSee('Pusat Data');
});

it('mengalihkan tamu ke login dari halaman disposisi', function () {
    $requester = dispositionUser(['Pemohon']);
    $rfc = dispositionRfc($requester);

    $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))->assertRedirect(route('login'));
    $this->get(route('disposition.assign', $rfc))->assertRedirect(route('login'));
});

it('menolak request Livewire lanjutan ketika pengguna kehilangan hak', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $admin = dispositionUser(['Super Admin']);

    $rfc = dispositionRfc($requester);

    $this->actingAs($manager);
    $index = Livewire::test(Index::class)->assertOk();
    $assign = Livewire::test(Assign::class, ['rfc' => $rfc])->assertOk();

    $this->actingAs($requester);
    $index->call('filterByStatus', 'pending')->assertForbidden();

    $this->actingAs($admin);
    $assign->refresh()->assertForbidden();
});

it('menampilkan hanya RFC yang sudah didisposisikan di tab Per RFC', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $opd = Opd::factory()->create(['name' => 'Dinas Pengujian Disposisi']);
    $requester->update(['name' => 'Pemohon Disposisi', 'opd_id' => $opd->id]);

    $releaseUser = dispositionUser(['Tim Rilis'], ['name' => 'Anggota Penerima']);
    $member = dispositionMember($releaseUser);

    $waiting = dispositionRfc($requester, [
        'title' => 'RFC Menunggu Disposisi Unik',
        'change_type' => 'emergency',
    ]);
    dispositionApprovedDecision($waiting, $manager, Carbon::parse('2026-10-20 09:00:00'));

    $alreadyAssigned = dispositionRfc($requester, ['title' => 'RFC Sudah Disposisi Unik']);
    ReleaseTask::factory()->forRfc($alreadyAssigned)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
        'created_at' => Carbon::parse('2026-10-20 09:00:00'),
    ]);

    $draft = dispositionRfc($requester, [
        'title' => 'RFC Draft Unik',
        'status' => RfcStatus::DRAFT->value,
    ]);
    $submitted = dispositionRfc($requester, [
        'title' => 'RFC Diajukan Unik',
        'status' => RfcStatus::SUBMITTED->value,
    ]);
    $deleted = dispositionRfc($requester, ['title' => 'RFC Terhapus Unik']);
    $deleted->delete();

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->assertOk()
        ->assertSee($alreadyAssigned->title)
        ->assertSee('Dinas Pengujian Disposisi')
        ->assertSee('Anggota Penerima')
        ->assertSee('20 Okt 2026')
        ->assertDontSee($waiting->title)
        ->assertDontSee($draft->title)
        ->assertDontSee($submitted->title)
        ->assertDontSee($deleted->title)
        ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 1)
        ->assertViewHas('tasks', function ($paginator) use ($alreadyAssigned): bool {
            return collect($paginator->items())->pluck('change_request_id')->all() === [$alreadyAssigned->id];
        });
});

it('menyaring daftar disposisi berdasarkan pemohon dan penerima', function () {
    $manager = dispositionUser(['Change Manager']);
    $budi = dispositionUser(['Pemohon'], ['name' => 'Budi Pemohon Saringan']);
    $siti = dispositionUser(['Pemohon'], ['name' => 'Siti Pemohon Saringan']);

    $target = dispositionRfc($budi, ['title' => 'RFC Target Saringan Disposisi']);
    $other = dispositionRfc($siti, ['title' => 'RFC Lain Saringan Disposisi']);

    $targetMember = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Penerima Target Saringan']));
    $otherMember = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Penerima Lain Saringan']));
    $recipientUser = dispositionUser(['Tim Rilis'], ['name' => 'Penerima Saringan Unik']);
    $member = dispositionMember($recipientUser);
    $assigned = dispositionRfc($siti, ['title' => 'RFC Penerima Saringan Disposisi']);

    foreach ([[$target, $targetMember], [$other, $otherMember], [$assigned, $member]] as [$rfc, $recipient]) {
        ReleaseTask::factory()->forRfc($rfc)->assignedTo($recipient)->create([
            'assigned_by_id' => $manager->id,
        ]);
    }

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->set('search', 'Budi Pemohon Saringan')
        ->assertSee($target->title)
        ->assertDontSee($other->title)
        ->assertDontSee($assigned->title)
        ->assertViewHas('tasks', fn ($paginator): bool => collect($paginator->items())->pluck('change_request_id')->all() === [$target->id]);

    Livewire::test(Index::class)
        ->set('search', 'Penerima Saringan Unik')
        ->assertSee($assigned->title)
        ->assertDontSee($target->title)
        ->assertDontSee($other->title)
        ->assertViewHas('tasks', fn ($paginator): bool => collect($paginator->items())->pluck('change_request_id')->all() === [$assigned->id]);
});

it('menampilkan keadaan kosong saat pencarian disposisi tidak menemukan hasil', function () {
    $manager = dispositionUser(['Change Manager']);
    $pemohon = dispositionUser(['Pemohon']);

    $assigned = dispositionRfc($pemohon, ['title' => 'RFC Didisposisi Saringan Kosong']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));
    ReleaseTask::factory()->forRfc($assigned)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
    ]);

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->set('search', 'kata-kunci-tanpa-hasil-disposisi')
        ->assertSee('Tidak ada hasil sesuai filter')
        ->assertDontSee('Belum ada RFC yang didisposisikan')
        ->assertDontSee($assigned->title);
});

it('menyimpan disposisi untuk penerima yang dipilih tanpa mengubah status RFC', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $otherRequester = dispositionUser(['Pemohon']);

    $firstUser = dispositionUser(['Tim Rilis'], ['name' => 'Penerima Pertama']);
    $secondUser = dispositionUser(['Tim Rilis'], ['name' => 'Penerima Kedua']);
    $firstMember = dispositionMember($firstUser);
    $secondMember = dispositionMember($secondUser);

    $rfc = dispositionRfc($requester, ['title' => 'RFC Disposisi Sukses']);
    $instruction = 'Laksanakan perubahan pada jendela pemeliharaan malam ini.';

    $this->actingAs($manager);

    Livewire::test(Assign::class, ['rfc' => $rfc])
        ->set('selectedMemberId', $firstMember->id)
        ->set('instruction', $instruction)
        ->set('confirmed', true)
        ->call('assign')
        ->assertHasNoErrors()
        ->assertRedirect(route('change-manager.monitoring', ['tab' => 'rfc']))
        ->assertSessionHas('success');

    expect($rfc->fresh()->status)->toBe(RfcStatus::APPROVED->value)
        ->and(ReleaseTask::query()->where('change_request_id', $rfc->id)->count())->toBe(1);

    $this->assertDatabaseHas('release_tasks', [
        'change_request_id' => $rfc->id,
        'release_team_member_id' => $firstMember->id,
        'assigned_by_id' => $manager->id,
        'instruction' => $instruction,
        'scheduled_start' => null,
        'scheduled_end' => null,
        'execution_status' => 'pending',
        'executed_at' => null,
        'execution_notes' => null,
    ]);

    $this->assertDatabaseMissing('release_tasks', [
        'change_request_id' => $rfc->id,
        'release_team_member_id' => $secondMember->id,
    ]);

    $activity = Activity::query()
        ->where('subject_type', ChangeRequest::class)
        ->where('subject_id', $rfc->id)
        ->where('description', 'Disposisi ke Tim Rilis')
        ->firstOrFail();

    expect(data_get($activity->properties, 'recipient_names'))->toBe(['Penerima Pertama'])
        ->and(data_get($activity->properties, 'recipient_count'))->toBe(1)
        ->and(data_get($activity->properties, 'instruction'))->toBe($instruction);

    $notification = $requester->notifications()->firstOrFail();

    expect($notification->type)->toBe(RfcDispositionNotification::class)
        ->and(data_get($notification->data, 'rfc_id'))->toBe($rfc->id)
        ->and(data_get($notification->data, 'message'))->toBe($rfc->displayIdentifier().' diteruskan ke Tim Rilis')
        ->and($otherRequester->notifications()->count())->toBe(0);

    Livewire::test(Index::class)
        ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 1 && $summary['pending'] === 1);

    $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))
        ->assertOk()
        ->assertSee($rfc->title);
});

it('memvalidasi penerima, instruksi, dan kotak konfirmasi', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));
    $rfc = dispositionRfc($requester);
    $validInstruction = 'Instruksi yang cukup panjang untuk disposisi.';

    $this->actingAs($manager);

    Livewire::test(Assign::class, ['rfc' => $rfc])
        ->set('instruction', $validInstruction)
        ->set('confirmed', true)
        ->call('assign')
        ->assertHasErrors(['selectedMemberId' => 'required']);

    Livewire::test(Assign::class, ['rfc' => $rfc])
        ->set('selectedMemberId', $member->id)
        ->set('instruction', '')
        ->set('confirmed', true)
        ->call('assign')
        ->assertHasErrors(['instruction' => 'required']);

    Livewire::test(Assign::class, ['rfc' => $rfc])
        ->set('selectedMemberId', $member->id)
        ->set('instruction', 'pendek')
        ->set('confirmed', true)
        ->call('assign')
        ->assertHasErrors(['instruction' => 'min']);

    Livewire::test(Assign::class, ['rfc' => $rfc])
        ->set('selectedMemberId', $member->id)
        ->set('instruction', $validInstruction)
        ->set('confirmed', false)
        ->call('assign')
        ->assertHasErrors(['confirmed' => 'accepted']);

    $this->assertDatabaseCount('release_tasks', 0);
});

it('hanya menampilkan anggota Tim Rilis yang memenuhi syarat dan menolak penerima tidak layak', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);

    $eligibleUser = dispositionUser(['Tim Rilis'], ['name' => 'Penerima Layak Unik']);
    $eligibleMember = dispositionMember($eligibleUser);

    $inactiveMembershipUser = dispositionUser(['Tim Rilis'], ['name' => 'Anggota Nonaktif Unik']);
    $inactiveMembership = dispositionMember($inactiveMembershipUser, ['is_active' => false]);

    $withoutAccount = ReleaseTeamMember::factory()->create([
        'user_id' => null,
        'name' => 'Tanpa Akun Unik',
        'is_active' => true,
    ]);

    $inactiveAccountUser = dispositionUser(['Tim Rilis'], [
        'name' => 'Akun Nonaktif Unik',
        'is_active' => false,
    ]);
    $inactiveAccount = dispositionMember($inactiveAccountUser);

    $wrongRoleUser = dispositionUser(['Pemohon'], ['name' => 'Bukan Tim Rilis Unik']);
    $wrongRoleMember = dispositionMember($wrongRoleUser);

    $rfc = dispositionRfc($requester);
    $instruction = 'Instruksi disposisi untuk menguji penerima tidak layak.';

    $this->actingAs($manager);

    Livewire::test(Assign::class, ['rfc' => $rfc])
        ->assertViewHas('eligibleMembers', function ($members) use ($eligibleMember): bool {
            return $members->pluck('id')->all() === [$eligibleMember->id];
        })
        ->assertDontSee('Anggota Nonaktif Unik')
        ->assertDontSee('Tanpa Akun Unik')
        ->assertDontSee('Akun Nonaktif Unik')
        ->assertDontSee('Bukan Tim Rilis Unik');

    Livewire::test(Assign::class, ['rfc' => $rfc])
        ->set('selectedMemberId', $inactiveMembership->id)
        ->set('instruction', $instruction)
        ->set('confirmed', true)
        ->call('assign')
        ->assertHasErrors('disposition');

    expect(fn () => app(RfcDispositionService::class)->assign(
        $rfc,
        $manager,
        [
            $inactiveMembership->id,
            $withoutAccount->id,
            $inactiveAccount->id,
            $wrongRoleMember->id,
        ],
        $instruction,
    ))->toThrow(RfcDispositionException::class);

    $this->assertDatabaseCount('release_tasks', 0);
});

it('menolak disposisi kedua dan RFC yang bukan approved termasuk lewat service', function () {
    $manager = dispositionUser(['Change Manager']);
    $superAdmin = dispositionUser(['Super Admin']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));
    $instruction = 'Instruksi disposisi pertama untuk pengujian duplikasi.';

    $rfc = dispositionRfc($requester);

    expect($manager->can('assignRelease', $rfc))->toBeTrue()
        ->and($manager->can('viewDisposition'))->toBeTrue();

    app(RfcDispositionService::class)->assign($rfc, $manager, [$member->id], $instruction);

    expect($rfc->fresh()->status)->toBe(RfcStatus::APPROVED->value)
        ->and($manager->can('assignRelease', $rfc->fresh()))->toBeFalse();

    expect(fn () => app(RfcDispositionService::class)->assign(
        $rfc->fresh(),
        $superAdmin,
        [$member->id],
        'Instruksi disposisi kedua yang harus ditolak.',
    ))->toThrow(RfcDispositionException::class);

    $this->actingAs($manager)
        ->get(route('disposition.assign', $rfc))
        ->assertForbidden();

    expect(ReleaseTask::query()->where('change_request_id', $rfc->id)->count())->toBe(1);

    foreach ([RfcStatus::SUBMITTED, RfcStatus::IN_PROGRESS, RfcStatus::IMPLEMENTED] as $status) {
        $otherRfc = dispositionRfc($requester, ['status' => $status->value]);

        expect(fn () => app(RfcDispositionService::class)->assign(
            $otherRfc,
            $manager,
            [$member->id],
            'Instruksi disposisi untuk status yang tidak diizinkan.',
        ))->toThrow(RfcDispositionException::class);
    }

    $this->assertDatabaseCount('release_tasks', 1);
});

it('menolak disposisi dua anggota dan tugas kedua untuk RFC yang sama', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $firstMember = dispositionMember(dispositionUser(['Tim Rilis']));
    $secondMember = dispositionMember(dispositionUser(['Tim Rilis']));
    $rfc = dispositionRfc($requester);
    $instruction = 'Instruksi disposisi untuk pengujian satu penerima.';

    expect(fn () => app(RfcDispositionService::class)->assign(
        $rfc,
        $manager,
        [$firstMember->id, $secondMember->id],
        $instruction,
    ))->toThrow(
        RfcDispositionException::class,
        'Pilih tepat satu anggota Tim Rilis sebagai penerima disposisi.',
    );

    expect(ReleaseTask::query()->count())->toBe(0);

    ReleaseTask::factory()->forRfc($rfc)->assignedTo($firstMember)->create();

    expect(fn () => ReleaseTask::factory()->forRfc($rfc)->assignedTo($secondMember)->create())
        ->toThrow(QueryException::class);

    expect(ReleaseTask::query()->where('change_request_id', $rfc->id)->count())->toBe(1);
});

it('menggulung seluruh tugas jika transaksi gagal di tengah jalan', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));
    $rfc = dispositionRfc($requester);

    $createdCount = 0;

    ReleaseTask::created(function (ReleaseTask $task) use (&$createdCount): void {
        $createdCount++;

        throw new RuntimeException('Simulasi kegagalan penyimpanan tugas.');
    });

    $thrown = false;

    try {
        app(RfcDispositionService::class)->assign(
            $rfc,
            $manager,
            [$member->id],
            'Instruksi disposisi untuk pengujian rollback transaksi.',
        );
    } catch (RuntimeException) {
        $thrown = true;
    } finally {
        ReleaseTask::flushEventListeners();
    }

    expect($thrown)->toBeTrue()
        ->and(ReleaseTask::query()->count())->toBe(0)
        ->and(Activity::query()
            ->where('subject_type', ChangeRequest::class)
            ->where('subject_id', $rfc->id)
            ->count())->toBe(0)
        ->and($requester->notifications()->count())->toBe(0);
});

it('menyembunyikan detail disposisi dari Pemohon tetapi menampilkannya untuk staf', function () {
    $manager = dispositionUser(['Change Manager'], ['name' => 'Change Manager Disposisi']);
    $requester = dispositionUser(['Pemohon']);
    $releaseUser = dispositionUser(['Tim Rilis'], ['name' => 'Nama Penerima Rahasia']);
    $member = dispositionMember($releaseUser);
    $rfc = dispositionRfc($requester, ['title' => 'RFC Visibilitas Disposisi']);
    $instruction = 'Instruksi rahasia internal yang tidak boleh dilihat Pemohon.';

    app(RfcDispositionService::class)->assign($rfc, $manager, [$member->id], $instruction);

    $this->actingAs($requester);

    $response = $this->get(route('change-requests.show', $rfc))
        ->assertOk()
        ->assertSee('Diteruskan ke Tim Rilis')
        ->assertDontSee('Disposisi ke Tim Rilis')
        ->assertDontSee($instruction)
        ->assertDontSee('Diberikan oleh');

    expect($response->getContent())
        ->not->toContain($instruction);

    Livewire::actingAs($requester)
        ->test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])
        ->assertOk()
        ->assertSee('Diteruskan ke Tim Rilis')
        ->assertDontSee('Disposisi ke Tim Rilis')
        ->assertDontSee($instruction);

    $requesterHistory = app(RfcHistoryService::class)->build($rfc->fresh(), false);
    $requesterEvent = collect($requesterHistory['events'])->firstWhere('key', 'release_disposition');

    expect($requesterEvent)->not->toBeNull()
        ->and($requesterEvent['label'])->toBe('Diteruskan ke Tim Rilis')
        ->and($requesterEvent['note'])->toBeNull()
        ->and($requesterEvent['actor_name'])->toBeNull()
        ->and(json_encode($requesterHistory['events']))->not->toContain('Nama Penerima Rahasia')
        ->and(json_encode($requesterHistory['events']))->not->toContain($instruction);

    $this->actingAs($manager);

    Livewire::actingAs($manager)
        ->test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])
        ->assertOk()
        ->assertSee('Disposisi')
        ->assertSee('Nama Penerima Rahasia')
        ->assertSee($instruction)
        ->assertSee('Diberikan oleh '.$manager->name);

    $staffHistory = app(RfcHistoryService::class)->build($rfc->fresh(), true);
    $staffEvent = collect($staffHistory['events'])->firstWhere('key', 'release_disposition');

    expect($staffEvent['label'])->toBe('Disposisi ke Tim Rilis')
        ->and($staffEvent['note'])->toContain('Nama Penerima Rahasia')
        ->and($staffEvent['note'])->toContain($instruction)
        ->and($staffEvent['actor_name'])->toBe($manager->name);
});

it('tetap merender notifikasi disposisi baru dan notifikasi lama tanpa error', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));
    $rfc = dispositionRfc($requester);
    $legacyMessage = 'Pesan notifikasi lama yang harus tetap tampil.';

    app(RfcDispositionService::class)->assign(
        $rfc,
        $manager,
        [$member->id],
        'Instruksi notifikasi disposisi yang valid.',
    );

    DB::table('notifications')->insert([
        'id' => (string) Str::uuid(),
        'type' => RfcDispositionNotification::class,
        'notifiable_type' => User::class,
        'notifiable_id' => $requester->id,
        'data' => json_encode([
            'rfc_id' => $rfc->id,
            'rfc_number' => $rfc->rfc_number,
            'title' => $rfc->title,
            'status' => 'status_lama_tidak_dikenal',
            'message' => $legacyMessage,
        ]),
        'read_at' => null,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);

    $this->actingAs($requester)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee($rfc->displayIdentifier().' diteruskan ke Tim Rilis')
        ->assertSee($legacyMessage);
});

it('menata menu Pemantauan Tim Rilis setelah Daftar RFC dan hanya menandai satu menu aktif', function () {
    $manager = dispositionUser(['Change Manager']);
    $admin = dispositionUser(['Super Admin']);
    $requester = dispositionUser(['Pemohon']);
    $releaseTeam = dispositionUser(['Tim Rilis']);
    $rfc = dispositionRfc($requester);

    $this->actingAs($manager)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Pemantauan Tim Rilis')
        ->assertSee(route('change-manager.monitoring'));

    $sidebar = dispositionSidebarHtml(
        $this->actingAs($manager)->get(route('notifications.index'))->assertOk()->getContent()
    );

    $positions = [
        strpos($sidebar, 'Dashboard'),
        strpos($sidebar, 'Daftar RFC'),
        strpos($sidebar, 'Pemantauan Tim Rilis'),
        strpos($sidebar, 'Riwayat Penghapusan'),
        strpos($sidebar, 'Profil'),
    ];

    expect($positions)->not->toContain(false);

    for ($index = 1; $index < count($positions); $index++) {
        expect($positions[$index])->toBeGreaterThan($positions[$index - 1]);
    }

    foreach ([$admin, $requester, $releaseTeam] as $user) {
        $hiddenSidebar = dispositionSidebarHtml(
            $this->actingAs($user)->get(route('notifications.index'))->assertOk()->getContent()
        );

        expect($hiddenSidebar)->not->toContain('Pemantauan Tim Rilis');
    }

    $this->actingAs($manager);

    $monitoringUrl = route('change-manager.monitoring');
    $dispositionHtml = $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))->assertOk()->getContent();

    expect(substr_count($dispositionHtml, 'aria-current="page"'))->toBe(1)
        ->and(dispositionSidebarActive($dispositionHtml, $monitoringUrl))->toBeTrue()
        ->and(dispositionSidebarActive($dispositionHtml, route('change-requests.index')))->toBeFalse();

    $assignHtml = $this->get(route('disposition.assign', $rfc))->assertOk()->getContent();

    expect(substr_count($assignHtml, 'aria-current="page"'))->toBe(1)
        ->and(dispositionSidebarActive($assignHtml, $monitoringUrl))->toBeTrue()
        ->and(dispositionSidebarActive($assignHtml, route('change-requests.index')))->toBeFalse();

    $listHtml = $this->get(route('change-requests.index'))->assertOk()->getContent();

    expect(substr_count($listHtml, 'aria-current="page"'))->toBe(1)
        ->and(dispositionSidebarActive($listHtml, route('change-requests.index')))->toBeTrue()
        ->and(dispositionSidebarActive($listHtml, $monitoringUrl))->toBeFalse();
});

it('tidak mengubah dashboard Change Manager dan daftar RFC yang sudah ada', function () {
    $manager = dispositionUser(['Change Manager']);

    $this->actingAs($manager)
        ->get(route('change-manager.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Change Manager');

    $this->get(route('change-requests.index'))
        ->assertOk()
        ->assertSee('Daftar RFC');
});

it('membuat role Tim Rilis dengan izin yang benar tanpa rfc.view_all dan tidak mengubah role lain', function () {
    expect(Permission::query()->where('name', 'rfc.view_assigned')->exists())->toBeTrue();

    $releaseTeamRole = Role::findByName('Tim Rilis');

    expect($releaseTeamRole->permissions->pluck('name')->sort()->values()->all())->toBe([
        'rfc.record_execution',
        'rfc.view_assigned',
    ])->and($releaseTeamRole->hasPermissionTo('rfc.view_all'))->toBeFalse();

    $roles = ['Pemohon', 'Change Manager', 'Tim Rilis', 'Super Admin'];

    $before = collect($roles)->mapWithKeys(fn (string $role): array => [
        $role => Role::findByName($role)->permissions->pluck('name')->sort()->values()->all(),
    ])->all();

    $this->seed(PermissionSeeder::class);

    $after = collect($roles)->mapWithKeys(fn (string $role): array => [
        $role => Role::findByName($role)->permissions->pluck('name')->sort()->values()->all(),
    ])->all();

    expect($after)->toBe($before)
        ->and(Role::findByName('Change Manager')->hasPermissionTo('rfc.assign_release'))->toBeTrue()
        ->and(Role::findByName('Change Manager')->hasPermissionTo('rfc.view_assigned'))->toBeFalse();
});

it('mengurutkan penerima berdasarkan beban aktif dan menandai satu anggota disarankan tanpa memilih otomatis', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $targetRfc = dispositionRfc($requester);

    $lightA = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Beban Ringan A']),
        ['name' => 'Beban Ringan A'],
    );
    $lightB = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Beban Ringan B']),
        ['name' => 'Beban Ringan B'],
    );
    $medium = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Beban Sedang']),
        ['name' => 'Beban Sedang'],
    );
    $heavy = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Beban Berat']),
        ['name' => 'Beban Berat'],
    );

    dispositionTask($manager, $requester, $heavy, ['scheduled_end' => now()->subDay()]);
    dispositionTask($manager, $requester, $heavy);
    dispositionTask($manager, $requester, $heavy);
    dispositionTask($manager, $requester, $medium);
    dispositionTask($manager, $requester, $medium);

    $this->actingAs($manager);

    Livewire::test(Assign::class, ['rfc' => $targetRfc])
        ->assertSet('selectedMemberId', null)
        ->assertViewHas('eligibleMembers', fn ($members): bool => $members->pluck('id')->all() === [
            $lightA->id,
            $lightB->id,
            $medium->id,
            $heavy->id,
        ])
        ->assertViewHas('suggestedMemberId', $lightA->id)
        ->assertSee('aktif 0 · terlambat 0')
        ->assertSee('Disarankan')
        ->set('selectedMemberId', $heavy->id)
        ->assertSet('selectedMemberId', $heavy->id)
        ->assertSee('Beban saat ini:')
        ->assertSee('3 tugas aktif')
        ->assertSee('1 terlambat');
});

it('tidak menyarankan anggota saat semua penerima memiliki tugas terlambat', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $targetRfc = dispositionRfc($requester);
    $first = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Anggota Terlambat A']),
        ['name' => 'Anggota Terlambat A'],
    );
    $second = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Anggota Terlambat B']),
        ['name' => 'Anggota Terlambat B'],
    );

    dispositionTask($manager, $requester, $first, ['scheduled_end' => now()->subDay()]);
    dispositionTask($manager, $requester, $second, ['scheduled_end' => now()->subDay()]);

    $this->actingAs($manager);

    Livewire::test(Assign::class, ['rfc' => $targetRfc])
        ->assertSet('selectedMemberId', null)
        ->assertViewHas('suggestedMemberId', null)
        ->assertDontSee('Disarankan');
});

it('menjaga jumlah query halaman disposisi tetap sama saat jumlah anggota bertambah', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $targetRfc = dispositionRfc($requester);
    $firstMember = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Anggota Awal']),
        ['name' => 'Anggota Awal'],
    );
    dispositionTask($manager, $requester, $firstMember);

    $this->actingAs($manager);
    $this->get(route('disposition.assign', $targetRfc))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('disposition.assign', $targetRfc))->assertOk();
    $queriesWithOneMember = count(DB::getQueryLog());
    DB::disableQueryLog();

    foreach (range(1, 5) as $index) {
        $member = dispositionMember(
            dispositionUser(['Tim Rilis'], ['name' => 'Anggota Tambahan '.$index]),
            ['name' => 'Anggota Tambahan '.$index],
        );
        dispositionTask($manager, $requester, $member);
        dispositionTask($manager, $requester, $member, ['scheduled_end' => now()->subDay()]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('disposition.assign', $targetRfc))->assertOk();
    $queriesWithSixMembers = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesWithSixMembers)->toBe($queriesWithOneMember);
});

it('menghitung kartu ringkasan sesuai periode dan mengabaikan periode tidak valid', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    $tasks = [
        ['pending', Carbon::parse('2026-12-22 08:00:00')],
        ['in_progress', Carbon::parse('2026-12-20 08:00:00')],
        ['successful', Carbon::parse('2026-12-12 08:00:00')],
        ['rolled_back', Carbon::parse('2026-12-02 08:00:00')],
        ['pending', Carbon::parse('2026-11-30 08:00:00')],
        ['successful', Carbon::parse('2026-11-10 08:00:00')],
        ['rolled_back', Carbon::parse('2026-08-01 08:00:00')],
    ];

    foreach ($tasks as $index => [$status, $createdAt]) {
        $rfc = dispositionRfc($requester, ['title' => 'RFC Ringkasan '.$index]);

        ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
            'assigned_by_id' => $manager->id,
            'execution_status' => $status,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->assertSee('Periode: Semua waktu')
        ->assertSee('Total = menunggu + dikerjakan + selesai + belum berhasil + dibatalkan.')
        ->assertDontSee('tugas dibatalkan pada periode ini')
        ->assertViewHas('summary', fn (array $summary): bool => $summary === [
            'total' => 7,
            'pending' => 2,
            'in_progress' => 1,
            'successful' => 2,
            'rolled_back' => 2,
            'cancelled' => 0,
        ])
        ->set('period', '7')
        ->assertSee('Periode: 7 hari terakhir')
        ->assertSee('Selesai berhasil')
        ->assertViewHas('summary', fn (array $summary): bool => $summary === [
            'total' => 2,
            'pending' => 1,
            'in_progress' => 1,
            'successful' => 0,
            'rolled_back' => 0,
            'cancelled' => 0,
        ])
        ->set('period', '30')
        ->assertSee('Periode: 30 hari terakhir')
        ->assertSee('Belum berhasil')
        ->assertDontSee('Termasuk 1 tugas Belum Berhasil pada periode ini')
        ->assertViewHas('summary', fn (array $summary): bool => $summary === [
            'total' => 5,
            'pending' => 2,
            'in_progress' => 1,
            'successful' => 1,
            'rolled_back' => 1,
            'cancelled' => 0,
        ])
        ->set('period', '90')
        ->assertViewHas('summary', fn (array $summary): bool => $summary === [
            'total' => 6,
            'pending' => 2,
            'in_progress' => 1,
            'successful' => 2,
            'rolled_back' => 1,
            'cancelled' => 0,
        ])
        ->set('period', 'this_month')
        ->assertSee('Periode: Bulan ini')
        ->assertViewHas('summary', fn (array $summary): bool => $summary === [
            'total' => 4,
            'pending' => 1,
            'in_progress' => 1,
            'successful' => 1,
            'rolled_back' => 1,
            'cancelled' => 0,
        ])
        ->set('period', 'tidak-valid')
        ->assertSee('Periode: Semua waktu')
        ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 7);
});

it('menampilkan jumlah tugas dibatalkan agar total ringkasan tetap konsisten', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    foreach (['pending', 'in_progress', 'successful', 'rolled_back', 'cancelled'] as $status) {
        dispositionTask($manager, $requester, $member, [
            'execution_status' => $status,
            'created_at' => Carbon::parse('2026-12-20 08:00:00'),
            'updated_at' => Carbon::parse('2026-12-20 08:00:00'),
        ]);
    }

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->assertSee('Total = menunggu + dikerjakan + selesai + belum berhasil + dibatalkan.')
        ->assertSee('Dibatalkan')
        ->assertSeeHtml('data-distribution-chip="cancelled" data-count="1"')
        ->assertDontSee('Termasuk')
        ->assertViewHas('summary', fn (array $summary): bool => $summary === [
            'total' => 5,
            'pending' => 1,
            'in_progress' => 1,
            'successful' => 1,
            'rolled_back' => 1,
            'cancelled' => 1,
        ]);
});

it('menampilkan garis distribusi status dengan jumlah, label aksesibel, dan arsir yang konsisten', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    foreach (['pending', 'pending', 'in_progress', 'successful', 'successful', 'rolled_back', 'cancelled'] as $status) {
        dispositionTask($manager, $requester, $member, [
            'execution_status' => $status,
            'created_at' => Carbon::parse('2026-12-20 08:00:00'),
            'updated_at' => Carbon::parse('2026-12-20 08:00:00'),
        ]);
    }

    $this->actingAs($manager);

    $component = Livewire::test(Index::class)
        ->assertSee('Status tugas')
        ->assertSee('TOTAL 7')
        ->assertSee('Selesai berhasil');

    $document = new DOMDocument;
    @$document->loadHTML($component->html());
    $xpath = new DOMXPath($document);

    $bar = $xpath->query('//*[@data-distribution-bar]')->item(0);
    $segments = $xpath->query('.//*[@data-distribution-segment]', $bar);
    $chips = $xpath->query('//*[@data-distribution-chip]');

    expect($bar->getAttribute('role'))->toBe('img')
        ->and($bar->getAttribute('aria-label'))->toBe('Status tugas: total 7. Menunggu 2, Dikerjakan 1, Selesai berhasil 2, Belum berhasil 1, Dibatalkan 1.')
        ->and($segments->length)->toBe(5)
        ->and($chips->length)->toBe(5);

    $segmentCounts = [];

    foreach ($segments as $segment) {
        $segmentCounts[$segment->getAttribute('data-distribution-segment')] = (int) $segment->getAttribute('data-count');
    }

    expect($segmentCounts)->toBe([
        'pending' => 2,
        'in_progress' => 1,
        'successful' => 2,
        'rolled_back' => 1,
        'cancelled' => 1,
    ])->and(array_sum($segmentCounts))->toBe(7);

    $successfulChip = $xpath->query('//*[@data-distribution-chip="successful"]')->item(0);
    $cancelledChip = $xpath->query('//*[@data-distribution-chip="cancelled"]')->item(0);
    $cancelledSegment = $xpath->query('//*[@data-distribution-segment="cancelled"]')->item(0);

    expect($successfulChip->nodeName)->toBe('button')
        ->and($successfulChip->getAttribute('wire:click'))->toBe("toggleStatus('successful')")
        ->and($successfulChip->getAttribute('aria-pressed'))->toBe('false')
        ->and($cancelledChip->nodeName)->toBe('button')
        ->and($cancelledChip->getAttribute('class'))->toContain('distribution-hatch')
        ->and($cancelledSegment->getAttribute('class'))->toContain('distribution-hatch')
        ->and(preg_replace('/\s+/u', ' ', trim($cancelledChip->textContent)))->toContain('Dibatalkan · 1');
});

it('menyembunyikan segmen nol dan menoggle filter status lewat aksi garis', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    $pending = dispositionRfc($requester, ['title' => 'RFC Garis Pending']);
    $successful = dispositionRfc($requester, ['title' => 'RFC Garis Sukses']);
    $cancelled = dispositionRfc($requester, ['title' => 'RFC Garis Batal']);

    foreach ([
        [$pending, 'pending'],
        [$successful, 'successful'],
        [$cancelled, 'cancelled'],
    ] as [$rfc, $status]) {
        ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
            'assigned_by_id' => $manager->id,
            'execution_status' => $status,
            'created_at' => Carbon::parse('2026-12-20 08:00:00'),
            'updated_at' => Carbon::parse('2026-12-20 08:00:00'),
        ]);
    }

    $this->actingAs($manager);

    $component = Livewire::test(Index::class);
    $document = new DOMDocument;
    @$document->loadHTML($component->html());
    $xpath = new DOMXPath($document);

    $bar = $xpath->query('//*[@data-distribution-bar]')->item(0);
    $zeroChip = $xpath->query('//*[@data-distribution-chip="rolled_back"]')->item(0);

    expect($xpath->query('.//*[@data-distribution-segment]', $bar)->length)->toBe(3)
        ->and($xpath->query('//*[@data-distribution-segment="rolled_back"]')->length)->toBe(0)
        ->and($zeroChip)->not->toBeNull()
        ->and($zeroChip->getAttribute('data-count'))->toBe('0')
        ->and($bar->getAttribute('aria-label'))->toBe('Status tugas: total 3. Menunggu 1, Dikerjakan 0, Selesai berhasil 1, Belum berhasil 0, Dibatalkan 1.');

    $visibleTaskIds = fn (): array => collect($component->viewData('tasks')->items())
        ->pluck('change_request_id')
        ->sort()
        ->values()
        ->all();

    $component->call('toggleStatus', 'successful')
        ->assertSet('status', 'successful');

    expect($visibleTaskIds())->toBe([$successful->id]);

    $document = new DOMDocument;
    @$document->loadHTML($component->html());
    $xpath = new DOMXPath($document);

    expect($xpath->query('//*[@data-distribution-chip="successful"]')->item(0)->getAttribute('aria-pressed'))->toBe('true')
        ->and($xpath->query('//*[@data-distribution-chip="pending"]')->item(0)->getAttribute('aria-pressed'))->toBe('false');

    $component->call('toggleStatus', 'successful')
        ->assertSet('status', '');

    expect($visibleTaskIds())->toBe(collect([$pending->id, $successful->id, $cancelled->id])->sort()->values()->all());

    $component->call('toggleStatus', 'cancelled')
        ->assertSet('status', 'cancelled');

    expect($visibleTaskIds())->toBe([$cancelled->id]);

    $component->call('toggleStatus', 'cancelled')
        ->assertSet('status', '');

    expect($visibleTaskIds())->toHaveCount(3);
});

it('menolak toggle status tanpa hak disposisi', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);

    $this->actingAs($manager);
    $index = Livewire::test(Index::class)->assertOk();

    $this->actingAs($requester);
    $index->call('toggleStatus', 'pending')->assertForbidden();
});

it('memfilter tabel berdasarkan status, penerima, periode, urutan, dan pencarian', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon'], ['name' => 'Pemohon Filter Unik']);
    $memberA = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Penerima Filter A']));
    $memberB = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Penerima Filter B']));

    $pendingA = dispositionRfc($requester, ['title' => 'RFC Filter Pending A']);
    $progressB = dispositionRfc($requester, ['title' => 'RFC Filter Progress B']);
    $successA = dispositionRfc($requester, ['title' => 'RFC Filter Success A']);
    $cancelB = dispositionRfc($requester, ['title' => 'RFC Filter Cancel B']);

    $fixtures = [
        [$pendingA, $memberA, 'pending', Carbon::parse('2026-12-21 08:00:00')],
        [$progressB, $memberB, 'in_progress', Carbon::parse('2026-12-12 08:00:00')],
        [$successA, $memberA, 'successful', Carbon::parse('2026-09-01 08:00:00')],
        [$cancelB, $memberB, 'cancelled', Carbon::parse('2026-12-20 08:00:00')],
    ];

    foreach ($fixtures as [$rfc, $member, $status, $createdAt]) {
        ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
            'assigned_by_id' => $manager->id,
            'execution_status' => $status,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    $taskIdsFor = fn (string $property, string $value): array => collect(
        Livewire::test(Index::class)->set($property, $value)->viewData('tasks')->items()
    )->pluck('change_request_id')->all();

    $this->actingAs($manager);

    expect($taskIdsFor('status', 'in_progress'))->toBe([$progressB->id])
        ->and($taskIdsFor('status', 'tidak-valid'))->toBe([
            $pendingA->id,
            $cancelB->id,
            $progressB->id,
            $successA->id,
        ])
        ->and($taskIdsFor('recipient', (string) $memberA->id))->toBe([$pendingA->id, $successA->id])
        ->and($taskIdsFor('recipient', '999999'))->toBe([
            $pendingA->id,
            $cancelB->id,
            $progressB->id,
            $successA->id,
        ])
        ->and($taskIdsFor('period', '7'))->toBe([$pendingA->id, $cancelB->id])
        ->and($taskIdsFor('period', 'tidak-valid'))->toBe([
            $pendingA->id,
            $cancelB->id,
            $progressB->id,
            $successA->id,
        ])
        ->and($taskIdsFor('sort', 'oldest'))->toBe([
            $successA->id,
            $progressB->id,
            $cancelB->id,
            $pendingA->id,
        ])
        ->and($taskIdsFor('sort', 'tidak-valid'))->toBe([
            $pendingA->id,
            $cancelB->id,
            $progressB->id,
            $successA->id,
        ])
        ->and($taskIdsFor('search', $pendingA->rfc_number))->toBe([$pendingA->id])
        ->and($taskIdsFor('search', 'Filter Progress'))->toBe([$progressB->id])
        ->and($taskIdsFor('search', 'Pemohon Filter Unik'))->toBe([
            $pendingA->id,
            $cancelB->id,
            $progressB->id,
            $successA->id,
        ]);

    Livewire::test(Index::class)
        ->call('filterByStatus', 'pending')
        ->assertSet('status', 'pending')
        ->assertViewHas('tasks', fn ($paginator): bool => collect($paginator->items())->pluck('change_request_id')->all() === [$pendingA->id]);

    Livewire::test(Index::class)
        ->set('search', 'Filter Pending')
        ->set('status', 'pending')
        ->set('recipient', (string) $memberA->id)
        ->set('period', '7')
        ->set('sort', 'oldest')
        ->call('resetFilters')
        ->assertSet('search', '')
        ->assertSet('status', '')
        ->assertSet('recipient', '')
        ->assertSet('period', 'all')
        ->assertSet('sort', 'newest')
        ->assertViewHas('tasks', fn ($paginator): bool => collect($paginator->items())->pluck('change_request_id')->all() === [
            $pendingA->id,
            $cancelB->id,
            $progressB->id,
            $successA->id,
        ]);
});

it('mencari karakter persen dan garis bawah secara literal', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    $literalPercent = dispositionRfc($requester, ['title' => 'Kapasitas 100% Aman']);
    $nonLiteralPercent = dispositionRfc($requester, ['title' => 'Kapasitas 1000 Aman']);
    $literalUnderscore = dispositionRfc($requester, ['title' => 'Server_Alpha Stabil']);
    $nonLiteralUnderscore = dispositionRfc($requester, ['title' => 'ServerXAlpha Stabil']);

    foreach ([$literalPercent, $nonLiteralPercent, $literalUnderscore, $nonLiteralUnderscore] as $rfc) {
        ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
            'assigned_by_id' => $manager->id,
        ]);
    }

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->set('search', '100%')
        ->assertSee($literalPercent->title)
        ->assertDontSee($nonLiteralPercent->title)
        ->assertDontSee($literalUnderscore->title)
        ->assertDontSee($nonLiteralUnderscore->title);

    Livewire::test(Index::class)
        ->set('search', 'Server_Alpha')
        ->assertSee($literalUnderscore->title)
        ->assertDontSee($nonLiteralUnderscore->title)
        ->assertDontSee($literalPercent->title)
        ->assertDontSee($nonLiteralPercent->title);
});

it('menampilkan penanda menunggu, terlambat, dan estimasi pada tabel disposisi', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    $pendingRfc = dispositionRfc($requester, ['title' => 'RFC Penanda Menunggu']);
    $pendingTask = ReleaseTask::factory()->forRfc($pendingRfc)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'pending',
        'scheduled_end' => null,
        'estimated_days' => 4,
        'created_at' => Carbon::parse('2026-12-19 08:00:00'),
        'updated_at' => Carbon::parse('2026-12-19 08:00:00'),
    ]);

    $overdueRfc = dispositionRfc($requester, ['title' => 'RFC Penanda Terlambat']);
    $overdueTask = ReleaseTask::factory()->forRfc($overdueRfc)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'in_progress',
        'scheduled_end' => Carbon::parse('2026-12-21 08:00:00'),
        'created_at' => Carbon::parse('2026-12-17 08:00:00'),
        'updated_at' => Carbon::parse('2026-12-17 08:00:00'),
    ]);

    $futureRfc = dispositionRfc($requester, ['title' => 'RFC Penanda Belum Terlambat']);
    $futureTask = ReleaseTask::factory()->forRfc($futureRfc)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'in_progress',
        'scheduled_end' => Carbon::parse('2026-12-25 08:00:00'),
        'created_at' => Carbon::parse('2026-12-18 08:00:00'),
        'updated_at' => Carbon::parse('2026-12-18 08:00:00'),
    ]);

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->assertSee('Belum dimulai · 3 hari')
        ->assertSee('Terlambat')
        ->assertSee('4 hari')
        ->assertViewHas('tasks', function ($paginator) use ($pendingTask, $overdueTask, $futureTask): bool {
            $tasks = collect($paginator->items())->keyBy('id');

            return $tasks[$pendingTask->id]->is_overdue === false
                && $tasks[$pendingTask->id]->waiting_tone === 'warning'
                && $tasks[$overdueTask->id]->is_overdue === true
                && $tasks[$futureTask->id]->is_overdue === false;
        });
});

it('mewarnai penanda menunggu menurut ambang bersama dan update respons', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    $createTask = function (string $title, array $attributes) use ($manager, $requester, $member): ReleaseTask {
        $rfc = dispositionRfc($requester, ['title' => $title]);

        return ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create(array_merge([
            'assigned_by_id' => $manager->id,
            'execution_status' => 'pending',
            'scheduled_end' => null,
        ], $attributes));
    };

    $freshPending = $createTask('RFC Penanda Baru', [
        'created_at' => Carbon::parse('2026-12-21 08:00:00'),
        'updated_at' => Carbon::parse('2026-12-21 08:00:00'),
    ]);
    $thresholdPending = $createTask('RFC Penanda Ambang', [
        'created_at' => Carbon::parse('2026-12-19 08:00:00'),
        'updated_at' => Carbon::parse('2026-12-19 08:00:00'),
    ]);
    $respondedPending = $createTask('RFC Penanda Direspons', [
        'created_at' => Carbon::parse('2026-12-19 08:00:00'),
        'updated_at' => Carbon::parse('2026-12-19 08:00:00'),
    ]);
    $overdueTask = $createTask('RFC Penanda Terlambat Baru', [
        'execution_status' => 'in_progress',
        'scheduled_end' => Carbon::parse('2026-12-21 08:00:00'),
        'created_at' => Carbon::parse('2026-12-18 08:00:00'),
        'updated_at' => Carbon::parse('2026-12-18 08:00:00'),
    ]);

    ReleaseTaskUpdate::factory()->create([
        'release_task_id' => $respondedPending->id,
        'change_request_id' => $respondedPending->change_request_id,
        'user_id' => $manager->id,
        'type' => 'estimate_set',
    ]);

    $this->actingAs($manager);

    $component = Livewire::test(Index::class)
        ->assertSee('Belum dimulai · 1 hari')
        ->assertSee('Belum dimulai · 3 hari')
        ->assertSee('Terlambat')
        ->assertSeeHtml('font-semibold text-amber-800')
        ->assertSeeHtml('font-medium text-slate-600')
        ->assertViewHas('tasks', function ($paginator) use ($freshPending, $thresholdPending, $respondedPending, $overdueTask): bool {
            $tasks = collect($paginator->items())->keyBy('id');

            return $tasks[$freshPending->id]->waiting_tone === 'neutral'
                && $tasks[$thresholdPending->id]->waiting_tone === 'warning'
                && $tasks[$respondedPending->id]->waiting_tone === 'neutral'
                && $tasks[$overdueTask->id]->waiting_tone === 'neutral'
                && $tasks[$overdueTask->id]->is_overdue === true;
        });

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$component->html());
    libxml_clear_errors();
    libxml_use_internal_errors(false);

    $markedTaskIds = [];
    $rows = (new DOMXPath($dom))->query(
        '//tr[@data-task-id][.//*[@data-status-marker="warning" or @data-status-marker="critical"]]'
    );

    foreach ($rows ?: [] as $row) {
        $markedTaskIds[] = (int) $row->getAttribute('data-task-id');
    }

    sort($markedTaskIds);

    $filteredTaskIds = collect(
        Livewire::test(Index::class)
            ->set('status', 'bermasalah')
            ->viewData('tasks')
            ->items()
    )
        ->pluck('id')
        ->map(fn ($id): int => (int) $id)
        ->sort()
        ->values()
        ->all();

    $expectedMarkedIds = collect([$thresholdPending->id, $overdueTask->id])
        ->sort()
        ->values()
        ->all();

    expect($markedTaskIds)->toBe($expectedMarkedIds)
        ->and($filteredTaskIds)->toBe($expectedMarkedIds);
});

it('tidak menambah query per baris saat tabel RFC memuat penanda respons', function () {
    $this->travelTo(Carbon::parse('2026-10-26 14:05:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    dispositionTask($manager, $requester, $member, [
        'execution_status' => 'pending',
        'created_at' => now()->subDays(4),
        'updated_at' => now()->subDays(4),
        'scheduled_end' => null,
    ]);

    $this->actingAs($manager);
    $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))->assertOk();
    $queriesWithOneTask = count(DB::getQueryLog());
    DB::disableQueryLog();

    foreach (range(1, 7) as $index) {
        $task = dispositionTask($manager, $requester, $member, [
            'execution_status' => $index % 2 === 0 ? 'in_progress' : 'pending',
            'created_at' => now()->subDays(4),
            'updated_at' => now()->subDays(4),
            'scheduled_end' => $index % 2 === 0 ? now()->subDay() : null,
        ]);

        if ($index % 3 === 0) {
            ReleaseTaskUpdate::factory()->create([
                'release_task_id' => $task->id,
                'change_request_id' => $task->change_request_id,
                'user_id' => $manager->id,
                'type' => 'progress',
            ]);
        }
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('change-manager.monitoring', ['tab' => 'rfc']))->assertOk();
    $queriesWithEightTasks = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesWithEightTasks)->toBe($queriesWithOneTask);
});

it('mengabaikan parameter tab lama atau tidak valid tanpa error', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));
    $rfc = dispositionRfc($requester, ['title' => 'RFC Parameter Tab Lama']);

    ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
    ]);

    $this->actingAs($manager);

    $this->get(route('change-manager.monitoring', ['tab' => 'assigned']))
        ->assertOk()
        ->assertSee('Pemantauan Tim Rilis')
        ->assertSee('Per Anggota');

    $this->get(route('change-manager.monitoring', ['tab' => 'waiting']))
        ->assertOk()
        ->assertSee('Pemantauan Tim Rilis')
        ->assertSee('Per Anggota');

    Livewire::withQueryParams(['tab' => 'assigned'])
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 1);
});

it('mengecualikan RFC terhapus dari tabel dan kartu ringkasan', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    $active = dispositionRfc($requester, ['title' => 'RFC Aktif Tampil']);
    ReleaseTask::factory()->forRfc($active)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
    ]);

    $deletedAssigned = dispositionRfc($requester, ['title' => 'RFC Terhapus Sembunyi']);
    ReleaseTask::factory()->forRfc($deletedAssigned)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
    ]);
    $deletedAssigned->delete();

    $deletedWaiting = dispositionRfc($requester, ['title' => 'RFC Menunggu Terhapus']);
    $deletedWaiting->delete();

    $this->actingAs($manager);

    Livewire::test(Index::class)
        ->assertSee($active->title)
        ->assertDontSee($deletedAssigned->title)
        ->assertDontSee($deletedWaiting->title)
        ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 1);
});

it('menampilkan beban penerima, mengurutkan dari beban paling ringan, dan menandai satu disarankan di tinjauan', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $targetRfc = dispositionRfc($requester, ['status' => RfcStatus::TICKET_CREATED->value]);

    $lightA = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Beban Ringan A']), ['name' => 'Beban Ringan A']);
    $lightB = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Beban Ringan B']), ['name' => 'Beban Ringan B']);
    $medium = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Beban Sedang']), ['name' => 'Beban Sedang']);
    $heavy = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Beban Berat']), ['name' => 'Beban Berat']);

    dispositionTask($manager, $requester, $heavy, ['scheduled_end' => now()->subDay()]);
    dispositionTask($manager, $requester, $heavy);
    dispositionTask($manager, $requester, $heavy);
    dispositionTask($manager, $requester, $medium);
    dispositionTask($manager, $requester, $medium);

    $this->actingAs($manager);

    $component = Livewire::test(ReviewByChangeManager::class, ['rfc' => $targetRfc])
        ->set('decisionStatus', DecisionStatus::APPROVED->value)
        ->assertSet('selectedMemberId', null)
        ->assertViewHas('eligibleMembers', fn ($members): bool => $members->pluck('id')->all() === [
            $lightA->id,
            $lightB->id,
            $medium->id,
            $heavy->id,
        ])
        ->assertViewHas('suggestedMemberId', $lightA->id)
        ->assertSee('aktif 0 · terlambat 0')
        ->assertSee('aktif 2 · terlambat 0')
        ->assertSee('aktif 3 · terlambat 1')
        ->assertSee('Disarankan');

    expect(substr_count($component->html(), 'Disarankan'))->toBe(1);

    $component
        ->set('selectedMemberId', $heavy->id)
        ->assertSet('selectedMemberId', $heavy->id);
});

it('tidak menandai anggota disarankan di tinjauan bila semua penerima memiliki tugas terlambat', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $targetRfc = dispositionRfc($requester, ['status' => RfcStatus::TICKET_CREATED->value]);
    $first = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Anggota Terlambat A']), ['name' => 'Anggota Terlambat A']);
    $second = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Anggota Terlambat B']), ['name' => 'Anggota Terlambat B']);

    dispositionTask($manager, $requester, $first, ['scheduled_end' => now()->subDay()]);
    dispositionTask($manager, $requester, $second, ['scheduled_end' => now()->subDay()]);

    $this->actingAs($manager);

    Livewire::test(ReviewByChangeManager::class, ['rfc' => $targetRfc])
        ->set('decisionStatus', DecisionStatus::APPROVED->value)
        ->assertSet('selectedMemberId', null)
        ->assertViewHas('suggestedMemberId', null)
        ->assertDontSee('Disarankan');
});

it('menjaga jumlah query halaman tinjauan tetap sama saat jumlah anggota bertambah', function () {
    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $targetRfc = dispositionRfc($requester, ['status' => RfcStatus::TICKET_CREATED->value]);
    $firstMember = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Anggota Review Awal']), ['name' => 'Anggota Review Awal']);
    dispositionTask($manager, $requester, $firstMember);

    $this->actingAs($manager);
    $this->get(route('change-requests.cm-review', $targetRfc))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('change-requests.cm-review', $targetRfc))->assertOk();
    $queriesWithOneMember = count(DB::getQueryLog());
    DB::disableQueryLog();

    foreach (range(1, 5) as $index) {
        $member = dispositionMember(
            dispositionUser(['Tim Rilis'], ['name' => 'Anggota Review Tambahan '.$index]),
            ['name' => 'Anggota Review Tambahan '.$index],
        );
        dispositionTask($manager, $requester, $member);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('change-requests.cm-review', $targetRfc))->assertOk();
    $queriesWithSixMembers = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesWithSixMembers)->toBe($queriesWithOneMember);
});

it('menolak tamu dan pengguna tanpa hak ekspor disposisi serta mengizinkan Change Manager', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $admin = dispositionUser(['Super Admin']);
    $releaseTeam = dispositionUser(['Tim Rilis']);
    $member = dispositionMember($releaseTeam);

    ReleaseTask::factory()->create([
        'change_request_id' => dispositionRfc($requester)->id,
        'release_team_member_id' => $member->id,
        'assigned_by_id' => $manager->id,
        'execution_status' => 'pending',
    ]);

    $this->get(route('disposition.export'))->assertRedirect(route('login'));

    foreach ([$requester, $admin, $releaseTeam] as $user) {
        $this->actingAs($user)
            ->get(route('disposition.export'))
            ->assertForbidden();
    }

    $response = $this->actingAs($manager)
        ->get(route('disposition.export'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('ringkasan-disposisi-20261222.csv')
        ->and($response->streamedContent())->toStartWith("\xEF\xBB\xBF");
});

it('mengekspor kolom dan baris disposisi sesuai urutan serta mencatat filter ternormalisasi', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon'], ['name' => 'Pemohon CSV']);
    $opd = Opd::factory()->create(['name' => 'Dinas CSV']);
    $requester->update(['opd_id' => $opd->id]);
    $requesterWithoutOpd = dispositionUser(['Pemohon'], ['name' => 'Pemohon Tanpa OPD', 'opd_id' => null]);
    $member = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => 'Anggota CSV']),
        ['name' => 'Anggota CSV', 'role_title' => 'Aplikasi'],
    );

    $rfcPending = dispositionRfc($requester, [
        'rfc_number' => 'RFC-2026-0001',
        'title' => 'Judul RFC CSV',
    ]);
    ReleaseTask::factory()->forRfc($rfcPending)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'pending',
        'created_at' => Carbon::parse('2026-12-19 08:00:00'),
        'scheduled_end' => null,
        'estimated_days' => 4,
    ]);

    $rfcWithoutData = dispositionRfc($requesterWithoutOpd, [
        'rfc_number' => 'RFC-2026-0002',
        'title' => 'RFC Tanpa Data Pelengkap',
    ]);
    ReleaseTask::factory()->forRfc($rfcWithoutData)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
        'execution_status' => 'successful',
        'created_at' => Carbon::parse('2026-12-20 08:00:00'),
        'scheduled_end' => null,
        'estimated_days' => null,
    ]);

    $response = $this->actingAs($manager)
        ->get(route('disposition.export', ['rfc_urut' => 'oldest']))
        ->assertOk();

    $rawCsv = $response->streamedContent();
    $rows = dispositionCsvRows($rawCsv);

    expect($rawCsv)->toStartWith("\xEF\xBB\xBF")
        ->and($rows)->toHaveCount(3)
        ->and($rows[0])->toBe([
            'No. RFC',
            'Judul',
            'Pemohon',
            'OPD',
            'Penerima',
            'Bagian',
            'Tanggal Disposisi',
            'Status Tugas',
            'Penanda',
            'Estimasi/Tenggat',
            'Status RFC',
        ])
        ->and($rows[1])->toBe([
            'RFC-2026-0001',
            'Judul RFC CSV',
            'Pemohon CSV',
            'Dinas CSV',
            'Anggota CSV',
            'Aplikasi',
            '2026-12-19 08:00:00',
            'Menunggu',
            'Belum dimulai · 3 hari',
            '4 hari',
            'Disetujui',
        ])
        ->and($rows[2])->toBe([
            'RFC-2026-0002',
            'RFC Tanpa Data Pelengkap',
            'Pemohon Tanpa OPD',
            '',
            'Anggota CSV',
            'Aplikasi',
            '2026-12-20 08:00:00',
            'Selesai',
            '',
            '',
            'Disetujui',
        ]);

    $activity = Activity::query()
        ->where('properties->event', 'disposition_report_exported')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->causer_id)->toBe($manager->id)
        ->and($activity->properties['filters'])->toBe([
            'rfc_q' => '',
            'rfc_status' => '',
            'rfc_penerima' => '',
            'rfc_periode' => 'all',
            'rfc_urut' => 'oldest',
        ])
        ->and($activity->properties['row_count'])->toBe(2)
        ->and(json_encode($activity->properties))->not->toContain('Pemohon CSV');
});

it('mengikuti filter aktif ekspor disposisi dan mengabaikan parameter tidak valid', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requesterAlpha = dispositionUser(['Pemohon'], ['name' => 'Pemohon Alpha']);
    $requesterBeta = dispositionUser(['Pemohon'], ['name' => 'Pemohon Beta']);
    $memberAlpha = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Penerima Alpha']));
    $memberBeta = dispositionMember(dispositionUser(['Tim Rilis'], ['name' => 'Penerima Beta']));

    $rfcAlphaPending = dispositionRfc($requesterAlpha, [
        'rfc_number' => 'RFC-2026-2101',
        'title' => 'RFC Alpha Pencarian',
    ]);
    $rfcAlphaSuccess = dispositionRfc($requesterAlpha, [
        'rfc_number' => 'RFC-2026-2102',
        'title' => 'RFC Alpha Selesai',
    ]);
    $rfcBetaOverdue = dispositionRfc($requesterBeta, [
        'rfc_number' => 'RFC-2026-2103',
        'title' => 'RFC Beta Terlambat',
    ]);
    $rfcBetaFuture = dispositionRfc($requesterBeta, [
        'rfc_number' => 'RFC-2026-2104',
        'title' => 'RFC Beta Terjadwal',
    ]);
    $rfcDeleted = dispositionRfc($requesterAlpha, [
        'rfc_number' => 'RFC-2026-2105',
        'title' => 'RFC Terhapus Alpha',
    ]);

    $tasks = [
        [$rfcAlphaPending, $memberAlpha, 'pending', '2026-12-18 09:00:00', null],
        [$rfcAlphaSuccess, $memberAlpha, 'successful', '2026-12-01 09:00:00', '2026-12-02 09:00:00'],
        [$rfcBetaOverdue, $memberBeta, 'in_progress', '2026-12-20 09:00:00', '2026-12-21 09:00:00'],
        [$rfcBetaFuture, $memberBeta, 'in_progress', '2026-12-20 10:00:00', '2026-12-25 09:00:00'],
        [$rfcDeleted, $memberAlpha, 'pending', '2026-12-18 09:00:00', null],
    ];

    foreach ($tasks as [$rfc, $member, $status, $createdAt, $scheduledEnd]) {
        ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
            'assigned_by_id' => $manager->id,
            'execution_status' => $status,
            'created_at' => Carbon::parse($createdAt),
            'scheduled_end' => $scheduledEnd ? Carbon::parse($scheduledEnd) : null,
        ]);
    }

    $rfcDeleted->delete();

    $exportNumbers = function (array $query = []) use ($manager): array {
        $response = $this->actingAs($manager)
            ->get(route('disposition.export', $query))
            ->assertOk();

        $rows = dispositionCsvRows($response->streamedContent());

        return array_map(fn (array $row): string => $row[0], array_slice($rows, 1));
    };

    expect($exportNumbers())->toBe([
        'RFC-2026-2104',
        'RFC-2026-2103',
        'RFC-2026-2101',
        'RFC-2026-2102',
    ])
        ->and($exportNumbers(['rfc_q' => 'Alpha']))->toBe(['RFC-2026-2101', 'RFC-2026-2102'])
        ->and($exportNumbers(['rfc_status' => 'successful']))->toBe(['RFC-2026-2102'])
        ->and($exportNumbers(['rfc_status' => 'bermasalah']))->toBe(['RFC-2026-2103', 'RFC-2026-2101'])
        ->and($exportNumbers(['rfc_penerima' => (string) $memberAlpha->id]))->toBe(['RFC-2026-2101', 'RFC-2026-2102'])
        ->and($exportNumbers(['rfc_periode' => '7']))->toBe(['RFC-2026-2104', 'RFC-2026-2103', 'RFC-2026-2101'])
        ->and($exportNumbers(['rfc_urut' => 'oldest']))->toBe([
            'RFC-2026-2102',
            'RFC-2026-2101',
            'RFC-2026-2103',
            'RFC-2026-2104',
        ])
        ->and($exportNumbers([
            'rfc_status' => 'tidak-valid',
            'rfc_penerima' => '999999',
            'rfc_periode' => 'tidak-valid',
            'rfc_urut' => 'tidak-valid',
        ]))->toBe([
            'RFC-2026-2104',
            'RFC-2026-2103',
            'RFC-2026-2101',
            'RFC-2026-2102',
        ])
        ->and(json_encode($exportNumbers()))->not->toContain('RFC-2026-2105');
});

it('mencatat filter ekspor yang sudah ternormalisasi tanpa data baris', function () {
    $manager = dispositionUser(['Change Manager']);
    $this->actingAs($manager);

    $response = $this->get(route('disposition.export', [
        'rfc_q' => '  Anggota  ',
        'rfc_status' => 'tidak-valid',
        'rfc_penerima' => '999999',
        'rfc_periode' => 'tidak-valid',
        'rfc_urut' => 'tidak-valid',
    ]))->assertOk();

    expect(dispositionCsvRows($response->streamedContent()))->toHaveCount(1);

    $activity = Activity::query()
        ->where('properties->event', 'disposition_report_exported')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->properties['filters'])->toBe([
            'rfc_q' => 'Anggota',
            'rfc_status' => '',
            'rfc_penerima' => '',
            'rfc_periode' => 'all',
            'rfc_urut' => 'newest',
        ])
        ->and($activity->properties['row_count'])->toBe(0);
});

it('menetralkan formula pada seluruh kolom teks input pengguna saat ekspor disposisi', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon'], ['name' => '+Pemohon Formula']);
    $opd = Opd::factory()->create(['name' => '-Dinas Formula']);
    $requester->update(['opd_id' => $opd->id]);
    $member = dispositionMember(
        dispositionUser(['Tim Rilis'], ['name' => '@Anggota Formula']),
        ['name' => '@Anggota Formula'],
    );
    DB::table('release_team_members')
        ->where('id', $member->id)
        ->update(['role_title' => "\tBagian Formula"]);

    $rfcFormula = dispositionRfc($requester, [
        'rfc_number' => 'RFC-2026-3001',
        'title' => '=HYPERLINK("http://contoh.test","klik")',
    ]);
    $rfcCarriageReturn = dispositionRfc($requester, [
        'rfc_number' => 'RFC-2026-3002',
        'title' => "\rJudul dengan CR",
    ]);

    foreach ([$rfcFormula, $rfcCarriageReturn] as $index => $rfc) {
        ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
            'assigned_by_id' => $manager->id,
            'execution_status' => 'pending',
            'created_at' => Carbon::parse('2026-12-20 08:00:00')->addMinutes($index),
            'scheduled_end' => null,
        ]);
    }

    $response = $this->actingAs($manager)
        ->get(route('disposition.export', ['rfc_urut' => 'oldest']))
        ->assertOk();

    $rows = dispositionCsvRows($response->streamedContent());

    expect($rows[1][1])->toBe('\'=HYPERLINK("http://contoh.test","klik")')
        ->and($rows[1][2])->toBe("'+Pemohon Formula")
        ->and($rows[1][3])->toBe("'-Dinas Formula")
        ->and($rows[1][4])->toBe("'@Anggota Formula")
        ->and($rows[1][5])->toBe("'\tBagian Formula")
        ->and($rows[2][1])->toBe("'\rJudul dengan CR");
});

it('menjaga jumlah query ekspor disposisi tetap sama saat jumlah baris bertambah', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

    $manager = dispositionUser(['Change Manager']);
    $requester = dispositionUser(['Pemohon']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    ReleaseTask::factory()
        ->forRfc(dispositionRfc($requester))
        ->assignedTo($member)
        ->create([
            'assigned_by_id' => $manager->id,
            'execution_status' => 'pending',
        ]);

    $this->actingAs($manager);
    $this->get(route('disposition.export'))->assertOk()->streamedContent();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('disposition.export'))->assertOk()->streamedContent();
    $queriesWithOneRow = count(DB::getQueryLog());
    DB::disableQueryLog();

    foreach (range(1, 7) as $index) {
        ReleaseTask::factory()
            ->forRfc(dispositionRfc($requester, ['rfc_number' => 'RFC-2026-400'.$index]))
            ->assignedTo($member)
            ->create([
                'assigned_by_id' => $manager->id,
                'execution_status' => 'pending',
            ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('disposition.export'))->assertOk()->streamedContent();
    $queriesWithEightRows = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queriesWithEightRows)->toBe($queriesWithOneRow);
});

it('menyediakan tombol Ekspor CSV yang membawa filter aktif termasuk status bermasalah', function () {
    $manager = dispositionUser(['Change Manager']);
    $member = dispositionMember(dispositionUser(['Tim Rilis']));

    $component = Livewire::actingAs($manager)
        ->test(Index::class)
        ->set('search', 'Alpha')
        ->set('status', 'bermasalah')
        ->set('recipient', (string) $member->id)
        ->set('period', '7')
        ->set('sort', 'oldest');

    $exportUrl = $component->viewData('exportUrl');
    parse_str((string) parse_url($exportUrl, PHP_URL_QUERY), $query);

    expect($query)->toMatchArray([
        'rfc_q' => 'Alpha',
        'rfc_status' => 'bermasalah',
        'rfc_penerima' => (string) $member->id,
        'rfc_periode' => '7',
        'rfc_urut' => 'oldest',
    ])
        ->and($component->html())->toContain('Ekspor CSV')
        ->and($component->html())->toContain('href="'.e($exportUrl).'"');
});
