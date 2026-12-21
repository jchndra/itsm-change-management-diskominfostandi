<?php

use App\Exceptions\OpdException;
use App\Livewire\SuperAdmin\Opds;
use App\Models\Application;
use App\Models\Opd;
use App\Models\User;
use App\Services\OpdService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

function opdMgmtUser(string $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

test('hanya Super Admin yang dapat membuka halaman kelola OPD', function () {
    foreach (['Pemohon', 'Change Manager', 'Tim Rilis'] as $role) {
        $this->actingAs(opdMgmtUser($role))
            ->get(route('super-admin.opds.index'))
            ->assertForbidden();
    }

    $this->actingAs(opdMgmtUser('Super Admin'))
        ->get(route('super-admin.opds.index'))
        ->assertOk()
        ->assertSee('Kelola OPD')
        ->assertSee('Tambah OPD');
});

test('Super Admin dapat menambah OPD baru yang langsung aktif', function () {
    $admin = opdMgmtUser('Super Admin');

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->assertSet('showCreateModal', true)
        ->set('code', ' pd03 ')
        ->set('name', ' Dinas Pendidikan ')
        ->call('create')
        ->assertHasNoErrors()
        ->assertSet('showCreateModal', false)
        ->assertSee('Dinas Pendidikan (PD03) berhasil ditambahkan.');

    $opd = Opd::query()->where('code', 'PD03')->first();

    expect($opd)->not->toBeNull()
        ->and($opd->name)->toBe('Dinas Pendidikan')
        ->and($opd->is_active)->toBeTrue();

    $activity = Activity::query()
        ->where('log_name', 'master_data')
        ->where('properties->event', 'opd_created')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->causer_id)->toBe($admin->id)
        ->and($activity->subject_id)->toBe($opd->id);
});

test('validasi tambah OPD menolak kode duplikat, format salah, dan isian kosong', function () {
    $admin = opdMgmtUser('Super Admin');
    Opd::factory()->create(['code' => 'PD01']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->set('code', 'pd01')
        ->set('name', 'Dinas Duplikat')
        ->call('create')
        ->assertHasErrors(['code' => 'unique']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->set('code', 'pd 01!')
        ->set('name', 'Dinas Format Salah')
        ->call('create')
        ->assertHasErrors(['code' => 'regex']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->set('code', '')
        ->set('name', '')
        ->call('create')
        ->assertHasErrors(['code' => 'required', 'name' => 'required']);

    expect(Opd::query()->count())->toBe(1);
});

test('Super Admin dapat menghapus OPD yang tidak dipakai', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create(['code' => 'PD99', 'name' => 'Dinas Lama']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openDeleteModal', $opd->id)
        ->assertSet('showDeleteModal', true)
        ->call('delete')
        ->assertHasNoErrors()
        ->assertSet('showDeleteModal', false)
        ->assertSee('Dinas Lama (PD99) berhasil dihapus.');

    expect(Opd::query()->find($opd->id))->toBeNull();

    $activity = Activity::query()
        ->where('log_name', 'master_data')
        ->where('properties->event', 'opd_deleted')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->causer_id)->toBe($admin->id)
        ->and($activity->subject_id)->toBe($opd->id);
});

test('OPD yang masih dipakai akun tidak dapat dihapus', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create(['name' => 'Dinas Terpakai']);
    User::factory()->create(['opd_id' => $opd->id]);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openDeleteModal', $opd->id)
        ->call('delete')
        ->assertHasErrors('delete')
        ->assertSee('tidak dapat dihapus karena masih digunakan');

    expect(Opd::query()->find($opd->id))->not->toBeNull();
});

test('akun terhapus tetap dihitung sebagai pemakai OPD', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create();
    $user = User::factory()->create(['opd_id' => $opd->id]);
    $user->delete();

    expect(fn () => app(OpdService::class)->delete($admin, $opd))
        ->toThrow(OpdException::class, 'masih digunakan oleh 1 akun pengguna');

    expect(Opd::query()->find($opd->id))->not->toBeNull();
});

test('OPD yang masih dipakai aplikasi tidak dapat dihapus', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create();
    Application::factory()->create(['opd_id' => $opd->id]);

    expect(fn () => app(OpdService::class)->delete($admin, $opd))
        ->toThrow(OpdException::class, 'masih digunakan oleh 1 aplikasi');

    expect(Opd::query()->find($opd->id))->not->toBeNull();
});

test('service OPD menolak pengguna tanpa izin master data', function () {
    $manager = opdMgmtUser('Change Manager');
    $opd = Opd::factory()->create();

    expect(fn () => app(OpdService::class)->create($manager, [
        'code' => 'PD05',
        'name' => 'Dinas Uji',
    ]))->toThrow(AuthorizationException::class);

    expect(fn () => app(OpdService::class)->delete($manager, $opd))
        ->toThrow(AuthorizationException::class);

    expect(Opd::query()->where('code', 'PD05')->exists())->toBeFalse()
        ->and(Opd::query()->whereKey($opd->id)->exists())->toBeTrue();
});

test('pencarian OPD memfilter berdasarkan kode atau nama', function () {
    $admin = opdMgmtUser('Super Admin');
    Opd::factory()->create(['code' => 'PD01', 'name' => 'Dinas Kependudukan']);
    Opd::factory()->create(['code' => 'PD02', 'name' => 'Dinas Pendidikan']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->set('search', 'Kependudukan')
        ->assertSee('Dinas Kependudukan')
        ->assertDontSee('Dinas Pendidikan')
        ->set('search', 'PD02')
        ->assertSee('Dinas Pendidikan')
        ->assertDontSee('Dinas Kependudukan');
});
