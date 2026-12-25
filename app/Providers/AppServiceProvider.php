<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\ChangeRequestPolicy;
use App\Policies\RolePolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Gunakan tampilan pagination kustom agar seluruh daftar di aplikasi
        // memiliki gaya tombol dan penanda halaman yang konsisten.
        Paginator::defaultView('vendor.pagination.tailwind');

        // Tidak ada lagi bypass global untuk Super Admin. Setiap ability harus
        // memiliki permission eksplisit, dan aturan bisnis tetap ditegakkan di
        // policy, service, serta state machine.

        // Dashboard pengelolaan akun hanya untuk akun ber-role Super Admin yang
        // benar-benar memegang permission users.manage.
        Gate::define('viewSuperAdminDashboard', function (User $user): bool {
            return $user->hasRole('Super Admin') && $user->can('users.manage');
        });

        Gate::define('viewChangeManagerDashboard', function (User $user): bool {
            return $user->canAny(['rfc.assess_risk', 'rfc.record_decision']);
        });

        Gate::define('viewDisposition', [ChangeRequestPolicy::class, 'viewDisposition']);

        Gate::define('viewReleaseTeamMonitoring', function (User $user): bool {
            return $user->can('viewChangeManagerDashboard') || $user->can('viewDisposition');
        });

        // Policy role berada di namespace aplikasi, bukan namespace paket Spatie,
        // sehingga harus didaftarkan secara eksplisit.
        Gate::policy(Role::class, RolePolicy::class);

        // Dokumen RFC statis hanya untuk pengguna yang berhak mengakses RFC.
        Gate::define('downloadRfcDocument', function (User $user): bool {
            return $user->hasAnyPermission(['rfc.create', 'rfc.view_own', 'rfc.view_all']);
        });
    }
}
