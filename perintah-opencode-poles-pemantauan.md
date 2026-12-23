# Tugas: Poles halaman "Pemantauan Tim Rilis" (kejelasan informasi dan kenyamanan)

Repo PARAF. Aturan kerja sama seperti sebelumnya: baca `AGENTS.md`, aktifkan skill di `.agents/skills`, ikuti komponen dan gaya UI yang ada, teks UI berbahasa Indonesia, tanpa dependency baru, tanpa migration, tanpa permission baru, query portabel (SQLite untuk test, MySQL produksi), tanpa N+1. Jangan menghapus test; ubah asersi hanya bila memang berubah karena tugas ini dan sebutkan setiap test yang diubah beserta alasannya. Kerjakan berurutan, jalankan test tiap langkah. Jika kode berbeda dari dokumen ini, berhenti dan tanyakan.

Baca dulu: `ReleaseTeamMonitoring.php` + view (pembungkus), `Disposition/Index.php` + view, `ReleaseTeamMonitor.php` + view, `ReleaseTeamMonitoringService.php`, `ReleaseTeamExportController.php`, `app/Support/ReleaseTaskStatus.php`, `components/dashboard/stat-card.blade.php`, `tests/Feature/ReleaseTeamMonitoringPageTest.php`, `RfcDispositionTest.php`.

## Langkah 1: Kartu ringkasan Per RFC harus konsisten (prioritas tertinggi)
Masalah di layar: kartu berjudul "Selesai berhasil 2" bertuliskan "Termasuk 1 tugas Belum Berhasil", yang saling bertentangan, dan angka total belum jelas cocok dengan penjumlahan status.
- Kartu "Selesai" berisi **hanya** `successful`. Judul: "Selesai berhasil".
- Jumlah `rolled_back` tampil sebagai keterangan terpisah di kartu itu: "+ N belum berhasil (rollback)" bila N > 0, tanpa kata "termasuk".
- Tambahkan penjelasan singkat di bawah kartu atau tooltip total: "Total = menunggu + dikerjakan + selesai + belum berhasil + dibatalkan". Jika ada tugas dibatalkan, tampilkan jumlahnya agar penjumlahan terlihat cocok.
- Test: untuk data campuran (semua lima status), `total == pending + in_progress + successful + rolled_back + cancelled`, dan angka kartu sesuai definisi di atas.

## Langkah 2: Penanda "menunggu" di tabel Per RFC
- Untuk tugas `pending` tampilkan badge status seperti sekarang dan di bawahnya penanda **"Belum dimulai · N hari"** (bukan "Menunggu N hari", agar tidak mengulang badge).
- Warna penanda mengikuti ambang bersama `ReleaseTeamMonitoringService::WAITING_THRESHOLD_DAYS`: di bawah ambang abu-abu netral; mencapai ambang dan belum direspons kuning; tugas `in_progress` terlambat tetap merah ("Terlambat"). Jangan menulis ulang rumus; pakai sumber bersama.
- Test: umur 1 hari tidak berwarna peringatan, tepat di ambang berwarna kuning, dan tugas terlambat merah.

## Langkah 3: Pembanding kosong pada stat-card
Saat tidak ada data pembanding (nilai pembanding 0 atau tidak ada), jangan tampilkan pil "– -". Tampilkan teks kecil "Belum ada pembanding" atau sembunyikan baris pembanding. Perilaku kartu lain di dashboard tidak boleh berubah (prop opsional yang sudah ada). Test untuk kedua keadaan.

## Langkah 4: Padatkan tata letak agar tabel lebih cepat terlihat
Tujuan: di layar 1920x1080 dengan zoom 100%, minimal tiga baris tabel terlihat tanpa menggulir di kedua tab, dan tampilan ≤767px tidak memburuk.
- Tab dan pemilih periode (Per Anggota) berada pada satu baris: tab di kiri, periode dan label periode di kanan. Hilangkan kartu periode terpisah di Per Anggota.
- Kurangi tinggi kartu ringkasan (padding dan ukuran angka), pertahankan ikon dan keterangan.
- Pindahkan filter ke kepala kartu tabel, satu baris; kurangi deskripsi panjang di judul tabel menjadi satu kalimat pendek.
- Jangan menghapus informasi; hanya padatkan. Jangan mengubah urutan kolom atau perilaku filter.

## Langkah 5: Indikator tugas bermasalah di header halaman
Di header pembungkus tampilkan lencana "N tugas bermasalah" (merah/kuning sesuai tingkat tertinggi, tetap berteks) yang menuju `?tab=rfc&rfc_status=bermasalah`. N dihitung dengan satu query COUNT memakai `applyProblematicFilter()` (definisi bersama, tidak terikat periode, hanya RFC non-terhapus), dan hanya bila pengguna lolos `viewDisposition`. Jika 0, lencana tidak tampil. Test: jumlah benar, tidak tampil saat 0, tidak tampil tanpa hak, jumlah query tetap.

## Langkah 6: Kontras teks sekunder
Periksa semua teks sekunder di kedua tab (keterangan kartu, label filter, "N hari lalu", header kolom, teks redup "data sedikit"). Pastikan kontras teks terhadap latar minimal 4,5:1 (teks kecil). Naikkan warna yang kurang (mis. ke slate-600) memakai token yang sudah ada di proyek. Laporkan elemen yang diubah dan rasio kontras sebelum dan sesudahnya.

## Langkah 7: Ekspor CSV untuk Per RFC
Pola sama dengan `ReleaseTeamExportController`: `streamDownload`, BOM UTF-8, pemisah `;`, `fputcsv`, netralisasi sel berawalan `=`, `+`, `-`, `@` (serta tab/CR), activity log, dan otorisasi `viewDisposition`. Isi mengikuti filter aktif (`rfc_q`, `rfc_status`, `rfc_penerima`, `rfc_periode`, `rfc_urut`); parameter tidak valid diabaikan. Kolom: No. RFC, Judul, Pemohon, OPD, Penerima, Bagian, Tanggal Disposisi, Status Tugas, Penanda (belum dimulai/terlambat), Estimasi/Tenggat, Status RFC. Nama file `ringkasan-disposisi-YYYYMMDD.csv`. Tombol "Ekspor CSV" di kepala tabel Per RFC. Test: otorisasi, isi mengikuti filter, BOM, netralisasi formula, 403 tanpa hak.

## Langkah 8: Keterangan waktu data
Tampilkan "Diperbarui HH.mm" (zona waktu aplikasi) di header tabel kedua tab dan tombol "Muat ulang" (aksi Livewire biasa yang menghitung ulang data). Jangan memakai polling otomatis.

## Selesai jika
1. `php artisan test` lulus seluruhnya.
2. `vendor/bin/pint --dirty` bersih.
3. `npm run build` berhasil.
4. Laporan: file yang diubah, daftar test lama yang diubah beserta alasannya, hasil test apa adanya, test yang di-skip, dan hal yang belum diverifikasi (tampilan browser di 1920x1080 dan ≤767px, kontras aktual, ekspor dibuka di Excel, perilaku di MySQL).
