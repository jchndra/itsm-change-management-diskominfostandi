<div class="space-y-4">
    @php
        $statusLabels = [
            'attention' => 'Perlu Perhatian',
            'working' => 'Sedang Bekerja',
            'idle' => 'Siaga',
            'never' => 'Belum Pernah Menerima RFC',
        ];

        $severityMeta = [
            'critical' => [
                'badge' => 'border-rose-200 bg-rose-50 text-rose-700',
                'chip' => 'border-rose-200 bg-rose-50 text-rose-700',
                'icon' => 'M12 9v3.75m0 3.75h.008M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            ],
            'warning' => [
                'badge' => 'border-amber-200 bg-amber-50 text-amber-800',
                'chip' => 'border-amber-200 bg-amber-50 text-amber-800',
                'icon' => 'M12 6v6l3.75 2.25M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            ],
            'ok' => [
                'badge' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                'chip' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                'icon' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            ],
            'neutral' => [
                'badge' => 'border-slate-200 bg-slate-50 text-slate-600',
                'chip' => 'border-slate-200 bg-slate-50 text-slate-600',
                'icon' => 'M8.25 12h7.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
            ],
        ];

        $formatDuration = function (?float $seconds): string {
            if ($seconds === null) {
                return '-';
            }

            $formatNumber = fn (float $value): string => rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');

            if ($seconds < 60) {
                return '< 1 menit';
            }

            if ($seconds < 3600) {
                return max(1, (int) round($seconds / 60)).' menit';
            }

            $hours = $seconds / 3600;

            if ($hours < 24) {
                return $formatNumber($hours).' jam';
            }

            return $formatNumber($hours / 24).' hari';
        };

        $activityLabel = fn ($timestamp): string => $timestamp instanceof \Illuminate\Support\Carbon
            ? $timestamp->copy()->locale('id')->translatedFormat('d M Y, H:i')
            : '-';

        $relativeLabel = function ($timestamp): string {
            if (! $timestamp instanceof \Illuminate\Support\Carbon) {
                return '-';
            }

            $seconds = max(0, now()->getTimestamp() - $timestamp->getTimestamp());

            if ($seconds < 60) {
                return 'baru saja';
            }

            if ($seconds < 3600) {
                return max(1, (int) floor($seconds / 60)).' menit lalu';
            }

            if ($seconds < 86400) {
                return max(1, (int) floor($seconds / 3600)).' jam lalu';
            }

            return max(1, (int) floor($seconds / 86400)).' hari lalu';
        };

        $sortIndicator = fn (string $column): string => match (true) {
            $sortBy !== $column => 'neutral',
            $sortDirection === 'asc' => 'asc',
            default => 'desc',
        };
    @endphp

    {{-- Tab dan pemilih periode --}}
    <section class="dashboard-rise dashboard-rise-1" aria-label="Pemilih periode pemantauan">
        <x-dashboard.monitoring-tabs
            :active-tab="\App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_MEMBERS"
            :allowed-tabs="$allowedTabs">
            <x-slot:aside>
                <div class="flex min-w-0 flex-wrap items-center gap-2 md:justify-end">
                    <label for="periode-tim-rilis" class="text-xs font-semibold text-slate-600">Periode pemantauan</label>
                    <select id="periode-tim-rilis" wire:model.live="period"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="7">7 Hari</option>
                        <option value="30">30 Hari</option>
                        <option value="90">90 Hari</option>
                        <option value="this_month">Bulan Ini</option>
                        <option value="last_month">Bulan Lalu</option>
                        <option value="custom">Kustom</option>
                    </select>

                    @if ($period === 'custom')
                        <div class="flex flex-wrap items-center gap-1">
                            <input type="date" wire:model.live="dateFrom" max="{{ now()->format('Y-m-d') }}"
                                aria-label="Tanggal mulai periode"
                                class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs text-slate-600 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                            <span class="text-xs text-slate-600">s.d.</span>
                            <input type="date" wire:model.live="dateTo" max="{{ now()->format('Y-m-d') }}"
                                aria-label="Tanggal akhir periode"
                                class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs text-slate-600 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                        </div>
                    @endif

                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500 shadow-sm">
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500" aria-hidden="true"></span>
                        {{ $periodLabel }}
                    </span>
                </div>
            </x-slot:aside>
        </x-dashboard.monitoring-tabs>

        <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">
            Kinerja anggota Tim Rilis aktif yang tertaut akun pada periode {{ $periodLabel }}.
            RFC yang sudah dihapus tidak dihitung.
        </p>

        @if (filled($periodError))
            <p role="alert" class="mt-1.5 text-xs font-medium text-rose-700">
                {{ $periodError }}
            </p>
        @endif
    </section>

    {{-- Ringkasan kondisi dan statistik utama --}}
    <section aria-labelledby="ringkasan-tim-rilis" class="dashboard-rise dashboard-rise-2">
        <h2 id="ringkasan-tim-rilis" class="sr-only">Ringkasan Tim Rilis</h2>

        <div class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_minmax(0,320px)] xl:grid-cols-[minmax(0,1fr)_minmax(0,380px)] 2xl:grid-cols-[minmax(0,1fr)_560px]">
            <div class="min-w-0 rounded-2xl border border-slate-200/80 bg-white px-5 py-3 shadow-[0_1px_2px_rgba(15,23,42,0.04),0_18px_40px_-32px_rgba(15,23,42,0.45)]">
                <x-dashboard.distribution-bar title="Kondisi anggota" :meta="'Periode: '.$periodLabel"
                    :items="$conditionItems" action="toggleSeverity" :active-key="$severity" />

                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2">
                    <p class="text-[11px] leading-relaxed text-slate-600">
                        Setiap anggota dihitung sekali menurut kondisi terburuknya.
                    </p>

                    <button type="button" wire:click="toggleSeverity('attention')" data-attention-filter
                        aria-pressed="{{ $severity === 'attention' ? 'true' : 'false' }}"
                        class="inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 {{ $severity === 'attention' ? 'border-rose-700 bg-rose-50 font-bold text-rose-800 ring-2 ring-rose-600 ring-offset-1' : 'border-rose-200 bg-white font-semibold text-rose-700 hover:border-rose-300 hover:bg-rose-50' }}">
                        @if ($severity === 'attention')
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        @else
                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v3.75m0 3.75h.008M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        @endif
                        Perlu perhatian &middot; {{ $summary['status_counts']['attention'] }} anggota
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:gap-3">
                <x-dashboard.stat-card compact label="RFC diterima" :value="$summary['received']"
                    :hint="'Diterima pada periode '.$periodLabel" tone="sky" show-comparison
                    :change="$summary['previous']['received_change_percentage']"
                    comparison-label="dibanding periode sebelumnya" empty-comparison-text="Belum ada pembanding"
                    empty-comparison-as-text>
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M9 5.25h6M9 5.25V3.75h6v1.5M9 5.25H6.75A1.5 1.5 0 0 0 5.25 6.75v13.5a1.5 1.5 0 0 0 1.5 1.5h10.5a1.5 1.5 0 0 0 1.5-1.5V6.75a1.5 1.5 0 0 0-1.5-1.5H15M8.25 12l2.25 2.25 5.25-5.25" />
                        </svg>
                    </x-slot:icon>
                </x-dashboard.stat-card>

                <x-dashboard.stat-card compact label="RFC selesai" :value="$summary['successful']"
                    hint="Tugas berhasil pada periode ini" tone="emerald" show-comparison
                    :change="$summary['previous']['successful_change_percentage']"
                    comparison-label="dibanding periode sebelumnya" empty-comparison-text="Belum ada pembanding"
                    empty-comparison-as-text>
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </x-slot:icon>
                </x-dashboard.stat-card>
            </div>
        </div>
    </section>

    {{-- Tabel utama per anggota --}}
    <x-dashboard.panel compact class="dashboard-rise dashboard-rise-3" title="Kinerja Anggota Tim Rilis" id="kinerja-tim-rilis"
        description-tooltip="Metrik dari RFC yang tidak dihapus; kolom Saat ini mengikuti posisi terkini, bukan periode.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M3.75 19.5h16.5M6.75 16.5V9.75m5.25 6.75V6m5.25 10.5v-3.75" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <span class="text-[11px] font-medium text-slate-600">Diperbarui {{ $lastUpdatedAt }}</span>
            <button type="button" wire:click="refreshData"
                class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                Muat ulang
            </button>
            <span
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500 shadow-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                {{ count($members) }} dari {{ $summary['members'] }} anggota
            </span>
        </x-slot:actions>

        <x-slot:toolbar>
            <div class="flex flex-wrap items-end gap-x-4 gap-y-2">
                <div data-filter-row
                    class="grid min-w-0 flex-1 basis-[720px] gap-2.5 sm:grid-cols-2 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_minmax(0,1fr)_auto_auto] xl:items-end">
                    <div>
                        <label for="cari-anggota" class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">
                            Cari nama
                        </label>
                        <input id="cari-anggota" type="search" wire:model.live.debounce.300ms="search"
                            placeholder="Cari nama anggota..."
                            class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 placeholder:text-slate-600 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>

                    <div>
                        <label for="filter-bagian" class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">
                            Bagian
                        </label>
                        <select id="filter-bagian" wire:model.live="division"
                            class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Semua bagian</option>
                            @foreach ($divisionOptions as $divisionOption)
                                <option value="{{ $divisionOption->value }}">{{ $divisionOption->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-status" class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-500">
                            Status
                        </label>
                        <select id="filter-status" wire:model.live="severity"
                            class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Semua status</option>
                            <option value="attention">Perlu perhatian (terlambat/menunggu)</option>
                            <option value="critical">Kritis – terlambat</option>
                            <option value="warning">Peringatan – menunggu respons</option>
                            <option value="ok">Baik – sedang bekerja</option>
                            <option value="neutral">Netral – siaga/belum pernah</option>
                        </select>
                    </div>

                    <button type="button" wire:click="resetFilters" @disabled(! $filtersActive)
                        class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 disabled:cursor-not-allowed disabled:opacity-50">
                        Atur ulang filter
                    </button>

                    <a href="{{ $exportUrl }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 3v12m0 0 4-4m-4 4-4-4M4.5 19.5h15" />
                        </svg>
                        Ekspor CSV
                    </a>
                </div>

                @if ($hasMembers && $members !== [])
                    <div data-workload-legend
                        class="flex min-w-0 max-w-full flex-wrap items-center gap-x-4 gap-y-1 pb-1.5 text-[10px] font-medium text-slate-500">
                        <span class="font-bold uppercase tracking-wide text-slate-500">Beban kerja:</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ \App\Support\ReleaseTaskStatus::accent('successful') }}" aria-hidden="true"></span>{{ \App\Support\ReleaseTaskStatus::label('successful') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ \App\Support\ReleaseTaskStatus::accent('in_progress') }}" aria-hidden="true"></span>Aktif</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-rose-700" aria-hidden="true"></span>Terlambat</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ \App\Support\ReleaseTaskStatus::accent('rolled_back') }}" aria-hidden="true"></span>{{ \App\Support\ReleaseTaskStatus::label('rolled_back') }}</span>
                        <span class="text-slate-600">Skala bar sama untuk semua anggota.</span>
                    </div>
                @endif
            </div>
        </x-slot:toolbar>

        @if ($withoutTasksCount > 0)
            <div class="border-b border-slate-100 bg-slate-50/70 px-5 py-2">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-600">
                    <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                    {{ $withoutTasksCount }} anggota belum menerima RFC pada periode ini
                </span>
            </div>
        @endif

        @if (! $hasMembers)
            <div class="p-5">
                <x-dashboard.empty-state title="Belum ada anggota Tim Rilis aktif"
                    description="Anggota Tim Rilis yang aktif dan sudah tertaut akun akan tampil di sini." />
            </div>
        @elseif ($members === [])
            <div class="p-5">
                <x-dashboard.empty-state title="Tidak ada anggota sesuai filter"
                    description="Ubah kata kunci atau pilih filter lain untuk melihat anggota Tim Rilis.">
                    <button type="button" wire:click="resetFilters"
                        class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-blue-700">
                        Atur ulang filter
                    </button>
                </x-dashboard.empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="rfc-responsive-table w-full min-w-[1320px] text-left text-xs text-slate-600">
                    <caption class="sr-only">
                        Kinerja anggota Tim Rilis aktif pada periode {{ $periodLabel }}
                    </caption>
                    <thead class="text-[10px] uppercase tracking-wide text-slate-500">
                        <tr class="border-b border-slate-100">
                            <th scope="col" rowspan="2" class="px-5 py-3 align-bottom font-semibold">Nama dan Bagian</th>
                            <th scope="col" rowspan="2" class="px-5 py-3 align-bottom font-semibold">Status</th>
                            <th scope="colgroup" colspan="5"
                                class="border-l border-blue-100 bg-blue-50/70 px-5 py-2.5 text-left font-bold text-blue-800"
                                title="Diterima, selesai, Belum Berhasil, ketepatan, dan respons dihitung untuk periode yang dipilih.">
                                Pada periode ini
                                <span class="ml-1 font-normal normal-case tracking-normal text-blue-600">({{ $periodLabel }})</span>
                            </th>
                            <th scope="colgroup" colspan="3"
                                class="border-l border-slate-200 bg-slate-100/80 px-5 py-2.5 text-left font-bold text-slate-700"
                                title="Aktif, terlambat, dan aktivitas terakhir mengikuti posisi terkini, bukan periode.">
                                Saat ini
                                <span class="ml-1 font-normal normal-case tracking-normal text-slate-600">(posisi terkini)</span>
                            </th>
                        </tr>
                        <tr class="border-b border-slate-100 bg-slate-50/80 text-[10px] uppercase tracking-wide text-slate-500">
                            <th scope="col" class="border-l border-blue-100 bg-blue-50/40 px-5 py-3 font-semibold">
                                <button type="button" wire:click="sort('received')"
                                    aria-label="Urutkan berdasarkan RFC diterima"
                                    class="inline-flex items-center gap-1 font-semibold uppercase tracking-wide transition hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                    Diterima
                                    @if ($sortIndicator('received') === 'neutral')
                                        <svg class="h-3 w-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6-4 4-4-4" />
                                        </svg>
                                    @else
                                        <span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                        <span class="sr-only">{{ $sortDirection === 'asc' ? 'diurutkan menaik' : 'diurutkan menurun' }}</span>
                                    @endif
                                </button>
                            </th>
                            <th scope="col" class="bg-blue-50/40 px-5 py-3 font-semibold">
                                <button type="button" wire:click="sort('successful')"
                                    aria-label="Urutkan berdasarkan tugas selesai berhasil"
                                    class="inline-flex items-center gap-1 font-semibold uppercase tracking-wide transition hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                    Selesai
                                    @if ($sortIndicator('successful') === 'neutral')
                                        <svg class="h-3 w-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6-4 4-4-4" />
                                        </svg>
                                    @else
                                        <span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                        <span class="sr-only">{{ $sortDirection === 'asc' ? 'diurutkan menaik' : 'diurutkan menurun' }}</span>
                                    @endif
                                </button>
                            </th>
                            <th scope="col" class="bg-blue-50/40 px-5 py-3 font-semibold"
                                title="dikembalikan (rollback)">{{ \App\Support\ReleaseTaskStatus::label('rolled_back') }}</th>
                            <th scope="col" class="bg-blue-50/40 px-5 py-3 font-semibold">Ketepatan</th>
                            <th scope="col" class="bg-blue-50/40 px-5 py-3 font-semibold">Respons rata-rata</th>
                            <th scope="col" class="border-l border-slate-200 bg-slate-100/60 px-5 py-3 font-semibold text-slate-600">Aktif</th>
                            <th scope="col" class="bg-slate-100/60 px-5 py-3 font-semibold text-slate-600">Terlambat</th>
                            <th scope="col" class="bg-slate-100/60 px-5 py-3 font-semibold text-slate-600">
                                <button type="button" wire:click="sort('last_activity')"
                                    aria-label="Urutkan berdasarkan aktivitas terakhir"
                                    class="inline-flex items-center gap-1 font-semibold uppercase tracking-wide transition hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                    Aktivitas terakhir
                                    @if ($sortIndicator('last_activity') === 'neutral')
                                        <svg class="h-3 w-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6-4 4-4-4" />
                                        </svg>
                                    @else
                                        <span aria-hidden="true">{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                        <span class="sr-only">{{ $sortDirection === 'asc' ? 'diurutkan menaik' : 'diurutkan menurun' }}</span>
                                    @endif
                                </button>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100/80">
                        @foreach ($members as $member)
                            @php
                                $meta = $severityMeta[$member['severity']] ?? $severityMeta['neutral'];
                                $activeNonLate = max(0, (int) $member['active'] - (int) $member['late']);
                                $workloadSegments = [
                                    ['value' => (int) $member['successful'], 'class' => \App\Support\ReleaseTaskStatus::accent('successful')],
                                    ['value' => $activeNonLate, 'class' => \App\Support\ReleaseTaskStatus::accent('in_progress')],
                                    ['value' => (int) $member['late'], 'class' => 'bg-rose-700'],
                                    ['value' => (int) $member['rolled_back'], 'class' => \App\Support\ReleaseTaskStatus::accent('rolled_back')],
                                ];
                                $workloadTotal = array_sum(array_column($workloadSegments, 'value'));
                                $workloadLabel = "Beban kerja {$member['name']}: {$member['successful']} selesai, {$member['active']} aktif, {$member['late']} terlambat, {$member['rolled_back']} ".\App\Support\ReleaseTaskStatus::label('rolled_back');
                                $inactivityDays = $member['active'] > 0 && $member['last_activity'] instanceof \Illuminate\Support\Carbon
                                    ? (int) floor(max(0, now()->getTimestamp() - $member['last_activity']->getTimestamp()) / 86400)
                                    : 0;
                            @endphp
                            <tr wire:key="tim-rilis-{{ $member['id'] }}" class="align-top transition-colors hover:bg-blue-50/30">
                                <td data-label="Nama dan Bagian" class="px-5 py-4">
                                    <button type="button" wire:click="openMember({{ $member['id'] }})"
                                        aria-label="Lihat tugas {{ $member['name'] }}"
                                        class="text-left text-xs font-bold text-blue-700 underline-offset-2 transition hover:text-blue-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                        {{ $member['name'] }}
                                    </button>
                                    <p class="mt-0.5 text-[11px] text-slate-600">{{ $member['division'] !== '' ? $member['division'] : '-' }}</p>
                                    <div class="mt-2 w-32 max-w-full" role="img" aria-label="{{ $workloadLabel }}">
                                        <div class="flex h-1.5 overflow-hidden rounded-full bg-slate-100">
                                            @if ($workloadTotal > 0 && $workloadScale > 0)
                                                @foreach ($workloadSegments as $segment)
                                                    @if ($segment['value'] > 0)
                                                        <span class="h-full {{ $segment['class'] }}"
                                                            style="width: {{ round(($segment['value'] / $workloadScale) * 100, 2) }}%"></span>
                                                    @endif
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Status" class="px-5 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[10px] font-bold {{ $meta['badge'] }}">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $meta['icon'] }}" />
                                        </svg>
                                        {{ $statusLabels[$member['status']] ?? $member['status'] }}
                                    </span>
                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        @if ($member['late'] > 0)
                                            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $severityMeta['critical']['chip'] }}">
                                                {{ $member['late'] }} terlambat
                                            </span>
                                        @endif
                                        @if ($member['waiting_response'] > 0)
                                            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $severityMeta['warning']['chip'] }}">
                                                @if ($member['waiting_response'] === 1)
                                                    1 menunggu respons{{ $member['oldest_waiting_days'] > 0 ? ' '.$member['oldest_waiting_days'].' hari' : '' }}
                                                @else
                                                    {{ $member['waiting_response'] }} menunggu respons{{ $member['oldest_waiting_days'] > 0 ? ', terlama '.$member['oldest_waiting_days'].' hari' : '' }}
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Pada periode ini · Diterima" class="whitespace-nowrap bg-blue-50/20 px-5 py-4 font-semibold tabular-nums text-slate-800">
                                    {{ $member['received'] }}
                                </td>
                                <td data-label="Pada periode ini · Selesai" class="whitespace-nowrap bg-blue-50/20 px-5 py-4 font-semibold tabular-nums text-slate-800">
                                    {{ $member['successful'] }}
                                </td>
                                <td data-label="Pada periode ini · {{ \App\Support\ReleaseTaskStatus::label('rolled_back') }}" class="whitespace-nowrap bg-blue-50/20 px-5 py-4 tabular-nums text-slate-700">
                                    {{ $member['rolled_back'] }}
                                </td>
                                <td data-label="Pada periode ini · Ketepatan" class="whitespace-nowrap bg-blue-50/20 px-5 py-4 tabular-nums text-slate-700">
                                    @if ($member['on_time_percentage'] !== null)
                                        <div class="inline-flex flex-col">
                                            <span class="font-semibold text-slate-800">
                                                {{ number_format($member['on_time_percentage'], 1, ',', '.') }}%
                                            </span>
                                            <span class="text-[10px] text-slate-600">
                                                {{ $member['on_time_count'] }} dari {{ $member['on_time_total'] }} tugas
                                            </span>
                                            @if ($member['on_time_total'] < 3)
                                                <span class="mt-0.5 inline-flex w-fit items-center rounded-full border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[9px] font-semibold text-slate-600">
                                                    data sedikit
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td data-label="Pada periode ini · Respons rata-rata" class="whitespace-nowrap bg-blue-50/20 px-5 py-4 tabular-nums text-slate-700">
                                    {{ $formatDuration($member['avg_response_seconds']) }}
                                </td>
                                <td data-label="Saat ini · Aktif" class="whitespace-nowrap border-l border-slate-200 bg-slate-50/40 px-5 py-4 tabular-nums text-slate-700">
                                    {{ $member['active'] }}
                                </td>
                                <td data-label="Saat ini · Terlambat" class="whitespace-nowrap bg-slate-50/40 px-5 py-4 tabular-nums {{ $member['late'] > 0 ? 'font-semibold text-rose-700' : 'text-slate-700' }}">
                                    {{ $member['late'] }}
                                </td>
                                <td data-label="Saat ini · Aktivitas terakhir" class="whitespace-nowrap bg-slate-50/40 px-5 py-4 text-slate-700">
                                    <span title="{{ $activityLabel($member['last_activity']) }}">
                                        {{ $relativeLabel($member['last_activity']) }}
                                    </span>
                                    @if ($inactivityDays > 7)
                                        <span class="mt-1 inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                                            Tidak aktif {{ $inactivityDays }} hari
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dashboard.panel>

    {{-- Dua panel pendamping --}}
    <div class="grid gap-5 lg:grid-cols-2">
        <x-dashboard.panel class="dashboard-rise dashboard-rise-4" title="Perlu ditindaklanjuti"
            id="perlu-ditindaklanjuti"
            description="Tugas terlambat atau menunggu respons, diurutkan dari yang paling parah.">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M12 9v3.75m0 3.75h.008M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </x-slot:icon>

            @if ($followUpTotal > 0)
                <x-slot:actions>
                    <a href="{{ $problematicTasksUrl }}" wire:navigate
                        class="text-xs font-semibold text-blue-700 underline-offset-2 transition hover:text-blue-900 hover:underline">
                        Lihat semua tugas bermasalah
                    </a>
                </x-slot:actions>
            @endif

            @if ($followUpTasks === [])
                <div class="p-5">
                    <x-dashboard.empty-state title="Tidak ada tugas yang perlu ditindaklanjuti"
                        description="Semua tugas aktif saat ini berada dalam batas waktu dan tidak ada yang menunggu respons." />
                </div>
            @else
                <ul class="divide-y divide-slate-100/80">
                    @foreach ($followUpTasks as $task)
                        <li wire:key="tindak-lanjut-{{ $task['task_id'] }}" class="px-5 py-3.5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <button type="button" wire:click="openMember({{ $task['member_id'] }})"
                                        aria-label="Lihat tugas {{ $task['member_name'] }}"
                                        class="truncate text-left text-xs font-semibold text-blue-700 underline-offset-2 transition hover:text-blue-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                        {{ $task['member_name'] }}
                                    </button>
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        <a href="{{ route('change-requests.show', $task['rfc_id']) }}" wire:navigate
                                            class="font-bold text-blue-700 underline-offset-2 hover:text-blue-900 hover:underline">
                                            {{ $task['rfc_number'] }}
                                        </a>
                                        @if ($task['title'] !== '')
                                            <span class="text-slate-600"> · {{ \Illuminate\Support\Str::limit($task['title'], 60) }}</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $severityMeta[$task['issue']]['chip'] }}">
                                        {{ $task['issue_label'] }}
                                    </span>
                                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                        {{ $task['age_days'] }} hari
                                    </span>
                                </div>
                            </div>
                            @if ($task['scheduled_end'] !== null)
                                <p class="mt-1.5 text-[11px] text-slate-500">
                                    Batas selesai: {{ $activityLabel($task['scheduled_end']) }}
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel class="dashboard-rise dashboard-rise-4" title="Paling banyak menyelesaikan"
            id="paling-banyak-menyelesaikan"
            description="Anggota dengan minimal satu tugas berhasil pada periode ini, maksimal lima orang.">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M16.5 18.75h-9m9 0a3 3 0 0 1 3-3h.75a1.5 1.5 0 0 1 0 3h-3.75Zm-9 0a3 3 0 0 0-3-3H3.75a1.5 1.5 0 0 0 0 3h3.75m9 0v-12a1.5 1.5 0 0 0-1.5-1.5h-6a1.5 1.5 0 0 0-1.5 1.5v12" />
                </svg>
            </x-slot:icon>

            @if ($ranking === [])
                <div class="p-5">
                    <x-dashboard.empty-state title="Belum ada anggota yang menyelesaikan tugas"
                        description="Anggota dengan minimal satu tugas berhasil pada periode ini akan tampil di sini." />
                </div>
            @else
                <ol class="divide-y divide-slate-100/80">
                    @foreach ($ranking as $member)
                        <li wire:key="peringkat-{{ $member['id'] }}" class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-blue-50 text-[11px] font-bold text-blue-700"
                                    aria-hidden="true">{{ $loop->iteration }}</span>
                                <div class="min-w-0">
                                    <button type="button" wire:click="openMember({{ $member['id'] }})"
                                        aria-label="Lihat tugas {{ $member['name'] }}"
                                        class="truncate text-left text-xs font-semibold text-blue-700 underline-offset-2 transition hover:text-blue-900 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                        {{ $member['name'] }}
                                    </button>
                                    <p class="truncate text-[11px] text-slate-600">{{ $member['division'] !== '' ? $member['division'] : '-' }}</p>
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-xs font-bold tabular-nums text-slate-800">{{ $member['successful'] }} selesai</p>
                                <p class="text-[10px] tabular-nums text-slate-600">{{ $member['received'] }} diterima</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-dashboard.panel>
    </div>

    {{-- Catatan interpretasi --}}
    <p class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[11px] leading-relaxed text-slate-500">
        Catatan: jumlah RFC yang diterima bergantung pada disposisi Change Manager. Bandingkan angka Diterima bersama
        Ketepatan waktu dan Respons rata-rata, bukan hanya jumlah Diterima.
    </p>

    {{-- Detail tugas anggota --}}
    @if ($detailMember !== null)
        <div class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
            role="dialog" aria-modal="true" aria-labelledby="detail-anggota-title"
            wire:click.self="closeMember" wire:keydown.escape.window="closeMember">
            <div class="w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="min-w-0">
                        <h2 id="detail-anggota-title" class="text-base font-bold text-slate-900">
                            Tugas {{ $detailMember->name }}
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $detailMember->role_title }} &middot; maksimal 20 tugas terbaru berdasarkan tanggal diterima
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                        <x-ui.button :href="$detailMemberUrl" navigate variant="secondary" size="sm">
                            Lihat semua tugasnya
                        </x-ui.button>
                        <button type="button" wire:click="closeMember"
                            class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                            Tutup
                        </button>
                    </div>
                </div>

                @if ($memberTasks === [])
                    <div class="p-5">
                        <x-dashboard.empty-state title="Belum ada tugas"
                            description="Anggota ini belum pernah menerima tugas yang RFC-nya tidak dihapus." />
                    </div>
                @else
                    <div class="max-h-[65vh] overflow-auto">
                        <table class="rfc-responsive-table w-full min-w-[860px] text-left text-xs text-slate-600">
                            <caption class="sr-only">Daftar tugas terbaru {{ $detailMember->name }}</caption>
                            <thead
                                class="border-b border-slate-100 bg-slate-50/80 text-[10px] uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-semibold">Nomor RFC</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Status Tugas</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Diterima</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Jadwal Selesai</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Hasil</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100/80">
                                @foreach ($memberTasks as $task)
                                    <tr wire:key="detail-tugas-{{ $task['task_id'] }}">
                                        <td data-label="Nomor RFC" class="px-5 py-3 align-top">
                                            <a href="{{ route('change-requests.show', $task['rfc_id']) }}" wire:navigate
                                                class="font-bold text-blue-700 underline-offset-2 hover:text-blue-900 hover:underline">
                                                {{ $task['rfc_number'] }}
                                            </a>
                                            <p class="mt-0.5 max-w-[240px] truncate text-[11px] text-slate-500">
                                                {{ $task['title'] }}
                                            </p>
                                        </td>
                                        <td data-label="Status Tugas" class="whitespace-nowrap px-5 py-3 align-top">
                                            <span
                                                class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ \App\Support\ReleaseTaskStatus::classes($task['status']) }}">
                                                {{ \App\Support\ReleaseTaskStatus::label($task['status']) }}
                                            </span>
                                        </td>
                                        <td data-label="Diterima" class="whitespace-nowrap px-5 py-3 align-top tabular-nums text-slate-700">
                                            {{ $activityLabel($task['received_at']) }}
                                        </td>
                                        <td data-label="Jadwal Selesai" class="whitespace-nowrap px-5 py-3 align-top tabular-nums text-slate-700">
                                            {{ $activityLabel($task['scheduled_end']) }}
                                        </td>
                                        <td data-label="Hasil" class="whitespace-nowrap px-5 py-3 align-top tabular-nums text-slate-700">
                                            {{ $activityLabel($task['executed_at']) }}
                                        </td>
                                        <td data-label="Keterangan" class="whitespace-nowrap px-5 py-3 align-top">
                                            @if ($task['is_late'])
                                                <span
                                                    class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-[10px] font-bold text-rose-700">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-rose-500" aria-hidden="true"></span>
                                                    Terlambat
                                                </span>
                                            @else
                                                <span class="text-slate-600">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
