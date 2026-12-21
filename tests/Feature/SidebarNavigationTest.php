<?php

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

/**
 * @param  array<int, string>  $roles
 */
function sidebarNavigationUser(array $roles = []): User
{
    $user = User::factory()->create();

    if ($roles !== []) {
        $user->assignRole($roles);
    }

    return $user;
}

function sidebarNavigationHtml(string $html): string
{
    $start = strpos($html, '<aside');
    $end = strpos($html, '</aside>');

    return $start === false || $end === false
        ? ''
        : substr($html, $start, $end - $start);
}

function sidebarGroupButton(string $sidebar, string $id): string
{
    return preg_match(
        '/<button[^>]*aria-controls="sidebar-submenu-'.preg_quote($id, '/').'"[^>]*>/',
        $sidebar,
        $matches
    ) ? $matches[0] : '';
}

function sidebarNavigationActiveLink(string $html, string $url): bool
{
    return (bool) preg_match(
        '/<a href="'.preg_quote($url, '/').'"[^>]*aria-current="page"/',
        $html
    );
}

it('menampilkan menu Daftar RFC sebagai tautan aktif tanpa grup Change Request', function () {
    $manager = sidebarNavigationUser(['Change Manager']);

    $html = $this->actingAs($manager)
        ->get(route('change-requests.index'))
        ->assertOk()
        ->getContent();

    $sidebar = sidebarNavigationHtml($html);

    expect($sidebar)->not->toContain('aria-controls="sidebar-submenu-change-request"')
        ->and($sidebar)->toContain('Daftar RFC')
        ->and(sidebarNavigationActiveLink($sidebar, route('change-requests.index')))->toBeTrue()
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1);
});

it('tidak menandai menu Daftar RFC pada halaman lain', function () {
    $manager = sidebarNavigationUser(['Change Manager']);

    $sidebar = sidebarNavigationHtml(
        $this->actingAs($manager)
            ->get(route('notifications.index'))
            ->assertOk()
            ->getContent()
    );

    expect($sidebar)->not->toContain('aria-controls="sidebar-submenu-change-request"')
        ->and(sidebarNavigationActiveLink($sidebar, route('change-requests.index')))->toBeFalse();
});

it('menampilkan submenu Administrasi hanya untuk pengguna yang berwenang', function () {
    $superAdmin = sidebarNavigationUser(['Super Admin']);
    $manager = sidebarNavigationUser(['Change Manager']);

    $superAdminSidebar = sidebarNavigationHtml(
        $this->actingAs($superAdmin)->get(route('notifications.index'))->assertOk()->getContent()
    );

    expect($superAdminSidebar)->toContain('aria-controls="sidebar-submenu-administration"')
        ->and($superAdminSidebar)->toContain('Kelola Pengguna')
        ->and($superAdminSidebar)->toContain('Kelola Role')
        ->and($superAdminSidebar)->toContain('Kelola OPD')
        ->and($superAdminSidebar)->not->toContain('Akun Tim Rilis')
        ->and($superAdminSidebar)->not->toContain('Daftar RFC');

    $managerSidebar = sidebarNavigationHtml(
        $this->actingAs($manager)->get(route('notifications.index'))->assertOk()->getContent()
    );

    expect($managerSidebar)->not->toContain('aria-controls="sidebar-submenu-administration"')
        ->and($managerSidebar)->not->toContain('Kelola Pengguna')
        ->and($managerSidebar)->not->toContain('Kelola OPD')
        ->and($managerSidebar)->not->toContain('Akun Tim Rilis');
});

it('membuka submenu Administrasi pada halaman anak yang aktif', function () {
    $admin = sidebarNavigationUser(['Super Admin']);

    $html = $this->actingAs($admin)
        ->get(route('super-admin.users.index'))
        ->assertOk()
        ->getContent();

    $sidebar = sidebarNavigationHtml($html);

    expect(sidebarGroupButton($sidebar, 'administration'))->toContain('aria-expanded="true"')
        ->and(sidebarNavigationActiveLink($sidebar, route('super-admin.users.index')))->toBeTrue()
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1);
});
