# Tugas: Gabungkan "Ringkasan Disposisi" dan "Pantau Tim Rilis" menjadi "Pemantauan Tim Rilis"

Repo PARAF. Aturan kerja sama seperti tugas sebelumnya: baca `AGENTS.md`, aktifkan skill di `.agents/skills`, ikuti komponen dan gaya UI yang ada, teks UI berbahasa Indonesia, tanpa dependency baru, **tanpa migration**, **tanpa permission baru**, query portabel (SQLite untuk test, MySQL produksi), tanpa N+1. Kerjakan berurutan, jalankan test tiap langkah. Jika kode berbeda dari dokumen ini, berhenti dan tanyakan.

Baca dulu: `app/Livewire/Disposition/Index.php` + view, `Disposition/Assign.php` + view, `app/Livewire/ChangeManager/ReleaseTeamMonitor.php` + view, `ReleaseTeamExportController.php`, `app/Livewire/Concerns/ResolvesDashboardPeriod.php`, `ReleaseTeamMonitoringService.php`, `routes/web.php`, `layouts/app.blade.php`, `AppServiceProvider.php` (Gate), `ChangeRequestPolicy::viewDisposition`, `ChangeManagerDashboard` view (tautan "Lihat detail Tim Rilis"), `tests/Feature/RfcDispositionTest.php`, `ReleaseTeamMonitoringTest.php`, `SuperAdminRoleTest.php`, dan test sidebar.

## Tujuan dan prinsip
Satu menu dan satu halaman dengan dua tab:
- **Per Anggota**: isi halaman Pantau Tim Rilis sekarang.
- **Per RFC**: isi halaman Ringkasan Disposisi sekarang.

Prinsip: **tidak ada perubahan perilaku metrik atau filter di dalam tab**. Yang baru hanya kerangka, navigasi, drill-down antar tab, dan penyeragaman label. Dua komponen yang ada tetap menjadi komponen terpisah dan dipasang sebagai isi tab, jangan digabung menjadi satu komponen besar.

## Langkah 1: Hak akses
Dua halaman lama punya gate berbeda: `viewDisposition` (role Change Manager + `rfc.assign_release`) dan `viewChangeManagerDashboard` (`rfc.assess_risk` atau `rfc.record_decision`). Jangan menyamakan keduanya.
- Tambah Gate `viewReleaseTeamMonitoring` di `AppServiceProvider`: true bila pengguna lolos salah satu dari dua gate di atas.
- Halaman terbuka bila gate baru lolos. **Setiap tab hanya ditampilkan jika pengguna lolos gate aslinya** (Per Anggota ← `viewChangeManagerDashboard`, Per RFC ← `viewDisposition`). Meminta tab yang tidak berhak diarahkan ke tab pertama yang diizinkan, tidak error 500 dan tidak membocorkan data.
- Komponen anak tetap mengotorisasi dirinya sendiri di `boot()`/`mount()`/aksi (jangan dihapus).

## Langkah 2: Halaman pembungkus
- Komponen baru `app/Livewire/ChangeManager/ReleaseTeamMonitoring.php` + view `resources/views/livewire/change-manager/release-team-monitoring.blade.php`.
- Route kanonik `GET /change-manager/pemantauan-tim-rilis`, nama `change-manager.monitoring`, `can:viewReleaseTeamMonitoring`.
- Properti `#[Url(as: 'tab')] string $tab` bernilai `anggota` atau `rfc`. Nilai tidak valid atau tidak berhak jatuh ke tab pertama yang diizinkan (bawaan `anggota`; simpan sebagai konstanta agar mudah diganti).
- Kerangka: header halaman "Pemantauan Tim Rilis" (satu-satunya header; hapus header halaman dari kedua view anak), keterangan singkat, **banner jaring pengaman** (lihat Langkah 3), lalu bilah tab, lalu isi tab.
- Hanya tab aktif yang dirender dan memuat datanya (`@if ($tab === ...)` + `wire:key`); tab tidak aktif tidak boleh menjalankan query.
- Bilah tab: tautan `wire:navigate` ke route kanonik dengan `?tab=...` (sehingga parameter filter tab lain ikut hilang). Pakai `role="tablist"`, `role="tab"`, `aria-selected`, dan `aria-controls`; **jangan** pakai `aria-current` (test sidebar menghitung `aria-current`).
- Judul dokumen: "Pemantauan Tim Rilis".

## Langkah 3: Banner jaring pengaman pindah ke pembungkus
Banner "N RFC disetujui tetapi belum didisposisikan" (1 COUNT selalu, 1 query LIMIT 5 hanya saat > 0) pindah dari `Disposition/Index` ke pembungkus, tampil di atas kedua tab, dan hanya bila pengguna lolos `viewDisposition`. Perilaku, teks, dan tautan "Disposisikan" tetap. Jika 0, tidak dirender sama sekali. Hapus logikanya dari `Disposition/Index`.

## Langkah 4: Komponen anak dipasang sebagai tab
- Pasang `ReleaseTeamMonitor` dan `Disposition\Index` sebagai komponen anak. Hapus `#[Layout]` dan `->title()` yang tidak lagi relevan, tetapi **jangan mengubah logika metrik, query, atau filter** keduanya.
- **Hindari tabrakan parameter URL.** Kedua halaman sama-sama memakai `q`, `status`, `periode`. Pertahankan parameter Per Anggota apa adanya (`q`, `bagian`, `status`, `periode`, `dari`, `sampai`, `urut`, termasuk ekspor CSV dan trait `ResolvesDashboardPeriod` yang juga dipakai dashboard). Beri alias berawalan pada Per RFC: `rfc_q`, `rfc_status`, `rfc_penerima`, `rfc_periode`, `rfc_urut`. Pastikan tidak ada alias ganda antar tab.
- Tiap tab tetap punya filter periodenya sendiri (Per Anggota: 30 hari, tidak ada "semua waktu"; Per RFC: bawaan semua waktu). **Jangan disatukan** karena metriknya berbeda. Tampilkan label periode yang aktif dengan jelas di dalam tab masing-masing.

## Langkah 5: Drill-down antar tab (nilai utama penggabungan)
Semua drill-down berupa tautan `wire:navigate` biasa ke route kanonik dengan query, tanpa event antar komponen, sehingga bisa di-bookmark dan dibagikan.
1. **Per Anggota → Per RFC (satu anggota)**: pada modal detail anggota, tambahkan tombol "Lihat semua tugasnya" ke `?tab=rfc&rfc_penerima={id}` dan, bila periode Per Anggota setara (7, 30, 90 hari, bulan ini), `rfc_periode` yang sama; untuk periode lain (bulan lalu, kustom), pakai `all`.
2. **Per Anggota → Per RFC (bermasalah)**: pada panel "Perlu ditindaklanjuti", tautan "Lihat semua" ke `?tab=rfc&rfc_status=bermasalah`.
3. **Per Anggota → Per RFC (nomor RFC)** di panel itu tetap ke detail RFC.
4. **Per RFC → Per Anggota**: nama penerima di tabel menjadi tautan ke `?tab=anggota&q={nama}`.
5. Di tab Per RFC, bila filter penerima atau status "bermasalah" aktif, tampilkan chip filter yang bisa dihapus ("Penerima: Tim Rilis Aplikasi ×").
6. Tambahkan nilai filter status `bermasalah` di Per RFC (tugas terlambat atau menunggu respons ≥ ambang). **Definisinya harus memakai sumber bersama di `ReleaseTeamMonitoringService`** (`isTaskOverdue()`, `WAITING_THRESHOLD_DAYS`, tipe respons), jangan menulis ulang rumusnya. Nilai tidak valid tetap diabaikan.

## Langkah 6: Penyeragaman label status tugas
Dua tab kini berdampingan, jadi label harus sama. Buat satu sumber (mis. `app/Support/ReleaseTaskStatus.php`) berisi label dan kelas warna untuk `pending`, `in_progress`, `successful`, `rolled_back`, `cancelled`: Menunggu, Dikerjakan, Selesai, Belum Berhasil, Dibatalkan. Pakai di kedua tab. Header kolom "Rollback" di Per Anggota menjadi "Belum Berhasil" (beri tooltip "dikembalikan/rollback"). Ubah hanya teks yang berubah; jika ada test yang mengharapkan teks lama, sesuaikan dan sebutkan di laporan.

## Langkah 7: Rute lama, sidebar, tautan
- `GET /disposition` dan `GET /change-manager/tim-rilis` tetap ada dengan **nama route dan middleware lama (`can:viewDisposition` / `can:viewChangeManagerDashboard`) tidak berubah**, tetapi hanya mengalihkan (302) ke route kanonik dengan `tab=rfc` / `tab=anggota`, dengan meneruskan parameter query yang relevan. Middleware harus tetap menolak (403) pengguna tanpa hak sebelum pengalihan. `disposition.assign` tidak berubah.
- Route ekspor CSV tidak berubah.
- Sidebar: ganti dua menu ("Pantau Tim Rilis" dan "Ringkasan Disposisi") dengan satu menu **"Pemantauan Tim Rilis"** yang tampil bila `viewReleaseTeamMonitoring` lolos; `:active` untuk `change-manager.monitoring` dan `disposition.assign`. Tepat satu `aria-current` per halaman. Posisi menu di tempat "Ringkasan Disposisi" sekarang.
- Perbarui tautan: "Lihat detail Tim Rilis" di dashboard Change Manager → `?tab=anggota`; tombol kembali dan redirect setelah simpan di `Disposition/Assign` → route kanonik `?tab=rfc`; tautan "Lihat kinerja per anggota" di Ringkasan dihapus (sudah menjadi tab).

## Langkah 8: Test (Pest)
Prinsip: **ubah test lama hanya bila asersinya memang berubah karena penggabungan**, dan sebutkan setiap test yang diubah beserta alasannya di laporan. Test komponen (`Livewire::test(ReleaseTeamMonitor::class)`, `Livewire::test(Index::class)`) harus tetap berjalan sebisa mungkin tanpa perubahan.
Tambahkan `tests/Feature/ReleaseTeamMonitoringPageTest.php`:
- Akses: Change Manager 200; Tim Rilis, Pemohon, Super Admin, dan tamu ditolak. Pemegang hanya satu gate hanya melihat tab miliknya, dan meminta tab lain jatuh ke tab yang diizinkan tanpa error.
- Hanya tab aktif yang memuat data (jumlah query dan asersi tidak menjalankan query tab lain).
- Banner: muncul dengan jumlah benar di kedua tab, tidak muncul saat 0 atau bila pengguna tanpa `viewDisposition`, dibatasi 5.
- Tab tidak valid atau parameter `?tab=assigned` / `?tab=waiting` lama tidak error.
- Rute lama mengalihkan ke rute kanonik dengan tab yang benar dan tetap 403 bagi pengguna tanpa hak (termasuk daftar di `SuperAdminRoleTest`).
- Drill-down: tautan dan parameter yang dihasilkan benar, termasuk pemetaan periode dan `bermasalah`; filter `bermasalah` mengembalikan tepat tugas terlambat atau menunggu respons sesuai definisi bersama; chip filter tampil.
- Tidak ada tabrakan parameter URL: filter satu tab tidak memengaruhi tab lain.
- Sidebar: satu menu, label benar, tepat satu `aria-current`, aktif juga di `disposition.assign`.
- Label status tugas seragam di kedua tab.
- Test dashboard, disposisi, review, dan monitoring lama tetap lulus.

## Selesai jika
1. `php artisan test` lulus seluruhnya.
2. `vendor/bin/pint --dirty` bersih.
3. `npm run build` berhasil.
4. Laporan: file yang diubah, daftar test lama yang diubah beserta alasannya, hasil test apa adanya, test yang di-skip, dan hal yang belum diverifikasi (tampilan browser, layar ≤767px, perilaku di MySQL, ekspor CSV di Excel).
