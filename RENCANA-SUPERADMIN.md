# Rencana Sistem Super Admin — PARAF

Dokumen perencanaan untuk AI agent (opencode) dan developer.
Proyek: ITSM Change Management Diskominfostandi (Laravel, Livewire, Spatie Permission, Spatie Activity Log).
Tanggal: 1 Desember 2026.
Status: siap dikerjakan per tahap. Keputusan yang belum dijawab pengguna memakai nilai DEFAULT di bagian 11.

**Konfirmasi dari pengguna (1 Desember 2026):** database production adalah **MySQL**, dan role yang dipakai hanya **Pemohon, Change Manager, Tim Rilis, dan Super Admin**. Role Admin tidak dipakai.

\---

## 1\. Cara memakai dokumen ini (WAJIB DIBACA AI AGENT)

1. Baca bagian 1 sampai 7, 10, 11, dan 12 sebelum menulis kode.
2. Kerjakan **satu tahap** (bagian 8) per sesi. Jangan melompati tahap dan jangan mengerjakan tahap lain "sekalian".
3. Urutan tahap: **T1, T2, U1, T3, T4, T5, T6, U2**. T7 hanya bila diminta pengguna.
4. Tahap selesai hanya jika **semua kriteria selesai** terpenuhi, seluruh tes hijau (`php artisan test`), dan pengguna sudah cek manual. Jangan `git commit` sebelum pengguna menyetujui.
5. Ikuti pola kode proyek yang sudah ada:

   * Logika bisnis di `app/Services`, otorisasi di `app/Policies`, validasi dan aksi di komponen Livewire (`app/Livewire/...`).
   * Komponen Livewire memanggil `Gate::authorize(...)` di `boot()` **dan** di setiap method aksi.
   * Kesalahan aturan bisnis dilempar sebagai exception (lihat `app/Exceptions/UserAccountException.php`), ditangkap di Livewire dan ditampilkan lewat `addError`.
   * Semua teks UI, pesan validasi, dan pesan log berbahasa Indonesia.
   * Zona waktu tampilan: Asia/Jakarta.
6. **Jangan** menambah dependensi (composer atau npm) tanpa persetujuan pengguna.
7. **Jangan** mengganti nama nilai status, permission, role, atau event log yang sudah ada. Mengubah label tampilan boleh.
8. **Jangan** mengedit migration lama. Perubahan skema selalu lewat migration baru yang **portabel** (hanya Schema builder; jangan memakai SQL khusus MySQL seperti `ALTER TABLE ... MODIFY ENUM`). Alasannya: production memakai MySQL, tetapi seluruh tes berjalan di SQLite in-memory (`phpunit.xml`). Migration harus lolos di keduanya (lihat bagian 6.6).
9. Bila ada hal yang tidak jelas, bertentangan dengan dokumen ini, atau menyangkut keputusan di bagian 11 yang jawabannya belum diberikan: pakai nilai DEFAULT, **catat asumsinya di laporan**, dan lanjut. Bila ada konflik yang tidak bisa diselesaikan dengan DEFAULT, berhenti dan tanya.
10. Di mode plan: **jangan mengubah file apa pun**. Keluarkan rencana saja (format di bagian 13).
11. Di akhir setiap tahap, perbarui `KEPUTUSAN-PROYEK.md` (lihat bagian 9) dan beri laporan akhir (format di bagian 13).
12. Nama fungsi helper di file tes Pest bersifat global. Beri awalan unik per file tes (contoh `accountMgmtUser()`), jangan memakai nama yang sudah ada di file tes lain.

\---

## 2\. Tujuan dan lingkup

**Tujuan.** Super Admin menjadi satu-satunya role pengelola akun. Ia membuat, mengubah, mengubah role, menonaktifkan, menghapus (soft delete), memulihkan, mereset password, memutus sesi, dan memantau akun, termasuk akun Tim Rilis. Super Admin **tidak ikut alur RFC**.

**Dalam lingkup**

* CRUD akun dan manajemen role (role yang boleh diberikan dibatasi, lihat R8 dan R14).
* Aktif/nonaktif dengan alasan, soft delete, pemulihan, reset password.
* Konfirmasi password untuk aksi sensitif, force logout, daftar sesi, batas tidak aktif sesi Super Admin.
* Audit log akun dan halaman penampilnya.
* Dashboard pemantauan akun.
* Perintah artisan pembuat Super Admin.
* Tema tampilan khusus halaman Super Admin (Sky Blue dan Cloudy White, aksen hologram).

**Di luar lingkup**

* Perubahan alur RFC, status RFC, atau role Pemohon, Change Manager, dan Tim Rilis selain yang disebut dokumen ini.
* Impersonation, 2FA (butuh paket baru), hard delete akun lewat UI, login massal/SSO.
* Manajemen role dan permission lewat UI (halaman Kelola Role hanya baca-saja; role dan permission bawaan sistem ditetapkan oleh `PermissionSeeder`).

\---

## 3\. Fakta proyek (terverifikasi dari kode)

|Hal|Kondisi|File|
|-|-|-|
|Stack|Laravel 13, Livewire 4, Spatie Permission, Spatie Activity Log (menurut `KEPUTUSAN-PROYEK.md`); Tailwind CSS 4 + Vite 8|`package.json`, `composer.json`|
|Tes|Pest 4, database **SQLite in-memory**, `SESSION\_DRIVER=array` (`phpunit.xml`). Tiap file tes memakai `uses(RefreshDatabase::class)` dan `beforeEach(fn () => $this->seed(PermissionSeeder::class))`. Helper dibuat per file sebagai fungsi global|`tests/Pest.php`, `tests/Feature/UserManagementTest.php`|
|Role|Seeder masih membuat lima role (Pemohon, Admin, Change Manager, Tim Rilis, Super Admin). **Di production hanya empat yang dipakai: Pemohon, Change Manager, Tim Rilis, Super Admin** (konfirmasi pengguna). Role Admin tetap ada sebagai peninggalan di seeder dan kode, tanpa pengguna|`database/seeders/PermissionSeeder.php`|
|Permission Super Admin|Saat ini **semua** permission, termasuk `rfc.\*` (harus dikurangi di T1)|`PermissionSeeder.php`|
|Permission Admin (peninggalan)|`rfc.view\_all`, `rfc.review\_completeness`, **`users.manage`**. Tidak berdampak di production karena tidak ada akun Admin, tetapi tetap dicabut `users.manage`-nya sebagai pengaman|`PermissionSeeder.php`|
|Permission tanpa pemakai|`audit\_log.view`, `roles.manage`, `master\_data.manage` tidak dirujuk di `app/`, `routes/`, `resources/`, `bootstrap/`|hasil pencarian|
|Bypass global|Tidak ada `Gate::before`|`app/Providers/AppServiceProvider.php`|
|Gate|`viewAdminDashboard` (`rfc.review\_completeness`), `viewChangeManagerDashboard`, `viewDisposition`, `downloadRfcDocument`|`AppServiceProvider.php`|
|Kelola pengguna|Cari, reset password, aktif/nonaktif. Belum ada buat, edit, ubah role, hapus pada rencana awal; implementasi akhir ada di `app/Livewire/SuperAdmin/Users.php` dan `resources/views/livewire/super-admin/users.blade.php` (halaman lama `resources/views/livewire/admin/users.blade.php` sudah dihapus)|`app/Livewire/SuperAdmin/Users.php`, `resources/views/livewire/super-admin/users.blade.php`|
|Service akun|`resetPassword($target, $actor)`, `setActive($target, $actor, $active)`; keduanya transaksi, hapus sesi, tulis activity log|`app/Services/UserAccountService.php`|
|Event log akun yang sudah ada|`password\_reset\_by\_admin`, `account\_activated\_by\_admin`, `account\_deactivated\_by\_admin` (di `properties.event`). Pesan memakai kalimat "Admin {nama} ..."|`UserAccountService.php`|
|Policy akun|`viewAny`, `manage`, `resetPassword`, `toggleActive`, `updateRole` (belum dipakai UI)|`app/Policies/UserPolicy.php`|
|Rute|`/super-admin/users` (`can:users.manage`, nama `super-admin.users.index`), `/super-admin/users/{user}` (`super-admin.users.show`), `/super-admin/audit-log` (`super-admin.audit-log.index`), `/super-admin/roles` (`super-admin.roles.index`, baca-saja). Halaman terpisah Akun Tim Rilis sudah dihapus dan dikonsolidasikan ke Kelola Pengguna|`routes/web.php`|
|Tautan Tim Rilis|`ReleaseTeamAccountLinker::link()` menautkan akun ke anggota Tim Rilis, menolak akun ber-role Admin/Change Manager/Super Admin, lalu `syncRoles(['Tim Rilis'])`; anggota yang akun sebelumnya sudah dihapus atau dinonaktifkan boleh ditautkan ke akun pengganti lewat Buat Akun. Tombol "Tautkan Akun Tim Rilis" di Kelola Pengguna menautkan akun aktif yang sudah ada ke anggota aktif yang belum tertaut ke akun aktif, dengan konfirmasi kata sandi pelaksana. `unlink()` melepas tautan dari akun nonaktif/terhapus. Akun Tim Rilis yang tidak lagi tertaut ke anggota tidak dapat diaktifkan. Butuh `release\_team.manage`|`app/Services/ReleaseTeamAccountLinker.php`, `app/Livewire/SuperAdmin/Users.php`|
|`ReleaseTeamMember`|Kolom: `user\_id` (nullable, FK `nullOnDelete`, unik), `name`, `nip\_or\_nik`, `role\_title` (wajib), `phone\_number`, `is\_active`|`app/Models/ReleaseTeamMember.php`|
|Kelayakan penugasan|`isEligibleForAssignment()` memakai relasi `user`; user ter-soft-delete tidak akan terbaca|`ReleaseTeamMember.php`|
|Login|Rate limit 5 percobaan, activity log `activity('auth')`, tolak akun nonaktif. Belum mencatat `last\_login\_at` dan belum memberi `properties.event`|`app/Livewire/Auth/Login.php`|
|Register|Pemohon mendaftar sendiri, NIP 18 digit, `Rule::unique('users','nip')` dan `Rule::unique('users','email')`|`app/Livewire/Auth/Register.php`|
|Password sementara|`must\_change\_password`; middleware `EnsurePasswordChanged` **sudah terdaftar** di grup `web` dan hanya mengizinkan rute `profile.show`, `logout`, serta request `livewire.update` untuk komponen `App\Livewire\Profile` dengan aksi `updatePassword`|`bootstrap/app.php`, `app/Http/Middleware/EnsurePasswordChanged.php`|
|Redirect dashboard|Urutan: `viewChangeManagerDashboard`, `viewAdminDashboard`, `isStaff()`, Tim Rilis, lalu fallback `requester.dashboard`. Super Admin tanpa `rfc.\*` akan jatuh ke fallback|`app/Services/DashboardRedirector.php`|
|Sidebar|Grup "Administrasi" (id `administration`) memuat "Audit Log", "Kelola Pengguna", dan "Kelola Role", dikendalikan `$canViewAuditLog` dan `$canManageUsers` (menu "Akun Tim Rilis" sudah dihapus)|`resources/views/layouts/app.blade.php`|
|Komponen UI|`ui/alert`, `ui/button`, `ui/fact`, `ui/page-header`, `sidebar-link`, `sidebar-group`, `status-badge`, `user-avatar`, `flash-toast`|`resources/views/components`|
|Tabel `users`|Kolom: `opd\_id`, `name`, `nip` (unik, nullable), `email` (unik), `position`, `phone\_number`, `is\_active`, `must\_change\_password`. **Belum ada** soft delete, `last\_login\_at`, `created\_by\_id`|migrations|
|`UserFactory`|Hanya `name`, `email`, `email\_verified\_at`, `password`, `remember\_token`. Kolom lain memakai default DB|`database/factories/UserFactory.php`|
|`release\_tasks.execution\_status`|Nilai: `pending`, `in\_progress`, `successful`, `rolled\_back`, `cancelled`. **Tugas aktif = `pending` dan `in\_progress`**|migrations `...000011`, `2026\_11\_19\_103431`|
|`RfcStatus`|`draft`, `submitted`, `needs\_revision`, `ticket\_created`, `returned\_to\_admin`, `approved`, `in\_progress`, `implemented`, `failed`, `closed`, `rejected`, `cancelled`. **Status final = `closed`, `rejected`, `cancelled`**; selain itu belum final|`app/Enums/RfcStatus.php`|
|Sesi|Driver `database` (tabel `sessions`: `id`, `user\_id`, `ip\_address`, `user\_agent`, `payload`, `last\_activity`)|`.env.example`, migration users|
|Scheduler|`routes/console.php` menjadwalkan `rfc:send-reminders`. Konvensi command: `app/Console/Commands/\*`|`routes/console.php`|
|Database|**Production: MySQL** (konfirmasi pengguna; `Dockerfile` memasang `pdo\_mysql`). Tes dan `.env.example`: SQLite. Ada migrasi lama yang memakai SQL khusus MySQL. Migration baru **harus portabel** dan diuji di keduanya|`Dockerfile`, `phpunit.xml`, `2026\_11\_19\_103431\_add\_cancelled\_status\_to\_release\_tasks\_table.php`|
|Seeder dev|`DatabaseSeeder` membuat "User Admin" ber-role Admin; `DemoRfcSeeder` mencari `User::role('Admin')`. Jangan dihapus (data demo), tetapi jangan dijadikan acuan role production|`database/seeders/DatabaseSeeder.php`, `DemoRfcSeeder.php`|
|Tes yang menyebut `Super Admin`|`RfcDispositionTest`, `SidebarNavigationTest`, `ReleaseTeamAccountLinkTest`, `ReleaseTeamPolicyTest`, `ReleaseTeamPermissionTest`, `Auth/LoginTest`, `Livewire/Calendar/ReleaseCalendarTest`, `ImplementationFlowTest`, `UserManagementTest`, `RfcStatusTransitionTest`, `ChangeRequestImplementationFoundationTest`, `ChangeManagerDashboardMetricsTest`, `StaffDashboardTest`|`tests/Feature`|
|Referensi role di kode|`RfcStatusTransition.php:153` (`hasRole('Admin')`), `ChangeRequestPolicy.php:279` (`hasRole('Admin') or rfc.view\_all`), `ListChangeRequests.php:204,234`, `RfcHistoryService` (menyembunyikan aktor Admin/Super Admin dari timeline RFC), `UserPolicy.php`, `users.blade.php:135`. Komentar di service RFC menegaskan aturan "berlaku untuk semua pengguna, termasuk Super Admin"|hasil pencarian|

**Belum diverifikasi** (verifikasi sebelum bergantung padanya): isi tiap tes di daftar 13 file di atas; isi `SidebarNavigationTest`; apakah ada komponen Livewire Super Admin yang memakai `wire:poll`; isi `resources/views/components/ui/\*`.

\---

## 4\. Aturan mutlak (invariants)

Semua kode baru wajib mematuhi aturan ini. **Setiap aturan harus punya tes yang gagal bila aturan dilanggar.**

* **R1.** Super Admin tidak boleh memiliki permission `rfc.\*` dan tidak boleh mengakses isi RFC lewat rute apa pun.
* **R2.** Tidak ada hard delete akun lewat UI. Hapus berarti soft delete.
* **R3.** Aturan bisnis ditegakkan di service (`UserAccountService`) di dalam `DB::transaction`. Policy dan UI hanya lapisan tambahan. Request Livewire yang dimanipulasi harus tetap ditolak oleh service.
* **R4.** Setiap aksi akun dicatat di activity log. Password, token, dan secret **tidak pernah** masuk log, session, atau flash message. Password sementara hanya tampil sekali kepada pelaksana.
* **R5.** Aksi sensitif (hapus, ubah role, reset password, force logout, nonaktifkan) meminta konfirmasi password pelaksana. (Dikerjakan di T4. Jangan deploy T3 ke production sebelum T4 selesai.)
* **R6.** Pelaksana tidak boleh mengubah role, menonaktifkan, atau menghapus akunnya sendiri.
* **R7.** Super Admin aktif terakhir tidak boleh dinonaktifkan atau dihapus.
* **R8.** Role Super Admin tidak bisa diberikan lewat UI, dan role akun yang sudah Super Admin tidak bisa diubah lewat UI. Akun Super Admin hanya dibuat lewat perintah artisan (`paraf:create-superadmin`).
* **R9.** Menonaktifkan atau menghapus akun menghapus semua sesinya (tabel `sessions`) dalam transaksi yang sama.
* **R10.** Anggota Tim Rilis yang masih punya tugas aktif (`release\_tasks.execution\_status` di `pending` atau `in\_progress`) tidak boleh dinonaktifkan atau dihapus sampai tugasnya diselesaikan atau dialihkan.
* **R11.** Pemohon yang punya RFC belum final (status selain `closed`, `rejected`, `cancelled`) hanya boleh dinonaktifkan, tidak boleh dihapus.
* **R12.** Histori RFC, activity log, dan bukti tidak pernah dihapus.
* **R13.** Tidak ada impersonation (login sebagai pengguna lain).
* **R14.** Satu akun satu role. Pakai `syncRoles(\[$role])`. Role yang boleh diberikan lewat UI: **Pemohon, Change Manager, Tim Rilis** (Admin tidak diberikan, Super Admin lihat R8). Mengubah role **dari atau ke Tim Rilis** lewat form edit/ubah role **tidak diizinkan**; role Tim Rilis hanya diberikan lewat alur "Buat akun" role Tim Rilis atau aksi "Tautkan Akun Tim Rilis" untuk akun aktif yang sudah ada (dengan konfirmasi kata sandi pelaksana; halaman Akun Tim Rilis terpisah sudah dihapus).
* **R15.** Change Manager aktif terakhir tidak boleh dinonaktifkan, dihapus, atau diubah rolenya, supaya antrean RFC tidak macet.
* **R16.** Akun yang dihapus atau dinonaktifkan tidak bisa login. Akun yang dipulihkan kembali dalam keadaan **nonaktif** dan harus diaktifkan eksplisit.

\---

## 5\. Role dan permission target

|Role|Permission|Catatan|
|-|-|-|
|Super Admin|`users.manage`, `roles.manage`, `release\_team.manage`, `audit\_log.view`, `master\_data.manage`|Cabut seluruh `rfc.\*`. Tidak menambah permission baru|
|Admin (peninggalan, tidak dipakai di production)|`rfc.view\_all`, `rfc.review\_completeness`|Cabut `users.manage` (DEFAULT keputusan 1). **Jangan menghapus role Admin dan kode yang merujuknya** (`RfcStatusTransition`, `ChangeRequestPolicy`, `ListChangeRequests`, `RfcHistoryService`, `admin.dashboard`, `DatabaseSeeder`, `DemoRfcSeeder`, tes `Admin\*`); `KEPUTUSAN-PROYEK.md` melarang penghapusan sebelum tahap perapian akhir. Role Admin **tidak bisa diberikan lewat UI**|
|Change Manager|Tidak berubah||
|Tim Rilis|Tidak berubah|Tidak boleh punya `rfc.view\_all`|
|Pemohon|Tidak berubah||

Aturan seeder:

* Jangan mengubah isi konstanta `PERMISSIONS` di `PermissionSeeder` (supaya `syncPermissions()` tidak mencabut izin lain).
* Seeder dijalankan ulang di production (`php artisan db:seed --class=PermissionSeeder --force`) lalu `php artisan permission:cache-reset`. Ini bagian dari checklist deploy (bagian 12).

\---

## 6\. Skema data

### 6.1 Migration baru (T2)

File: `database/migrations/2026\_12\_01\_000001\_add\_account\_management\_fields\_to\_users\_table.php`

|Kolom|Tipe|Fungsi|
|-|-|-|
|`deleted\_at`|`softDeletes()`|Soft delete|
|`last\_login\_at`|timestamp nullable, index|Diisi saat login berhasil|
|`last\_login\_ip`|string(45) nullable|Diisi saat login berhasil|
|`created\_by\_id`|`foreignId` nullable → `users`, `nullOnDelete`|Pembuat akun (null untuk registrasi mandiri dan perintah CLI)|
|`deactivated\_at`|timestamp nullable|Waktu terakhir dinonaktifkan|
|`deactivation\_reason`|string(255) nullable|Alasan nonaktif atau hapus|

Persyaratan:

* Hanya memakai Schema builder (portabel SQLite dan MySQL).
* `down()` berfungsi (menghapus FK sebelum kolom).
* Tes: migrasi berjalan maju dan mundur tanpa error.

### 6.2 Perubahan model `User`

* Tambah trait `Illuminate\\Database\\Eloquent\\SoftDeletes`.
* Tambah kolom baru ke `$fillable` dan `casts()` (`last\_login\_at`, `deactivated\_at` sebagai `datetime`).
* Tambah relasi `creator(): BelongsTo` (ke `User` lewat `created\_by\_id`).
* Tambah helper `isSuperAdmin(): bool` (`hasRole('Super Admin')`).
* Jangan mengubah `isStaff()` dan `isReleaseTeam()`.

### 6.3 Status akun (diturunkan, tanpa kolom status baru)

|Status|Kondisi|
|-|-|
|Aktif|`is\_active = true` dan `deleted\_at` kosong|
|Nonaktif|`is\_active = false` dan `deleted\_at` kosong|
|Terhapus|`deleted\_at` terisi|
|Menunggu ganti password|Aktif dengan `must\_change\_password = true` (sub-status)|

### 6.4 Konfigurasi baru

File `config/account.php`:

```php
return \[
    'max\_super\_admins' => 3,
    'super\_admin\_idle\_minutes' => 30,
    'dormant\_days' => 60,
    'temporary\_password\_length' => 12,
];
```

### 6.5 Catatan unik

Akun soft delete tetap memegang `email` dan `nip` yang unik, sehingga `Rule::unique` di `Register.php` dan form buat akun memblokir pemakaian ulang. Perilaku ini **dipertahankan** (DEFAULT keputusan 4): pulihkan akunnya, jangan daftar ulang. Pesan validasi boleh diberi petunjuk "periksa tab Terhapus di Kelola Pengguna" khusus untuk form Super Admin.

### 6.6 Catatan khusus MySQL (production) dan SQLite (tes)

* **Email tidak peka huruf besar-kecil.** Kolase MySQL bawaan Laravel (`utf8mb4\_unicode\_ci`) menganggap `A@x.id` dan `a@x.id` sama. Ubah email ke huruf kecil dan `trim` sebelum validasi di form buat dan edit akun (pola yang sama sudah dipakai di `Register.php`).
* **NIP nullable dan unik.** MySQL mengizinkan banyak nilai `NULL` pada kolom unik, jadi akun tanpa NIP tidak bentrok.
* **Kunci baris.** `lockForUpdate()` bermakna di MySQL (InnoDB) tetapi diabaikan SQLite. Gunakan di guard R7 dan R15 (T3) dan jangan mengandalkan tes SQLite untuk membuktikan konkurensi.
* **Kolom JSON.** Kueri `where('properties->event', ...)` pada tabel `activity\_log` (T6) harus lolos di MySQL dan SQLite. Verifikasi tipe kolom `properties` di migration `create\_activity\_log\_table`, lalu pastikan tes T6 memakainya.
* **Zona waktu.** `sessions.last\_activity` adalah epoch integer (UTC). Tampilkan dengan `Carbon::createFromTimestamp($ts)->setTimezone('Asia/Jakarta')`.
* **Migration.** `down()` harus `dropForeign(\['created\_by\_id'])` sebelum `dropColumn`. Uji `migrate` dan `migrate:rollback` di MySQL, bukan hanya di SQLite.
* **Backup.** Sebelum `migrate` di production, buat backup database (lihat bagian 12).

\---

## 7\. Peta antarmuka (rute, komponen, menu)

|Rute|Nama|Komponen|Middleware|Tahap|
|-|-|-|-|-|
|`GET /super-admin/dashboard`|`super-admin.dashboard`|`App\\Livewire\\Dashboard\\SuperAdminDashboard`|`can:viewSuperAdminDashboard`|T1 (kerangka), T6 (isi)|
|`GET /super-admin/users`|`super-admin.users.index`|`App\\Livewire\\SuperAdmin\\Users`|`can:users.manage`|T3|
|`GET /super-admin/users/{user}`|`super-admin.users.show`|`App\\Livewire\\SuperAdmin\\UserDetail` (binding `withTrashed()`)|`can:users.manage`|T4, T5|
|`GET /super-admin/audit-log`|`super-admin.audit-log.index`|`App\\Livewire\\SuperAdmin\\AccountAuditLog`|`can:audit\_log.view`|T5|
|`GET /super-admin/roles`|`super-admin.roles.index`|`App\\Livewire\\SuperAdmin\\Roles` (baca-saja)|`can:roles.manage`|UI role final|
|~~`GET /admin/release-team-accounts`~~|(sudah dihapus)|Dikonsolidasikan ke `GET /super-admin/users` (Kelola Pengguna)|||

Sidebar (`resources/views/layouts/app.blade.php`):

* Tambah link "Dashboard Super Admin" (kondisi `@can('viewSuperAdminDashboard')`) di dekat link dashboard lain.
* Di grup "Administrasi" tambah link "Audit Log" (kondisi `audit\_log.view`). Perluas `:active` grup agar mencakup `super-admin.audit-log.\*` dan `super-admin.users.\*`.
* Pastikan Super Admin **tidak** melihat menu RFC (menu RFC sudah berbasis permission; verifikasi di T1).
* Perbarui tes sidebar bila perlu (`SidebarNavigationTest`, `SidebarActiveStateTest`, `SidebarHoverStateTest`).

\---

## 8\. Tahap pengerjaan

### T1. Rapikan role Super Admin dan Admin

**Tujuan:** Super Admin hanya mengelola akun, punya dashboard dan cara pembuatan akun yang aman.

**File:** `database/seeders/PermissionSeeder.php`, `app/Providers/AppServiceProvider.php`, `app/Services/DashboardRedirector.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`, `app/Livewire/Dashboard/SuperAdminDashboard.php` (baru), `resources/views/livewire/dashboard/super-admin-dashboard.blade.php` (baru), `app/Console/Commands/CreateSuperAdmin.php` (baru), `config/account.php` (baru), tes terkait.

**Pekerjaan:**

1. **Audit dulu, jangan ubah apa pun.** Buka 13 file tes yang menyebut Super Admin (daftar di bagian 3). Untuk setiap tes, tentukan apakah ia bergantung pada Super Admin yang memiliki `rfc.\*`. Laporkan daftar tes yang akan gagal beserta rencana perbaikan **sebelum** mengubah seeder.
2. `PermissionSeeder`: ubah `syncPermissions` Super Admin menjadi lima permission di bagian 5. Cabut `users.manage` dari Admin (DEFAULT keputusan 1). Jangan mengubah konstanta `PERMISSIONS`.
3. Buat `config/account.php` (bagian 6.4).
4. Gate baru `viewSuperAdminDashboard` di `AppServiceProvider`: `$user->hasRole('Super Admin') \&\& $user->can('users.manage')`.
5. Rute `/super-admin/dashboard` (nama `super-admin.dashboard`) dengan middleware `can:viewSuperAdminDashboard`.
6. `DashboardRedirector::routeNameFor()`: tambahkan cabang **paling atas**: bila `can('viewSuperAdminDashboard')` kembalikan `super-admin.dashboard`.
7. Komponen `SuperAdminDashboard` berisi kerangka: judul "Dashboard Super Admin", pemanggilan `Gate::authorize('viewSuperAdminDashboard')` di `boot()`, dan satu kartu "Total akun" (jumlah akun tidak terhapus). Isi lengkap dikerjakan di T6.
8. Sidebar: tambah link sesuai bagian 7. Verifikasi tampilan Super Admin tidak memuat menu RFC.
9. Perintah artisan `paraf:create-superadmin`:

   * Signature: `paraf:create-superadmin {--name=} {--email=}`.
   * Bila opsi kosong, tanyakan lewat `$this->ask(...)`. Password **hanya** lewat `$this->secret(...)` dengan konfirmasi (tidak lewat argumen atau opsi). Minimal 12 karakter.
   * Validasi: nama wajib, email valid dan unik (termasuk akun terhapus), password minimal 12 karakter.
   * Tolak bila jumlah Super Admin (tidak terhapus) sudah `>= config('account.max\_super\_admins')`.
   * Tolak dengan pesan jelas bila role `Super Admin` belum ada ("Jalankan PermissionSeeder terlebih dahulu").
   * Buat akun: `is\_active = true`, `must\_change\_password = true`, `created\_by\_id = null`, assign role `Super Admin`.
   * Catat `activity('account')` dengan `properties.event = 'superadmin\_created\_via\_cli'` (tanpa password).
   * Bisa dijalankan di production.
10. Perbaiki tes yang terdampak (setelah laporan audit disetujui). Jangan menghapus tes. Ubah ekspektasi hanya bila ekspektasi lama bergantung pada Super Admin memiliki `rfc.\*`. `UserManagementTest` yang memakai role Admin untuk `/super-admin/users` diubah menjadi Super Admin.

**Kriteria selesai:**

* Tes baru `tests/Feature/SuperAdminRoleTest.php`: Super Admin tidak punya satu pun permission berawalan `rfc.`; mendapat 403 di `change-requests.record-decision`, `change-requests.close`, `change-requests.index`, dan `disposition.index`; login diarahkan ke `super-admin.dashboard`; Admin mendapat 403 di `super-admin.users.index`.
* Tes baru `tests/Feature/CreateSuperAdminCommandTest.php`: membuat akun valid; menolak email duplikat; menolak bila batas `max\_super\_admins` tercapai; menolak bila role belum ada; tidak menyimpan password polos.
* Seluruh tes lama hijau (setelah penyesuaian yang disetujui).

\---

### T2. Skema, model, dan pencatatan login

**Tujuan:** menyiapkan data untuk soft delete dan pemantauan.

**Pekerjaan:**

1. Migration sesuai bagian 6.1.
2. Update model `User` sesuai bagian 6.2.
3. `Login.php`: saat login berhasil isi `last\_login\_at = now()` dan `last\_login\_ip = request()->ip()` (pakai `forceFill` atau `update`, bukan lewat input pengguna).
4. `Login.php`: tambahkan `properties.event` pada tiga log yang sudah ada **tanpa mengubah teks deskripsinya**: `login\_success`, `login\_failed`, `login\_denied\_inactive`. Pertahankan `ip` dan `email` yang sudah ada.
5. Pastikan daftar akun dan pilihan anggota Tim Rilis di Kelola Pengguna otomatis mengecualikan akun terhapus (global scope soft delete), kecuali anggota yang akun sebelumnya sudah dihapus untuk keperluan akun pengganti.

**Kriteria selesai:**

* `tests/Feature/AccountSchemaTest.php`: migrasi `up()` dan `down()` berhasil; login berhasil mengisi `last\_login\_at` dan `last\_login\_ip`; akun terhapus tidak bisa login; pilihan anggota Tim Rilis lama hanya memuat anggota aktif yang belum tertaut ke akun aktif; `Register` tetap memblokir email atau NIP milik akun terhapus.
* Tes login yang sudah ada tetap hijau.
* **Cek manual di MySQL** (mis. lewat Docker proyek): `php artisan migrate` lalu `php artisan migrate:rollback --step=1` berhasil tanpa error, dan data akun lama tidak berubah.

\---

### U1. Fondasi tema (lihat bagian 10)

Dikerjakan setelah T2. Isi dan kriteria selesai ada di bagian 10.6.

\---

### T3. CRUD akun

**Tujuan:** Super Admin bisa membuat, mengubah, menonaktifkan, menghapus, dan memulihkan akun.

**File:** `app/Services/UserAccountService.php`, `app/Services/ReleaseTeamAccountLinker.php` (hanya bila perlu ekstraksi), `app/Policies/UserPolicy.php`, `app/Livewire/SuperAdmin/Users.php`, `resources/views/livewire/super-admin/users.blade.php`, `app/Enums/RfcStatus.php` (hanya menambah helper), tes terkait.

**Pekerjaan:**

1. **Helper status final.** Tambah method statis di `RfcStatus`, mis. `finalValues(): array` yang mengembalikan `\['closed', 'rejected', 'cancelled']`. Jangan mengubah nilai case.
2. **Service.** Tambah method di `UserAccountService` (semua di dalam `DB::transaction`, semua memanggil guard di langkah 3, semua menulis activity log):

```php
public function createAccount(User $actor, array $data): array;   // \['user' => User, 'temporary\_password' => string]
public function updateAccount(User $actor, User $target, array $data): User;
public function changeRole(User $actor, User $target, string $role): User;
public function setActive(User $target, User $actor, bool $active, ?string $reason = null): void; // signature lama tetap kompatibel
public function softDelete(User $actor, User $target, string $reason): void;
public function restore(User $actor, User $target): void;
// resetPassword($target, $actor) sudah ada, pertahankan signature-nya
```

3. **Guard aturan bisnis** (satu method privat per aturan, lempar `UserAccountException` dengan pesan Indonesia yang spesifik):

   * R6: target sama dengan pelaksana untuk `changeRole`, `setActive(false)`, `softDelete`.
   * R7: target Super Admin aktif terakhir untuk `setActive(false)` dan `softDelete`. Hitung sisa Super Admin aktif **di dalam transaksi dengan `lockForUpdate()`** pada baris kandidat, supaya dua penonaktifan bersamaan di MySQL tidak sama-sama lolos.
   * R8: `changeRole` ke `Super Admin` ditolak; `changeRole` pada target yang sudah Super Admin ditolak.
   * R10: target Tim Rilis dengan `ReleaseTask` berstatus `pending` atau `in\_progress` untuk `setActive(false)` dan `softDelete`.
   * R11: target Pemohon dengan `ChangeRequest` (`submitted\_by\_id` = target) berstatus bukan final untuk `softDelete`.
   * R14: `changeRole` dari atau ke Tim Rilis ditolak; role harus salah satu dari `Pemohon`, `Change Manager`, `Tim Rilis`; gunakan `syncRoles(\[$role])`.
   * R15: target Change Manager aktif terakhir untuk `setActive(false)`, `softDelete`, dan `changeRole`. Pakai pola `lockForUpdate()` yang sama seperti R7. SQLite pada tes tidak membuktikan perilaku konkurensi; cukup uji logika hitungnya, dan catat bahwa uji konkurensi perlu dicek manual di MySQL.
   * Penjagaan pada `softDelete` target sudah terhapus dan `restore` target yang tidak terhapus: tolak dengan pesan jelas.
4. **Efek samping standar:**

   * `setActive(false)` dan `softDelete`: hapus baris `sessions` target; set `deactivated\_at = now()` dan `deactivation\_reason`; `softDelete` juga set `is\_active = false`; ganti `remember\_token`.
   * `setActive(true)`: kosongkan `deactivated\_at` dan `deactivation\_reason`.
   * `restore`: `restore()` model, `is\_active = false` (R16), catat log.
5. **Buat akun.** Validasi (di Livewire; service memvalidasi ulang inti aturan):

   * `name` wajib, maksimal 255.
   * `nip` wajib, `digits:18`, `Rule::unique('users', 'nip')`.
   * `email` wajib, email valid, maksimal 255, huruf kecil, `Rule::unique('users', 'email')`.
   * `opd\_id` wajib, `Rule::exists('opds', 'id')->where('is\_active', true)`.
   * `position` wajib, maksimal 255. `phone\_number` opsional, maksimal 20.
   * `role` wajib, salah satu dari tiga role di R14.
   * Bila `role = Tim Rilis`: `role\_title` wajib (maksimal 255); `release\_team\_member\_id` opsional (hanya anggota aktif yang belum tertaut; kosong berarti buat anggota baru dari `name`, `nip`, `phone\_number`, `role\_title`).
   * Password sementara: `Str::password(config('account.temporary\_password\_length'), symbols: false)`, `must\_change\_password = true`, `created\_by\_id = $actor->id`, `is\_active = true`.
   * Tim Rilis: dalam **satu transaksi**, buat `User` **tanpa role**, lalu panggil `ReleaseTeamAccountLinker::link($member, $user, $actor)` (linker yang memberi role `Tim Rilis`). Gagal di tengah berarti tidak ada yang tersimpan. Jangan menduplikasi aturan linker; boleh mengekstrak method bersama, dengan syarat `ReleaseTeamAccountLinkTest` tetap hijau.
   * Password sementara dikembalikan hanya ke pelaksana dan ditampilkan sekali di modal (ikuti pola `temporaryPassword` di `Users::resetPassword`). Tidak boleh masuk log, session, atau flash.
6. **Edit akun.** Field yang boleh diubah: `name`, `nip`, `email`, `opd\_id`, `position`, `phone\_number`, dan role (sesuai R8, R14, R15). Catat nilai lama dan baru hanya untuk field yang berubah.
7. **Policy.** Tambah ability di `UserPolicy`: `create`, `update`, `delete`, `restore`, dan pakai `updateRole` yang sudah ada untuk `changeRole`. Semua mensyaratkan `users.manage` dan target bukan diri sendiri bila aksinya destruktif. `canManageTarget` yang sudah ada boleh dipertahankan sebagai pertahanan berlapis.
8. **UI daftar akun** (`Users.php` dan view):

   * Kolom: avatar dan nama, NIP, email, OPD, role (badge), status (badge), terakhir login (relatif, Asia/Jakarta, "Belum pernah" bila kosong), aksi.
   * Filter: pencarian (nama, email, NIP; sudah ada), role, status (aktif, nonaktif, terhapus), OPD. Urutan: nama, terakhir login, tanggal dibuat. Paginasi 15 (sudah ada). Reset halaman saat filter berubah.
   * Tab atau filter "Terhapus" memakai `onlyTrashed()` dengan aksi Pulihkan.
   * Modal: Buat akun, Edit akun, Nonaktifkan (alasan wajib, minimal 5 karakter), Hapus (alasan wajib + ketik nama akun untuk konfirmasi), Pulihkan, Reset password (sudah ada).
   * Gunakan komponen `ui/alert`, `ui/button`, `ui/page-header`, `status-badge`, `user-avatar` bila cocok.
   * Aksi pada baris diri sendiri dan Super Admin yang dilarang disembunyikan atau dinonaktifkan (logika sudah ada di `users.blade.php:135`; sesuaikan dengan aturan baru).

**Kriteria selesai:** tes Pest berikut ada dan hijau (nama file: `tests/Feature/AccountManagementTest.php` untuk service, `tests/Feature/AccountManagementLivewireTest.php` untuk UI):

* Setiap aturan R6, R7, R8, R10, R11, R14, R15, R16 punya tes **negatif** (dilanggar → ditolak) dan satu tes **positif**.
* Buat akun menghasilkan password sementara, `must\_change\_password = true`, `created\_by\_id`, dan log tanpa password.
* Buat akun Tim Rilis: gagal di tengah (mis. anggota sudah tertaut) tidak meninggalkan `User` atau `ReleaseTeamMember` baru.
* Request Livewire yang dimanipulasi (id target lain, role terlarang, role Super Admin) ditolak oleh service meskipun lolos UI.
* Pulihkan akun mengembalikan relasi RFC dan akun berstatus nonaktif.
* Hanya Super Admin yang bisa membuka `/super-admin/users`; Admin, Change Manager, Tim Rilis, dan Pemohon mendapat 403.

\---

### T4. Keamanan

**Tujuan:** aksi sensitif terlindungi dan sesi bisa dikendalikan.

**File:** `app/Livewire/Concerns/ConfirmsActorPassword.php` (baru), `app/Http/Middleware/EnforceSuperAdminIdleTimeout.php` (baru), `bootstrap/app.php`, `app/Livewire/SuperAdmin/UserDetail.php` (baru), view terkait, `UserAccountService`.

**Pekerjaan:**

1. **Konfirmasi password pelaksana (R5).** Trait Livewire `ConfirmsActorPassword`:

   * Properti `public string $confirmPassword = ''`.
   * Method `confirmActorPassword(): bool` memakai `Hash::check($this->confirmPassword, auth()->user()->password)`.
   * Rate limit lewat `RateLimiter` (kunci `confirm-password|{actor id}|{ip}`, 5 percobaan). Salah password mencatat `activity('account')` dengan `properties.event = 'reauth\_failed'` dan menampilkan error pada field `confirmPassword`.
   * Kosongkan `confirmPassword` setelah dipakai atau modal ditutup.
   * Pasang di modal: Nonaktifkan, Hapus, Ubah role, Reset password, Putus sesi.
2. **Force logout.** Method service `revokeSessions(User $actor, User $target): int` (hapus semua baris `sessions` target, ganti `remember\_token`) dan `revokeSession(User $actor, User $target, string $sessionId): void` (hapus satu baris; pastikan `user\_id` cocok). Log `sessions\_revoked` atau `session\_revoked`. Pelaksana boleh memutus sesi akun lain; untuk akun sendiri gunakan `logout` biasa.
3. **Halaman detail akun** `UserDetail` (rute `super-admin.users.show`): profil ringkas, status, dan **daftar sesi aktif** dari tabel `sessions` (IP, user agent dipotong, `last\_activity` dalam Asia/Jakarta, penanda sesi saat ini bila relevan, tombol "Akhiri sesi" dan "Akhiri semua sesi"). Gunakan `Gate::authorize('update', $user)` dan binding `withTrashed()`.
4. **Batas tidak aktif Super Admin.** Middleware `EnforceSuperAdminIdleTimeout` ditambahkan ke grup `web` di `bootstrap/app.php`. Untuk pengguna Super Admin: bila `now() - session('superadmin\_last\_activity') > config('account.super\_admin\_idle\_minutes')` menit, lakukan `Auth::logout()`, `session()->invalidate()`, `session()->regenerateToken()`, lalu arahkan ke `login` dengan pesan "Sesi berakhir karena tidak ada aktivitas". Perbarui `session('superadmin\_last\_activity')` pada setiap request **kecuali** rute `notifications.unread-count`. Jangan mengubah `SESSION\_LIFETIME` global. Verifikasi bahwa halaman Super Admin tidak memakai `wire:poll` (polling akan menjaga sesi tetap hidup); bila ada, hapus polling di halaman itu.
5. **2FA tidak dikerjakan** (DEFAULT keputusan 2). Jangan menambah paket.

**Kriteria selesai** (`tests/Feature/AccountSecurityTest.php`):

* Hapus, ubah role, reset password, nonaktifkan, dan putus sesi gagal tanpa password yang benar, dan berhasil dengan password benar.
* Salah password dicatat sebagai `reauth\_failed`; setelah 5 kali salah terkena rate limit.
* Force logout menghapus sesi target; akun lain tidak terpengaruh.
* Idle timeout: Super Admin yang melewati batas dipaksa keluar; pengguna role lain tidak terpengaruh; polling notifikasi tidak memperpanjang sesi.
* Pelaksana tidak bisa memutus sesi dengan id milik user lain (cek `user\_id` pada penghapusan).

\---

### T5. Audit log akun

**Tujuan:** setiap perubahan akun bisa ditelusuri.

**File:** `UserAccountService.php`, `Login.php`, `app/Livewire/SuperAdmin/AccountAuditLog.php` (baru), view baru, `app/Support/ActivityPropertySanitizer.php` (baru; boleh disesuaikan namanya), sidebar.

**Pekerjaan:**

1. **Seragamkan pencatatan.** Semua log akun memakai `activity('account')` (`log\_name = 'account'`), `causedBy($actor)`, `performedOn($target)`, dan `properties` berisi `event`, `ip`, serta `old` dan `new` bila ada perubahan. Pertahankan nama event yang sudah ada. Daftar event:

   * Sudah ada: `password\_reset\_by\_admin`, `account\_activated\_by\_admin`, `account\_deactivated\_by\_admin` (tambahkan properti `reason`).
   * Baru: `account\_created`, `account\_updated`, `role\_changed` (`old.role`, `new.role`), `account\_deleted` (`reason`), `account\_restored`, `sessions\_revoked`, `session\_revoked`, `reauth\_failed`, `superadmin\_created\_via\_cli`, `release\_team\_account\_created`.
   * Log login tetap `activity('auth')` dengan event dari T2.
2. Ganti kalimat pesan log "Admin {nama} ..." menjadi netral ("{nama pelaksana} ..."). Jalankan tes; bila ada tes yang memeriksa teks lama atau `log\_name` lama, sesuaikan dan laporkan.
3. **Sanitizer.** Sebelum menyimpan `old`/`new`/`properties`, hapus kunci yang mengandung `password`, `token`, `secret`, atau `remember` (tidak peka huruf besar). Pakai juga saat menampilkan di halaman log.
4. **Halaman `AccountAuditLog`** (permission `audit\_log.view`): daftar `Activity` dengan `log\_name` `account` dan `auth`, paginasi 20, urut terbaru. Filter: jenis log, event, nama pelaksana atau target (pencarian), rentang tanggal. Tiap baris: waktu (Asia/Jakarta), pelaksana, event (label Indonesia), target, ringkasan; baris dapat dibuka untuk melihat `old`/`new` yang sudah disanitasi. **Tanpa tombol edit atau hapus.** Jangan menjadwalkan pembersihan log.
5. Tab "Riwayat" pada `UserDetail` menampilkan log dengan target akun itu.
6. Tambah link "Audit Log" di sidebar sesuai bagian 7.

**Kriteria selesai** (`tests/Feature/AccountAuditLogTest.php`):

* Setiap aksi service menghasilkan log dengan `event` yang benar dan `causer` pelaksana.
* Tidak ada properti log yang memuat `password`, `token`, atau `secret` (tes memindai seluruh log setelah semua aksi dijalankan, termasuk password sementara).
* `role\_changed` memuat nilai lama dan baru.
* Halaman hanya bisa dibuka dengan `audit\_log.view`; tidak ada aksi hapus/edit log pada komponen.
* Log dari alur RFC tidak ikut tampil.

\---

### T6. Dashboard pemantauan

**Tujuan:** Super Admin melihat kondisi akun sekilas.

**File:** `app/Services/SuperAdminMetricsService.php` (baru; ikuti pola `DashboardMetricsService`), `SuperAdminDashboard.php`, view dashboard.

**Metrik** (semua query teragregasi, tanpa N+1):

|Metrik|Definisi|
|-|-|
|Total akun|Akun tidak terhapus|
|Per status|Aktif, nonaktif, terhapus|
|Per role|Jumlah akun tidak terhapus per role (agregasi lewat tabel Spatie)|
|Belum pernah login|Aktif, `last\_login\_at` kosong|
|Belum ganti password sementara|Aktif, `must\_change\_password = true`|
|Akun dorman|Aktif dengan `COALESCE(last\_login\_at, created\_at)` lebih lama dari `config('account.dormant\_days')` hari|
|Login gagal 24 jam|`Activity` `auth` dengan `properties.event = 'login\_failed'` dalam 24 jam terakhir|
|Perubahan akun terakhir|10 `Activity` terbaru dengan `log\_name = 'account'`|

Setiap kartu yang bersifat daftar (belum pernah login, belum ganti password, dorman) menaut ke `super-admin.users.index` dengan filter yang sesuai (parameter query atau properti Livewire `#\[Url]`).

**Kriteria selesai** (`tests/Feature/SuperAdminDashboardTest.php`): angka tiap metrik benar pada data uji; halaman hanya terbuka untuk Super Admin; jumlah query tidak bertambah seiring jumlah akun (uji dengan `DB::enableQueryLog()` pada 5 dan 50 akun).

\---

### U2. Penerapan tema ke halaman

Dikerjakan setelah T6. Lihat bagian 10.6.

\---

### T7. Opsional (hanya bila diminta pengguna)

Aksi massal (nonaktifkan beberapa akun), impor CSV, nonaktif otomatis akun dorman lewat scheduler, notifikasi kejadian mencurigakan (banyak login gagal, perubahan role), persetujuan dua orang untuk aksi berisiko tinggi, persetujuan akun baru saat register. Jangan dikerjakan tanpa permintaan eksplisit.

### Tahap 2 — Tautan akun Tim Rilis (selesai)

* Anggota Tim Rilis yang akunnya dinonaktifkan kini muncul sebagai pilihan anggota lama di form Buat Akun, sama seperti anggota yang akunnya sudah dihapus; pembuatan akun pengganti memindahkan tautan dan riwayat tugas ke akun baru.
* `ReleaseTeamAccountLinker::unlink()` dan `UserAccountService::unlinkReleaseTeamMember()` melepas tautan anggota dari akun nonaktif/terhapus. Akun aktif harus dinonaktifkan atau dihapus lebih dulu. Tombol "Lepas Tautan Anggota" tersedia di modal Edit untuk akun Tim Rilis nonaktif.
* `UserAccountService::setActive(true)` menolak akun Tim Rilis yang tidak tertaut ke data anggota sehingga akun lama tidak dapat diaktifkan kembali setelah tautannya dipindahkan.
* Event `release_team_account_unlinked` dicatat di activity log dan diberi label di Audit Log Akun.
* Tombol "Tautkan Akun Tim Rilis" di Kelola Pengguna membuka modal untuk menautkan akun aktif yang sudah ada ke anggota Tim Rilis yang tersedia. Aksi ini meminta konfirmasi kata sandi pelaksana, mengganti role akun menjadi Tim Rilis, dan menolak akun Admin, Change Manager, Super Admin, akun nonaktif, akun yang sudah tertaut, serta akun pelaksana sendiri.

### Tahap 3 — UI dan autentikasi (selesai)

* `EnsurePasswordChanged` hanya mengizinkan request `livewire.update` untuk komponen `App\Livewire\Profile` dengan aksi `updatePassword`.

### Tahap 4 — Hardening dan kebersihan (selesai)

* `UserAccountService::softDelete()` dan `setActive()` menolak akun yang sudah terhapus melalui `ensureNotTrashed()`, dengan pesan Indonesia yang spesifik.
* Tes regresi R12 (`softDelete` tidak menghapus histori RFC, activity log, dan bukti) dan R13 (tidak ada rute atau aksi impersonation) ditambahkan.
* Kode mati dihapus: view lama `resources/views/livewire/admin/users.blade.php`, method `UserPolicy::manage()` dan `UserPolicy::assignRoles()` yang tidak dirujuk.
* Rute dan nama komponen di dokumen ini disinkronkan ke `/super-admin/*` dan `App\Livewire\SuperAdmin\*`.

\---

## 9\. Pembaruan `KEPUTUSAN-PROYEK.md`

Setiap tahap selesai, perbarui file ini (aturan proyek: "Perbarui file ini setiap ada keputusan baru"). Pada T1 lakukan:

* Ubah baris role "Admin dan Super Admin: tidak ada dalam desain akhir ..." menjadi: Super Admin tetap ada sebagai **pengelola akun** (di luar alur RFC, tidak memiliki `rfc.\*`); role Admin hanya peninggalan (tidak dipakai di production) yang dipertahankan sampai tahap perapian akhir dan tidak lagi memiliki `users.manage`. Role yang dipakai: Pemohon, Change Manager, Tim Rilis, Super Admin.
* Jawab pertanyaan "Menunggu konfirmasi mentor" nomor 3: akun Tim Rilis dibuat dan dinonaktifkan oleh Super Admin.
* Tambahkan R1 sampai R16 secara ringkas di bagian "Keputusan yang sudah diambil".
* Catat keputusan terbuka yang memakai DEFAULT (bagian 11) agar mentor dapat mengonfirmasi.

\---

## 10\. Spesifikasi tampilan: Sky Blue dan Cloudy White dengan detail hologram

### 10.1 Fakta dan cakupan

* Tailwind CSS 4 (`@import 'tailwindcss'` dan blok `@theme` di `resources/css/app.css`), Vite, font Instrument Sans. Layout `layouts/app.blade.php` memakai latar `bg-\[#f4f7fb]`. `app.css` sudah punya beberapa `@keyframes` (mis. `dashboard-rise`).
* **Cakupan default:** hanya halaman Super Admin (dashboard, kelola akun, detail akun, audit log). Bungkus konten halaman itu dengan elemen berkelas `theme-sky`. Halaman role lain tidak boleh berubah tampilannya (DEFAULT keputusan 7). Periksa struktur slot konten di layout agar pembungkus tidak menggandakan padding.
* **Hologram adalah aksen, bukan dekorasi penuh.** Dipakai di kartu statistik, garis header, badge role, dan latar dashboard. Tabel, form, dan teks isi tetap polos dan terbaca.
* Tanpa dependensi baru, tanpa gambar eksternal, tanpa font baru. Hanya CSS dan Alpine yang dibawa Livewire. Mode terang saja.

### 10.2 Token desain

|Token|Nilai|Dipakai untuk|
|-|-|-|
|Cloudy white|`#F4F8FC` ke `#FFFFFF`|Latar konten Super Admin|
|Sky 50|`#F0F9FF`|Header tabel, hover baris, item sidebar aktif|
|Sky 100 / 300|`#E0F2FE` / `#7DD3FC`|Latar lembut, garis dekoratif|
|Sky 500|`#0EA5E9`|Cincin fokus, ikon, garis aktif|
|Sky 700 (primer)|`#0369A1`|Tombol utama, link, angka besar|
|Sky 800|`#075985`|Hover tombol utama|
|Teks utama / sekunder|`#0F172A` / `#475569`|Judul dan isi|
|Garis kartu|`rgb(14 165 233 / 0.25)`|Border kartu|
|Bayangan kartu|`0 8px 30px -12px rgb(2 132 199 / 0.35)`|Kartu dan modal|
|Gradien hologram|`linear-gradient(115deg, #bae6fd, #a5f3fc, #c7d2fe, #fbcfe8, #bae6fd)`|Lapisan hologram (opacity rendah)|
|Semantik|hijau (aktif), amber (peringatan), rose (bahaya), abu (nonaktif)|Status. **Tidak boleh diganti biru**|

Tombol utama memakai Sky 700 dengan teks putih agar kontras memenuhi 4,5:1. Jangan memakai teks putih kecil di atas Sky 500 atau lebih terang.

### 10.3 CSS acuan

Simpan di `resources/css/theme-sky.css`, impor dari `app.css` tepat setelah `@import 'tailwindcss';` (`@import './theme-sky.css';`). Nilai boleh disesuaikan, tetapi aturan 10.5 wajib dipatuhi.

```css
@layer components {
  .theme-sky {
    --sky-primary: #0369a1;
    --sky-primary-hover: #075985;
    --sky-line: rgb(14 165 233 / 0.25);
    --holo-gradient: linear-gradient(115deg, #bae6fd 0%, #a5f3fc 25%, #c7d2fe 50%, #fbcfe8 75%, #bae6fd 100%);
  }
  .theme-sky .holo-card {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    border: 1px solid var(--sky-line);
    border-radius: 1rem;
    background: rgb(255 255 255 / 0.85);
    box-shadow: 0 8px 30px -12px rgb(2 132 199 / 0.35);
  }
  .theme-sky .holo-card::before {
    content: "";
    position: absolute;
    inset: 0;
    z-index: -1;
    background: var(--holo-gradient);
    background-size: 300% 300%;
    opacity: 0.2;
    animation: holo-shift 14s ease-in-out infinite alternate;
  }
  .theme-sky .holo-card::after {
    content: "";
    position: absolute;
    top: -50%;
    bottom: -50%;
    left: -40%;
    width: 30%;
    background: linear-gradient(90deg, transparent, rgb(255 255 255 / 0.75), transparent);
    transform: rotate(18deg);
    opacity: 0;
    pointer-events: none;
  }
  .theme-sky .holo-card:hover::after {
    animation: holo-sheen 1.1s ease;
  }
  .theme-sky .holo-badge {
    border: 1px solid transparent;
    border-radius: 9999px;
    background: linear-gradient(#fff, #fff) padding-box, var(--holo-gradient) border-box;
  }
  .theme-sky .holo-rule {
    height: 2px;
    background: var(--holo-gradient);
    background-size: 300% 100%;
    animation: holo-shift 14s ease-in-out infinite alternate;
  }
  .theme-sky .holo-grid {
    background-image:
      linear-gradient(rgb(14 165 233 / 0.07) 1px, transparent 1px),
      linear-gradient(90deg, rgb(14 165 233 / 0.07) 1px, transparent 1px);
    background-size: 32px 32px;
  }
}
@keyframes holo-shift {
  from { background-position: 0% 50%; }
  to { background-position: 100% 50%; }
}
@keyframes holo-sheen {
  from { transform: translateX(0) rotate(18deg); opacity: 0; }
  30% { opacity: 1; }
  to { transform: translateX(700%) rotate(18deg); opacity: 0; }
}
@media (prefers-reduced-motion: reduce) {
  .theme-sky .holo-card::before,
  .theme-sky .holo-card:hover::after,
  .theme-sky .holo-rule { animation: none; }
}
```

### 10.4 Peta elemen ke efek

|Elemen|Tampilan|
|-|-|
|Latar halaman Super Admin|Gradien `sky-50` ke putih ke `sky-100` dengan `.holo-grid` yang sangat lembut|
|Sidebar|Putih awan. Link aktif: garis kiri 3px Sky 500, latar Sky 50, ikon Sky 700 (hanya saat pengguna Super Admin, atau lewat kelas yang tidak mengubah role lain)|
|Header halaman|Judul besar, `.holo-rule` setebal 2px di bawahnya|
|Kartu statistik dashboard|`.holo-card`, angka besar Sky 700, ikon dalam lingkaran bercincin hologram, kilau saat hover|
|Indikator persentase (mis. akun sudah ganti password)|Cincin `conic-gradient` murni CSS (Sky 500 dan gradien hologram)|
|Tabel akun|Latar putih, header Sky 50, hover baris Sky 50. **Tanpa efek hologram di sel**|
|Badge role|`.holo-badge`|
|Badge status|Tetap semantik (hijau, abu, rose) dengan teks. Tidak mengandalkan warna saja|
|Tombol utama|Sky 700 solid, hover Sky 800, cincin fokus Sky 500|
|Tombol berbahaya (hapus, putus sesi)|Rose solid. **Tanpa hologram**|
|Modal|Kartu putih dengan border hologram tipis, latar belakang `slate-900/40`|
|Toast dan flash|Tetap memakai `flash-toast`, hanya warna disesuaikan|

### 10.5 Aturan aksesibilitas dan performa

* Kontras teks minimal 4,5:1 (WCAG AA). Lapisan hologram tidak boleh menurunkan kontras teks di atasnya.
* Lapisan efek berada di belakang konten (`z-index: -1`, `pointer-events: none`), opacity paling tinggi 0,25.
* Hormati `prefers-reduced-motion`: semua animasi dimatikan.
* Animasi hanya mengubah `transform`, `opacity`, dan `background-position`. Paling banyak 6 elemen beranimasi per layar.
* Jangan memakai `backdrop-filter` pada baris tabel. Bila dipakai di kartu atau modal, sediakan latar solid sebagai cadangan.
* Tabel lebar harus bisa digulir horizontal di layar sempit (proyek sudah melakukan audit layar sempit; jangan dimundurkan).
* Cek manual di lebar 360, 768, dan 1280 piksel.

### 10.6 Tahap tampilan

* **U1 (setelah T2):** buat `resources/css/theme-sky.css`, token, kelas `.theme-sky`, aturan reduced-motion; terapkan ke `SuperAdminDashboard`.
Kriteria selesai: `npm run build` berhasil; satu halaman tiap role lain (Pemohon, Admin, Change Manager, Tim Rilis) tampil **persis** seperti sebelumnya; tes `tests/Feature/SuperAdminThemeTest.php` memastikan halaman Super Admin memuat kelas `theme-sky` dan halaman role lain **tidak** memuatnya; kontras lolos.
* **U2 (setelah T6):** terapkan ke halaman kelola akun (T3), detail akun (T4), audit log (T5), dan dashboard pemantauan (T6), **satu halaman per sesi**. Kriteria selesai sama dengan U1 untuk halaman yang disentuh, ditambah semua tes fungsional halaman itu tetap hijau (tema tidak boleh mengubah logika).

\---

## 11\. Keputusan terbuka dan nilai DEFAULT

Bila pengguna belum menjawab, **pakai DEFAULT, catat di laporan, dan lanjut**. Catat juga di `KEPUTUSAN-PROYEK.md` sebagai "menunggu konfirmasi".

|#|Keputusan|DEFAULT|
|-|-|-|
|1|Role Admin: cabut `users.manage`?|Ya, cabut di T1 (tidak berdampak di production karena tidak ada akun Admin)|
|2|2FA Super Admin (butuh paket tambahan)|Tidak dikerjakan; T4 berjalan tanpa 2FA|
|3|Register Pemohon: langsung aktif atau perlu persetujuan|Tidak diubah (tetap langsung aktif)|
|4|Email dan NIP akun terhapus|Tetap terkunci; akun dipulihkan, bukan didaftar ulang|
|5|Jumlah maksimal Super Admin|3 (`config('account.max\_super\_admins')`, dijaga di perintah artisan)|
|6|Pembuatan akun|Password sementara tampil sekali (bukan undangan email)|
|7|Cakupan tema|Hanya halaman Super Admin|
|8|Ubah role dari/ke Tim Rilis lewat form edit|Tidak diizinkan (R14)|
|9|Batas tidak aktif sesi Super Admin|30 menit (`config('account.super\_admin\_idle\_minutes')`)|
|10|Ambang akun dorman|60 hari (`config('account.dormant\_days')`)|
|11|Penghapusan penuh role Admin dari kode dan seeder|Di luar rencana ini; role dibiarkan sebagai peninggalan|

\---

## 12\. Checklist deploy ke production

Jalankan **setelah** T1 sampai T4 selesai dan lolos cek manual. Production memakai MySQL:

0. **Backup database MySQL** dan coba `migrate` serta `migrate:rollback` di salinan atau staging lebih dulu.
1. `php artisan migrate --force`
2. `php artisan db:seed --class=PermissionSeeder --force`
3. `php artisan permission:cache-reset`
4. `php artisan paraf:create-superadmin` (isi nama, email, password lewat prompt). Login pertama akan memaksa ganti password.
5. Umumkan bahwa akun Super Admin lama (bila ada) **tidak lagi memiliki `rfc.\*`**. Karena production tidak memakai role Admin, pengelolaan pengguna sepenuhnya pindah ke Super Admin.
6. Bangun aset bila U1 atau U2 ikut dirilis: `npm run build`.
7. Pastikan `SESSION\_DRIVER=database` aktif di production (dibutuhkan force logout dan idle timeout).

\---

## 13\. Format keluaran AI agent

### 13.1 Mode plan (tahap belum dikerjakan)

Keluarkan tepat bagian berikut, tanpa mengubah file:

1. **Tahap** yang direncanakan.
2. **Hasil audit** (untuk T1: daftar tes dan kode yang bergantung pada role Super Admin atau Admin).
3. **Daftar file** yang akan dibuat atau diubah, satu baris per file dengan alasannya.
4. **Daftar tes** yang akan ditulis (nama file dan judul tes).
5. **Asumsi dan DEFAULT** yang dipakai dari bagian 11.
6. **Pertanyaan** yang perlu dijawab pengguna (hanya bila DEFAULT tidak cukup).
7. **Risiko** (mis. tes lama yang akan diubah ekspektasinya).

### 13.2 Mode eksekusi (tahap sudah disetujui)

1. Kerjakan hanya tahap yang disetujui.
2. Jalankan `php artisan test` dan `./vendor/bin/pint --dirty` (bila Pint ada di proyek) sebelum melapor.
3. Laporan akhir: ringkasan perubahan, daftar file, hasil tes (jumlah lulus/gagal), tes lama yang diubah beserta alasannya, DEFAULT yang dipakai, dan hal yang perlu dicek manual oleh pengguna.
4. **Jangan commit** sebelum pengguna menyetujui.

### 13.3 Contoh prompt untuk pengguna

Plan:

```
Baca RENCANA-SUPERADMIN.md bagian 1 sampai 7, 10, 11, dan 12.
Mode plan: jangan ubah file apa pun.
Susun rencana implementasi untuk tahap T1 saja (bagian 8), sesuai format 13.1.
Jangan menambah dependensi dan jangan mengerjakan tahap lain.
```

Eksekusi:

```
Jalankan rencana T1 yang sudah disetujui sesuai RENCANA-SUPERADMIN.md.
Berhenti setelah semua kriteria selesai T1 terpenuhi dan seluruh tes hijau.
Beri laporan sesuai format 13.2. Jangan commit sebelum saya cek manual.
```

\---

## 14\. Yang tidak boleh dibuat

* Impersonation (R13): Super Admin bisa bertindak sebagai Change Manager atau Tim Rilis dan merusak keabsahan jejak audit RFC.
* Hard delete akun lewat UI (R2).
* Pembuatan Super Admin lewat form web (R8).
* `Gate::before` atau bypass global untuk Super Admin.
* Role atau permission baru tanpa persetujuan pengguna.
* Tabel baru untuk role, permission, audit log, sesi, atau percobaan login (semuanya sudah ada lewat Spatie dan tabel `sessions`; pakai yang ada).
* Kolom status baru di `users` (turunkan dari kolom yang ada, bagian 6.3).
* 2FA atau paket baru tanpa persetujuan.
* Perubahan alur RFC.
* Mengedit migration lama.
* UI manajemen role dan permission (halaman Kelola Role hanya baca-saja; role dan permission bawaan sistem ditetapkan oleh `PermissionSeeder`).

\---

## 15\. Ringkasan berkas

|Tahap|Baru|Diubah|
|-|-|-|
|T1|`SuperAdminDashboard.php`, view dashboard, `CreateSuperAdmin.php`, `config/account.php`, `SuperAdminRoleTest.php`, `CreateSuperAdminCommandTest.php`|`PermissionSeeder.php`, `AppServiceProvider.php`, `DashboardRedirector.php`, `routes/web.php`, `layouts/app.blade.php`, tes lama yang terdampak, `KEPUTUSAN-PROYEK.md`|
|T2|migration `2026\_12\_01\_000001\_...`, `AccountSchemaTest.php`|`User.php`, `Login.php`|
|U1|`resources/css/theme-sky.css`, `SuperAdminThemeTest.php`|`resources/css/app.css`, view dashboard Super Admin|
|T3|`AccountManagementTest.php`, `AccountManagementLivewireTest.php`|`UserAccountService.php`, `UserPolicy.php`, `Users.php`, `users.blade.php`, `RfcStatus.php` (helper), `ReleaseTeamAccountLinker.php` (bila perlu)|
|T4|`ConfirmsActorPassword.php`, `EnforceSuperAdminIdleTimeout.php`, `UserDetail.php` + view, `AccountSecurityTest.php`|`bootstrap/app.php`, `routes/web.php`, `UserAccountService.php`|
|T5|`AccountAuditLog.php` + view, `ActivityPropertySanitizer.php`, `AccountAuditLogTest.php`|`UserAccountService.php`, `Login.php`, `layouts/app.blade.php`, `UserDetail.php`|
|T6|`SuperAdminMetricsService.php`, `SuperAdminDashboardTest.php`|`SuperAdminDashboard.php`, view dashboard|
|U2||view halaman Super Admin (satu per sesi)|



