<?php

use App\Enums\OpdCategory;
use App\Livewire\Auth\Register;
use App\Livewire\SuperAdmin\Opds;
use App\Models\Application;
use App\Models\ChangeRequest;
use App\Models\Opd;
use App\Models\User;
use App\Services\OpdService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OpdSeeder;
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

test('Super Admin dapat menambah OPD baru yang langsung aktif dan tercatat di audit log', function () {
    $admin = opdMgmtUser('Super Admin');

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->assertSet('showCreateModal', true)
        ->set('code', ' disdik ')
        ->set('name', ' Dinas Pendidikan ')
        ->set('category', 'dinas')
        ->call('create')
        ->assertHasNoErrors()
        ->assertSet('showCreateModal', false)
        ->assertSee('Dinas Pendidikan (DISDIK) berhasil ditambahkan.');

    $opd = Opd::query()->where('code', 'DISDIK')->first();

    expect($opd)->not->toBeNull()
        ->and($opd->name)->toBe('Dinas Pendidikan')
        ->and($opd->category)->toBe(OpdCategory::DINAS)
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

test('validasi tambah OPD menolak kode dan nama duplikat', function () {
    $admin = opdMgmtUser('Super Admin');
    Opd::factory()->create(['code' => 'PD01', 'name' => 'Dinas Satu']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->set('code', 'pd01')
        ->set('name', 'Dinas Dua')
        ->set('category', 'dinas')
        ->call('create')
        ->assertHasErrors(['code' => 'unique']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->set('code', 'PD02')
        ->set('name', 'Dinas Satu')
        ->set('category', 'dinas')
        ->call('create')
        ->assertHasErrors(['name' => 'unique']);

    expect(Opd::query()->where('code', 'PD02')->exists())->toBeFalse();
});

test('validasi tambah OPD menolak format kode salah dan isian kosong', function () {
    $admin = opdMgmtUser('Super Admin');

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->set('code', 'PD-01')
        ->set('name', 'Dinas Format Salah')
        ->set('category', 'dinas')
        ->call('create')
        ->assertHasErrors(['code' => 'regex']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openCreateModal')
        ->set('code', '')
        ->set('name', '')
        ->set('category', '')
        ->call('create')
        ->assertHasErrors(['code' => 'required', 'name' => 'required', 'category' => 'required']);

    expect(Opd::query()->count())->toBe(0);
});

test('Super Admin dapat mengubah OPD dan nilai lama baru tercatat di audit log', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create([
        'code' => 'PD01',
        'name' => 'Dinas Lama',
        'category' => OpdCategory::DINAS,
    ]);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openEditModal', $opd->id)
        ->assertSet('showEditModal', true)
        ->assertSet('code', 'PD01')
        ->assertSet('category', 'dinas')
        ->set('code', 'disdik')
        ->set('name', 'Dinas Baru')
        ->set('category', 'sekretariat')
        ->call('update')
        ->assertHasNoErrors()
        ->assertSet('showEditModal', false)
        ->assertSee('Dinas Baru (DISDIK) berhasil diperbarui.');

    $opd->refresh();

    expect($opd->code)->toBe('DISDIK')
        ->and($opd->name)->toBe('Dinas Baru')
        ->and($opd->category)->toBe(OpdCategory::SEKRETARIAT);

    $activity = Activity::query()
        ->where('log_name', 'master_data')
        ->where('properties->event', 'opd_updated')
        ->latest('id')
        ->first();

    expect($activity)->not->toBeNull()
        ->and($activity->causer_id)->toBe($admin->id)
        ->and($activity->subject_id)->toBe($opd->id)
        ->and($activity->properties['old'])->toMatchArray([
            'code' => 'PD01',
            'name' => 'Dinas Lama',
            'category' => 'dinas',
        ])
        ->and($activity->properties['new'])->toMatchArray([
            'code' => 'DISDIK',
            'name' => 'Dinas Baru',
            'category' => 'sekretariat',
        ]);
});

test('edit OPD boleh mempertahankan nama sendiri', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create([
        'code' => 'PD01',
        'name' => 'Dinas Tetap',
        'category' => OpdCategory::DINAS,
    ]);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openEditModal', $opd->id)
        ->set('category', 'badan')
        ->call('update')
        ->assertHasNoErrors();

    expect($opd->fresh()->category)->toBe(OpdCategory::BADAN);
});

test('kode OPD yang sudah dipakai RFC terkunci di UI dan ditolak di server', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create([
        'code' => 'PD01',
        'name' => 'Dinas Berkunci',
        'category' => OpdCategory::DINAS,
    ]);
    ChangeRequest::factory()->create(['rfc_number' => 'RFC-PD01-1']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openEditModal', $opd->id)
        ->assertSee('Kode OPD terkunci karena sudah dipakai pada nomor RFC.')
        ->set('code', 'PD02')
        ->call('update')
        ->assertHasErrors(['code'])
        ->assertSet('showEditModal', true);

    expect($opd->fresh()->code)->toBe('PD01')
        ->and(Activity::query()->where('properties->event', 'opd_updated')->exists())->toBeFalse();
});

test('kode OPD yang sudah dipakai RFC terhapus tetap tidak dapat diubah', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create([
        'code' => 'PD01',
        'name' => 'Dinas Terkunci',
        'category' => OpdCategory::DINAS,
    ]);
    $rfc = ChangeRequest::factory()->create(['rfc_number' => 'RFC-PD01-1']);
    $rfc->delete();

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openEditModal', $opd->id)
        ->set('code', 'PD02')
        ->call('update')
        ->assertHasErrors(['code']);

    expect($opd->fresh()->code)->toBe('PD01');
});

test('Super Admin dapat menonaktifkan dan mengaktifkan OPD serta tercatat di audit log', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create([
        'code' => 'PD01',
        'name' => 'Dinas Status',
        'category' => OpdCategory::DINAS,
        'is_active' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openToggleModal', $opd->id)
        ->assertSet('showToggleModal', true)
        ->assertSee('Nonaktifkan OPD')
        ->call('toggleActive')
        ->assertHasNoErrors()
        ->assertSet('showToggleModal', false)
        ->assertSee('OPD Dinas Status berhasil dinonaktifkan.');

    expect($opd->fresh()->is_active)->toBeFalse();

    $deactivateActivity = Activity::query()
        ->where('log_name', 'master_data')
        ->where('properties->event', 'opd_deactivated')
        ->latest('id')
        ->first();

    expect($deactivateActivity)->not->toBeNull()
        ->and($deactivateActivity->causer_id)->toBe($admin->id)
        ->and($deactivateActivity->subject_id)->toBe($opd->id);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->call('openToggleModal', $opd->id)
        ->assertSee('Aktifkan OPD')
        ->call('toggleActive')
        ->assertHasNoErrors()
        ->assertSee('OPD Dinas Status berhasil diaktifkan.');

    expect($opd->fresh()->is_active)->toBeTrue();

    $activateActivity = Activity::query()
        ->where('log_name', 'master_data')
        ->where('properties->event', 'opd_activated')
        ->latest('id')
        ->first();

    expect($activateActivity)->not->toBeNull()
        ->and($activateActivity->causer_id)->toBe($admin->id)
        ->and($activateActivity->subject_id)->toBe($opd->id);
});

test('jumlah pengguna OPD menghitung akun nonaktif dan tidak menghitung akun terhapus', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create(['name' => 'Dinas Terpakai']);

    User::factory()->create(['opd_id' => $opd->id, 'is_active' => true]);
    User::factory()->create(['opd_id' => $opd->id, 'is_active' => false]);
    $deletedUser = User::factory()->create(['opd_id' => $opd->id]);
    $deletedUser->delete();

    $component = Livewire::actingAs($admin)->test(Opds::class);
    $listedOpd = $component->viewData('opds')->firstWhere('id', $opd->id);

    expect($listedOpd->users_count)->toBe(2);

    $component->call('openToggleModal', $opd->id)
        ->assertSee('2 pengguna')
        ->assertSee('Pindahkan OPD akun tersebut');
});

test('filter kategori dan status memfilter daftar OPD', function () {
    $admin = opdMgmtUser('Super Admin');
    Opd::factory()->create(['name' => 'Dinas Aktif', 'category' => OpdCategory::DINAS, 'is_active' => true]);
    Opd::factory()->create(['name' => 'Badan Nonaktif', 'category' => OpdCategory::BADAN, 'is_active' => false]);
    Opd::factory()->create(['name' => 'OPD Lama', 'category' => null, 'is_active' => true]);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->set('categoryFilter', 'dinas')
        ->assertSee('Dinas Aktif')
        ->assertDontSee('Badan Nonaktif')
        ->assertDontSee('OPD Lama')
        ->set('categoryFilter', 'lainnya')
        ->assertSee('OPD Lama')
        ->assertDontSee('Dinas Aktif')
        ->set('categoryFilter', '')
        ->set('statusFilter', 'inactive')
        ->assertSee('Badan Nonaktif')
        ->assertDontSee('Dinas Aktif')
        ->set('statusFilter', 'active')
        ->assertSee('Dinas Aktif')
        ->assertSee('OPD Lama')
        ->assertDontSee('Badan Nonaktif');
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

test('halaman kelola OPD tidak menyediakan aksi hapus', function () {
    $admin = opdMgmtUser('Super Admin');
    $opd = Opd::factory()->create(['name' => 'Dinas Tanpa Hapus']);

    Livewire::actingAs($admin)
        ->test(Opds::class)
        ->assertDontSee('Hapus OPD');

    expect(method_exists(Opds::class, 'delete'))->toBeFalse()
        ->and(method_exists(OpdService::class, 'delete'))->toBeFalse()
        ->and(Opd::query()->whereKey($opd->id)->exists())->toBeTrue();
});

test('service OPD menolak pengguna tanpa izin master data', function () {
    $manager = opdMgmtUser('Change Manager');
    $opd = Opd::factory()->create();

    expect(fn () => app(OpdService::class)->create($manager, [
        'code' => 'PD05',
        'name' => 'Dinas Uji',
        'category' => 'dinas',
    ]))->toThrow(AuthorizationException::class);

    expect(fn () => app(OpdService::class)->update($manager, $opd, [
        'code' => $opd->code,
        'name' => 'Nama Baru',
        'category' => 'dinas',
    ]))->toThrow(AuthorizationException::class);

    expect(fn () => app(OpdService::class)->setActive($manager, $opd, false))
        ->toThrow(AuthorizationException::class);

    expect(Opd::query()->where('code', 'PD05')->exists())->toBeFalse()
        ->and($opd->fresh()->is_active)->toBeTrue();
});

test('OpdSeeder menghasilkan 44 OPD dan tetap 44 bila dijalankan dua kali', function () {
    $this->seed(OpdSeeder::class);

    expect(Opd::query()->count())->toBe(44)
        ->and(Opd::query()->where('category', OpdCategory::SEKRETARIAT)->count())->toBe(3)
        ->and(Opd::query()->where('category', OpdCategory::DINAS)->count())->toBe(22)
        ->and(Opd::query()->where('category', OpdCategory::BADAN)->count())->toBe(6)
        ->and(Opd::query()->where('category', OpdCategory::RSUD)->count())->toBe(1)
        ->and(Opd::query()->where('category', OpdCategory::KECAMATAN)->count())->toBe(12);

    $this->seed(OpdSeeder::class);

    expect(Opd::query()->count())->toBe(44);
});

test('OpdSeeder tidak mengaktifkan ulang OPD yang dinonaktifkan', function () {
    $this->seed(OpdSeeder::class);

    $opd = Opd::query()->where('code', 'DISDIK')->firstOrFail();
    $opd->update(['is_active' => false]);

    $this->seed(OpdSeeder::class);

    expect($opd->fresh()->is_active)->toBeFalse()
        ->and(Opd::query()->count())->toBe(44);
});

test('OpdSeeder melengkapi kategori OPD lama tanpa menimpa nama, kode, atau status aktif', function () {
    $existing = Opd::factory()->create([
        'code' => 'SETDA',
        'name' => 'Nama Lama',
        'category' => null,
        'is_active' => false,
    ]);

    $this->seed(OpdSeeder::class);

    $existing->refresh();

    expect($existing->category)->toBe(OpdCategory::SEKRETARIAT)
        ->and($existing->name)->toBe('Nama Lama')
        ->and($existing->code)->toBe('SETDA')
        ->and($existing->is_active)->toBeFalse()
        ->and(Opd::query()->count())->toBe(44);
});

test('OPD nonaktif tidak muncul pada komponen registrasi', function () {
    $activeOpd = Opd::factory()->create([
        'name' => 'Dinas Aktif Contoh',
        'category' => OpdCategory::DINAS,
        'is_active' => true,
    ]);
    $inactiveOpd = Opd::factory()->create([
        'name' => 'Dinas Nonaktif Contoh',
        'category' => OpdCategory::DINAS,
        'is_active' => false,
    ]);

    Livewire::test(Register::class)
        ->assertSee($activeOpd->name)
        ->assertDontSee($inactiveOpd->name);
});

test('DatabaseSeeder menautkan akun dan aplikasi contoh ke DISKOMINFOSTANDI tanpa OPD sample lama', function () {
    config(['seeding.release_team_password' => 'password-panjang-123']);

    $this->seed(DatabaseSeeder::class);

    $diskominfostandi = Opd::query()->where('code', 'DISKOMINFOSTANDI')->sole();
    $sampleEmails = [
        'superadmin@example.com',
        'changemanager@example.com',
        'pemohon@example.com',
    ];

    expect($diskominfostandi->name)->toBe('Dinas Komunikasi, Informatika, Statistik dan Persandian')
        ->and($diskominfostandi->category)->toBe(OpdCategory::DINAS)
        ->and(User::query()->whereIn('email', $sampleEmails)->pluck('opd_id')->unique()->values()->all())
        ->toBe([$diskominfostandi->id])
        ->and(Application::query()->whereIn('code', ['APP-DUMMY-1', 'APP-DUMMY-2'])->pluck('opd_id')->unique()->values()->all())
        ->toBe([$diskominfostandi->id])
        ->and(Opd::query()->whereIn('code', ['PD01', 'PD02'])->exists())->toBeFalse()
        ->and(Opd::query()->whereIn('name', ['Dinas Pelayanan Sample', 'Dinas Perencanaan Sample'])->exists())->toBeFalse();
});

test('migrasi memindahkan pengguna dan aplikasi dari OPD sample ke DISKOMINFOSTANDI', function () {
    $target = Opd::factory()->create([
        'code' => 'DISKOMINFOSTANDI',
        'name' => 'Dinas Komunikasi, Informatika, Statistik dan Persandian',
        'category' => OpdCategory::DINAS,
    ]);
    $pelayanan = Opd::factory()->create(['code' => 'PD01', 'name' => 'Dinas Pelayanan Sample']);
    $perencanaan = Opd::factory()->create(['code' => 'PD02', 'name' => 'Dinas Perencanaan Sample']);

    $userPelayanan = User::factory()->create(['opd_id' => $pelayanan->id]);
    $userPerencanaan = User::factory()->create(['opd_id' => $perencanaan->id]);
    $appPelayanan = Application::factory()->create(['opd_id' => $pelayanan->id]);
    $appPerencanaan = Application::factory()->create(['opd_id' => $perencanaan->id]);

    $migration = require database_path(
        'migrations/2026_12_21_223256_reassign_sample_opd_references_to_diskominfostandi.php'
    );
    $migration->up();

    expect($userPelayanan->fresh()->opd_id)->toBe($target->id)
        ->and($userPerencanaan->fresh()->opd_id)->toBe($target->id)
        ->and($appPelayanan->fresh()->opd_id)->toBe($target->id)
        ->and($appPerencanaan->fresh()->opd_id)->toBe($target->id)
        ->and($pelayanan->fresh())->not->toBeNull()
        ->and($perencanaan->fresh())->not->toBeNull();
});

test('migrasi menghapus OPD sample dan memindahkan sisa referensi ke DISKOMINFOSTANDI', function () {
    $target = Opd::factory()->create([
        'code' => 'DISKOMINFOSTANDI',
        'name' => 'Dinas Komunikasi, Informatika, Statistik dan Persandian',
        'category' => OpdCategory::DINAS,
    ]);
    $pelayanan = Opd::factory()->create(['code' => 'PD01', 'name' => 'Dinas Pelayanan Sample']);
    $perencanaan = Opd::factory()->create(['code' => 'PD02', 'name' => 'Dinas Perencanaan Sample']);

    $userPelayanan = User::factory()->create(['opd_id' => $pelayanan->id]);
    $userPerencanaan = User::factory()->create(['opd_id' => $perencanaan->id]);
    $appPelayanan = Application::factory()->create(['opd_id' => $pelayanan->id]);
    $appPerencanaan = Application::factory()->create(['opd_id' => $perencanaan->id]);

    $migration = require database_path(
        'migrations/2026_12_21_232931_delete_sample_opds.php'
    );
    $migration->up();

    expect($userPelayanan->fresh()->opd_id)->toBe($target->id)
        ->and($userPerencanaan->fresh()->opd_id)->toBe($target->id)
        ->and($appPelayanan->fresh()->opd_id)->toBe($target->id)
        ->and($appPerencanaan->fresh()->opd_id)->toBe($target->id)
        ->and(Opd::query()->whereKey($pelayanan->id)->exists())->toBeFalse()
        ->and(Opd::query()->whereKey($perencanaan->id)->exists())->toBeFalse()
        ->and(Opd::query()->whereKey($target->id)->exists())->toBeTrue();
});

test('dropdown OPD dikelompokkan per kategori dengan Lainnya di bawah', function () {
    Opd::factory()->create(['name' => 'OPD Tanpa Kategori', 'category' => null, 'is_active' => true]);
    Opd::factory()->create(['name' => 'Kecamatan Uji', 'category' => OpdCategory::KECAMATAN, 'is_active' => true]);
    Opd::factory()->create(['name' => 'Dinas B', 'category' => OpdCategory::DINAS, 'is_active' => true]);
    Opd::factory()->create(['name' => 'Dinas A', 'category' => OpdCategory::DINAS, 'is_active' => true]);

    $html = Livewire::test(Register::class)->html();

    $dinasPosition = strpos($html, 'label="Dinas Daerah &amp; Satpol PP"');
    $kecamatanPosition = strpos($html, 'label="Kecamatan"');
    $lainnyaPosition = strpos($html, 'label="Lainnya"');

    expect($dinasPosition)->not->toBeFalse()
        ->and($kecamatanPosition)->not->toBeFalse()
        ->and($lainnyaPosition)->not->toBeFalse()
        ->and($dinasPosition)->toBeLessThan($kecamatanPosition)
        ->and($kecamatanPosition)->toBeLessThan($lainnyaPosition)
        ->and(strpos($html, '>Dinas A<'))->toBeLessThan(strpos($html, '>Dinas B<'));
});
