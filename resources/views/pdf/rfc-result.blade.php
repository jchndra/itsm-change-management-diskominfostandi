@php
    $formatDate = function ($value): ?string {
        if (blank($value)) {
            return null;
        }

        return \Illuminate\Support\Carbon::parse($value)
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d F Y, H:i');
    };

    $logoPath = public_path('images/logo-diskominfostandi.png');
    $logoData = is_file($logoPath)
        ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
        : null;

    $normalizeValue = function (?string $value): ?string {
        if (blank($value)) {
            return null;
        }

        return match (strtolower(trim((string) $value))) {
            'rendah', 'low' => 'Rendah',
            'sedang', 'medium' => 'Sedang',
            'tinggi', 'high' => 'Tinggi',
            'kritis', 'critical' => 'Kritis',
            'normal' => 'Normal',
            'emergency' => 'Emergency',
            'standard' => 'Standard Change',
            default => (string) $value,
        };
    };

    $changeTypeLabel = match ((string) $rfc->change_type) {
        'standard' => 'Standar',
        'normal' => 'Normal',
        'emergency' => 'Emergency',
        default => null,
    };
    $changeTypeDescription = match ((string) $rfc->change_type) {
        'standard' => 'Perubahan rutin yang sudah disetujui sebelumnya dan berisiko rendah.',
        'normal' => 'Perubahan yang memerlukan review dan persetujuan Change Manager.',
        'emergency' => 'Perubahan darurat yang harus segera ditangani dan diprioritaskan.',
        default => 'Kategori perubahan yang diusulkan pemohon.',
    };

    $categoryLabel = $rfc->category?->label();
    $priorityLabel = $rfc->priority?->label();

    $statusLabel = $rfc->displayStatusLabel();
    $statusDescription = match ($statusLabel) {
        'Ditutup — Berhasil' => 'RFC telah selesai dikerjakan, implementasi berhasil, dievaluasi, dan ditutup.',
        'Ditutup — Tidak Berhasil' => 'RFC telah ditutup, namun implementasi belum berhasil atau dilakukan rollback.',
        'Ditutup' => 'RFC telah dievaluasi dan ditutup.',
        'Ditolak' => 'RFC tidak disetujui oleh Change Manager dan tidak dilanjutkan.',
        'Dibatalkan' => 'RFC dibatalkan sebelum seluruh proses selesai.',
        default => 'Status terkini RFC sesuai alur pemrosesan.',
    };

    $latestDecision = $rfc->decisions->sortByDesc('decision_date')->first();
    $decisionDescription = $latestDecision
        ? match ((string) $latestDecision->decision_status) {
            'approved' => 'Change Manager menyetujui RFC untuk dilaksanakan.',
            'rejected' => 'Change Manager menolak RFC sehingga tidak dilanjutkan.',
            'revision_required', 'needs_revision', 'revision_requested' => 'RFC dikembalikan kepada pemohon untuk diperbaiki.',
            'returned_to_verifier' => 'RFC dikembalikan kepada Verifikator untuk ditinjau ulang.',
            default => 'Keputusan terakhir yang dicatat Change Manager.',
        }
        : null;

    $implementation = $rfc->implementation;
    $evaluationNotes = $implementation?->evaluation_notes;
    $canViewSatisfaction = \Illuminate\Support\Facades\Gate::forUser($viewer)->allows('viewSatisfaction', $rfc);
    $generatedAt = now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB';
    $footerText = 'Dihasilkan oleh sistem pada '.$generatedAt.' untuk '.$viewer->name;

    $riskLevelDescriptions = [
        'Rendah' => 'Dampak minimal pada sistem.',
        'Sedang' => 'Dampak terbatas pada fungsi tertentu.',
        'Tinggi' => 'Berpotensi mengganggu layanan utama.',
        'Kritis' => 'Risiko tinggi terhadap penghentian layanan publik.',
    ];
    $impactLevelDescriptions = [
        'Rendah' => 'Dampak terbatas di internal OPD.',
        'Sedang' => 'Dampak mencakup beberapa unit kerja/OPD.',
        'Tinggi' => 'Dampak mencakup seluruh Pemerintah Kota Bekasi.',
        'Kritis' => 'Dampak langsung pada layanan publik masyarakat.',
    ];
    $urgencyLevelDescriptions = [
        'Rendah' => 'Dapat dijadwalkan secara rutin.',
        'Normal' => 'Mengikuti siklus rilis standar.',
        'Tinggi' => 'Membutuhkan penanganan segera.',
        'Emergency' => 'Penanganan darurat langsung.',
    ];
    $classificationDescriptions = [
        'Standard Change' => 'Perubahan rutin yang sudah ter-pre-otorisasi (disetujui sebelumnya).',
        'Normal Change' => 'Perubahan yang melalui review dan persetujuan Change Manager.',
        'Emergency Change' => 'Perubahan darurat yang ditangani segera dan diprioritaskan.',
    ];
    $implementationResultDescriptions = [
        'success' => 'Perubahan berhasil diterapkan sesuai rencana.',
        'failed' => 'Perubahan belum berhasil diterapkan; lihat catatan kendala.',
        'rolled_back' => 'Perubahan dikembalikan ke kondisi awal (rollback).',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Hasil RFC {{ $rfc->displayIdentifier() }}</title>
    <style>
        @page {
            margin: 118px 36px 72px 36px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #1e293b;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10pt;
            line-height: 1.45;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0f172a;
            margin-bottom: 14px;
        }

        .header-table td {
            vertical-align: middle;
            padding: 0 0 9px;
        }

        .header-logo {
            width: 78px;
        }

        .header-logo img {
            width: 66px;
            height: auto;
        }

        .header-title {
            text-align: center;
        }

        .header-title .agency {
            margin: 0;
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .header-title .system {
            margin: 2px 0 0;
            font-size: 9pt;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .document-title {
            margin: 0 0 3px;
            font-size: 15pt;
            text-align: center;
            text-transform: uppercase;
        }

        .document-number {
            margin: 0 0 12px;
            text-align: center;
            color: #475569;
            font-size: 9.5pt;
        }

        .note-box {
            margin: 0 0 8px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 8.5pt;
            line-height: 1.45;
            color: #334155;
        }

        .note-box strong {
            color: #0f172a;
        }

        .note-box p {
            margin: 5px 0 0;
        }

        h2 {
            margin: 15px 0 6px;
            padding: 5px 8px;
            background: #e2e8f0;
            border-left: 4px solid #1e40af;
            font-size: 10.5pt;
        }

        h3 {
            margin: 10px 0 4px;
            font-size: 9.5pt;
            color: #334155;
        }

        .section-intro {
            margin: 0 0 6px;
            font-size: 8.5pt;
            color: #475569;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        table.data th,
        table.data td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            vertical-align: top;
            text-align: left;
        }

        table.data th {
            width: 32%;
            background: #f1f5f9;
            font-weight: bold;
            color: #334155;
        }

        table.data td {
            white-space: pre-wrap;
        }

        .field-help {
            display: block;
            margin-top: 2px;
            font-weight: normal;
            font-size: 7.5pt;
            line-height: 1.3;
            color: #64748b;
        }

        .field-role {
            display: block;
            margin-top: 2px;
            font-weight: bold;
            font-size: 7pt;
            line-height: 1.3;
            color: #1e40af;
        }

        .value-note {
            display: block;
            margin-top: 2px;
            font-size: 8pt;
            line-height: 1.35;
            color: #475569;
        }

        .muted {
            color: #64748b;
        }

        .stars {
            color: #b45309;
            font-size: 13pt;
            letter-spacing: 1px;
        }

        .task-block {
            border: 1px solid #cbd5e1;
            padding: 8px;
            margin-bottom: 8px;
        }

        .task-title {
            margin: 0 0 2px;
            font-weight: bold;
        }

        .task-meta {
            margin: 0 0 5px;
            font-size: 7.5pt;
            color: #1e40af;
        }

        ol,
        ul {
            margin: 4px 0 4px 18px;
            padding: 0;
        }

        li {
            margin: 0 0 2px;
        }
    </style>
</head>

<body>
    <table class="header-table">
        <tr>
            <td class="header-logo">
                @if ($logoData)
                    <img src="{{ $logoData }}" alt="Logo Diskominfostandi Kota Bekasi">
                @endif
            </td>
            <td class="header-title">
                <p class="agency">Diskominfostandi Kota Bekasi</p>
                <p class="system">Sistem Manajemen Perubahan Layanan TI</p>
            </td>
            <td class="header-logo"></td>
        </tr>
    </table>

    <h1 class="document-title">Hasil RFC</h1>
    <p class="document-number">{{ $rfc->displayIdentifier() }}</p>

    <div class="note-box">
        <strong>Tentang dokumen ini:</strong>
        Dokumen ini merangkum proses <em>Request for Change</em> (RFC) atau permintaan perubahan layanan TI,
        mulai dari pengajuan, penilaian risiko, keputusan Change Manager, pelaksanaan oleh Tim Rilis,
        hingga evaluasi dan penutupan. Setiap informasi dilengkapi keterangan singkat berwarna abu-abu
        di bawah nama informasi, serta keterangan peran pengisi berwarna biru agar mudah dipahami.
        <p>
            <strong>Peran pengisi informasi:</strong><br>
            <strong>Pemohon</strong> &mdash; mengajukan RFC, mengisi data perubahan, melampirkan dokumen, dan memberi penilaian kepuasan.<br>
            <strong>Change Manager</strong> &mdash; memverifikasi kelengkapan, menerbitkan tiket, menilai risiko, mencatat keputusan, menugaskan Tim Rilis, mengevaluasi, dan menutup RFC.<br>
            <strong>Tim Rilis</strong> &mdash; mengisi estimasi, jadwal, progres, hasil implementasi, bukti dukung, dan tindak lanjut.<br>
            <strong>Sistem</strong> &mdash; menghasilkan nomor RFC, status akhir, skor turunan, serta waktu pencatatan otomatis.
        </p>
    </div>

    <h2>1. Informasi Umum RFC</h2>
    <p class="section-intro">Identitas dan data pokok permintaan perubahan.</p>
    <table class="data">
        <tr>
            <th>
                Nomor RFC
                <span class="field-help">Nomor unik yang diberikan sistem saat RFC diajukan.</span>
                <span class="field-role">Diisi oleh: Sistem (otomatis saat pengajuan)</span>
            </th>
            <td>{{ $rfc->displayIdentifier() }}</td>
        </tr>
        @if (filled($rfc->ticket_number))
            <tr>
                <th>
                    Nomor Tiket
                    <span class="field-help">Nomor tiket layanan yang diterbitkan Verifikator untuk menindaklanjuti RFC.</span>
                    <span class="field-role">Diisi oleh: Change Manager (saat verifikasi)</span>
                </th>
                <td>{{ $rfc->ticket_number }}</td>
            </tr>
        @endif
        <tr>
            <th>
                Judul Perubahan
                <span class="field-help">Ringkasan singkat perubahan yang diajukan.</span>
                <span class="field-role">Diisi oleh: Pemohon</span>
            </th>
            <td>{{ $rfc->title }}</td>
        </tr>
        @if (filled($rfc->application?->name))
            <tr>
                <th>
                    Aplikasi Terdampak
                    <span class="field-help">Aplikasi atau layanan TI yang akan diubah.</span>
                    <span class="field-role">Diisi oleh: Pemohon</span>
                </th>
                <td>{{ $rfc->application->name }}</td>
            </tr>
        @endif
        @if (filled($rfc->submittedBy?->name))
            <tr>
                <th>
                    Pemohon
                    <span class="field-help">Pengguna yang mengajukan permintaan perubahan.</span>
                    <span class="field-role">Diambil dari: akun Pemohon</span>
                </th>
                <td>{{ $rfc->submittedBy->name }}</td>
            </tr>
        @endif
        @if (filled($rfc->submittedBy?->opd?->name))
            <tr>
                <th>
                    OPD Pemohon
                    <span class="field-help">Instansi atau unit kerja asal pemohon.</span>
                    <span class="field-role">Diambil dari: akun Pemohon</span>
                </th>
                <td>{{ $rfc->submittedBy->opd->name }}</td>
            </tr>
        @endif
        @if (filled($changeTypeLabel))
            <tr>
                <th>
                    Jenis Perubahan
                    <span class="field-help">Kategori perubahan yang diusulkan pemohon.</span>
                    <span class="field-role">Diisi oleh: Pemohon</span>
                </th>
                <td>
                    {{ $changeTypeLabel }}
                    <span class="value-note">{{ $changeTypeDescription }}</span>
                </td>
            </tr>
        @endif
        @if (filled($categoryLabel))
            <tr>
                <th>
                    Kategori Layanan
                    <span class="field-help">Jenis layanan TI yang terdampak oleh perubahan.</span>
                    <span class="field-role">Diisi oleh: Change Manager (ditetapkan saat verifikasi)</span>
                </th>
                <td>{{ $categoryLabel }}</td>
            </tr>
        @endif
        @if (filled($priorityLabel))
            <tr>
                <th>
                    Prioritas
                    <span class="field-help">Tingkat prioritas penanganan RFC.</span>
                    <span class="field-role">Diisi oleh: Change Manager (berdasarkan hasil penilaian risiko)</span>
                </th>
                <td>{{ $priorityLabel }}</td>
            </tr>
        @endif
        @if ($submittedAt = $formatDate($rfc->created_at))
            <tr>
                <th>
                    Tanggal Pengajuan
                    <span class="field-help">Waktu RFC diajukan oleh pemohon (WIB).</span>
                    <span class="field-role">Diisi oleh: Sistem (otomatis)</span>
                </th>
                <td>{{ $submittedAt }}</td>
            </tr>
        @endif
        @if ($ticketCreatedAt = $formatDate($rfc->ticket_created_at))
            <tr>
                <th>
                    Tanggal Tiket Dibuat
                    <span class="field-help">Waktu tiket layanan dibuat oleh Verifikator (WIB).</span>
                    <span class="field-role">Diisi oleh: Sistem (otomatis saat tiket dibuat)</span>
                </th>
                <td>{{ $ticketCreatedAt }}</td>
            </tr>
        @endif
        <tr>
            <th>
                Status Akhir
                <span class="field-help">Status terakhir RFC beserta penjelasan hasil akhirnya.</span>
                <span class="field-role">Diisi oleh: Sistem (otomatis berdasarkan alur proses)</span>
            </th>
            <td>
                {{ $statusLabel }}
                <span class="value-note">{{ $statusDescription }}</span>
            </td>
        </tr>
    </table>

    @if (filled($rfc->reason_for_change)
        || filled($rfc->description)
        || filled($rfc->legal_basis)
        || filled($rfc->impact_description)
        || filled($rfc->change_risk)
        || $rfc->target_implementation_date)
        <h2>2. Latar Belakang dan Ruang Lingkup Perubahan</h2>
        <p class="section-intro">Penjelasan alasan, isi, dampak, dan risiko perubahan yang diajukan.</p>
        <table class="data">
            @if (filled($rfc->reason_for_change))
                <tr>
                    <th>
                        Alasan Perubahan
                        <span class="field-help">Masalah atau kebutuhan yang melatarbelakangi perubahan.</span>
                        <span class="field-role">Diisi oleh: Pemohon</span>
                    </th>
                    <td>{{ $rfc->reason_for_change }}</td>
                </tr>
            @endif
            @if (filled($rfc->description))
                <tr>
                    <th>
                        Deskripsi Perubahan
                        <span class="field-help">Penjelasan rinci mengenai perubahan yang akan dilakukan.</span>
                        <span class="field-role">Diisi oleh: Pemohon</span>
                    </th>
                    <td>{{ $rfc->description }}</td>
                </tr>
            @endif
            @if (filled($rfc->legal_basis))
                <tr>
                    <th>
                        Dasar Hukum
                        <span class="field-help">Regulasi atau ketentuan yang mendasari perubahan.</span>
                        <span class="field-role">Diisi oleh: Pemohon</span>
                    </th>
                    <td>{{ $rfc->legal_basis }}</td>
                </tr>
            @endif
            @if (filled($rfc->impact_description))
                <tr>
                    <th>
                        Dampak Perubahan
                        <span class="field-help">Dampak yang diperkirakan terjadi bila perubahan diterapkan.</span>
                        <span class="field-role">Diisi oleh: Pemohon</span>
                    </th>
                    <td>{{ $rfc->impact_description }}</td>
                </tr>
            @endif
            @if (filled($rfc->change_risk))
                <tr>
                    <th>
                        Risiko Perubahan
                        <span class="field-help">Risiko yang mungkin timbul dari perubahan.</span>
                        <span class="field-role">Diisi oleh: Pemohon</span>
                    </th>
                    <td>{{ $rfc->change_risk }}</td>
                </tr>
            @endif
            @if ($targetDate = $formatDate($rfc->target_implementation_date))
                <tr>
                    <th>
                        Target Tanggal Implementasi
                        <span class="field-help">Tanggal yang direncanakan untuk pelaksanaan perubahan (WIB).</span>
                        <span class="field-role">Diisi oleh: Change Manager (rencana pelaksanaan)</span>
                    </th>
                    <td>{{ $targetDate }}</td>
                </tr>
            @endif
        </table>
    @endif

    @if ($rfc->riskAssessment)
        @php($risk = $rfc->riskAssessment)
        @php($riskLevel = $normalizeValue($risk->risk_level))
        @php($impactLevel = $normalizeValue($risk->impact_level))
        @php($urgencyLevel = $normalizeValue($risk->urgency_level))
        @php($classification = $normalizeValue($risk->classification))
        <h2>3. Analisis Risiko dan Klasifikasi Perubahan</h2>
        <p class="section-intro">Penilaian Change Manager terhadap tingkat risiko, dampak, urgensi, dan klasifikasi perubahan.</p>
        <table class="data">
            @if (filled($riskLevel))
                <tr>
                    <th>
                        Tingkat Risiko
                        <span class="field-help">Penilaian umum terhadap risiko perubahan.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>
                        {{ $riskLevel }}
                        @if (filled($riskLevelDescriptions[$riskLevel] ?? null))
                            <span class="value-note">{{ $riskLevelDescriptions[$riskLevel] }}</span>
                        @endif
                    </td>
                </tr>
            @endif
            @if (filled($impactLevel))
                <tr>
                    <th>
                        Tingkat Dampak
                        <span class="field-help">Luas cakupan pihak atau layanan yang terdampak.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>
                        {{ $impactLevel }}
                        @if (filled($impactLevelDescriptions[$impactLevel] ?? null))
                            <span class="value-note">{{ $impactLevelDescriptions[$impactLevel] }}</span>
                        @endif
                    </td>
                </tr>
            @endif
            @if (filled($urgencyLevel))
                <tr>
                    <th>
                        Urgensi Perubahan
                        <span class="field-help">Seberapa segera perubahan harus ditangani.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>
                        {{ $urgencyLevel }}
                        @if (filled($urgencyLevelDescriptions[$urgencyLevel] ?? null))
                            <span class="value-note">{{ $urgencyLevelDescriptions[$urgencyLevel] }}</span>
                        @endif
                    </td>
                </tr>
            @endif
            @if (filled($classification))
                <tr>
                    <th>
                        Klasifikasi Perubahan
                        <span class="field-help">Jenis alur persetujuan yang berlaku untuk perubahan ini.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>
                        {{ $classification }}
                        @if (filled($classificationDescriptions[$classification] ?? null))
                            <span class="value-note">{{ $classificationDescriptions[$classification] }}</span>
                        @endif
                    </td>
                </tr>
            @endif
            <tr>
                <th>
                    Skor Kritis Sistem
                    <span class="field-help">Skor numerik tingkat risiko: 1 = Rendah, 2 = Sedang, 3 = Tinggi, 4 = Kritis.</span>
                    <span class="field-role">Diisi oleh: Sistem (dihitung dari penilaian Change Manager)</span>
                </th>
                <td>{{ $risk->system_criticality_score }}</td>
            </tr>
            <tr>
                <th>
                    Skor Cakupan Dampak
                    <span class="field-help">Skor numerik tingkat dampak: 1 = Rendah, 2 = Sedang, 3 = Tinggi, 4 = Kritis.</span>
                    <span class="field-role">Diisi oleh: Sistem (dihitung dari penilaian Change Manager)</span>
                </th>
                <td>{{ $risk->impact_scope_score }}</td>
            </tr>
            <tr>
                <th>
                    Skor Kesiapan Rollback
                    <span class="field-help">Skor kesiapan prosedur pengembalian (rollback) saat penilaian dilakukan.</span>
                    <span class="field-role">Diisi oleh: Sistem (dihitung dari penilaian Change Manager)</span>
                </th>
                <td>{{ $risk->rollback_readiness_score }}</td>
            </tr>
            <tr>
                <th>
                    Total Skor
                    <span class="field-help">Jumlah seluruh skor komponen; semakin tinggi nilainya, semakin besar risiko yang perlu dimitigasi.</span>
                    <span class="field-role">Diisi oleh: Sistem (dihitung dari penilaian Change Manager)</span>
                </th>
                <td>{{ $risk->total_score }}</td>
            </tr>
            @if (filled($risk->analysis_notes))
                <tr>
                    <th>
                        Catatan Analisis Risiko
                        <span class="field-help">Pertimbangan Change Manager atas potensi kegagalan dan prosedur pengujian.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $risk->analysis_notes }}</td>
                </tr>
            @endif
            @if (filled($risk->mitigation_plan))
                <tr>
                    <th>
                        Rencana Mitigasi
                        <span class="field-help">Langkah-langkah untuk mengurangi atau mengendalikan risiko.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $risk->mitigation_plan }}</td>
                </tr>
            @endif
            @if (filled($risk->rollback_plan))
                <tr>
                    <th>
                        Rencana Rollback
                        <span class="field-help">Langkah-langkah pengembalian sistem ke kondisi semula bila perubahan gagal.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $risk->rollback_plan }}</td>
                </tr>
            @endif
            @if (filled($risk->assessedBy?->name))
                <tr>
                    <th>
                        Dinilai Oleh
                        <span class="field-help">Change Manager yang melakukan penilaian risiko.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $risk->assessedBy->name }}</td>
                </tr>
            @endif
            @if ($assessedAt = $formatDate($risk->created_at))
                <tr>
                    <th>
                        Tanggal Penilaian
                        <span class="field-help">Waktu penilaian risiko dicatat (WIB).</span>
                        <span class="field-role">Diisi oleh: Sistem (otomatis saat penilaian disimpan)</span>
                    </th>
                    <td>{{ $assessedAt }}</td>
                </tr>
            @endif
        </table>
    @endif

    @if ($latestDecision)
        <h2>4. Keputusan Change Manager</h2>
        <p class="section-intro">Keputusan terakhir yang diambil Change Manager atas RFC ini.</p>
        <table class="data">
            <tr>
                <th>
                    Keputusan
                    <span class="field-help">Hasil keputusan Change Manager dan artinya.</span>
                    <span class="field-role">Diisi oleh: Change Manager</span>
                </th>
                <td>
                    {{ \App\Enums\DecisionStatus::labelFor($latestDecision->decision_status) }}
                    @if (filled($decisionDescription))
                        <span class="value-note">{{ $decisionDescription }}</span>
                    @endif
                </td>
            </tr>
            @if (filled($latestDecision->reason))
                <tr>
                    <th>
                        Catatan/Alasan
                        <span class="field-help">Alasan atau pertimbangan di balik keputusan tersebut.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $latestDecision->reason }}</td>
                </tr>
            @endif
            @if (filled($latestDecision->snapshot_authority_name))
                <tr>
                    <th>
                        Nama Change Manager
                        <span class="field-help">Pejabat yang mencatat keputusan.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $latestDecision->snapshot_authority_name }}</td>
                </tr>
            @endif
            @if (filled($latestDecision->snapshot_authority_nip))
                <tr>
                    <th>
                        NIP
                        <span class="field-help">Nomor Induk Pegawai pejabat yang mencatat keputusan.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $latestDecision->snapshot_authority_nip }}</td>
                </tr>
            @endif
            @if (filled($latestDecision->snapshot_authority_position))
                <tr>
                    <th>
                        Jabatan
                        <span class="field-help">Jabatan pejabat yang mencatat keputusan.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $latestDecision->snapshot_authority_position }}</td>
                </tr>
            @endif
            @if ($decisionAt = $formatDate($latestDecision->decision_date))
                <tr>
                    <th>
                        Tanggal Keputusan
                        <span class="field-help">Waktu keputusan dicatat (WIB).</span>
                        <span class="field-role">Diisi oleh: Sistem (otomatis saat keputusan dicatat)</span>
                    </th>
                    <td>{{ $decisionAt }}</td>
                </tr>
            @endif
        </table>
    @endif

    @if ($rfc->releaseTasks->isNotEmpty() || $implementation)
        <h2>5. Pelaksanaan Tim Rilis</h2>
        <p class="section-intro">Penugasan Tim Rilis serta laporan hasil implementasi perubahan.</p>

        @if ($rfc->releaseTasks->isNotEmpty())
            <h3>5.1 Tugas Tim Rilis</h3>
            @foreach ($rfc->releaseTasks as $task)
                <div class="task-block">
                    <p class="task-title">{{ $task->releaseTeamMember?->name ?? 'Anggota Tim Rilis' }}</p>
                    <p class="task-meta">Ditugaskan oleh: Change Manager (saat disposisi)</p>
                    <table class="data">
                        @if (filled($task->releaseTeamMember?->role_title))
                            <tr>
                                <th>
                                    Bagian/Peran
                                    <span class="field-help">Peran anggota tim rilis dalam tugas ini.</span>
                                    <span class="field-role">Diisi oleh: Change Manager (data anggota Tim Rilis)</span>
                                </th>
                                <td>{{ $task->releaseTeamMember->role_title }}</td>
                            </tr>
                        @endif
                        @if ($task->estimated_days !== null)
                            <tr>
                                <th>
                                    Estimasi
                                    <span class="field-help">Perkiraan lama pengerjaan tugas.</span>
                                    <span class="field-role">Diisi oleh: Tim Rilis</span>
                                </th>
                                <td>{{ $task->estimated_days }} hari</td>
                            </tr>
                        @endif
                        @if ($startAt = $formatDate($task->scheduled_start))
                            <tr>
                                <th>
                                    Waktu Mulai
                                    <span class="field-help">Waktu mulai pengerjaan tugas (WIB).</span>
                                    <span class="field-role">Diisi oleh: Tim Rilis (tercatat otomatis)</span>
                                </th>
                                <td>{{ $startAt }}</td>
                            </tr>
                        @endif
                        @if ($endAt = $formatDate($task->scheduled_end))
                            <tr>
                                <th>
                                    Waktu Selesai
                                    <span class="field-help">Target waktu penyelesaian tugas (WIB).</span>
                                    <span class="field-role">Diisi oleh: Tim Rilis (tercatat otomatis)</span>
                                </th>
                                <td>{{ $endAt }}</td>
                            </tr>
                        @endif
                    </table>

                    @php($revisions = $task->updates->where('type', 'estimate_revised')->sortBy('created_at'))
                    @if ($revisions->isNotEmpty())
                        <p class="task-title" style="margin-top: 7px;">Riwayat Update Informasi</p>
                        <p class="section-intro">Catatan perubahan estimasi pengerjaan yang pernah dilakukan.</p>
                        <ul>
                            @foreach ($revisions as $revision)
                                <li>
                                    Estimasi berubah dari {{ $revision->old_estimated_days }} hari menjadi {{ $revision->new_estimated_days }} hari
                                    @if (filled($revision->reason))
                                        &middot; Alasan: {{ $revision->reason }}
                                    @endif
                                    @if ($revisionAt = $formatDate($revision->created_at))
                                        &middot; Dicatat pada {{ $revisionAt }} WIB
                                    @endif
                                    &middot; Diisi oleh: Tim Rilis
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
        @endif

        @if ($implementation)
            @php($implementationResult = (string) $implementation->implementation_result)
            <h3>5.2 Hasil Implementasi</h3>
            <table class="data">
                <tr>
                    <th>
                        Hasil Implementasi
                        <span class="field-help">Kesimpulan atas pelaksanaan perubahan.</span>
                        <span class="field-role">Diisi oleh: Tim Rilis</span>
                    </th>
                    <td>
                        {{ \App\Enums\ImplementationResult::labelFor($implementationResult) }}
                        @if (filled($implementationResultDescriptions[$implementationResult] ?? null))
                            <span class="value-note">{{ $implementationResultDescriptions[$implementationResult] }}</span>
                        @endif
                    </td>
                </tr>
                @if (filled($implementation->executor_name))
                    <tr>
                        <th>
                            PIC Pelaksanaan
                            <span class="field-help">Penanggung jawab pelaksanaan perubahan di lapangan.</span>
                            <span class="field-role">Diisi oleh: Tim Rilis</span>
                        </th>
                        <td>{{ $implementation->executor_name }}</td>
                    </tr>
                @endif
                @if ($startedAt = $formatDate($implementation->started_at))
                    <tr>
                        <th>
                            Mulai Dikerjakan
                            <span class="field-help">Waktu pelaksanaan perubahan dimulai (WIB).</span>
                            <span class="field-role">Diisi oleh: Tim Rilis (tercatat otomatis)</span>
                        </th>
                        <td>{{ $startedAt }}</td>
                    </tr>
                @endif
                @if ($finishedAt = $formatDate($implementation->finished_at))
                    <tr>
                        <th>
                            Selesai Dikerjakan
                            <span class="field-help">Waktu pelaksanaan perubahan dinyatakan selesai (WIB).</span>
                            <span class="field-role">Diisi oleh: Tim Rilis (tercatat otomatis)</span>
                        </th>
                        <td>{{ $finishedAt }}</td>
                    </tr>
                @endif
                @if (filled($implementation->summary))
                    <tr>
                        <th>
                            Ringkasan Hasil
                            <span class="field-help">Uraian hasil pekerjaan yang telah dilakukan.</span>
                            <span class="field-role">Diisi oleh: Tim Rilis</span>
                        </th>
                        <td>{{ $implementation->summary }}</td>
                    </tr>
                @endif
                @if (filled($implementation->test_results))
                    <tr>
                        <th>
                            Hasil Uji
                            <span class="field-help">Hasil pengujian sistem setelah perubahan diterapkan.</span>
                            <span class="field-role">Diisi oleh: Tim Rilis</span>
                        </th>
                        <td>{{ $implementation->test_results }}</td>
                    </tr>
                @endif
                @if (filled($implementation->failure_notes))
                    <tr>
                        <th>
                            Catatan Belum Berhasil
                            <span class="field-help">Kendala atau penyebab bila perubahan belum berhasil.</span>
                            <span class="field-role">Diisi oleh: Tim Rilis</span>
                        </th>
                        <td>{{ $implementation->failure_notes }}</td>
                    </tr>
                @endif
                @if (filled($implementation->follow_up_action))
                    <tr>
                        <th>
                            Tindak Lanjut
                            <span class="field-help">Rencana tindak lanjut setelah hasil implementasi diketahui.</span>
                            <span class="field-role">Diisi oleh: Tim Rilis</span>
                        </th>
                        <td>{{ \App\Enums\FollowUpAction::labelFor($implementation->follow_up_action) }}</td>
                    </tr>
                @endif
                @if (filled($implementation->follow_up_notes))
                    <tr>
                        <th>
                            Keterangan Tindak Lanjut
                            <span class="field-help">Penjelasan tambahan untuk tindak lanjut.</span>
                            <span class="field-role">Diisi oleh: Tim Rilis</span>
                        </th>
                        <td>{{ $implementation->follow_up_notes }}</td>
                    </tr>
                @endif
                @php($evidenceNames = $rfc->evidences->pluck('original_filename')->filter()->values())
                @if ($evidenceNames->isNotEmpty())
                    <tr>
                        <th>
                            Berkas Bukti
                            <span class="field-help">Nama berkas bukti pelaksanaan yang tersimpan di sistem (berkas tidak disertakan di dalam PDF).</span>
                            <span class="field-role">Diunggah oleh: Tim Rilis</span>
                        </th>
                        <td>
                            <ul>
                                @foreach ($evidenceNames as $evidenceName)
                                    <li>{{ $evidenceName }}</li>
                                @endforeach
                            </ul>
                        </td>
                    </tr>
                @endif
            </table>
        @endif
    @endif

    @if ($implementation && filled($evaluationNotes))
        <h2>6. Evaluasi Change Manager</h2>
        <p class="section-intro">Penilaian Change Manager terhadap hasil implementasi dan bukti pendukung.</p>
        <table class="data">
            <tr>
                <th>
                    Catatan Evaluasi
                    <span class="field-help">Penilaian Change Manager atas hasil implementasi, pengujian, dan bukti.</span>
                    <span class="field-role">Diisi oleh: Change Manager</span>
                </th>
                <td>{{ $evaluationNotes }}</td>
            </tr>
            @if (filled($implementation->evaluatedBy?->name))
                <tr>
                    <th>
                        Dievaluasi Oleh
                        <span class="field-help">Change Manager yang melakukan evaluasi.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $implementation->evaluatedBy->name }}</td>
                </tr>
            @endif
            @if ($evaluatedAt = $formatDate($implementation->evaluated_at))
                <tr>
                    <th>
                        Tanggal Evaluasi
                        <span class="field-help">Waktu evaluasi dicatat (WIB).</span>
                        <span class="field-role">Diisi oleh: Sistem (otomatis saat evaluasi disimpan)</span>
                    </th>
                    <td>{{ $evaluatedAt }}</td>
                </tr>
            @endif
        </table>
    @endif

    @if ($rfc->closed_at || filled($rfc->closure_notes))
        <h2>7. Penutupan RFC</h2>
        <p class="section-intro">Informasi penutupan akhir atas RFC.</p>
        <table class="data">
            @if ($closedAt = $formatDate($rfc->closed_at))
                <tr>
                    <th>
                        Tanggal Penutupan
                        <span class="field-help">Waktu RFC resmi ditutup (WIB).</span>
                        <span class="field-role">Diisi oleh: Sistem (otomatis saat RFC ditutup)</span>
                    </th>
                    <td>{{ $closedAt }}</td>
                </tr>
            @endif
            @if (filled($rfc->closedBy?->name))
                <tr>
                    <th>
                        Ditutup Oleh
                        <span class="field-help">Change Manager yang menutup RFC.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $rfc->closedBy->name }}</td>
                </tr>
            @endif
            @if (filled($rfc->closure_notes))
                <tr>
                    <th>
                        Catatan Penutupan
                        <span class="field-help">Keterangan akhir mengenai penutupan RFC.</span>
                        <span class="field-role">Diisi oleh: Change Manager</span>
                    </th>
                    <td>{{ $rfc->closure_notes }}</td>
                </tr>
            @endif
        </table>
    @endif

    @if ($canViewSatisfaction && $rfc->satisfaction)
        <h2>8. Penilaian Pemohon</h2>
        <p class="section-intro">Tingkat kepuasan pemohon terhadap hasil perubahan yang telah dikerjakan.</p>
        <table class="data">
            <tr>
                <th>
                    Penilaian
                    <span class="field-help">Skala 1 sampai 5; 1 = sangat tidak puas, 5 = sangat puas.</span>
                    <span class="field-role">Diisi oleh: Pemohon</span>
                </th>
                <td>
                    <span class="stars">
                        {!! str_repeat('&#9733;', $rfc->satisfaction->rating) !!}{!! str_repeat('&#9734;', 5 - $rfc->satisfaction->rating) !!}
                    </span>
                    <span class="muted">({{ $rfc->satisfaction->rating }}/5)</span>
                </td>
            </tr>
            @if (filled($rfc->satisfaction->comment))
                <tr>
                    <th>
                        Komentar
                        <span class="field-help">Masukan atau tanggapan pemohon atas layanan perubahan.</span>
                        <span class="field-role">Diisi oleh: Pemohon</span>
                    </th>
                    <td>{{ $rfc->satisfaction->comment }}</td>
                </tr>
            @endif
            @if ($satisfactionAt = $formatDate($rfc->satisfaction->created_at))
                <tr>
                    <th>
                        Tanggal Penilaian
                        <span class="field-help">Waktu pemohon memberikan penilaian (WIB).</span>
                        <span class="field-role">Diisi oleh: Sistem (otomatis saat penilaian dikirim)</span>
                    </th>
                    <td>{{ $satisfactionAt }}</td>
                </tr>
            @endif
        </table>
    @endif

    @if ($rfc->attachments->isNotEmpty())
        <h2>9. Lampiran</h2>
        <p class="section-intro">Dokumen pendukung yang diunggah bersama pengajuan RFC.</p>
        <table class="data">
            <tr>
                <th>
                    Nama Berkas
                    <span class="field-help">Daftar nama berkas lampiran yang tersimpan di sistem (berkas tidak disertakan di dalam PDF).</span>
                    <span class="field-role">Diunggah oleh: Pemohon (saat pengajuan)</span>
                </th>
                <td>
                    <ul>
                        @foreach ($rfc->attachments as $attachment)
                            <li>{{ $attachment->original_name }}</li>
                        @endforeach
                    </ul>
                </td>
            </tr>
        </table>
    @endif

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $pdf->page_text(36, 818, {!! json_encode($footerText) !!}, $font, 7, [0.35, 0.4, 0.45]);
            $pdf->page_text(500, 818, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, 7, [0.35, 0.4, 0.45]);
        }
    </script>
</body>

</html>
