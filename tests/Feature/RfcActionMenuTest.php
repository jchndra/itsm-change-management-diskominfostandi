<?php

use App\Enums\RfcStatus;
use App\Livewire\ChangeRequests\DeleteRfc;
use App\Livewire\ChangeRequests\ListChangeRequests;
use App\Models\ChangeRequest;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function rfcActionMenuUser(string $role = 'Pemohon'): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function rfcActionMenuRfc(User $owner, RfcStatus $status, array $attributes = []): ChangeRequest
{
    return ChangeRequest::factory()->create(array_merge([
        'submitted_by_id' => $owner->id,
        'created_by_id' => $owner->id,
        'status' => $status->value,
    ], $attributes));
}

it('menampilkan Detail serta menu Edit dan Hapus untuk draft milik pemohon', function () {
    $pemohon = rfcActionMenuUser();
    $rfc = rfcActionMenuRfc($pemohon, RfcStatus::DRAFT);

    $this->actingAs($pemohon);

    Livewire::test(ListChangeRequests::class)
        ->assertSee($rfc->displayIdentifier())
        ->assertSeeHtml('flex flex-nowrap items-center justify-start gap-2 whitespace-nowrap')
        ->assertSeeHtml('id="rfc-action-trigger-'.$rfc->id.'"')
        ->assertSeeHtml('aria-controls="rfc-action-menu-'.$rfc->id.'"')
        ->assertSeeHtml('id="rfc-action-menu-'.$rfc->id.'"')
        ->assertSeeHtml('role="menu"')
        ->assertSeeHtml('<span>Edit</span>')
        ->assertSeeHtml('<span>Hapus</span>')
        ->assertSeeHtml('wire:click="openModal"')
        ->assertSee('Detail');
});

it('hanya menampilkan menu Revisi untuk RFC perlu revisi milik pemohon', function () {
    $pemohon = rfcActionMenuUser();
    $rfc = rfcActionMenuRfc($pemohon, RfcStatus::NEEDS_REVISION);

    $this->actingAs($pemohon);

    Livewire::test(ListChangeRequests::class)
        ->assertSee($rfc->displayIdentifier())
        ->assertSee('Detail')
        ->assertSeeHtml('id="rfc-action-trigger-'.$rfc->id.'"')
        ->assertSeeHtml('id="rfc-action-menu-'.$rfc->id.'"')
        ->assertSeeHtml('<span>Revisi</span>')
        ->assertDontSeeHtml('<span>Edit</span>')
        ->assertDontSeeHtml('<span>Hapus</span>')
        ->assertDontSeeHtml('wire:click="openModal"');
});

it('hanya menampilkan Detail tanpa menu aksi untuk status RFC lainnya milik pemohon', function (RfcStatus $status) {
    $pemohon = rfcActionMenuUser();
    $rfc = rfcActionMenuRfc($pemohon, $status);

    $this->actingAs($pemohon);

    Livewire::test(ListChangeRequests::class)
        ->assertSee($rfc->displayIdentifier())
        ->assertSee('Detail')
        ->assertDontSeeHtml('id="rfc-action-trigger-'.$rfc->id.'"')
        ->assertDontSeeHtml('id="rfc-action-menu-'.$rfc->id.'"')
        ->assertDontSeeHtml('wire:click="openModal"')
        ->assertDontSeeHtml(route('change-requests.edit', $rfc));
})->with([
    'diajukan' => [RfcStatus::SUBMITTED],
    'disetujui' => [RfcStatus::APPROVED],
    'dibatalkan' => [RfcStatus::CANCELLED],
    'ditutup' => [RfcStatus::CLOSED],
]);

it('menempatkan modal hapus di body dan menutupnya lewat Batal tanpa menghapus RFC', function () {
    $pemohon = rfcActionMenuUser();
    $rfc = rfcActionMenuRfc($pemohon, RfcStatus::DRAFT, [
        'rfc_number' => 'RFC-2026-8801',
        'title' => 'Draft yang dibatalkan penghapusannya',
    ]);

    $this->actingAs($pemohon);

    Livewire::test(DeleteRfc::class, ['rfc' => $rfc, 'variant' => 'menu'])
        ->assertSeeHtml('<span>Hapus</span>')
        ->assertDontSeeHtml('x-teleport="body"')
        ->call('openModal')
        ->assertSet('showModal', true)
        ->assertSee('Hapus RFC?')
        ->assertSeeHtml('<template x-teleport="body">')
        ->call('closeModal')
        ->assertSet('showModal', false)
        ->assertDontSee('Hapus RFC?');

    $this->assertNotSoftDeleted('change_requests', ['id' => $rfc->id]);
});
