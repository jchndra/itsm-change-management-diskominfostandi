<?php

use App\Enums\FollowUpAction;
use App\Enums\ImplementationResult;
use App\Enums\RfcStatus;
use App\Exceptions\RfcClosureException;
use App\Exceptions\RfcEvaluationException;
use App\Exceptions\RfcImplementationException;
use App\Livewire\ChangeRequests\EvaluateAndCloseRfc;
use App\Livewire\ChangeRequests\ImplementChange;
use App\Livewire\ChangeRequests\ShowChangeRequest;
use App\Models\ChangeRequest;
use App\Models\ChangeRequestImplementation;
use App\Models\Evidence;
use App\Models\ReleaseTask;
use App\Models\ReleaseTaskUpdate;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Services\RfcClosureService;
use App\Services\RfcEvaluationClosureService;
use App\Services\RfcEvaluationService;
use App\Services\RfcHistoryService;
use App\Services\RfcImplementationService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

function implementationUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function implementationRfc(RfcStatus $status, ?User $requester = null): ChangeRequest
{
    $attributes = ['status' => $status->value];

    if ($requester) {
        $attributes['submitted_by_id'] = $requester->id;
        $attributes['created_by_id'] = $requester->id;
    }

    return ChangeRequest::factory()->create($attributes);
}

/**
 * @return array<string, mixed>
 */
function validImplementationFields(array $overrides = []): array
{
    return array_merge([
        'implementation_result' => ImplementationResult::SUCCESS->value,
        'executor_name' => 'Tim Rilis Diskominfostandi',
        'report_source' => 'Laporan tertulis Tim Rilis',
        'summary' => 'Perubahan berhasil diterapkan pada server produksi.',
        'test_results' => 'Pengujian fungsional dan regresi berhasil.',
        'failure_notes' => '',
        'follow_up_action' => '',
        'follow_up_notes' => '',
        'confirmed' => true,
    ], $overrides);
}

function implementationPdf(string $name = 'bukti-implementasi.pdf', int $kilobytes = 100): UploadedFile
{
    return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
}

function implementationReleaseTeamActor(ChangeRequest $rfc, array $taskAttributes = []): User
{
    $user = User::factory()->create();
    $user->assignRole('Tim Rilis');

    $member = ReleaseTeamMember::factory()->create([
        'user_id' => $user->id,
        'is_active' => true,
    ]);

    ReleaseTask::factory()->create(array_merge([
        'change_request_id' => $rfc->id,
        'release_team_member_id' => $member->id,
        'execution_status' => 'in_progress',
        'estimated_days' => 5,
    ], $taskAttributes));

    return $user;
}

function recordImplementation(
    ChangeRequest $rfc,
    User $actor,
    array $overrides = [],
    ?array $files = null,
): ChangeRequestImplementation {
    return app(RfcImplementationService::class)->record(
        $rfc,
        $actor,
        validImplementationFields($overrides),
        $files ?? [implementationPdf()],
    );
}

function implementationRecordRow(
    ChangeRequest $rfc,
    User $actor,
    array $overrides = [],
): ChangeRequestImplementation {
    return ChangeRequestImplementation::create(array_merge([
        'change_request_id' => $rfc->id,
        'recorded_by_id' => $actor->id,
        'implementation_result' => ImplementationResult::SUCCESS->value,
        'started_at' => now()->subHour(),
        'finished_at' => now(),
        'executor_name' => 'Tim Rilis Diskominfostandi',
        'report_source' => 'Laporan tertulis Tim Rilis',
        'summary' => 'Perubahan diterapkan pada lingkungan produksi.',
        'test_results' => 'Pengujian fungsional dan regresi berhasil.',
    ], $overrides));
}

function evaluationNotes(string $suffix = 'implementasi'): string
{
    return 'Evaluasi menyeluruh terhadap hasil '.$suffix.' beserta bukti pendukungnya.';
}

test('Tim Rilis mencatat implementasi sukses dengan bukti privat dan activity audit', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);
    $file = implementationPdf();

    $this->actingAs($team);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [$file])
        ->call('saveImplementation')
        ->assertHasNoErrors()
        ->assertRedirect(route('change-requests.show', $rfc->id));

    $fresh = $rfc->fresh();

    expect($fresh->status)->toBe(RfcStatus::IMPLEMENTED->value);

    $implementation = ChangeRequestImplementation::where('change_request_id', $rfc->id)->sole();

    expect($implementation->recorded_by_id)->toBe($team->id)
        ->and($implementation->implementation_result)->toBe(ImplementationResult::SUCCESS->value)
        ->and($implementation->executor_name)->toBe('Tim Rilis Diskominfostandi')
        ->and($implementation->summary)->toBe('Perubahan berhasil diterapkan pada server produksi.')
        ->and($implementation->follow_up_action)->toBeNull();

    $evidence = Evidence::where('change_request_id', $rfc->id)->sole();

    expect($evidence->evidence_type)->toBe('implementation')
        ->and($evidence->release_task_id)->toBeNull()
        ->and($evidence->uploaded_by_id)->toBe($team->id)
        ->and($evidence->original_filename)->toBe('bukti-implementasi.pdf')
        ->and($evidence->mime_type)->toBe('application/pdf')
        ->and($evidence->file_size)->toBe(102400)
        ->and(strlen($evidence->checksum_sha256))->toBe(64)
        ->and($evidence->file_path)->toStartWith('implementation-evidences/'.$rfc->id.'/')
        ->and($evidence->file_path)->toEndWith('.pdf');

    Storage::disk('local')->assertExists($evidence->file_path);
    Storage::disk('public')->assertMissing($evidence->file_path);

    $activity = Activity::query()
        ->where('subject_type', $rfc->getMorphClass())
        ->where('subject_id', $rfc->id)
        ->get()
        ->first(fn (Activity $activity): bool => data_get($activity->properties, 'new_status') === RfcStatus::IMPLEMENTED->value);

    expect($activity)->not->toBeNull()
        ->and($activity->causer_id)->toBe($team->id)
        ->and(data_get($activity->properties, 'implementation_result'))->toBe(ImplementationResult::SUCCESS->value)
        ->and(data_get($activity->properties, 'executor_name'))->toBe('Tim Rilis Diskominfostandi')
        ->and(data_get($activity->properties, 'started_at'))->not->toBeNull()
        ->and(data_get($activity->properties, 'finished_at'))->not->toBeNull()
        ->and(data_get($activity->properties, 'report_source'))->toBe('Laporan tertulis Tim Rilis')
        ->and(data_get($activity->properties, 'summary'))->toBe('Perubahan berhasil diterapkan pada server produksi.')
        ->and(data_get($activity->properties, 'test_results'))->toBe('Pengujian fungsional dan regresi berhasil.')
        ->and(data_get($activity->properties, 'evidence_count'))->toBe(1)
        ->and(data_get($activity->properties, 'evidence_files.0.name'))->toBe('bukti-implementasi.pdf')
        ->and(data_get($activity->properties, 'evidence_files.0.size'))->toBe(102400)
        ->and(data_get($activity->properties, 'evidence_files.0.mime'))->toBe('application/pdf')
        ->and(data_get($activity->properties, 'evidence_files.0.checksum'))->toBe($evidence->checksum_sha256);
});

test('hasil gagal mewajibkan catatan dan tindak lanjut beserta keterangannya', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    $this->actingAs($team);

    $component = Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields([
            'implementation_result' => ImplementationResult::FAILED->value,
        ]))
        ->set('files', [implementationPdf()]);

    $component->call('saveImplementation')
        ->assertHasErrors(['failure_notes', 'follow_up_action']);

    $component
        ->set('failure_notes', 'Perubahan gagal diterapkan dan layanan dipulihkan.')
        ->set('follow_up_action', FollowUpAction::NEW_RFC->value)
        ->call('saveImplementation')
        ->assertHasErrors(['follow_up_notes']);

    $component
        ->set('follow_up_notes', 'Akan diajukan RFC baru setelah analisis akar masalah.')
        ->call('saveImplementation')
        ->assertHasNoErrors();

    $implementation = ChangeRequestImplementation::where('change_request_id', $rfc->id)->sole();

    expect($rfc->fresh()->status)->toBe(RfcStatus::FAILED->value)
        ->and($implementation->implementation_result)->toBe(ImplementationResult::FAILED->value)
        ->and($implementation->failure_notes)->toBe('Perubahan gagal diterapkan dan layanan dipulihkan.')
        ->and($implementation->follow_up_action)->toBe(FollowUpAction::NEW_RFC->value)
        ->and($implementation->follow_up_notes)->toBe('Akan diajukan RFC baru setelah analisis akar masalah.');
});

test('hasil Belum Berhasil membuat status failed dan tindak lanjut none tidak mewajibkan keterangan', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    $this->actingAs($team);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields([
            'implementation_result' => ImplementationResult::FAILED->value,
            'failure_notes' => 'Perubahan ditolak setelah pengujian regresi.',
            'follow_up_action' => FollowUpAction::NONE->value,
        ]))
        ->set('files', [implementationPdf()])
        ->call('saveImplementation')
        ->assertHasNoErrors();

    $implementation = ChangeRequestImplementation::where('change_request_id', $rfc->id)->sole();

    expect($rfc->fresh()->status)->toBe(RfcStatus::FAILED->value)
        ->and($implementation->implementation_result)->toBe(ImplementationResult::FAILED->value)
        ->and($implementation->failure_notes)->toBe('Perubahan ditolak setelah pengujian regresi.')
        ->and($implementation->follow_up_action)->toBe(FollowUpAction::NONE->value)
        ->and($implementation->follow_up_notes)->toBeNull()
        ->and($rfc->fresh()->releaseTaskFor($team)->execution_status)->toBe('rolled_back')
        ->and(ImplementationResult::labelFor($implementation->implementation_result))->toBe('Belum Berhasil');
});

test('service menolak hasil rolled_back untuk laporan implementasi baru', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    expect(fn () => recordImplementation($rfc, $team, [
        'implementation_result' => ImplementationResult::ROLLED_BACK->value,
        'failure_notes' => 'Perubahan di-rollback ke versi sebelumnya.',
        'follow_up_action' => FollowUpAction::NONE->value,
    ]))->toThrow(RfcImplementationException::class, 'Hasil implementasi hanya dapat Berhasil atau Belum Berhasil.');

    expect(ChangeRequestImplementation::count())->toBe(0)
        ->and(Evidence::count())->toBe(0)
        ->and($rfc->fresh()->status)->toBe(RfcStatus::APPROVED->value);
});

test('data implementasi rolled_back lama tetap terbaca dengan label legacy', function () {
    $requester = implementationUser('Pemohon');
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::FAILED, $requester);

    implementationRecordRow($rfc, $cm, [
        'implementation_result' => ImplementationResult::ROLLED_BACK->value,
        'failure_notes' => 'Perubahan lama dikembalikan ke versi sebelumnya.',
    ]);

    $this->actingAs($cm);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertSee('Rollback dilakukan')
        ->assertSee('Perubahan lama dikembalikan ke versi sebelumnya.')
        ->assertSee('Catatan Belum Berhasil');

    expect(ImplementationResult::labelFor(ImplementationResult::ROLLED_BACK->value))
        ->toBe('Rollback dilakukan');
});

test('validasi menolak isian wajib kosong tanpa bukti dan tanpa konfirmasi', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    $this->actingAs($team);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields([
            'executor_name' => '',
            'report_source' => '',
            'summary' => '',
            'test_results' => '',
            'confirmed' => false,
        ]))
        ->call('saveImplementation')
        ->assertHasErrors([
            'executor_name',
            'report_source',
            'summary',
            'test_results',
            'files',
            'confirmed',
        ]);

    expect(ChangeRequestImplementation::count())->toBe(0)
        ->and(Evidence::count())->toBe(0);
});

test('waktu mulai implementasi memakai jadwal tugas rilis dan waktu selesai memakai saat pencatatan', function () {
    $this->travelTo(now()->startOfSecond());

    $rfc = implementationRfc(RfcStatus::APPROVED);
    $scheduledStart = now()->subHours(2);
    $team = implementationReleaseTeamActor($rfc, [
        'scheduled_start' => $scheduledStart,
        'scheduled_end' => $scheduledStart->copy()->addDays(5),
    ]);

    $this->actingAs($team);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [implementationPdf()])
        ->call('saveImplementation')
        ->assertHasNoErrors();
    $implementation = ChangeRequestImplementation::where('change_request_id', $rfc->id)->sole();

    expect($implementation->started_at->equalTo($scheduledStart))->toBeTrue()
        ->and($implementation->finished_at->equalTo(now()))->toBeTrue();
});

test('waktu mulai implementasi jatuh ke riwayat mulai tugas saat jadwal rilis kosong', function () {
    $this->travelTo(now()->startOfSecond());

    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc, [
        'scheduled_start' => null,
        'scheduled_end' => null,
    ]);

    $startedLoggedAt = now()->subHours(3);
    $task = $rfc->releaseTasks()->sole();

    ReleaseTaskUpdate::factory()->create([
        'release_task_id' => $task->id,
        'change_request_id' => $rfc->id,
        'user_id' => $team->id,
        'type' => 'started',
        'created_at' => $startedLoggedAt,
        'updated_at' => $startedLoggedAt,
    ]);

    $this->actingAs($team);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [implementationPdf()])
        ->call('saveImplementation')
        ->assertHasNoErrors();

    $implementation = ChangeRequestImplementation::where('change_request_id', $rfc->id)->sole();

    expect($implementation->started_at->equalTo($startedLoggedAt))->toBeTrue()
        ->and($implementation->started_at->lessThanOrEqualTo($implementation->finished_at))->toBeTrue()
        ->and($implementation->finished_at->equalTo(now()))->toBeTrue();
});

test('unggahan bukti hanya menerima berkas PDF', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    $this->actingAs($team);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [UploadedFile::fake()->create('bukti.png', 100, 'image/png')])
        ->call('saveImplementation')
        ->assertHasErrors(['files.0']);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg')])
        ->call('saveImplementation')
        ->assertHasErrors(['files.0']);

    expect(Evidence::count())->toBe(0);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [implementationPdf()])
        ->call('saveImplementation')
        ->assertHasNoErrors();

    expect(Evidence::count())->toBe(1);
});

test('validasi menolak ZIP mime palsu dan berkas lebih dari 5 MB', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    $this->actingAs($team);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [UploadedFile::fake()->create('bukti.zip', 100, 'application/zip')])
        ->call('saveImplementation')
        ->assertHasErrors(['files.0']);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [UploadedFile::fake()->create('bukti.pdf', 100, 'application/zip')])
        ->call('saveImplementation')
        ->assertHasErrors(['files.0']);

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', [UploadedFile::fake()->create('bukti-besar.pdf', 5121, 'application/pdf')])
        ->call('saveImplementation')
        ->assertHasErrors(['files.0']);

    expect(Evidence::count())->toBe(0);
});

test('validasi menolak lebih dari lima berkas bukti', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    $this->actingAs($team);

    $files = collect(range(1, 6))
        ->map(fn (int $index): UploadedFile => implementationPdf("bukti-{$index}.pdf"))
        ->all();

    Livewire::test(ImplementChange::class, ['rfc' => $rfc])
        ->set(validImplementationFields())
        ->set('files', $files)
        ->call('saveImplementation')
        ->assertHasErrors(['files']);

    expect(Evidence::count())->toBe(0);
});

test('pemohon, admin, dan change manager mendapat 403 di halaman implementasi', function () {
    $requester = implementationUser('Pemohon');
    $admin = implementationUser('Change Manager');
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::APPROVED, $requester);

    foreach ([$requester, $admin, $cm] as $user) {
        $this->actingAs($user)
            ->get(route('change-requests.implement', $rfc))
            ->assertForbidden();
    }

    Livewire::actingAs($requester)
        ->test(ImplementChange::class, ['rfc' => $rfc])
        ->assertForbidden();

    Livewire::actingAs($admin)
        ->test(ImplementChange::class, ['rfc' => $rfc])
        ->assertForbidden();

    Livewire::actingAs($cm)
        ->test(ImplementChange::class, ['rfc' => $rfc])
        ->assertForbidden();
});

test('RFC dengan status selain approved dan in_progress ditolak di halaman implementasi', function () {
    foreach ([
        RfcStatus::DRAFT,
        RfcStatus::SUBMITTED,
        RfcStatus::IMPLEMENTED,
        RfcStatus::FAILED,
        RfcStatus::CLOSED,
    ] as $status) {
        $rfc = implementationRfc($status);
        $team = implementationReleaseTeamActor($rfc);

        $this->actingAs($team)
            ->get(route('change-requests.implement', $rfc))
            ->assertForbidden();
    }
});

test('service menolak implementasi kedua pada RFC yang sama', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    recordImplementation($rfc, $team);

    expect(fn () => recordImplementation($rfc->fresh(), $team))
        ->toThrow(RfcImplementationException::class);

    expect(ChangeRequestImplementation::where('change_request_id', $rfc->id)->count())->toBe(1)
        ->and(Evidence::where('change_request_id', $rfc->id)->count())->toBe(1);
});

test('menolak implementasi saat tugas masih pending pada policy dan service', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc, [
        'execution_status' => 'pending',
        'estimated_days' => null,
    ]);

    $this->actingAs($team)
        ->get(route('change-requests.implement', $rfc))
        ->assertForbidden();

    expect(fn () => recordImplementation($rfc, $team))
        ->toThrow(
            RfcImplementationException::class,
            'Mulai pengerjaan dan isi estimasi terlebih dahulu sebelum mencatat hasil implementasi.',
        );
});

test('service menolak Super Admin pada RFC berstatus salah', function () {
    $superAdmin = implementationUser('Super Admin');
    $rfc = implementationRfc(RfcStatus::DRAFT);

    expect(fn () => recordImplementation($rfc, $superAdmin))
        ->toThrow(RfcImplementationException::class);

    expect(ChangeRequestImplementation::count())->toBe(0)
        ->and(Evidence::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('implementation-evidences'))->toBe([]);
});

test('service menegakkan penugasan Tim Rilis termasuk untuk Super Admin dan Change Manager', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $superAdmin = implementationUser('Super Admin');
    $cm = implementationUser('Change Manager');

    expect(fn () => recordImplementation($rfc, $superAdmin))
        ->toThrow(RfcImplementationException::class);

    expect(fn () => recordImplementation($rfc->fresh(), $cm))
        ->toThrow(RfcImplementationException::class);

    expect(ChangeRequestImplementation::count())->toBe(0)
        ->and(Evidence::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('implementation-evidences'))->toBe([]);
});

test('kegagalan di tengah transaksi menghapus file dan tidak menyisakan baris', function () {
    $rfc = implementationRfc(RfcStatus::APPROVED);
    $team = implementationReleaseTeamActor($rfc);

    ChangeRequest::updated(function (ChangeRequest $updated): void {
        if ($updated->status === RfcStatus::IN_PROGRESS->value) {
            throw new RuntimeException('Simulasi kegagalan implementasi.');
        }
    });

    expect(fn () => recordImplementation($rfc, $team))
        ->toThrow(RuntimeException::class);

    expect(ChangeRequestImplementation::count())->toBe(0)
        ->and(Evidence::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('implementation-evidences'))->toBe([])
        ->and($rfc->fresh()->status)->toBe(RfcStatus::APPROVED->value);
});

test('staf dapat melihat dan mengunduh bukti implementasi', function () {
    $cm = implementationUser('Change Manager');
    $requester = implementationUser('Pemohon');
    $rfc = implementationRfc(RfcStatus::APPROVED, $requester);
    $team = implementationReleaseTeamActor($rfc);

    recordImplementation($rfc, $team, [], [implementationPdf('bukti-staf.pdf')]);

    $evidence = Evidence::where('change_request_id', $rfc->id)->sole();

    $this->actingAs($cm);

    $this->get(route('change-requests.evidences.show', ['rfc' => $rfc, 'evidence' => $evidence]))
        ->assertOk();

    $this->get(route('change-requests.evidences.show', [
        'rfc' => $rfc,
        'evidence' => $evidence,
        'download' => 1,
    ]))->assertDownload('bukti-staf.pdf');

    $html = Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])->html();

    expect($html)->not->toContain('implementation-evidences')
        ->and($html)->not->toContain('storage/app/private')
        ->and($html)->toContain(route('change-requests.evidences.show', ['rfc' => $rfc, 'evidence' => $evidence]))
        ->and($html)->toContain('data-viewer-title="bukti-staf.pdf"');
});

test('pemohon tidak dapat membuka bukti dan evidence RFC lain menghasilkan 404', function () {
    $cm = implementationUser('Change Manager');
    $requester = implementationUser('Pemohon');
    $rfc = implementationRfc(RfcStatus::APPROVED, $requester);
    $team = implementationReleaseTeamActor($rfc);

    recordImplementation($rfc, $team);

    $evidence = Evidence::where('change_request_id', $rfc->id)->sole();

    $this->actingAs($requester)
        ->get(route('change-requests.evidences.show', ['rfc' => $rfc, 'evidence' => $evidence]))
        ->assertForbidden();

    $otherRfc = implementationRfc(RfcStatus::APPROVED, $requester);
    $otherTeam = implementationReleaseTeamActor($otherRfc);
    recordImplementation($otherRfc, $otherTeam, [], [implementationPdf('bukti-rfc-lain.pdf')]);
    $otherEvidence = Evidence::where('change_request_id', $otherRfc->id)->sole();

    $this->actingAs($cm)
        ->get(route('change-requests.evidences.show', ['rfc' => $rfc, 'evidence' => $otherEvidence]))
        ->assertNotFound();
});

test('bukti lama di disk public tetap dapat dibaca sebagai cadangan', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::IMPLEMENTED);

    Storage::disk('public')->put('evidences/bukti-lama.pdf', '%PDF-1.4 lama');

    $evidence = Evidence::create([
        'change_request_id' => $rfc->id,
        'uploaded_by_id' => $cm->id,
        'evidence_type' => 'uat_signoff',
        'file_path' => 'evidences/bukti-lama.pdf',
        'original_filename' => 'bukti-lama.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 1024,
        'checksum_sha256' => str_repeat('a', 64),
    ]);

    $this->actingAs($cm)
        ->get(route('change-requests.evidences.show', ['rfc' => $rfc, 'evidence' => $evidence]))
        ->assertOk();
});

test('pemohon hanya melihat hasil ringkasan catatan tindak lanjut dan jumlah bukti', function () {
    $cm = implementationUser('Change Manager');
    $requester = implementationUser('Pemohon');
    $rfc = implementationRfc(RfcStatus::APPROVED, $requester);
    $team = implementationReleaseTeamActor($rfc);

    recordImplementation($rfc, $team, [
        'implementation_result' => ImplementationResult::FAILED->value,
        'executor_name' => 'Nama Pelaksana Rahasia',
        'report_source' => 'Sumber Laporan Rahasia',
        'summary' => 'Ringkasan hasil yang boleh dilihat Pemohon.',
        'test_results' => 'Hasil pengujian rahasia internal.',
        'failure_notes' => 'Catatan kegagalan yang boleh dilihat Pemohon.',
        'follow_up_action' => FollowUpAction::ESCALATION->value,
        'follow_up_notes' => 'Keterangan tindak lanjut untuk Pemohon.',
    ], [implementationPdf('bukti-rahasia.pdf')]);

    $this->actingAs($requester);

    $evidence = Evidence::where('change_request_id', $rfc->id)->sole();

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])
        ->assertOk()
        ->assertSee('Hasil Implementasi')
        ->assertSee('Belum Berhasil')
        ->assertSee('Ringkasan hasil yang boleh dilihat Pemohon.')
        ->assertSee('Catatan kegagalan yang boleh dilihat Pemohon.')
        ->assertSee('Eskalasi atau investigasi')
        ->assertSee('Keterangan tindak lanjut untuk Pemohon.')
        ->assertSee('Bukti pendukung: 1 file')
        ->assertDontSee('Nama Pelaksana Rahasia')
        ->assertDontSee('Sumber Laporan Rahasia')
        ->assertDontSee('Hasil pengujian rahasia internal.')
        ->assertDontSee('bukti-rahasia.pdf')
        ->assertDontSee(route('change-requests.evidences.show', ['rfc' => $rfc, 'evidence' => $evidence]), false);

    $history = app(RfcHistoryService::class)->build($rfc->fresh(), false);
    $serialized = json_encode($history);
    $implementationEvent = collect($history['events'])->firstWhere('implementation', true);

    expect($implementationEvent)->not->toBeNull()
        ->and($implementationEvent['note'])->toContain('Hasil: Belum Berhasil')
        ->and($implementationEvent['note'])->toContain('Ringkasan: Ringkasan hasil yang boleh dilihat Pemohon.')
        ->and($implementationEvent['actor_name'])->toBeNull()
        ->and($serialized)->not->toContain('Nama Pelaksana Rahasia')
        ->and($serialized)->not->toContain('Sumber Laporan Rahasia')
        ->and($serialized)->not->toContain('Hasil pengujian rahasia internal.')
        ->and($serialized)->not->toContain('bukti-rahasia.pdf');

    $staffHistory = app(RfcHistoryService::class)->build($rfc->fresh(), true);
    $staffEvent = collect($staffHistory['events'])->firstWhere('implementation', true);

    expect($staffEvent)->not->toBeNull()
        ->and($staffEvent['note'])->toContain('PIC pelaksanaan: Nama Pelaksana Rahasia')
        ->and($staffEvent['note'])->toContain('Jumlah bukti: 1 file')
        ->and($staffEvent['note'])->toContain('bukti-rahasia.pdf');
});

test('tombol catat implementasi hanya untuk Tim Rilis yang ditugaskan dan CM memantau pelaksanaan', function () {
    expect(Route::has('change-requests.upload-evidence'))->toBeFalse();

    $cm = implementationUser('Change Manager');
    $admin = implementationUser('Change Manager');
    $requester = implementationUser('Pemohon');
    $approved = implementationRfc(RfcStatus::APPROVED, $requester);
    $team = implementationReleaseTeamActor($approved);
    $unassignedApproved = implementationRfc(RfcStatus::APPROVED, $requester);
    $implemented = implementationRfc(RfcStatus::IMPLEMENTED, $requester);
    $implementedTeam = implementationReleaseTeamActor($implemented);

    $this->actingAs($team);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $approved])
        ->assertOk()
        ->assertSee('Laporkan hasil pelaksanaan')
        ->assertSee(route('change-requests.implement', $approved));

    $this->actingAs($implementedTeam);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $implemented])
        ->assertOk()
        ->assertDontSee('Selesaikan pekerjaan');

    $this->actingAs($cm);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $unassignedApproved])
        ->assertOk()
        ->assertSee('Disposisi')
        ->assertDontSee('Selesaikan pekerjaan')
        ->assertDontSee(route('change-requests.implement', $unassignedApproved));

    Livewire::test(ShowChangeRequest::class, ['rfc' => $approved])
        ->assertOk()
        ->assertSee('Pantau Pelaksanaan')
        ->assertDontSee('Selesaikan pekerjaan')
        ->assertDontSee(route('change-requests.implement', $approved));

    $this->actingAs($admin);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $approved])
        ->assertOk()
        ->assertDontSee('Selesaikan pekerjaan');

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $approved])
        ->assertOk()
        ->assertDontSee('Selesaikan pekerjaan');
});

test('RFC lama tanpa data implementasi tetap tampil tanpa error', function () {
    $cm = implementationUser('Change Manager');
    $requester = implementationUser('Pemohon');
    $rfc = implementationRfc(RfcStatus::SUBMITTED, $requester);

    $this->actingAs($cm);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Hasil Implementasi');

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Hasil Implementasi');
});

test('CM mencatat evaluasi untuk RFC implemented dan failed tanpa mengubah status', function () {
    $cm = implementationUser('Change Manager');

    foreach ([
        [RfcStatus::IMPLEMENTED, ImplementationResult::SUCCESS],
        [RfcStatus::FAILED, ImplementationResult::FAILED],
    ] as [$status, $result]) {
        $rfc = implementationRfc($status);
        implementationRecordRow($rfc, $cm, [
            'implementation_result' => $result->value,
            'failure_notes' => $result === ImplementationResult::FAILED
                ? 'Perubahan gagal dan layanan telah dipulihkan.'
                : null,
            'follow_up_action' => $result === ImplementationResult::FAILED
                ? FollowUpAction::NONE->value
                : null,
        ]);

        $notes = evaluationNotes($result->value);
        $updated = app(RfcEvaluationService::class)->record($rfc->fresh(), $cm, $notes);

        expect($rfc->fresh()->status)->toBe($status->value)
            ->and($updated->evaluated_by_id)->toBe($cm->id)
            ->and($updated->evaluated_at)->not->toBeNull()
            ->and($updated->evaluation_notes)->toBe($notes);

        $activity = Activity::query()
            ->where('subject_type', $rfc->getMorphClass())
            ->where('subject_id', $rfc->id)
            ->get()
            ->first(fn (Activity $activity): bool => data_get($activity->properties, 'event') === 'evaluation_recorded');

        expect($activity)->not->toBeNull()
            ->and($activity->causer_id)->toBe($cm->id)
            ->and(data_get($activity->properties, 'status'))->toBe($status->value)
            ->and(data_get($activity->properties, 'old_status'))->toBe($status->value)
            ->and(data_get($activity->properties, 'new_status'))->toBe($status->value)
            ->and(data_get($activity->properties, 'implementation_result'))->toBe($result->value)
            ->and(data_get($activity->properties, 'evaluation_notes'))->toBe($notes)
            ->and(data_get($activity->properties, 'evaluated_at'))->not->toBeNull();
    }
});

test('Change Manager mencatat evaluasi dan menutup RFC lewat halaman gabungan', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::IMPLEMENTED);

    implementationRecordRow($rfc, $cm, [
        'summary' => 'Ringkasan implementasi untuk halaman evaluasi.',
        'test_results' => 'Pengujian evaluasi berhasil.',
        'follow_up_action' => FollowUpAction::ESCALATION->value,
        'follow_up_notes' => 'Tindak lanjut evaluasi untuk staf.',
    ]);

    Evidence::create([
        'change_request_id' => $rfc->id,
        'uploaded_by_id' => $cm->id,
        'evidence_type' => 'implementation',
        'file_path' => 'implementation-evidences/'.$rfc->id.'/bukti-evaluasi.pdf',
        'original_filename' => 'bukti-evaluasi.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 2048,
        'checksum_sha256' => str_repeat('b', 64),
    ]);

    $notes = evaluationNotes('implementasi halaman gabungan');

    $this->actingAs($cm);

    Livewire::test(EvaluateAndCloseRfc::class, ['rfc' => $rfc->fresh()])
        ->assertOk()
        ->assertSee('Ringkasan Hasil Implementasi')
        ->assertSee('Tim Rilis Diskominfostandi')
        ->assertSee('Ringkasan implementasi untuk halaman evaluasi.')
        ->assertSee('Pengujian evaluasi berhasil.')
        ->assertSee('Eskalasi atau investigasi')
        ->assertSee('Tindak lanjut evaluasi untuk staf.')
        ->assertSee('bukti-evaluasi.pdf')
        ->set('notes', $notes)
        ->set('confirmed', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('change-requests.show', $rfc->id));

    $fresh = $rfc->fresh();

    expect($fresh->status)->toBe(RfcStatus::CLOSED->value)
        ->and($fresh->implementation->evaluation_notes)->toBe($notes)
        ->and($fresh->closure_notes)->toBe($notes);
});

test('evaluasi ganda tanpa implementasi status salah dan catatan pendek ditolak', function () {
    $cm = implementationUser('Change Manager');

    $evaluatedRfc = implementationRfc(RfcStatus::IMPLEMENTED);
    implementationRecordRow($evaluatedRfc, $cm);
    app(RfcEvaluationService::class)->record($evaluatedRfc->fresh(), $cm, evaluationNotes('pertama'));

    expect(fn () => app(RfcEvaluationService::class)->record(
        $evaluatedRfc->fresh(),
        $cm,
        evaluationNotes('kedua'),
    ))->toThrow(RfcEvaluationException::class);

    $withoutImplementation = implementationRfc(RfcStatus::IMPLEMENTED);

    expect(fn () => app(RfcEvaluationService::class)->record(
        $withoutImplementation,
        $cm,
        evaluationNotes('tanpa implementasi'),
    ))->toThrow(RfcEvaluationException::class);

    $wrongStatus = implementationRfc(RfcStatus::APPROVED);
    implementationRecordRow($wrongStatus, $cm);

    expect(fn () => app(RfcEvaluationService::class)->record(
        $wrongStatus,
        $cm,
        evaluationNotes('status salah'),
    ))->toThrow(RfcEvaluationException::class);

    $shortNotesRfc = implementationRfc(RfcStatus::IMPLEMENTED);
    implementationRecordRow($shortNotesRfc, $cm);

    $this->actingAs($cm);

    Livewire::test(EvaluateAndCloseRfc::class, ['rfc' => $shortNotesRfc])
        ->set('notes', 'Terlalu pendek')
        ->set('confirmed', true)
        ->call('save')
        ->assertHasErrors(['notes']);

    expect(fn () => app(RfcEvaluationService::class)->record(
        $shortNotesRfc->fresh(),
        $cm,
        'Terlalu pendek',
    ))->toThrow(RfcEvaluationException::class);

    expect($shortNotesRfc->fresh()->implementation->evaluated_at)->toBeNull();
});

test('penutupan langsung lewat service sebelum evaluasi ditolak, halaman gabungan tetap tersedia bagi Change Manager', function () {
    $cm = implementationUser('Change Manager');
    $superAdmin = implementationUser('Super Admin');

    foreach ([RfcStatus::IMPLEMENTED, RfcStatus::FAILED] as $status) {
        $rfc = implementationRfc($status);
        implementationRecordRow($rfc, $cm);

        Livewire::actingAs($cm)
            ->test(EvaluateAndCloseRfc::class, ['rfc' => $rfc])
            ->assertOk();

        $this->actingAs($cm)
            ->get(route('change-requests.evaluate-and-close', $rfc))
            ->assertOk();

        expect(fn () => app(RfcClosureService::class)->close(
            $rfc->fresh(),
            $cm,
            'Catatan penutupan sebelum evaluasi.',
        ))->toThrow(RfcClosureException::class);

        expect(fn () => app(RfcClosureService::class)->close(
            $rfc->fresh(),
            $superAdmin,
            'Catatan penutupan sebelum evaluasi.',
        ))->toThrow(RfcClosureException::class);

        $fresh = $rfc->fresh();

        expect($fresh->status)->toBe($status->value)
            ->and($fresh->closed_at)->toBeNull()
            ->and($fresh->closed_by_id)->toBeNull()
            ->and($fresh->closure_notes)->toBeNull();
    }
});

test('evaluasi dan penutupan gabungan menyimpan satu catatan serta activity evaluation dan closure', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::IMPLEMENTED);

    implementationRecordRow($rfc, $cm);
    $notes = 'RFC ditutup setelah seluruh bukti dan evaluasi diverifikasi.';

    $this->actingAs($cm);

    Livewire::test(EvaluateAndCloseRfc::class, ['rfc' => $rfc->fresh()])
        ->assertSee('Ringkasan Hasil Implementasi')
        ->set('notes', $notes)
        ->call('save')
        ->assertHasErrors(['confirmed'])
        ->set('confirmed', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('change-requests.show', $rfc->id));

    $fresh = $rfc->fresh();

    expect($fresh->status)->toBe(RfcStatus::CLOSED->value)
        ->and($fresh->closed_at)->not->toBeNull()
        ->and($fresh->closed_by_id)->toBe($cm->id)
        ->and($fresh->closure_notes)->toBe($notes)
        ->and($fresh->implementation->evaluation_notes)->toBe($notes)
        ->and($fresh->implementation->evaluated_by_id)->toBe($cm->id)
        ->and($fresh->implementation->evaluated_at)->not->toBeNull();

    $activities = Activity::query()
        ->where('subject_type', $rfc->getMorphClass())
        ->where('subject_id', $rfc->id)
        ->get();

    $evaluationActivity = $activities->first(
        fn (Activity $activity): bool => data_get($activity->properties, 'event') === 'evaluation_recorded'
    );
    $closureActivity = $activities->first(
        fn (Activity $activity): bool => data_get($activity->properties, 'event') === 'closure_recorded'
    );

    expect($evaluationActivity)->not->toBeNull()
        ->and($closureActivity)->not->toBeNull()
        ->and($closureActivity->causer_id)->toBe($cm->id)
        ->and(data_get($closureActivity->properties, 'old_status'))->toBe(RfcStatus::IMPLEMENTED->value)
        ->and(data_get($closureActivity->properties, 'new_status'))->toBe(RfcStatus::CLOSED->value)
        ->and(data_get($closureActivity->properties, 'outcome'))->toBe('successful')
        ->and(data_get($closureActivity->properties, 'implementation_result'))->toBe(ImplementationResult::SUCCESS->value)
        ->and(data_get($closureActivity->properties, 'closure_notes'))->toBe($notes)
        ->and(data_get($closureActivity->properties, 'evaluation_notes'))->toBe($notes);

    $staffHistory = app(RfcHistoryService::class)->build($fresh, true);
    $staffEvaluationEvent = collect($staffHistory['events'])->firstWhere('key', 'evaluation_recorded');
    $staffClosureEvent = collect($staffHistory['events'])->firstWhere('key', RfcStatus::CLOSED->value);

    expect($staffEvaluationEvent)->not->toBeNull()
        ->and($staffEvaluationEvent['label'])->toBe('Evaluasi dicatat')
        ->and($staffEvaluationEvent['note'])->toContain($notes)
        ->and($staffClosureEvent)->not->toBeNull()
        ->and($staffClosureEvent['note'])->toContain('Outcome: Berhasil')
        ->and($staffClosureEvent['note'])->toContain('Catatan penutupan: '.$notes);

    $ownerHistory = app(RfcHistoryService::class)->build($fresh, false);
    $ownerClosureEvent = collect($ownerHistory['events'])->firstWhere('key', RfcStatus::CLOSED->value);

    expect(collect($ownerHistory['events'])->firstWhere('key', 'evaluation_recorded'))->toBeNull()
        ->and($ownerClosureEvent)->not->toBeNull()
        ->and($ownerClosureEvent['note'])->toBeNull()
        ->and(json_encode($ownerHistory))->not->toContain($notes);
});

test('RFC failed yang ditutup mencatat outcome unsuccessful', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::FAILED);

    implementationRecordRow($rfc, $cm, [
        'implementation_result' => ImplementationResult::FAILED->value,
        'failure_notes' => 'Perubahan gagal dan rollback telah diverifikasi.',
        'follow_up_action' => FollowUpAction::NONE->value,
    ]);

    app(RfcEvaluationService::class)->record($rfc->fresh(), $cm, evaluationNotes('kegagalan'));
    app(RfcClosureService::class)->close(
        $rfc->fresh(),
        $cm,
        'RFC ditutup setelah kegagalan dan rollback dievaluasi.',
    );

    $activity = Activity::query()
        ->where('subject_type', $rfc->getMorphClass())
        ->where('subject_id', $rfc->id)
        ->get()
        ->first(fn (Activity $activity): bool => data_get($activity->properties, 'event') === 'closure_recorded');

    expect($rfc->fresh()->status)->toBe(RfcStatus::CLOSED->value)
        ->and($activity)->not->toBeNull()
        ->and(data_get($activity->properties, 'outcome'))->toBe('unsuccessful')
        ->and(data_get($activity->properties, 'implementation_result'))->toBe(ImplementationResult::FAILED->value);
});

test('Pemohon dan Super Admin mendapat 403 di halaman evaluasi dan penutupan serta tidak melihat catatan internal', function () {
    $cm = implementationUser('Change Manager');
    $requester = implementationUser('Pemohon');
    $admin = implementationUser('Super Admin');
    $staff = implementationUser('Change Manager');

    $pending = implementationRfc(RfcStatus::IMPLEMENTED, $requester);
    implementationRecordRow($pending, $cm);

    $evaluated = implementationRfc(RfcStatus::IMPLEMENTED, $requester);
    implementationRecordRow($evaluated, $cm);
    $evaluationNotes = evaluationNotes('visibilitas');
    app(RfcEvaluationService::class)->record($evaluated->fresh(), $cm, $evaluationNotes);

    foreach ([$requester, $admin] as $user) {
        $this->actingAs($user)
            ->get(route('change-requests.evaluate-and-close', $pending))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('change-requests.evaluate-and-close', $evaluated))
            ->assertForbidden();
    }

    $this->actingAs($admin);

    $this->get(route('change-requests.show', $pending->fresh()))->assertForbidden();

    $closureNotes = 'Catatan penutupan internal yang hanya untuk staf.';
    $closed = app(RfcClosureService::class)->close($evaluated->fresh(), $cm, $closureNotes);

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $closed])
        ->assertOk()
        ->assertDontSee('Catat Evaluasi')
        ->assertDontSee('Tutup RFC')
        ->assertDontSee('Evaluasi dan Penutupan')
        ->assertDontSee($evaluationNotes)
        ->assertDontSee($closureNotes);

    $this->actingAs($staff);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $closed])
        ->assertOk()
        ->assertSee('Evaluasi dan Penutupan')
        ->assertSee($evaluationNotes)
        ->assertSeeHtml('Catatan Evaluasi & Penutupan')
        ->assertDontSee('Evaluasi & Tutup RFC');
});

test('penutupan kedua dan evaluasi ulang RFC closed ditolak', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::IMPLEMENTED);

    implementationRecordRow($rfc, $cm);
    app(RfcEvaluationService::class)->record($rfc->fresh(), $cm, evaluationNotes('sebelum penutupan'));

    $firstNotes = 'Catatan penutupan pertama yang sah.';
    $closed = app(RfcClosureService::class)->close($rfc->fresh(), $cm, $firstNotes);

    expect(fn () => app(RfcClosureService::class)->close(
        $closed,
        $cm,
        'Catatan penutupan kedua yang seharusnya ditolak.',
    ))->toThrow(RfcClosureException::class);

    expect(fn () => app(RfcEvaluationService::class)->record(
        $closed,
        $cm,
        evaluationNotes('ulang'),
    ))->toThrow(RfcEvaluationException::class);

    $closureActivityCount = Activity::query()
        ->where('subject_type', $rfc->getMorphClass())
        ->where('subject_id', $rfc->id)
        ->get()
        ->filter(fn (Activity $activity): bool => data_get($activity->properties, 'event') === 'closure_recorded')
        ->count();

    expect($closed->fresh()->status)->toBe(RfcStatus::CLOSED->value)
        ->and($closed->fresh()->closure_notes)->toBe($firstNotes)
        ->and($closureActivityCount)->toBe(1);
});

test('kegagalan di tengah transaksi penutupan tidak meninggalkan perubahan setengah jalan', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::IMPLEMENTED);

    implementationRecordRow($rfc, $cm);
    app(RfcEvaluationService::class)->record($rfc->fresh(), $cm, evaluationNotes('sebelum kegagalan'));

    ChangeRequest::updated(function (ChangeRequest $updated): void {
        if ($updated->status === RfcStatus::CLOSED->value) {
            throw new RuntimeException('Simulasi kegagalan penutupan.');
        }
    });

    expect(fn () => app(RfcClosureService::class)->close(
        $rfc->fresh(),
        $cm,
        'Catatan penutupan yang gagal di tengah transaksi.',
    ))->toThrow(RuntimeException::class);

    $fresh = $rfc->fresh();

    expect($fresh->status)->toBe(RfcStatus::IMPLEMENTED->value)
        ->and($fresh->closed_at)->toBeNull()
        ->and($fresh->closed_by_id)->toBeNull()
        ->and($fresh->closure_notes)->toBeNull()
        ->and($fresh->implementation->evaluated_at)->not->toBeNull();

    $closureActivity = Activity::query()
        ->where('subject_type', $rfc->getMorphClass())
        ->where('subject_id', $rfc->id)
        ->get()
        ->first(fn (Activity $activity): bool => data_get($activity->properties, 'event') === 'closure_recorded');

    expect($closureActivity)->toBeNull();
});

test('kegagalan penutupan membatalkan evaluasi pada alur gabungan', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::IMPLEMENTED);

    implementationRecordRow($rfc, $cm);

    ChangeRequest::updated(function (ChangeRequest $updated): void {
        if ($updated->status === RfcStatus::CLOSED->value) {
            throw new RuntimeException('Simulasi kegagalan penutupan gabungan.');
        }
    });

    expect(fn () => app(RfcEvaluationClosureService::class)->recordAndClose(
        $rfc->fresh(),
        $cm,
        evaluationNotes('rollback gabungan'),
    ))->toThrow(RuntimeException::class);

    $fresh = $rfc->fresh();

    expect($fresh->status)->toBe(RfcStatus::IMPLEMENTED->value)
        ->and($fresh->closed_at)->toBeNull()
        ->and($fresh->closure_notes)->toBeNull()
        ->and($fresh->implementation->evaluated_at)->toBeNull()
        ->and($fresh->implementation->evaluation_notes)->toBeNull();
});

test('RFC lama berstatus closed tanpa data implementasi tetap tampil tanpa error', function () {
    $cm = implementationUser('Change Manager');
    $requester = implementationUser('Pemohon');
    $rfc = implementationRfc(RfcStatus::CLOSED, $requester);

    $this->actingAs($cm);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Hasil Implementasi')
        ->assertDontSee('Evaluasi dan Penutupan');

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Hasil Implementasi')
        ->assertDontSee('Evaluasi dan Penutupan');
});

test('tombol evaluasi dan penutupan mengikuti status serta prasyarat implementasi', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::IMPLEMENTED);

    implementationRecordRow($rfc, $cm);

    $this->actingAs($cm);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])
        ->assertOk()
        ->assertSeeHtml('Evaluasi & Tutup RFC')
        ->assertSee(route('change-requests.evaluate-and-close', $rfc))
        ->assertDontSee('Tutup RFC aktif setelah evaluasi dicatat');

    app(RfcEvaluationService::class)->record($rfc->fresh(), $cm, evaluationNotes('tombol'));

    $evaluated = $rfc->fresh();

    Livewire::test(ShowChangeRequest::class, ['rfc' => $evaluated])
        ->assertOk()
        ->assertSeeHtml('Evaluasi & Tutup RFC')
        ->assertSee(route('change-requests.evaluate-and-close', $evaluated));

    $withoutImplementation = implementationRfc(RfcStatus::IMPLEMENTED);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $withoutImplementation])
        ->assertOk()
        ->assertDontSee(route('change-requests.evaluate-and-close', $withoutImplementation));
});

test('change manager dapat mengevaluasi dan menutup rfc berstatus failed', function () {
    $cm = implementationUser('Change Manager');
    $rfc = implementationRfc(RfcStatus::FAILED);

    implementationRecordRow($rfc, $cm, [
        'implementation_result' => ImplementationResult::FAILED->value,
        'failure_notes' => 'Perubahan gagal dan layanan dipulihkan.',
        'follow_up_action' => FollowUpAction::NONE->value,
    ]);

    $notes = 'Tiket ditutup setelah rollback diverifikasi melalui evaluasi.';

    $this->actingAs($cm);

    Livewire::test(EvaluateAndCloseRfc::class, ['rfc' => $rfc->fresh()])
        ->set('notes', $notes)
        ->set('confirmed', true)
        ->call('save')
        ->assertHasNoErrors();

    expect($rfc->fresh()->status)->toBe(RfcStatus::CLOSED->value)
        ->and($rfc->fresh()->closure_notes)->toBe($notes)
        ->and($rfc->fresh()->implementation->evaluation_notes)->toBe($notes);
});
test('endpoint bukti implementasi hanya dapat diakses Tim Rilis yang ditugaskan', function () {
    $requester = implementationUser('Pemohon');
    $otherRequester = implementationUser('Pemohon');

    $rfc = implementationRfc(RfcStatus::IMPLEMENTED, $requester);
    $assigned = implementationReleaseTeamActor($rfc);

    $otherRfc = implementationRfc(RfcStatus::IMPLEMENTED, $otherRequester);
    $unassigned = implementationReleaseTeamActor($otherRfc);

    $filePath = 'implementation-evidences/'.$rfc->id.'/bukti-implementasi.pdf';

    Storage::disk('local')->put($filePath, '%PDF-1.4 test evidence');

    $evidence = Evidence::create([
        'change_request_id' => $rfc->id,
        'uploaded_by_id' => $assigned->id,
        'evidence_type' => 'implementation',
        'file_path' => $filePath,
        'original_filename' => 'bukti-implementasi.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 23,
        'checksum_sha256' => hash('sha256', '%PDF-1.4 test evidence'),
    ]);

    $url = route('change-requests.evidences.show', [
        'rfc' => $rfc->id,
        'evidence' => $evidence->id,
    ]);

    // Tim Rilis yang ditugaskan dapat melihat bukti.
    $this->actingAs($assigned)
        ->get($url)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // Tim Rilis yang ditugaskan dapat mengunduh bukti.
    $this->actingAs($assigned)
        ->get($url.'?download=1')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // Tim Rilis yang ditugaskan pada RFC lain ditolak.
    $this->actingAs($unassigned)
        ->get($url)
        ->assertForbidden();

    // Pemilik RFC tidak otomatis mendapat akses bukti implementasi.
    $this->actingAs($requester)
        ->get($url)
        ->assertForbidden();

    // Pemohon lain juga ditolak.
    $this->actingAs($otherRequester)
        ->get($url)
        ->assertForbidden();

    // Evidence dari RFC lain tidak boleh diakses melalui URL RFC ini.
    $otherFilePath = 'implementation-evidences/'.$otherRfc->id.'/bukti-lain.pdf';

    Storage::disk('local')->put($otherFilePath, '%PDF-1.4 other evidence');

    $otherEvidence = Evidence::create([
        'change_request_id' => $otherRfc->id,
        'uploaded_by_id' => $unassigned->id,
        'evidence_type' => 'implementation',
        'file_path' => $otherFilePath,
        'original_filename' => 'bukti-lain.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 25,
        'checksum_sha256' => hash('sha256', '%PDF-1.4 other evidence'),
    ]);

    $mismatchedUrl = route('change-requests.evidences.show', [
        'rfc' => $rfc->id,
        'evidence' => $otherEvidence->id,
    ]);

    $this->actingAs($assigned)
        ->get($mismatchedUrl)
        ->assertNotFound();
});
