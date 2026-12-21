<?php

use App\Livewire\Dashboard\ChangeManagerDashboard;
use App\Livewire\Dashboard\SuperAdminDashboard;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * @param  array<int, string>  $roles
 * @param  array<int, string>  $permissions
 */
function staffDashboardUser(array $roles = [], array $permissions = []): User
{
    $user = User::factory()->create();

    if ($roles !== []) {
        $user->assignRole($roles);
    }

    foreach ($permissions as $permission) {
        $user->givePermissionTo($permission);
    }

    return $user;
}

function staffSidebarHtml(string $html): string
{
    $start = strpos($html, '<aside');
    $end = strpos($html, '</aside>');

    return $start === false || $end === false
        ? ''
        : substr($html, $start, $end - $start);
}

it('mengalihkan tamu ke login dari kedua dashboard', function () {
    $this->get(route('super-admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('change-manager.dashboard'))->assertRedirect(route('login'));
});

it('menolak pemohon di kedua dashboard staf', function () {
    $pemohon = staffDashboardUser(['Pemohon']);

    $this->actingAs($pemohon);

    $this->get(route('super-admin.dashboard'))->assertForbidden();
    $this->get(route('change-manager.dashboard'))->assertForbidden();
});

it('hanya mengizinkan Super Admin membuka dashboard Super Admin', function () {
    $superAdmin = staffDashboardUser(['Super Admin']);

    $this->actingAs($superAdmin);

    $this->get(route('super-admin.dashboard'))
        ->assertOk()
        ->assertSee('Ringkasan Akun');

    $this->get(route('change-manager.dashboard'))->assertForbidden();
});

it('hanya mengizinkan change manager membuka dashboard change manager', function () {
    $manager = staffDashboardUser(['Change Manager']);

    $this->actingAs($manager);

    $this->get(route('change-manager.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Change Manager');

    $this->get(route('super-admin.dashboard'))->assertForbidden();
});

it('mengizinkan akun dua peran membuka kedua dashboard', function () {
    $dualRole = staffDashboardUser(['Super Admin', 'Change Manager']);

    $this->actingAs($dualRole);

    $this->get(route('super-admin.dashboard'))->assertOk();
    $this->get(route('change-manager.dashboard'))->assertOk();
});

it('menolak staf yang tidak memiliki izin dashboard', function () {
    $staff = staffDashboardUser(permissions: ['rfc.view_all']);

    $this->actingAs($staff);

    $this->get(route('super-admin.dashboard'))->assertForbidden();
    $this->get(route('change-manager.dashboard'))->assertForbidden();
    $this->get(route('change-requests.index'))->assertOk();
});

it('menolak request Livewire lanjutan pada dashboard admin tanpa izin', function () {
    $admin = staffDashboardUser(['Super Admin']);
    $manager = staffDashboardUser(['Change Manager']);

    $this->actingAs($admin);

    $adminDashboard = Livewire::test(SuperAdminDashboard::class)->assertOk();

    $this->actingAs($manager);

    $adminDashboard->refresh()->assertForbidden();
});

it('menolak request Livewire lanjutan pada dashboard change manager tanpa izin', function () {
    $manager = staffDashboardUser(['Change Manager']);
    $admin = staffDashboardUser(['Super Admin']);

    $this->actingAs($manager);

    $managerDashboard = Livewire::test(ChangeManagerDashboard::class)->assertOk();

    $this->actingAs($admin);

    $managerDashboard->refresh()->assertForbidden();
});

it('mengarahkan root sesuai izin dashboard', function () {
    $pemohon = staffDashboardUser(['Pemohon']);
    $manager = staffDashboardUser(['Change Manager']);
    $superAdmin = staffDashboardUser(['Super Admin']);
    $staff = staffDashboardUser(permissions: ['rfc.view_all']);

    $this->actingAs($pemohon)->get('/')->assertRedirect(route('requester.dashboard'));
    $this->actingAs($manager)->get('/')->assertRedirect(route('change-manager.dashboard'));
    $this->actingAs($superAdmin)->get('/')->assertRedirect(route('super-admin.dashboard'));
    $this->actingAs($staff)->get('/')->assertRedirect(route('change-requests.index'));
});

it('menampilkan menu sidebar staf sesuai izin', function (array $roles, array $permissions, array $visible, array $hidden) {
    $user = staffDashboardUser($roles, $permissions);

    $html = $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->getContent();

    $sidebar = staffSidebarHtml($html);

    foreach ($visible as $label) {
        expect($sidebar)->toContain($label);
    }

    foreach ($hidden as $label) {
        expect($sidebar)->not->toContain($label);
    }
})->with([
    'super admin' => [
        ['Super Admin'],
        [],
        ['Ringkasan Akun', 'Kelola Pengguna', 'Kelola Role', 'Kelola OPD', 'Profil'],
        ['Daftar RFC', 'Buat Tiket Change', 'RFC Saya', 'Riwayat Penghapusan', 'Ajukan RFC'],
    ],
    'change manager' => [
        ['Change Manager'],
        [],
        ['Dashboard', 'Daftar RFC', 'Riwayat Penghapusan', 'Profil'],
        ['Ringkasan Akun', 'Kelola Pengguna', 'Akun Tim Rilis', 'Kelola OPD', 'Ajukan RFC', 'RFC Saya'],
    ],
    'dua peran' => [
        ['Super Admin', 'Change Manager'],
        [],
        ['Ringkasan Akun', 'Kelola Pengguna', 'Dashboard', 'Daftar RFC'],
        ['Ajukan RFC', 'RFC Saya'],
    ],
    'staf tanpa izin dashboard' => [
        [],
        ['rfc.view_all'],
        ['Daftar RFC', 'Riwayat Penghapusan', 'Profil'],
        ['Ringkasan Akun', '/change-manager/dashboard', 'Buat Tiket Change'],
    ],
    'pemohon' => [
        ['Pemohon'],
        [],
        ['Dashboard', 'Ajukan RFC', 'RFC Saya', 'Riwayat Penghapusan', 'Profil'],
        ['Ringkasan Akun', '/change-manager/dashboard', 'Daftar RFC', 'Buat Tiket Change'],
    ],
]);

it('tidak menampilkan menu Dashboard lama pada sidebar staf', function (array $roles, array $permissions) {
    $user = staffDashboardUser($roles, $permissions);

    $sidebar = staffSidebarHtml(
        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->getContent()
    );

    expect($sidebar)->not->toContain(route('requester.dashboard'));
})->with([
    'super admin' => [['Super Admin'], []],
    'change manager' => [['Change Manager'], []],
    'staf tanpa izin dashboard' => [[], ['rfc.view_all']],
]);

it('menampilkan kerangka dashboard Super Admin tanpa tanggal dan tombol muat ulang', function () {
    Carbon::setTestNow(Carbon::create(2026, 10, 26, 14, 5, 0, 'Asia/Jakarta'));

    $superAdmin = staffDashboardUser(['Super Admin']);

    $response = $this->actingAs($superAdmin)
        ->get(route('super-admin.dashboard'))
        ->assertOk()
        ->assertSee('Selamat datang, '.$superAdmin->name)
        ->assertSee('Ringkasan Akun')
        ->assertDontSee('Senin, 26 Oktober 2026 pukul 14:05 WIB')
        ->assertDontSee('Muat ulang')
        ->assertSee('Ringkasan Pengguna')
        ->assertSee('Total Akun')
        ->assertSee('Distribusi Role')
        ->assertSee('Akun Terbaru')
        ->assertSee('Aktivitas Terkini');

    foreach (['CAB', 'ECAB', 'Release Management', 'Laporan', 'Pengaturan', 'SLA'] as $prohibited) {
        $response->assertDontSee($prohibited);
    }
});

it('menampilkan kerangka dashboard change manager tanpa meta tanggal di banner', function () {
    $manager = staffDashboardUser(['Change Manager']);

    $response = $this->actingAs($manager)
        ->get(route('change-manager.dashboard'))
        ->assertOk()
        ->assertSee('Selamat datang, '.$manager->name)
        ->assertSee('Dashboard Change Manager')
        ->assertDontSee('Muat ulang')
        ->assertDontSee('Senin, 26 Oktober 2026 pukul 08:30 WIB')
        ->assertSee('Daftar RFC')
        ->assertDontSee('Antrean RFC Masuk');

    foreach (['CAB', 'ECAB', 'Release Management', 'Laporan', 'Pengaturan', 'SLA'] as $prohibited) {
        $response->assertDontSee($prohibited);
    }
});
