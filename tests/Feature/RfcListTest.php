<?php

use App\Models\ChangeRequest;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function penggunaPencarianRfc(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function rfcPencarian(User $pemohon, array $attributes = []): ChangeRequest
{
    return ChangeRequest::factory()->create(array_merge([
        'submitted_by_id' => $pemohon->id,
        'created_by_id' => $pemohon->id,
    ], $attributes));
}

it('menampilkan hanya RFC yang cocok saat pencarian global memakai :label', function (Closure $kataKunci) {
    $cm = penggunaPencarianRfc('Change Manager');
    $pemohon = penggunaPencarianRfc('Pemohon');

    $target = rfcPencarian($pemohon, [
        'rfc_number' => 'RFC-2026-0777',
        'ticket_number' => 'CHG-2026-0777',
        'title' => 'Migrasi Basis Data Perpajakan',
    ]);

    $lain = rfcPencarian($pemohon, [
        'rfc_number' => 'RFC-2026-0888',
        'ticket_number' => 'CHG-2026-0888',
        'title' => 'Penyesuaian Jaringan Kantor Kecamatan',
    ]);

    $this->actingAs($cm)
        ->get(route('change-requests.index', ['q' => $kataKunci($target)]))
        ->assertOk()
        ->assertSee($target->title)
        ->assertDontSee($lain->title);
})->with([
    'nomor RFC' => [fn (ChangeRequest $rfc): string => (string) $rfc->rfc_number],
    'potongan judul' => [fn (): string => 'Migrasi Basis Data'],
    'nomor tiket' => [fn (ChangeRequest $rfc): string => (string) $rfc->ticket_number],
]);

it('menampilkan keadaan kosong saat pencarian global tidak menemukan RFC', function () {
    $cm = penggunaPencarianRfc('Change Manager');
    $pemohon = penggunaPencarianRfc('Pemohon');

    $target = rfcPencarian($pemohon, ['title' => 'Migrasi Basis Data Perpajakan']);
    $lain = rfcPencarian($pemohon, ['title' => 'Penyesuaian Jaringan Kantor Kecamatan']);

    $this->actingAs($cm)
        ->get(route('change-requests.index', ['q' => 'kata-kunci-tanpa-hasil']))
        ->assertOk()
        ->assertSee('Belum ada RFC yang cocok')
        ->assertDontSee($target->title)
        ->assertDontSee($lain->title);
});

it('menampilkan RFC berdasarkan nama pemohon saat pencarian global', function () {
    $cm = penggunaPencarianRfc('Change Manager');
    $budi = penggunaPencarianRfc('Pemohon');
    $budi->update(['name' => 'Budi Santoso Pemohon']);
    $siti = penggunaPencarianRfc('Pemohon');

    $target = rfcPencarian($budi, ['title' => 'Migrasi Basis Data Perpajakan']);
    $lain = rfcPencarian($siti, ['title' => 'Penyesuaian Jaringan Kantor Kecamatan']);

    $this->actingAs($cm)
        ->get(route('change-requests.index', ['q' => $budi->name]))
        ->assertOk()
        ->assertSee($target->title)
        ->assertDontSee($lain->title);
});
