# Keputusan Proyek: Sistem Manajemen Perubahan Layanan TI (RFC), Diskominfostandi Kota Bekasi

(Laravel 13, Livewire 4, Spatie Permission dan Activity Log. Perbarui file ini setiap ada keputusan baru.)

## Role target

* Pemohon: akun dibuat oleh Super Admin melalui menu Kelola Pengguna (register mandiri ditutup); membuat dan merevisi RFC; melihat notifikasi dan perkembangan RFC dari awal sampai akhir; mengunduh dua template PDF di dashboard (surat persetujuan untuk dicetak, ditandatangani, dipindai, dan diunggah ke form; buku panduan matriks risiko); memberi penilaian kepuasan bintang 1-5 setelah RFC selesai (bintang 5 tanpa komentar, bintang 1-4 wajib komentar).
* Change Manager: menerima RFC langsung setelah diajukan; analisis risiko; keputusan; disposisi ke Tim Rilis; mereview hasil Tim Rilis; menutup RFC; mengunduh PDF hasil RFC; melihat notifikasi dari awal sampai akhir.
* Tim Rilis (role baru): hanya melihat RFC yang ditugaskan (dashboard "Tugas Saya"); mengisi analisis risiko wajib (estimasi kegiatan dan rencana mulai, rencana kegiatan, rencana perubahan, mekanisme rollback) sebelum memulai; memulai pengerjaan; memperbarui rencana perubahan selama pelaksanaan; memperbarui informasi estimasi dengan alasan; tombol Setuju atau Reject (masuk review CM); catatan keterlambatan.
* Super Admin: tetap ada sebagai **pengelola akun dan role**, berada di luar alur RFC. Super Admin tidak memiliki satu pun izin `rfc.*` sehingga tidak dapat membuka daftar, detail, keputusan, disposisi, atau dokumen RFC.
* Admin: role peninggalan yang **sudah dihapus** dari aplikasi lewat migration `2026_11_30_000000_remove_admin_role_and_legacy_artifacts` (pengguna Admin dipindahkan ke Super Admin, `admin_note` menjadi `verification_note`, status `returned_to_admin` menjadi `returned_to_verifier`). Tidak ada role Admin di production.
* Role yang dipakai: Pemohon, Change Manager, Tim Rilis, dan Super Admin.
* CAB dan ECAB adalah proses rapat, bukan role login.

## Alur target

Super Admin membuat akun Pemohon -> Pemohon membuat RFC (satu nomor RFC sejak diajukan) -> langsung ke antrean Change Manager -> analisis risiko -> keputusan (CAB dibahas bersama Tim Rilis; bentuk di aplikasi menunggu konfirmasi) -> disposisi ke Tim Rilis -> Tim Rilis mengisi analisis risiko dan estimasi -> memulai pengerjaan -> pelaksanaan (pembaruan rencana perubahan dan update informasi bila perlu) -> Berhasil atau Belum Berhasil (Catat Implementasi) -> review dan evaluasi CM -> (Change Manager dapat menolak pada tahap mana pun sejak disetujui) -> penutupan -> penilaian kepuasan Pemohon.

## Keputusan yang sudah diambil

* Nomor tiket CHG tidak dipakai lagi pada alur baru (kolom lama dibiarkan untuk data lama). Satu nomor RFC.
* Tanpa status baru jika memungkinkan; nilai status lama (mis. `returned\\\\\\\\\\\\\\\_to\\\\\\\\\\\\\\\_admin`) TIDAK di-rename, cukup label tampilan.
* Penugasan (CM) dan pelaksanaan (Tim Rilis) adalah dua kewenangan berbeda; Tim Rilis tidak boleh memiliki `rfc.view\\\\\\\\\\\\\\\_all`.
* Penjagaan status dan duplikasi berada di service, bukan hanya policy.
* Histori, activity log, bukti, akun lama, dan data soft delete dipertahankan.
* Tanpa dependensi baru kecuali disetujui. Zona waktu Asia/Jakarta.
* Cara kerja: satu prompt satu tujuan; tes hijau, cek manual, lalu commit sebelum prompt berikutnya.
* Catat Implementasi, waktu: waktu mulai dan waktu selesai tidak diinput manual. Waktu mulai diambil dari saat Tim Rilis menekan "Mulai Pengerjaan"; waktu selesai dicatat saat laporan disimpan. Kolom waktu pada data implementasi tetap dipakai, nilainya ditentukan oleh service.
* Catat Implementasi, bukti: unggahan bukti baru hanya berformat PDF (maks. 5 berkas, 5 MB per berkas). Bukti lama berformat gambar tetap dapat dibuka.
* Catat Implementasi, hasil: hanya dua pilihan, yaitu Berhasil (`success`) dan Belum Berhasil (`failed`). Opsi Rollback dihapus dari alur laporan baru. Nilai lama `rolled_back` tetap disimpan dan tetap terbaca sebagai "Rollback dilakukan" untuk data historis. "Belum Berhasil" adalah laporan fakta pelaksanaan, bukan keputusan penolakan; keputusan penolakan tetap menjadi kewenangan Change Manager.
* Catat Implementasi, konfirmasi: centang konfirmasi berarti menyetujui laporan beserta dokumen perubahan dan bukti dukung; teks dibedakan untuk hasil Berhasil dan Belum Berhasil, tanpa frasa "mewakili Tim Rilis". Setelah disimpan, laporan dan bukti tidak dapat diubah dan RFC masuk review Change Manager.
* Analisis risiko Tim Rilis wajib diisi sebelum "Mulai Pengerjaan". Form berurutan: estimasi kegiatan (hari dan rencana mulai), rencana kegiatan, rencana perubahan, dan mekanisme rollback. Penyimpanan form menetapkan estimasi dalam satu transaksi dan mencatat tipe pembaruan `risk_analysis_submitted`. Form tetap dapat diubah selama tugas masih menunggu dimulai, lalu menjadi baca-saja bagi Change Manager dan Pemohon.
* Pembaruan selama pengerjaan: "Update informasi" menggantikan "Revisi Estimasi" untuk mengubah estimasi hari dengan alasan. "Rencana perubahan" dipakai sebagai pembaruan berjalan atas rencana awal pada analisis risiko.
* Notifikasi dipisah menjadi dua bagian: "Diskusi RFC" (event `comment_added`) dan "Notifikasi lainnya" (termasuk notifikasi lama tanpa `event`). Masing-masing memiliki filter, paginasi, jumlah belum dibaca, dan aksi tandai dibaca sendiri. Klik notifikasi diskusi membuka RFC pada bagian `#diskusi`.
* Kalender (/kalender): hanya untuk Tim Rilis (anggota aktif, tugasnya sendiri) dan Change Manager (semua tugas). Pemohon, Admin, dan Super Admin tidak mendapat akses. Otorisasi diperiksa di route dan di setiap request Livewire.
* Menetapkan estimasi selalu menyimpan tanggal rencana mulai. Bila Tim Rilis tidak memilih tanggal, sistem memakai tanggal penetapan estimasi (WIB) agar jadwal di Kalender tidak bergeser.

## Keputusan yang sudah diambil (lanjutan)

* Tim Rilis tidak pernah memiliki keputusan "Reject"/penolakan. Hasil laporan Tim Rilis hanya Berhasil atau Belum Berhasil. Istilah "Setuju" dan "Reject" di sisi Tim Rilis dihapus dari form, panel progres, dashboard, Kalender, disposisi, dan riwayat; label hasil `failed` tampil sebagai "Belum Berhasil".
* Status `failed` tetap ada untuk data historis dan RFC yang menunggu evaluasi. Labelnya menjadi "Belum Berhasil — Menunggu Evaluasi", badge amber, dan tidak lagi dihitung sebagai "Ditolak" (masuk grup status baru `not_successful`).
* Keputusan menolak (`rejected`) adalah kewenangan Change Manager dengan izin `rfc.record_decision` yang bukan pemilik RFC. Berlaku sejak `approved`, `in_progress`, `implemented`, hingga `failed`, termasuk saat pekerjaan berjalan atau evaluasi belum dilakukan.
* Penolakan setelah disposisi dicatat lewat halaman khusus `/change-requests/{rfc}/reject` (bukan modal) dan `RfcRejectionService`: tercatat pada `decisions`, mengisi `rejection_note`, dan memindahkan RFC ke status `rejected`. Setelah ditolak, RFC final — tidak dapat diimplementasikan, dievaluasi, atau ditutup.
* Penolakan saat pekerjaan berjalan membatalkan tugas Tim Rilis aktif dengan status baru `release_tasks.execution_status = cancelled` ("Dibatalkan"), bukan `rolled_back`. Tugas yang sudah selesai (`successful`/`rolled_back`) tidak diubah.
* Tim Rilis yang ditugaskan pada RFC yang ditolak mendapat notifikasi penolakan.
* Grup `not_successful` ("Belum Berhasil") kini tampil sebagai kartu statistik amber di dashboard Pemohon dan daftar RFC Pemohon, Change Manager, dan Admin (hint: "Pelaksanaan belum berhasil" / "Menunggu evaluasi atau penutupan" untuk CM). Definisi angka tetap memakai `scopeInStatusGroup('not_successful')`; "Ditolak" tetap khusus `rejected`. Tim Rilis tidak diberi kartu baru karena "Menunggu Evaluasi" sudah mencakup `failed`.
* Kartu "Belum Berhasil" dapat diklik untuk memfilter daftar RFC ke grup `not_successful`. Daftar RFC memiliki filter "Grup Status" eksplisit (dipasangkan dengan filter Status yang sudah ada), parameter query `?grup=not_successful`, dan ekspor Excel/CSV mengikuti filter grup lewat `status_group`.
* Tugas Tim Rilis yang `cancelled` (dibatalkan karena penolakan) kini tampil di tab Riwayat dashboard Tim Rilis dengan label "Dibatalkan" dan waktu pembatalan (`updated_at`), bukan hilang dari daftar; tugas selesai/belum berhasil tetap diurutkan berdasarkan `executed_at` (COALESCE).

## Aturan Super Admin (diringkas dari RENCANA-SUPERADMIN.md R1-R16)

* R1: Super Admin tidak memiliki izin `rfc.*` dan tidak dapat mengakses isi RFC lewat rute mana pun.
* R2: Tidak ada hard delete akun lewat UI. Hapus berarti soft delete.
* R3: Aturan bisnis ditegakkan di `UserAccountService` di dalam `DB::transaction`; policy dan UI hanya lapisan tambahan.
* R4: Setiap aksi akun dicatat di activity log. Password, token, dan secret tidak pernah masuk log, session, atau flash message.
* R5: Aksi sensitif (hapus, ubah role, reset password, force logout, nonaktifkan) meminta konfirmasi password pelaksana.
* R6: Pelaksana tidak boleh mengubah role, menonaktifkan, atau menghapus akunnya sendiri.
* R7: Super Admin aktif terakhir tidak boleh dinonaktifkan atau dihapus.
* R8: Role Super Admin tidak bisa diberikan lewat UI; akun Super Admin hanya dibuat lewat `paraf:create-superadmin`.
* R9: Menonaktifkan atau menghapus akun menghapus semua sesinya dalam transaksi yang sama.
* R10: Anggota Tim Rilis dengan tugas aktif (`pending`/`in_progress`) tidak boleh dinonaktifkan atau dihapus.
* R11: Pemohon dengan RFC belum final hanya boleh dinonaktifkan, tidak boleh dihapus.
* R12: Histori RFC, activity log, dan bukti tidak pernah dihapus.
* R13: Tidak ada impersonation.
* R14: Satu akun satu role (`syncRoles`). Role yang boleh diberikan lewat UI: Pemohon, Change Manager, Tim Rilis. Perubahan dari atau ke Tim Rilis hanya lewat alur Buat Akun role Tim Rilis atau aksi Tautkan Akun Tim Rilis untuk akun aktif yang sudah ada (dengan konfirmasi kata sandi pelaksana), bukan lewat form edit/ubah role.
* R15: Change Manager aktif terakhir tidak boleh dinonaktifkan, dihapus, atau diubah rolenya.
* R16: Akun terhapus atau nonaktif tidak bisa login. Akun yang dipulihkan kembali nonaktif dan harus diaktifkan eksplisit.
* Bagian Tim Rilis hanya tiga: Aplikasi, Infrastruktur Jaringan, dan Pusat Data. Form Buat Akun memakai dropdown bagian (atau memilih anggota lama), dan halaman Kelola Pengguna dapat mengubah bagian lewat modal Edit Akun untuk akun Tim Rilis; perubahan dicatat di activity log (`release_team_division_updated`). Migration `2026_12_02_085945_normalize_release_team_divisions` memetakan nilai lama (`DevOps Engineer`, `Application Support`, `APLIKASI`, `System Administrator`, `Data Center Engineer`) ke tiga bagian tersebut, lalu gagal jika masih ada nilai yang tidak dikenal. Migration `2026_12_21_093449_backfill_team_group_on_release_team_members_table` mengisi `team_group` anggota yang masih kosong sesuai bagiannya. Hook `saving` pada `ReleaseTeamMember` selalu menyinkronkan `team_group` saat `role_title` dibuat/diubah atau `team_group` kosong, sehingga perubahan langsung di luar service tetap konsisten.
* Halaman terpisah Administrasi > Akun Tim Rilis dihapus dan kemampuannya dikonsolidasikan ke Kelola Pengguna. Akun Tim Rilis baru dapat ditautkan ke anggota lama yang aktif dan belum tertaut ke akun aktif (termasuk anggota yang akun sebelumnya sudah dihapus atau dinonaktifkan) agar riwayat tugas berlanjut; identitas akun (nama, NIP, nomor HP) disinkronkan ke data anggota; pemulihan akun Tim Rilis ditolak bila anggotanya sudah ditautkan ke akun pengganti. Tombol "Tautkan Akun Tim Rilis" di Kelola Pengguna juga dapat menautkan akun aktif yang sudah ada (misalnya akun Pemohon) ke anggota Tim Rilis; aksi ini meminta konfirmasi kata sandi pelaksana dan menolak akun Admin, Change Manager, Super Admin, akun nonaktif, akun yang sudah tertaut, dan akun pelaksana sendiri. Penautan memakai `syncRoles(['Tim Rilis'])`.

## Status implementasi Super Admin (T1-T7)

* T1 selesai: Super Admin hanya memegang `users.manage`, `roles.manage`, `master_data.manage`, `audit_log.view`, dan `release_team.manage`; tidak ada izin `rfc.*`. Role Admin sudah dihapus.
* T2 selesai: kolom pelacakan akun, `must_change_password`, soft delete, dan pencatatan login diterapkan lewat dua migration. `User::isSuperAdmin()` tersedia.
* U1 dan U2 selesai: tema Sky Blue/Cloudy White diterapkan pada dashboard, kelola pengguna, detail akun, audit log, dan kelola role.
* T3 selesai: halaman Kelola Pengguna memiliki pencarian, filter role/status/OPD, tab status termasuk Terhapus, kolom OPD dan login terakhir, serta modal buat, edit, ubah role, nonaktifkan, hapus, pulihkan, dan reset kata sandi. Validasi email/NIP unik juga menolak akun terhapus; email dinormalisasi ke huruf kecil; OPD harus aktif.
* T3 catatan deviasi: perubahan role memakai modal khusus (bukan di form edit); urutan daftar masih berdasarkan nama. Pemilih `release_team_member_id` untuk akun Tim Rilis kini tersedia di form Buat Akun setelah konsolidasi halaman Akun Tim Rilis, dan modal "Tautkan Akun Tim Rilis" tersedia untuk menautkan akun aktif yang sudah ada.
* T4 selesai: konfirmasi kata sandi pelaksana berlaku untuk reset kata sandi, nonaktifkan, hapus, ubah role, dan putus sesi. Idle timeout Super Admin 30 menit dan force logout sudah aktif.
* T5 selesai: seluruh log akun menyertakan `event` dan `ip`; halaman audit log memakai label Indonesia, filter, detail lama/baru, dan tanpa aksi edit/hapus.
* T6 selesai: dashboard pemantauan menampilkan metrik akun dan kartu Wajib Ganti Sandi, Belum Pernah Login, serta Akun Dorman menaut ke daftar pengguna dengan filter yang sesuai. Dashboard Super Admin kemudian dirapikan menjadi 4 KPI (Total, Aktif, Nonaktif, Terhapus) dengan tema Sky Blue/Cloudy White; metrik operasional dipadatkan ke panel "Perlu Perhatian" dan metrik Akun Baru 30 Hari menjadi hint pada kartu Total. Distribusi Role ditampilkan sebagai grafik batang horizontal dengan jumlah dan persentase. Istilah "Dorman" diganti menjadi "Lama Tidak Login" di dashboard dan filter Kelola Pengguna, dengan penjelasan bahwa akun masih aktif tetapi tidak login >60 hari, berbeda dari akun nonaktif, dan dapat tumpang tindih dengan "Belum Pernah Login". Tanggal dan tombol "Muat ulang" di hero dashboard Super Admin dihapus; kartu dashboard Super Admin memakai efek kilau hologram (holo-shine) yang tetap menghormati prefers-reduced-motion.
* T7 (opsional) belum dikerjakan.
* Keputusan role UI: halaman Kelola Role dipertahankan sebagai halaman baca-saja untuk melihat role dan permission bawaan sistem. Super Admin tidak dapat membuat role kustom, mengubah nama/permission role, atau menghapus role lewat UI; role dan permission sepenuhnya ditetapkan oleh `PermissionSeeder`. `RolePolicy` hanya mengizinkan `viewAny` bagi pemegang `roles.manage`, dan `RoleManagementService` dihapus.

## Keputusan perbaikan Super Admin (eksekusi perbaikan audit dan hardening)

* Batas jumlah Super Admin tetap tiga; `paraf:create-superadmin` kini menggunakan aturan yang konsisten bahwa slot dibuka hanya setelah akun Super Admin dihapus, bukan setelah akun Super Admin dinonaktifkan.
* Audit Log Akun kini menyertakan log `release_team`; opsi jenis log ditambahkan; label event Tim Rilis ditambahkan; halaman menampilkan riwayat link akun dan perubahan bagian.
* Menu Administrasi menampilkan Audit Log juga bagi pengguna dengan permission `audit_log.view`; pada role bawaan sistem permission ini hanya dimiliki Super Admin.
* Aksi penautan akun dan perubahan bagian Tim Rilis sebelumnya memakai konfirmasi kata sandi pelaksana; setelah konsolidasi ke Kelola Pengguna, penautan akun baru terjadi saat Buat Akun dan perubahan bagian mengikuti modal Edit Akun (tanpa konfirmasi kata sandi terpisah). Khusus penautan akun yang sudah ada lewat tombol "Tautkan Akun Tim Rilis", konfirmasi kata sandi pelaksana tetap diminta karena aksi tersebut mengubah role akun menjadi Tim Rilis.
* Penjagaan Super Admin/Change Manager aktif terakhir kini mem-lock semua akun aktif role terkait, bukan hanya sisa aktif, dan tidak memblokir aksi untuk akun yang sudah tidak aktif.
* Test audit log RFC kini memiliki assertion eksplisit sehingga tidak lagi berstatus risky.
* Tahap 2 (tautan akun Tim Rilis): anggota yang akun sebelumnya nonaktif kini bisa diganti lewat alur Buat Akun, sama seperti akun terhapus. Tersedia aksi lepas tautan anggota dari akun Tim Rilis nonaktif/terhapus (`ReleaseTeamAccountLinker::unlink()`, `UserAccountService::unlinkReleaseTeamMember()`, tombol di modal Edit); akun aktif harus dinonaktifkan atau dihapus lebih dulu. Akun Tim Rilis yang tidak tertaut ke anggota tidak dapat diaktifkan kembali. Tombol "Tautkan Akun Tim Rilis" di Kelola Pengguna memungkinkan penautan akun aktif yang sudah ada ke anggota Tim Rilis dengan konfirmasi kata sandi pelaksana.
* Tahap 3 (pengetatan akses saat wajib ganti sandi): `EnsurePasswordChanged` tidak lagi meloloskan semua request Livewire. Saat `must_change_password` aktif, request `livewire.update` hanya diizinkan untuk komponen `App\Livewire\Profile` dengan aksi `updatePassword`; nama rute dideteksi lewat akhiran `livewire.update` agar tetap cocok dengan prefix hash Livewire 4. Halaman Kelola Role tetap baca-saja dan filter pencarian mengabaikan kata kunci kosong.
* Tahap 4 (hardening dan kebersihan): `UserAccountService::softDelete()` dan `setActive()` menolak akun yang sudah terhapus (harus dipulihkan lebih dulu). Tes regresi R12 (histori RFC, activity log, dan bukti tetap ada setelah akun dihapus) dan R13 (tidak ada rute atau aksi impersonation) ditambahkan. View lama `resources/views/livewire/admin/users.blade.php` serta method `UserPolicy::manage()` dan `UserPolicy::assignRoles()` yang tidak terpakai dihapus. Rute di `RENCANA-SUPERADMIN.md` disinkronkan ke `/super-admin/*`.
* Perbaikan tes usang: `RfcDeletionTest` dan `EditChangeRequestTest` menyesuaikan ekspektasi dashboard Pemohon setelah dropdown aksi di tabel "RFC Terbaru Saya" disederhanakan menjadi tautan "Lihat Detail"; aksi hapus dan edit draft tetap diuji di halaman daftar RFC.
* Kelola OPD (Super Admin): halaman `/super-admin/opds` (`super-admin.opds.index`) memakai permission `master_data.manage` dan tema Sky Blue/Cloudy White. Super Admin dapat menambah OPD baru (kode unik maksimal 20 karakter, otomatis huruf besar dan langsung aktif) serta menghapus OPD permanen. Penghapusan ditolak dengan pesan jelas bila OPD masih dirujuk akun pengguna (termasuk akun terhapus) atau aplikasi; aturan ditegakkan di `OpdService` dalam transaksi dan otorisasi `OpdPolicy`. Penambahan dan penghapusan OPD dicatat di activity log `master_data` (`opd_created`, `opd_deleted`).

## Keputusan sementara Super Admin (menunggu konfirmasi mentor)

* Role Admin: `users.manage` sudah dicabut dan role Admin dihapus (bukan lagi sekadar peninggalan).
* 2FA Super Admin: tidak dikerjakan; tidak menambah paket.
* Register mandiri ditutup (`/register` mengembalikan 404). Semua akun, termasuk Pemohon, dibuat oleh Super Admin dan wajib mengganti kata sandi sementara saat login pertama.
* Email dan NIP akun terhapus: tetap terkunci; akun dipulihkan, bukan didaftar ulang. Khusus akun Tim Rilis yang anggotanya sudah ditautkan ke akun pengganti, akun lama tidak dapat dipulihkan (gunakan akun pengganti tersebut).
* Jumlah maksimal Super Admin: 3 (`config('account.max_super_admins')`).
* Pembuatan akun: kata sandi sementara tampil sekali (bukan undangan email).
* Cakupan tema Sky Blue/Cloudy White: hanya halaman Super Admin.
* Batas tidak aktif sesi Super Admin: 30 menit (`config('account.super_admin_idle_minutes')`).
* Ambang akun dorman: 60 hari (`config('account.dormant_days')`).

## Menunggu konfirmasi mentor

1. Istilah "Rollback" pada hasil implementasi sudah diputuskan dihapus dari pilihan laporan baru; "Mekanisme rollback" tetap dipertahankan pada form analisis risiko sebagai rencana pemulihan teknis.
2. CAB: perlu fitur di aplikasi (tanggal, peserta, hasil) atau cukup proses di luar aplikasi?
3. Siapa yang membuat akun Tim Rilis dan menonaktifkan akun bermasalah? **Sudah dijawab:** akun Tim Rilis dibuat dan dinonaktifkan oleh Super Admin (rencana T3).
4. Dokumen asli kedua template PDF dari mentor (isi tidak boleh dikarang).
5. PDF hasil RFC: boleh menambah pustaka PDF, atau cukup halaman cetak?
Keputusan sementara: memakai dompdf; view `pdf/rfc-result.blade.php` dapat dipakai sebagai halaman cetak jika pustaka tidak disetujui mentor.
6. Register: **sudah diputuskan ditutup**; akun dibuat Super Admin. Tidak ada verifikasi email atau persetujuan akun mandiri.
7. Catat Implementasi: apakah aturan "bukti hanya PDF" dan "waktu selesai = saat laporan disimpan" sesuai kebiasaan Tim Rilis di lapangan? Risikonya: Tim Rilis yang hanya punya tangkapan layar harus menggabungkannya ke PDF dulu, dan laporan yang diisi belakangan mencatat waktu selesai yang terlambat.

## Urutan kerja

0. Tutup kebocoran daftar RFC (viewAny)
1. Register Pemohon
2. Dashboard Pemohon dan dua unduhan PDF
3. Role Tim Rilis dan disposisi CM
4. Alur kerja Tim Rilis
5. PDF hasil RFC
6. Penilaian kepuasan
7. Perapian Admin, Super Admin, label

Dashboard Admin dijeda.

## Catatan pengerjaan antarmuka Tim Rilis

Berjalan di luar tahap 0-7 di atas. Centang sesuai kondisi terakhir.

* \[x] Catat Implementasi: waktu otomatis dan bukti PDF saja
* \[x] Redesain halaman Catat Implementasi (senada dengan panel Progres Pengerjaan)
* \[x] Refactor: panel Progres Pengerjaan menjadi komponen Livewire `ReleaseTaskProgressPanel`; ringkasan read-only menjadi partial `release-task-summary`
* \[x] Audit keterbacaan layar sempit dan aksesibilitas
* \[x] Perbaikan kecil panel progres (format riwayat estimasi, keterangan tombol)
* \[x] Dashboard: pencarian, penanda jatuh tempo, tab Riwayat
* \[x] Dashboard: aksi cepat estimasi dan catatan kegiatan
* \[x] Analisis risiko wajib sebelum mulai, label hasil "Berhasil" dan "Belum Berhasil", pemisahan notifikasi diskusi dan lainnya
* \[x] Audit halaman Kalender (otorisasi, konsistensi, layar sempit)

