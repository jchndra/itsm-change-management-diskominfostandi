<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Daftar kanonik seluruh permission sistem PARAF.
     *
     * Daftar ini harus memuat permission yang sudah ada di database agar
     * syncPermissions() tidak mencabut izin yang diberikan secara manual.
     *
     * @var array<int, string>
     */
    private const PERMISSIONS = [
        'rfc.create',
        'rfc.view_own',
        'rfc.view_all',
        'rfc.view_assigned',
        'rfc.review_completeness',
        'rfc.assess_risk',
        'rfc.record_decision',
        'rfc.assign_release',
        'rfc.record_execution',
        'rfc.schedule',
        'rfc.close',
        'users.manage',
        'roles.manage',
        'master_data.manage',
        'audit_log.view',
        'release_team.manage',
    ];

    /**
     * Permission yang hanya boleh dimiliki Super Admin sebagai pengelola akun
     * dan role. Permission ini tidak dapat diberikan ke role lain.
     *
     * @var array<int, string>
     */
    public const RESERVED_PERMISSIONS = [
        'users.manage',
        'roles.manage',
    ];

    /**
     * Role bawaan sistem. Nama role ini tidak boleh diubah atau dihapus,
     * tetapi permission-nya (selain Super Admin) masih dapat disesuaikan.
     *
     * @var array<int, string>
     */
    public const CORE_ROLES = [
        'Pemohon',
        'Change Manager',
        'Tim Rilis',
        'Super Admin',
    ];

    /**
     * Permission teknis Super Admin. Super Admin tidak memiliki permission
     * RFC karena verifikasi dan keputusan sepenuhnya milik Change Manager.
     *
     * @var array<int, string>
     */
    private const SUPER_ADMIN_PERMISSIONS = [
        'users.manage',
        'roles.manage',
        'master_data.manage',
        'audit_log.view',
        'release_team.manage',
    ];

    public function run(): void
    {
        // Reset cache permission
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Permission banner khusus Change Manager dan Tim Rilis.
        // Tidak dimasukkan ke daftar permission Super Admin.
        Permission::findOrCreate('banner.manage-any', 'web');
        Permission::findOrCreate('banner.manage-own', 'web');

        // 1. Role Pemohon (User OPD)
        $pemohonRole = Role::findOrCreate('Pemohon', 'web');
        $pemohonRole->syncPermissions([
            'rfc.create',
            'rfc.view_own',
        ]);

        // 2. Role Change Manager
        // Change Manager menjalankan verifikasi kelengkapan sekaligus keputusan.
        $cmRole = Role::findOrCreate('Change Manager', 'web');
        $cmRole->syncPermissions([
            'rfc.view_all',
            'rfc.review_completeness',
            'rfc.assess_risk',
            'rfc.record_decision',
            'rfc.assign_release',
            'rfc.schedule',
            'rfc.close',
            'banner.manage-any',
        ]);

        // 3. Role Tim Rilis
        $releaseTeamRole = Role::findOrCreate('Tim Rilis', 'web');
        $releaseTeamRole->syncPermissions([
            'rfc.view_assigned',
            'rfc.record_execution',
            'banner.manage-own',
        ]);

        // 4. Role Super Admin
        // Satu-satunya role yang mengelola akun dan role pengguna.
        $superAdminRole = Role::findOrCreate('Super Admin', 'web');
        $superAdminRole->syncPermissions(self::SUPER_ADMIN_PERMISSIONS);
    }
}
