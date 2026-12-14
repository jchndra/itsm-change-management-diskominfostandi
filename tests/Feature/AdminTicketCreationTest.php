<?php

use App\Enums\DecisionStatus;
use App\Enums\RfcStatus;
use App\Enums\ServiceCategory;
use App\Enums\TicketPriority;
use App\Livewire\ChangeRequests\ListChangeRequests;
use App\Livewire\ChangeRequests\ReviewByChangeManager;
use App\Livewire\ChangeRequests\ShowChangeRequest;
use App\Models\Application;
use App\Models\ChangeRequest;
use App\Models\Opd;
use App\Models\User;
use App\Services\RfcHistoryService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->opd = Opd::factory()->create(['name' => 'Dinas Uji Tiket']);
    $this->pemohon = User::factory()->create([
        'name' => 'Pemohon Tiket',
        'opd_id' => $this->opd->id,
    ]);
    $this->pemohon->assignRole('Pemohon');

    $this->cm = User::factory()->create(['name' => 'Change Manager Tiket']);
    $this->cm->assignRole('Change Manager');

    $this->application = Application::factory()->create([
        'name' => 'Aplikasi Uji Tiket',
        'opd_id' => $this->opd->id,
    ]);

    $this->makeRfc = fn (array $attributes = []): ChangeRequest => ChangeRequest::factory()->create(array_merge([
        'submitted_by_id' => $this->pemohon->id,
        'created_by_id' => $this->pemohon->id,
        'application_id' => $this->application->id,
        'status' => RfcStatus::TICKET_CREATED->value,
        'change_type' => 'normal',
        'title' => 'Perubahan Aplikasi Uji',
    ], $attributes));

    $this->fillReview = function ($component, array $overrides = []): void {
        $values = array_merge([
            'risk_level' => 'Rendah',
            'impact_level' => 'Sedang',
            'urgency_level' => 'Normal',
            'classification' => 'Normal Change',
            'analysis_notes' => 'Analisis risiko dan rencana mitigasi untuk pengujian.',
            'decisionStatus' => DecisionStatus::REVISION_REQUIRED->value,
            'notes' => 'Dokumen perlu dilengkapi sebelum disetujui.',
            'confirmed' => true,
        ], $overrides);

        foreach ($values as $property => $value) {
            $component->set($property, $value);
        }
    };
});

test('change manager menerbitkan tiket dan menyimpan metadata saat keputusan disimpan', function () {
    $this->actingAs($this->cm);

    $rfc = ($this->makeRfc)();
    $year = now()->format('Y');

    $component = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Penetapan Tiket Change')
        ->assertSee('Terbit saat disimpan');

    ($this->fillReview)($component);

    $component->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('change-requests.index'));

    $fresh = $rfc->fresh();

    expect($fresh->status)->toBe(RfcStatus::NEEDS_REVISION->value)
        ->and($fresh->ticket_number)->toBe("CHG-{$year}-0001")
        ->and($fresh->priority)->toBe(TicketPriority::MEDIUM)
        ->and($fresh->category)->toBe(ServiceCategory::APPLICATION)
        ->and($fresh->verification_note)->toBeNull()
        ->and($fresh->ticket_created_by_id)->toBe($this->cm->id)
        ->and($fresh->ticket_created_at)->not->toBeNull();

    expect(session('message'))->toBe('Tinjauan Change Manager berhasil disimpan.');

    $activity = Activity::query()
        ->where('subject_type', $fresh->getMorphClass())
        ->where('subject_id', $fresh->id)
        ->get()
        ->first(fn (Activity $item): bool => data_get($item->properties, 'event') === 'ticket_created');

    expect($activity)->not->toBeNull()
        ->and($activity->causer_id)->toBe($this->cm->id)
        ->and(data_get($activity->properties, 'ticket_number'))->toBe($fresh->ticket_number)
        ->and(data_get($activity->properties, 'priority'))->toBe(TicketPriority::MEDIUM->value)
        ->and(data_get($activity->properties, 'category'))->toBe(ServiceCategory::APPLICATION->value);
});

test('dua tiket berurutan memperoleh nomor tiket berurutan', function () {
    $this->actingAs($this->cm);

    $firstRfc = ($this->makeRfc)();
    $secondRfc = ($this->makeRfc)();

    $first = Livewire::test(ReviewByChangeManager::class, ['rfc' => $firstRfc]);
    ($this->fillReview)($first);
    $first->call('submit')->assertHasNoErrors();

    $second = Livewire::test(ReviewByChangeManager::class, ['rfc' => $secondRfc]);
    ($this->fillReview)($second);
    $second->call('submit')->assertHasNoErrors();

    $year = now()->format('Y');

    expect($firstRfc->fresh()->ticket_number)->toBe("CHG-{$year}-0001")
        ->and($secondRfc->fresh()->ticket_number)->toBe("CHG-{$year}-0002");
});

test('generator nomor tiket memperhitungkan RFC yang sudah soft deleted', function () {
    $this->actingAs($this->cm);

    $deleted = ($this->makeRfc)([
        'status' => RfcStatus::APPROVED->value,
        'ticket_number' => 'CHG-'.now()->format('Y').'-0007',
    ]);
    $deleted->delete();

    $rfc = ($this->makeRfc)();
    $component = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc]);
    ($this->fillReview)($component);
    $component->call('submit')->assertHasNoErrors();

    expect($rfc->fresh()->ticket_number)->toBe('CHG-'.now()->format('Y').'-0008');
});

test('RFC yang dikembalikan memakai kembali nomor tiket lama dan kategori sebelumnya', function () {
    $this->actingAs($this->cm);

    $ticketNumber = 'CHG-'.now()->format('Y').'-0456';
    $rfc = ($this->makeRfc)([
        'status' => RfcStatus::RETURNED_TO_VERIFIER->value,
        'ticket_number' => $ticketNumber,
        'priority' => TicketPriority::URGENT->value,
        'category' => ServiceCategory::DATABASE->value,
        'verification_note' => 'Catatan tiket sebelumnya.',
        'ticket_created_at' => now()->subDay(),
        'ticket_created_by_id' => $this->cm->id,
    ]);

    $component = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc])
        ->assertOk();

    ($this->fillReview)($component, [
        'decisionStatus' => DecisionStatus::REJECTED->value,
        'notes' => 'RFC tidak dapat dilanjutkan.',
    ]);

    $component->call('submit')->assertHasNoErrors();

    $fresh = $rfc->fresh();

    expect($fresh->ticket_number)->toBe($ticketNumber)
        ->and($fresh->status)->toBe(RfcStatus::REJECTED->value)
        ->and($fresh->priority)->toBe(TicketPriority::MEDIUM)
        ->and($fresh->category)->toBe(ServiceCategory::DATABASE)
        ->and($fresh->verification_note)->toBe('Catatan tiket sebelumnya.');
});

test('prioritas tiket diturunkan dari urgensi evaluasi risiko', function (string $urgency, TicketPriority $expectedPriority) {
    $this->actingAs($this->cm);

    $rfc = ($this->makeRfc)();
    $component = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc]);

    ($this->fillReview)($component, ['urgency_level' => $urgency]);

    $component->call('submit')->assertHasNoErrors();

    expect($rfc->fresh()->priority)->toBe($expectedPriority);
})->with([
    'rendah' => ['Rendah', TicketPriority::LOW],
    'normal' => ['Normal', TicketPriority::MEDIUM],
    'tinggi' => ['Tinggi', TicketPriority::HIGH],
    'emergency' => ['Emergency', TicketPriority::URGENT],
]);

test('klasifikasi emergency change menghasilkan prioritas darurat', function () {
    $this->actingAs($this->cm);

    $rfc = ($this->makeRfc)([
        'change_type' => 'emergency',
        'emergency_unconfirmed' => true,
    ]);

    $component = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc]);

    ($this->fillReview)($component, [
        'urgency_level' => 'Normal',
        'classification' => 'Emergency Change',
    ]);

    $component->call('submit')->assertHasNoErrors();

    expect($rfc->fresh()->priority)->toBe(TicketPriority::URGENT);
});

test('otorisasi halaman tinjauan dan pembatasan status RFC', function () {
    $rfc = ($this->makeRfc)();

    $this->actingAs($this->pemohon)
        ->get(route('change-requests.cm-review', $rfc))
        ->assertForbidden();

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('Super Admin');

    $this->actingAs($superAdmin)
        ->get(route('change-requests.cm-review', $rfc))
        ->assertForbidden();

    $this->actingAs($this->cm)
        ->get(route('change-requests.cm-review', $rfc))
        ->assertOk()
        ->assertSee('Evaluasi Risiko')
        ->assertDontSee('Penetapan Tiket Change');

    foreach ([RfcStatus::DRAFT, RfcStatus::APPROVED] as $status) {
        $invalidRfc = ($this->makeRfc)(['status' => $status->value]);

        $this->actingAs($this->cm)
            ->get(route('change-requests.cm-review', $invalidRfc))
            ->assertForbidden();
    }
});

test('Pemohon dan staf melihat nomor tiket tanpa metadata penetapan tiket', function () {
    $this->actingAs($this->cm);

    $rfc = ($this->makeRfc)();
    $component = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc]);
    ($this->fillReview)($component);
    $component->call('submit')->assertHasNoErrors();

    $fresh = $rfc->fresh();

    $this->actingAs($this->pemohon);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $fresh])
        ->assertOk()
        ->assertSee('Nomor Tiket')
        ->assertSee($fresh->ticket_number)
        ->assertDontSee('Prioritas')
        ->assertDontSee('Kategori Layanan')
        ->assertDontSee('Catatan Pemeriksaan Awal')
        ->assertDontSee('Ditetapkan Petugas');

    $this->actingAs($this->cm);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $fresh])
        ->assertOk()
        ->assertSee('Nomor Tiket')
        ->assertSee($fresh->ticket_number)
        ->assertDontSee('Kategori Layanan')
        ->assertDontSee('Catatan Pemeriksaan Awal')
        ->assertDontSee('Ditetapkan Petugas');
});

test('pencarian daftar staf menemukan RFC melalui nomor tiket', function () {
    $this->actingAs($this->cm);

    $year = now()->format('Y');
    $target = ($this->makeRfc)([
        'ticket_number' => "CHG-{$year}-0042",
        'title' => 'Target Pencarian Nomor Tiket',
    ]);
    $other = ($this->makeRfc)(['title' => 'RFC Yang Tidak Cocok']);

    $this->get(route('change-requests.index', ['q' => $target->ticket_number]))
        ->assertOk()
        ->assertSee($target->ticket_number)
        ->assertSee($target->title)
        ->assertDontSee($other->title);
});

test('klik ganda tidak membuat nomor tiket kedua ketika status berubah di tengah proses', function () {
    $this->actingAs($this->cm);

    $rfc = ($this->makeRfc)();
    $first = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc]);
    $second = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc]);

    ($this->fillReview)($first);
    ($this->fillReview)($second);

    $first->call('submit')->assertHasNoErrors();

    $ticketNumber = $rfc->fresh()->ticket_number;
    $activityCount = Activity::query()
        ->where('subject_type', $rfc->getMorphClass())
        ->where('subject_id', $rfc->id)
        ->get()
        ->filter(fn (Activity $activity): bool => data_get($activity->properties, 'event') === 'ticket_created')
        ->count();

    // Percobaan kedua ditolak karena status RFC sudah berubah.
    $second->call('submit')->assertHasErrors(['status']);

    expect($rfc->fresh()->ticket_number)->toBe($ticketNumber)
        ->and(ChangeRequest::whereNotNull('ticket_number')->count())->toBe(1)
        ->and($activityCount)->toBe(1);
});

test('kejadian tiket oleh Change Manager muncul pada riwayat proses', function () {
    $this->actingAs($this->cm);

    $rfc = ($this->makeRfc)();
    $component = Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc]);
    ($this->fillReview)($component);
    $component->call('submit')->assertHasNoErrors();

    $fresh = $rfc->fresh();
    $staffEvents = collect(app(RfcHistoryService::class)->build($fresh, true)['events']);
    $ownerEvents = collect(app(RfcHistoryService::class)->build($fresh, false)['events']);

    // Change Manager yang menerbitkan tiket adalah pelaku pada alur baru,
    // sehingga kejadian tiket tampil untuk staf. Pemohon memakai label netral.
    expect($staffEvents->pluck('label')->contains(
        fn (string $label): bool => str_contains($label, 'Tiket Change')
    ))->toBeTrue()
        ->and($ownerEvents->pluck('label')->contains(
            fn (string $label): bool => str_contains($label, 'Tiket Change')
        ))->toBeFalse()
        ->and($staffEvents->pluck('actor_name')->contains($this->cm->name))->toBeTrue();

    Livewire::actingAs($this->cm)
        ->test(ShowChangeRequest::class, ['rfc' => $fresh])
        ->assertOk()
        ->assertSee('Nomor Tiket')
        ->assertSee($fresh->ticket_number)
        ->assertDontSee('Ditetapkan Petugas');
});

test('daftar RFC menampilkan aksi tinjau dan putuskan tanpa halaman buat tiket terpisah', function () {
    $pending = ($this->makeRfc)([
        'title' => 'RFC Menunggu Tinjauan',
        'status' => RfcStatus::TICKET_CREATED->value,
    ]);

    $this->actingAs($this->cm)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Daftar RFC')
        ->assertDontSee('Verifikasi & Buat Tiket')
        ->assertDontSee('Ajukan RFC');

    Livewire::test(ListChangeRequests::class)
        ->assertOk()
        ->assertSee($pending->title)
        ->assertSee(route('change-requests.cm-review', $pending))
        ->assertSee('Tinjau & Putuskan')
        ->assertDontSee('Buat Tiket');

    $this->actingAs($this->pemohon)
        ->get(route('requester.dashboard'))
        ->assertOk()
        ->assertDontSee('Verifikasi & Buat Tiket');
});

test('halaman detail RFC tidak menautkan langsung ke halaman tinjauan', function () {
    $ticketCreated = ($this->makeRfc)();

    $this->actingAs($this->cm)
        ->get(route('change-requests.show', $ticketCreated))
        ->assertOk()
        ->assertDontSee('Buat Tiket')
        ->assertDontSee(route('change-requests.cm-review', $ticketCreated));
});

test('halaman Change Manager menampilkan prioritas dan catatan pemeriksaan awal secara baca-saja', function () {
    $rfc = ($this->makeRfc)([
        'ticket_number' => 'CHG-'.now()->format('Y').'-0099',
        'priority' => TicketPriority::HIGH->value,
        'category' => ServiceCategory::SECURITY->value,
        'verification_note' => 'Catatan Admin yang harus dibaca Change Manager.',
    ]);

    $this->actingAs($this->cm);

    foreach ([
        route('change-requests.assess-risk', $rfc),
        route('change-requests.record-decision', $rfc),
    ] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('Informasi Tiket')
            ->assertSee('Nomor Tiket')
            ->assertSee($rfc->ticket_number)
            ->assertSee('Prioritas')
            ->assertSee('Tinggi')
            ->assertSee('Kategori Layanan')
            ->assertSee('Keamanan')
            ->assertSee('Catatan Pemeriksaan Awal')
            ->assertSee('Catatan Admin yang harus dibaca Change Manager.');
    }
});
