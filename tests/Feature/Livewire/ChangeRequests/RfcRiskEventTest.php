<?php

use App\Enums\RfcStatus;
use App\Enums\RiskEvent;
use App\Livewire\ChangeRequests\CreateChangeRequest;
use App\Livewire\ChangeRequests\EditChangeRequest;
use App\Livewire\ChangeRequests\ShowChangeRequest;
use App\Models\Application;
use App\Models\ChangeRequest;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
    Storage::fake('public');

    $this->pemohon = User::factory()->create([
        'name' => 'Pemohon Risiko',
        'position' => 'Staf Operasional',
        'phone_number' => '081234567890',
    ]);
    $this->pemohon->assignRole('Pemohon');

    $this->application = Application::factory()->create();

    $this->actingAs($this->pemohon);
});

it('menyimpan kejadian risiko terpilih saat membuat RFC dan menampilkannya di detail', function () {
    Livewire::test(CreateChangeRequest::class)
        ->set('title', 'Pembaruan Kanal Dukungan Digital')
        ->set('application_id', (string) $this->application->id)
        ->set('change_type', 'normal')
        ->set('description', 'Kanal dukungan diperbarui untuk mempercepat tanggapan insiden.')
        ->set('risk_event', RiskEvent::CYBER_INCIDENT->value)
        ->set('reason_for_change', 'Kejadian risiko ini wajib ditangani karena memengaruhi layanan prioritas.')
        ->set('legal_basis', 'Kebijakan penanganan insiden siber pada layanan digital.')
        ->set('change_risk', 'Insiden siber dapat mengganggu kanal dukungan digital.')
        ->set('head_of_department_approved', true)
        ->set('attachments', [UploadedFile::fake()->create('surat-persetujuan.pdf', 100, 'application/pdf')])
        ->call('save', RfcStatus::TICKET_CREATED->value)
        ->assertHasNoErrors();

    $rfc = ChangeRequest::latest('id')->firstOrFail();

    expect($rfc->risk_event)->toBe(RiskEvent::CYBER_INCIDENT);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])
        ->assertSee('Register Risiko')
        ->assertSee($rfc->risk_event->optionLabel())
        ->assertSee(asset('images/register-risiko-indikatif.png'), false);
});
it('menampilkan semua kejadian risiko register pada form create', function () {
    $html = Livewire::test(CreateChangeRequest::class)->html();

    foreach (RiskEvent::cases() as $riskEvent) {
        expect($html)->toContain('value="'.$riskEvent->value.'"')
            ->and($html)->toContain($riskEvent->optionLabel());
    }
});

/**
 * Mengambil nilai opsi dari dropdown Register Risiko saja.
 *
 * @return list<string>
 */
function riskEventSelectValues(string $html): array
{
    preg_match('/<select[^>]*id="risk_event"[^>]*>.*?<\/select>/s', $html, $select);
    preg_match_all('/<option value="([^"]*)"[^>]*>/', $select[0] ?? '', $options);

    return array_values($options[1]);
}

/**
 * @return list<string>
 */
function expectedRiskEventOptionValues(): array
{
    return array_merge(
        [''],
        array_map(fn (RiskEvent $event): string => $event->value, RiskEvent::selectable()),
    );
}

it('merender pratinjau Lampiran B di bawah Register Risiko secara lazy lewat tombol Lihat saja', function () {
    $html = Livewire::test(CreateChangeRequest::class)->html();
    $registerPosition = strpos($html, 'id="risk_event"');
    $cardPosition = strpos($html, 'Lampiran B — Register Risiko Indikatif Tingkat Kota (Tabel B.1)');

    expect($html)
        ->toContain('x-data="{ registerDocOpen: false }"')
        ->toContain('x-on:keydown.escape.window="registerDocOpen = false"')
        ->toContain('@click="registerDocOpen = false"')
        ->toContain('@click.self="registerDocOpen = false"')
        ->toContain('<template x-if="registerDocOpen">')
        ->not->toContain('x-show="registerDocOpen"')
        ->not->toContain('x-init="registerDocOpen = true"')
        ->not->toContain('x-on:click="registerDocOpen = true"');

    expect($html)->toMatch('/<div\b[^>]*class="group mt-2\.5 flex w-full items-center[^>]*>/s');

    preg_match('/<div\b[^>]*class="group mt-2\.5 flex w-full items-center[^>]*>/s', $html, $cardTag);
    expect($cardTag[0])
        ->not->toContain('@click')
        ->not->toContain('x-on:click')
        ->not->toContain('wire:click');

    preg_match_all('/<([a-z0-9]+)\b[^>]*@click="registerDocOpen = true"[^>]*>/i', $html, $openTags);
    preg_match_all('/<([a-z0-9]+)\b[^>]*@click="registerDocOpen = true"[^>]*>(.*?)<\/\1>/is', $html, $openButtons);

    expect($openTags[1])->toHaveCount(2)
        ->and(array_map('strtolower', $openTags[1]))->each->toBe('button')
        ->and($openButtons[0])->toHaveCount(2);

    foreach ($openButtons[2] as $buttonContent) {
        expect($buttonContent)
            ->not->toContain('Lampiran B — Register Risiko Indikatif Tingkat Kota')
            ->not->toContain('Klik untuk melihat gambar register risiko')
            ->not->toContain('register-risiko-indikatif.png')
            ->not->toContain('<img');
    }

    preg_match_all('/<[a-z0-9]+\b[^>]*(?:@click(?:\.[a-z]+)?|x-on:[a-z.-]+)="registerDocOpen[^"]*"[^>]*>/i', $html, $stateTags);

    expect($stateTags[0])->not->toBeEmpty();

    foreach ($stateTags[0] as $stateTag) {
        expect($stateTag)->not->toContain('wire:');
    }

    expect($registerPosition)->not->toBeFalse()
        ->and($cardPosition)->not->toBeFalse()
        ->and($cardPosition)->toBeGreaterThan($registerPosition);
});

it('mengurutkan opsi register risiko R01 sampai R12 lalu ...Lainnya paling akhir pada form create', function () {
    $html = Livewire::test(CreateChangeRequest::class)->html();
    $values = riskEventSelectValues($html);

    expect($values)->toBe(expectedRiskEventOptionValues())
        ->and($values[1])->toBe(RiskEvent::POLICY_NOT_ADAPTED->value)
        ->and(end($values))->toBe(RiskEvent::OTHER->value)
        ->and($html)->toContain('>...Lainnya</option>')
        ->and($html)->not->toContain('R13');
});

it('mengurutkan opsi register risiko R01 sampai R12 lalu ...Lainnya paling akhir pada form edit', function () {
    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $this->pemohon->id,
        'created_by_id' => $this->pemohon->id,
        'status' => RfcStatus::DRAFT->value,
    ]);

    $html = Livewire::test(EditChangeRequest::class, ['rfc' => $rfc])->html();
    $values = riskEventSelectValues($html);

    expect($values)->toBe(expectedRiskEventOptionValues())
        ->and(end($values))->toBe(RiskEvent::OTHER->value)
        ->and($html)->toContain('>...Lainnya</option>');
});

it('menyimpan pilihan ...Lainnya, menampilkannya di detail tanpa tautan Lampiran B, dan tetap dapat diekspor', function () {
    Livewire::test(CreateChangeRequest::class)
        ->set('title', 'Modernisasi Portal Layanan Publik')
        ->set('application_id', (string) $this->application->id)
        ->set('change_type', 'normal')
        ->set('description', 'Portal layanan publik dimodernisasi agar lebih mudah diakses warga.')
        ->set('risk_event', RiskEvent::OTHER->value)
        ->set('reason_for_change', 'Risiko di luar register tetap perlu dicatat pada pengajuan RFC.')
        ->set('legal_basis', 'Kebijakan pengelolaan risiko layanan digital daerah.')
        ->set('change_risk', 'Risiko lain dapat mengganggu mutu layanan bila tidak diantisipasi.')
        ->set('head_of_department_approved', true)
        ->set('attachments', [UploadedFile::fake()->create('surat-persetujuan.pdf', 100, 'application/pdf')])
        ->call('save', RfcStatus::TICKET_CREATED->value)
        ->assertHasNoErrors();

    $rfc = ChangeRequest::latest('id')->firstOrFail();

    expect($rfc->risk_event)->toBe(RiskEvent::OTHER)
        ->and($rfc->risk_event->optionLabel())->toBe('...Lainnya')
        ->and($rfc->risk_event->value)->toBe('lainnya');

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])
        ->assertSee('Register Risiko')
        ->assertSee('...Lainnya')
        ->assertDontSee('Lihat Lampiran B');

    $cm = User::factory()->create();
    $cm->assignRole('Change Manager');

    $rfc->update(['status' => RfcStatus::CLOSED->value]);

    $this->actingAs($cm)
        ->get(route('change-requests.result-pdf', $rfc))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $this->actingAs($cm)
        ->get(route('change-requests.export', ['format' => 'csv']))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

it('mengizinkan register risiko kosong saat menyimpan RFC', function () {
    Livewire::test(CreateChangeRequest::class)
        ->set('title', 'Pembaruan Kanal Dukungan Digital')
        ->set('application_id', (string) $this->application->id)
        ->set('change_type', 'normal')
        ->set('description', 'Kanal dukungan diperbarui untuk mempercepat tanggapan insiden.')
        ->set('risk_event', '')
        ->set('reason_for_change', 'Register risiko bersifat opsional pada form pengajuan.')
        ->set('legal_basis', 'Kebijakan penanganan insiden siber pada layanan digital.')
        ->set('change_risk', 'Insiden siber dapat mengganggu kanal dukungan digital.')
        ->call('save', RfcStatus::DRAFT->value)
        ->assertHasNoErrors();

    $rfc = ChangeRequest::latest('id')->firstOrFail();

    expect($rfc->risk_event)->toBeNull()
        ->and($rfc->status)->toBe(RfcStatus::DRAFT->value);
});

it('menolak kode kejadian risiko yang tidak terdaftar di register', function () {
    Livewire::test(CreateChangeRequest::class)
        ->set('title', 'Penggantian Konfigurasi Tidak Terdaftar')
        ->set('application_id', (string) $this->application->id)
        ->set('change_type', 'normal')
        ->set('description', 'Penggantian mekanisme alokasi sumber daya untuk layanan digital.')
        ->set('risk_event', 'R99')
        ->set('reason_for_change', 'Kode di luar register tidak boleh tersimpan pada catatan RFC.')
        ->set('legal_basis', 'Kebijakan register risiko indikatif tingkat kota.')
        ->set('change_risk', 'Kode risiko yang tidak terdaftar dapat menyulitkan pelaporan.')
        ->call('save', RfcStatus::DRAFT->value)
        ->assertHasErrors(['risk_event' => 'Register risiko tidak valid.']);
});

it('mempertahankan kejadian risiko saat form edit dibuka dan disimpan', function () {
    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $this->pemohon->id,
        'created_by_id' => $this->pemohon->id,
        'application_id' => $this->application->id,
        'status' => RfcStatus::DRAFT->value,
        'risk_event' => RiskEvent::DATACENTER_DISRUPTION,
    ]);

    Livewire::test(EditChangeRequest::class, ['rfc' => $rfc])
        ->assertSet('risk_event', RiskEvent::DATACENTER_DISRUPTION->value);

    Livewire::test(EditChangeRequest::class, ['rfc' => $rfc])
        ->set('risk_event', RiskEvent::SATISFACTION_SURVEY->value)
        ->call('saveChanges')
        ->assertHasNoErrors();

    expect($rfc->fresh()->risk_event)->toBe(RiskEvent::SATISFACTION_SURVEY);
});
