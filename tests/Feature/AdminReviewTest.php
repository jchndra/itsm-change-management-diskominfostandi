<?php

use App\Enums\DecisionStatus;
use App\Enums\RfcStatus;
use App\Livewire\ChangeRequests\ReviewByChangeManager;
use App\Models\ChangeRequest;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function makeReturnedToAdminRfc(): ChangeRequest
{
    $pemohon = User::factory()->create();

    return ChangeRequest::factory()->create([
        'submitted_by_id' => $pemohon->id,
        'status' => RfcStatus::RETURNED_TO_VERIFIER->value,
    ]);
}

test('change manager dapat meminta revisi rfc yang dikembalikan ke verifikator', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Change Manager');

    $rfc = makeReturnedToAdminRfc();

    $this->actingAs($admin);

    Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc])
        ->set('analysis_notes', 'Dokumen dan lampiran sudah diperiksa ulang.')
        ->set('decisionStatus', DecisionStatus::REVISION_REQUIRED->value)
        ->set('notes', 'Dokumen pendukung belum lengkap.')
        ->set('confirmed', true)
        ->call('submit')
        ->assertHasNoErrors();

    $fresh = $rfc->fresh();

    expect($fresh->status)->toBe(RfcStatus::NEEDS_REVISION->value)
        ->and($fresh->ticket_number)->toStartWith('CHG-')
        ->and($fresh->rejection_note)->toBe('Dokumen pendukung belum lengkap.');
});

test('change manager dapat menolak rfc yang dikembalikan ke verifikator', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Change Manager');

    $rfc = makeReturnedToAdminRfc();

    $this->actingAs($admin);

    Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc])
        ->set('analysis_notes', 'Dokumen dan lampiran sudah diperiksa ulang.')
        ->set('decisionStatus', DecisionStatus::REJECTED->value)
        ->set('notes', 'Tidak memenuhi ketentuan.')
        ->set('confirmed', true)
        ->call('submit')
        ->assertHasNoErrors();

    expect($rfc->fresh()->status)->toBe(RfcStatus::REJECTED->value)
        ->and($rfc->fresh()->decisions()->count())->toBe(1);
});

test('rfc submitted dapat langsung diputuskan tanpa tahap buat tiket terpisah', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Change Manager');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => User::factory()->create()->id,
        'status' => RfcStatus::SUBMITTED->value,
    ]);

    $this->actingAs($admin);

    Livewire::test(ReviewByChangeManager::class, ['rfc' => $rfc])
        ->set('analysis_notes', 'RFC diajukan lengkap dan siap diputuskan.')
        ->set('decisionStatus', DecisionStatus::REJECTED->value)
        ->set('notes', 'Tidak memenuhi ketentuan.')
        ->set('confirmed', true)
        ->call('submit')
        ->assertHasNoErrors();

    $fresh = $rfc->fresh();

    expect($fresh->status)->toBe(RfcStatus::REJECTED->value)
        ->and($fresh->ticket_number)->toStartWith('CHG-')
        ->and($fresh->ticket_created_by_id)->toBe($admin->id);
});
