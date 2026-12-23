<?php

use App\Http\Controllers\ChangeRequestAttachmentController;
use App\Http\Controllers\DashboardBannerAttachmentController;
use App\Http\Controllers\DispositionExportController;
use App\Http\Controllers\ImplementationEvidenceController;
use App\Http\Controllers\ReleaseTeamExportController;
use App\Http\Controllers\RfcDocumentController;
use App\Http\Controllers\RfcExportController;
use App\Http\Controllers\RfcResultPdfController;
use App\Livewire\Auth\Login;
// use App\Livewire\Auth\Register; // Registrasi mandiri ditutup; komponen tetap disimpan untuk dipakai ulang.
use App\Livewire\Calendar\ReleaseCalendar;
use App\Livewire\ChangeManager\ReleaseTeamMonitoring;
use App\Livewire\ChangeRequests\AssessRisk;
use App\Livewire\ChangeRequests\CreateChangeRequest;
use App\Livewire\ChangeRequests\DeletionHistory;
use App\Livewire\ChangeRequests\EditChangeRequest;
use App\Livewire\ChangeRequests\EvaluateAndCloseRfc;
use App\Livewire\ChangeRequests\ImplementChange;
use App\Livewire\ChangeRequests\ListChangeRequests;
use App\Livewire\ChangeRequests\RecordDecision;
use App\Livewire\ChangeRequests\RejectRfc;
use App\Livewire\ChangeRequests\ReviewByChangeManager;
use App\Livewire\ChangeRequests\ShowChangeRequest;
use App\Livewire\ChangeRequests\ShowDeletedChangeRequest;
use App\Livewire\Dashboard\ChangeManagerDashboard;
use App\Livewire\Dashboard\ReleaseTeamDashboard;
use App\Livewire\Dashboard\SuperAdminDashboard;
use App\Livewire\DashboardBanners\Index;
use App\Livewire\Disposition\Assign as AssignDisposition;
use App\Livewire\Notifications;
use App\Livewire\Profile;
use App\Livewire\Requester\Dashboard;
use App\Livewire\SuperAdmin\AccountAuditLog;
use App\Livewire\SuperAdmin\Opds;
use App\Livewire\SuperAdmin\Roles;
use App\Livewire\SuperAdmin\UserDetail;
use App\Livewire\SuperAdmin\Users;
use App\Services\DashboardRedirector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

// Modifikasi rute root (/) agar otomatis mengarahkan user sesuai perannya
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    /** @var User $user */
    $user = Auth::user();

    return redirect()->route(app(DashboardRedirector::class)->routeNameFor($user));
});

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');

    // Registrasi mandiri ditutup: akun Pemohon dibuat oleh admin.
    // Komponen App\Livewire\Auth\Register beserta view dan validasinya tetap disimpan
    // dan bisa diaktifkan kembali dengan mengembalikan rute bernama "register" di bawah.
    Route::get('/register', fn () => abort(404));

    // Route::get('/register', Register::class)->name('register');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard-banners/{banner}/attachments/{attachment}', [DashboardBannerAttachmentController::class, 'show'])
        ->where([
            'banner' => '[0-9]+',
            'attachment' => '[0-9]+',
        ])
        ->name('dashboard-banners.attachments.show');
    Route::get('/dashboard-banners', Index::class)
        ->middleware('can:viewAny,App\Models\DashboardBanner')
        ->name('dashboard-banners.index');
    Route::post('/logout', function () {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    // Dashboard Super Admin
    Route::get('/super-admin/dashboard', SuperAdminDashboard::class)
        ->middleware('can:viewSuperAdminDashboard')
        ->name('super-admin.dashboard');

    Route::get('/change-manager/dashboard', ChangeManagerDashboard::class)
        ->middleware('can:viewChangeManagerDashboard')
        ->name('change-manager.dashboard');

    Route::get('/change-manager/pemantauan-tim-rilis', ReleaseTeamMonitoring::class)
        ->middleware('can:viewReleaseTeamMonitoring')
        ->name('change-manager.monitoring');

    Route::get('/change-manager/tim-rilis', function (Request $request) {
        $query = ['tab' => 'anggota'];

        foreach (['q', 'bagian', 'status', 'periode', 'dari', 'sampai', 'urut', 'arah', 'anggota'] as $key) {
            $value = $request->query($key);

            if (is_string($value) && $value !== '') {
                $query[$key] = $value;
            }
        }

        return redirect()->route('change-manager.monitoring', $query);
    })->middleware('can:viewChangeManagerDashboard')
        ->name('change-manager.release-team');

    Route::get('/change-manager/tim-rilis/export', ReleaseTeamExportController::class)
        ->middleware('can:viewChangeManagerDashboard')
        ->name('change-manager.release-team.export');

    Route::get('/release-team/dashboard', ReleaseTeamDashboard::class)
        ->middleware('can:rfc.view_assigned')
        ->name('release-team.dashboard');

    Route::get('/kalender', ReleaseCalendar::class)
        ->middleware(RoleMiddleware::class.':Tim Rilis|Change Manager')
        ->name('release-calendar.index');

    Route::get('/super-admin/users', Users::class)
        ->middleware('can:users.manage')
        ->name('super-admin.users.index');

    Route::get('/super-admin/users/{user}', UserDetail::class)
        ->middleware('can:users.manage')
        ->name('super-admin.users.show');

    Route::get('/super-admin/audit-log', AccountAuditLog::class)
        ->middleware('can:audit_log.view')
        ->name('super-admin.audit-log.index');

    Route::get('/super-admin/roles', Roles::class)
        ->middleware('can:roles.manage')
        ->name('super-admin.roles.index');

    Route::get('/super-admin/opds', Opds::class)
        ->middleware('can:master_data.manage')
        ->name('super-admin.opds.index');

    // Rute Dasbor Pemohon (Dikeluarkan dari prefix agar URL lebih bersih)
    Route::get('/requester/dashboard', Dashboard::class)->name('requester.dashboard');

    // Notifikasi & profil pengguna
    Route::get('/notifications', Notifications::class)->name('notifications.index');
    Route::get('/notifications/unread-count', fn (Request $request): JsonResponse => response()->json([
        'count' => $request->user()->unreadNotifications()->count(),
    ]))->name('notifications.unread-count');
    Route::get('/profile', Profile::class)->name('profile.show');

    // Disposisi RFC (di luar prefix change-requests agar menu Daftar RFC tidak
    // ikut aktif karena pola routeIs('change-requests.*')).
    Route::get('/disposition', function (Request $request) {
        $query = ['tab' => 'rfc'];
        $mapping = [
            'q' => 'rfc_q',
            'status' => 'rfc_status',
            'penerima' => 'rfc_penerima',
            'periode' => 'rfc_periode',
            'urut' => 'rfc_urut',
        ];

        foreach ($mapping as $from => $to) {
            $value = $request->query($from);

            if (is_string($value) && $value !== '') {
                $query[$to] = $value;
            }
        }

        return redirect()->route('change-manager.monitoring', $query);
    })->middleware('can:viewDisposition')
        ->name('disposition.index');
    Route::get('/disposition/export', DispositionExportController::class)
        ->middleware('can:viewDisposition')
        ->name('disposition.export');
    Route::get('/disposition/{rfc}', AssignDisposition::class)
        ->middleware('can:assignRelease,rfc')
        ->name('disposition.assign');

    // Dokumen statis RFC (template surat persetujuan & pedoman)
    Route::get('/rfc-documents/panduan-analisis-risiko', [RfcDocumentController::class, 'panduanAnalisisRisiko'])
        ->middleware('can:downloadRfcDocument')
        ->name('rfc-documents.panduan-analisis-risiko');

    Route::get('/rfc-documents/{document}/{download?}', RfcDocumentController::class)
        ->where([
            'document' => '[a-z0-9-]+',
            'download' => '[a-z0-9-]+',
        ])
        ->middleware('can:downloadRfcDocument')
        ->name('rfc-documents.download');

    Route::prefix('change-requests')->name('change-requests.')->group(function () {
        Route::get('/', ListChangeRequests::class)
            ->middleware('can:viewAny,App\Models\ChangeRequest')
            ->name('index');
        Route::get('/create', CreateChangeRequest::class)
            ->middleware('can:rfc.create')
            ->name('create');
        Route::get('/deletion-history', DeletionHistory::class)
            ->middleware('can:viewDeletionHistory,App\Models\ChangeRequest')
            ->name('deletions.index');
        Route::get('/deletion-history/{rfc}', ShowDeletedChangeRequest::class)
            ->withTrashed()
            ->name('deletions.show');
        Route::get('/export', RfcExportController::class)
            ->middleware('can:exportList,App\Models\ChangeRequest')
            ->name('export');
        Route::get('/{rfc}/edit', EditChangeRequest::class)->name('edit');
        Route::get('/{rfc}/attachments/{attachment}', [ChangeRequestAttachmentController::class, 'show'])
            ->name('attachments.show');
        Route::get('/{rfc}/evidences/{evidence}', [ImplementationEvidenceController::class, 'show'])
            ->middleware('can:viewEvidence,rfc')
            ->name('evidences.show');
        Route::get('/{rfc}/hasil-pdf', RfcResultPdfController::class)
            ->name('result-pdf');
        Route::get('/{rfc}/review-cm', ReviewByChangeManager::class)
            ->middleware('can:rfc.record_decision')
            ->name('cm-review');
        Route::get('/{rfc}', ShowChangeRequest::class)->name('show'); // <-- SEKARANG MENGARAH KE KOMPONEN BARU

        // Rute Evaluasi & Otorisasi Change Manager
        Route::get('/{rfc}/assess-risk', AssessRisk::class)
            ->middleware('can:rfc.assess_risk')
            ->name('assess-risk');

        Route::get('/{rfc}/record-decision', RecordDecision::class)
            ->middleware('can:rfc.record_decision')
            ->name('record-decision');

        // Rute Eksekusi Rilis & Penutupan
        Route::get('/{rfc}/implement', ImplementChange::class)
            ->middleware('can:implement,rfc')
            ->name('implement');
        Route::get('/{rfc}/evaluate-and-close', EvaluateAndCloseRfc::class)
            ->middleware('can:evaluateAndClose,rfc')
            ->name('evaluate-and-close');
        Route::get('/{rfc}/reject', RejectRfc::class)
            ->middleware('can:reject,rfc')
            ->name('reject');
    });
});
