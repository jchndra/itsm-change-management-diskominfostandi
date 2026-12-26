<div
    x-data="{
        openRfcActionMenu: null,
        rfcActionMenuStyle: { top: '-9999px', left: '-9999px' },
        rfcActionMenuTrigger: null,
        removeRfcMenuCommitHook: null,
        init() {
            this.removeRfcMenuCommitHook = window.Livewire?.hook('commit', () => this.closeRfcActionMenu(false));
        },
        destroy() {
            this.removeRfcMenuCommitHook?.();
            this.removeRfcMenuCommitHook = null;
        },
        toggleRfcActionMenu(rfcId, trigger, focusLast = false) {
            if (this.openRfcActionMenu === rfcId) {
                this.closeRfcActionMenu(false);
                return;
            }
            this.openRfcActionMenuWithFocus(rfcId, trigger, focusLast);
        },
        openRfcActionMenuWithFocus(rfcId, trigger, focusLast = false) {
            this.rfcActionMenuTrigger = trigger;
            this.rfcActionMenuStyle = { top: '-9999px', left: '-9999px' };
            this.openRfcActionMenu = rfcId;
            this.$nextTick(() => {
                this.positionRfcActionMenu(rfcId);
                this.$nextTick(() => {
                    if (this.openRfcActionMenu !== rfcId) return;
                    this.focusRfcMenuEdge(focusLast);
                });
            });
        },
        positionRfcActionMenu(rfcId) {
            const panel = document.getElementById(`rfc-action-menu-${rfcId}`);
            const trigger = this.rfcActionMenuTrigger;
            if (!panel || !trigger) return;
            const margin = 8;
            const gap = 6;
            const triggerRect = trigger.getBoundingClientRect();
            const panelRect = panel.getBoundingClientRect();
            let left = triggerRect.right - panelRect.width;
            left = Math.max(margin, Math.min(left, window.innerWidth - panelRect.width - margin));
            let top = triggerRect.bottom + gap;
            if (top + panelRect.height > window.innerHeight - margin) {
                const above = triggerRect.top - gap - panelRect.height;
                top = above >= margin ? above : Math.max(margin, window.innerHeight - margin - panelRect.height);
            }
            this.rfcActionMenuStyle = {
                top: `${Math.max(margin, top)}px`,
                left: `${left}px`,
            };
        },
        closeRfcActionMenu(restoreFocus = false) {
            if (this.openRfcActionMenu === null) return;
            const trigger = this.rfcActionMenuTrigger;
            this.openRfcActionMenu = null;
            this.rfcActionMenuTrigger = null;
            this.rfcActionMenuStyle = { top: '-9999px', left: '-9999px' };
            if (restoreFocus && trigger?.isConnected) {
                this.$nextTick(() => trigger.focus({ preventScroll: true }));
            }
        },
        rfcMenuItems() {
            const panel = document.getElementById(`rfc-action-menu-${this.openRfcActionMenu}`);
            if (!panel) return [];
            return Array.from(panel.querySelectorAll('[role=menuitem]:not([disabled])'));
        },
        focusRfcMenuItem(direction) {
            const items = this.rfcMenuItems();
            if (!items.length) return;
            let index = items.indexOf(document.activeElement) + direction;
            if (index < 0) index = items.length - 1;
            if (index >= items.length) index = 0;
            items[index]?.focus({ preventScroll: true });
        },
        focusRfcMenuEdge(last = false) {
            const items = this.rfcMenuItems();
            if (!items.length) return;
            items[last ? items.length - 1 : 0]?.focus({ preventScroll: true });
        },
    }"
    x-on:click.window="if (openRfcActionMenu !== null && ! ($event.target instanceof Element && $event.target.closest('[data-rfc-action-trigger], [data-rfc-action-menu]'))) closeRfcActionMenu(false)"
    x-on:keydown.escape.window="if (openRfcActionMenu !== null) { $event.preventDefault(); closeRfcActionMenu(true); }"
    x-on:livewire:navigating.window="closeRfcActionMenu(false)"
    x-on:resize.window="closeRfcActionMenu(false)"
    x-on:scroll.window.capture="if (! ($event.target instanceof Element && $event.target.closest('[data-rfc-action-menu]'))) closeRfcActionMenu(false)">
    <div class="space-y-5 sm:space-y-6">
    @php
        $roleLabels = [
            'pemohon' => 'Pemohon',
            'admin' => 'Admin / Frontdesk',
            'release_team' => 'Tim Rilis',
            'change_manager' => 'Change Manager',
        ];

        $pageEyebrows = [
            'pemohon' => 'Pengajuan RFC',
            'release_team' => 'Penugasan RFC',
            'change_manager' => 'Manajemen RFC',
        ];

        $heroTitles = [
            'pemohon' => 'RFC Saya',
            'admin' => 'Daftar Permintaan Perubahan',
            'release_team' => 'Tugas Saya',
            'change_manager' => 'Daftar Permintaan Perubahan',
        ];

        $heroQuotes = [
            'pemohon' => 'Jadikan setiap perubahan sebagai langkah menuju layanan publik yang lebih baik.',
            'admin' => 'Kelola penerimaan dan verifikasi administrasi dokumen perubahan secara teliti dan cepat.',
            'release_team' => 'Kerjakan RFC yang ditugaskan dengan bukti pelaksanaan yang lengkap dan dapat diaudit.',
            'change_manager' => 'Kelola perubahan layanan TI secara aman, terukur, transparan, dan terdokumentasi.',
        ];

        $listTitles = [
            'pemohon' => 'Daftar RFC Saya',
            'admin' => 'Daftar Permintaan Perubahan (RFC)',
            'release_team' => 'Daftar Tugas',
            'change_manager' => 'Daftar Permintaan Perubahan (RFC)',
        ];

        $listDescriptions = [
            'pemohon' => 'Pantau status setiap usulan perubahan yang Anda ajukan.',
            'admin' => 'Pantau dan kelola seluruh usulan perubahan sistem informasi.',
            'release_team' => 'RFC yang ditugaskan kepada Anda beserta status pelaksanaannya.',
            'change_manager' => 'Pantau dan kelola seluruh usulan perubahan sistem informasi.',
        ];

        $formatFilterDate = static function (?string $value): ?string {
            if (blank($value)) {
                return null;
            }

            try {
                return \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $value)
                    ->locale('id')
                    ->translatedFormat('d M Y');
            } catch (\Throwable) {
                return $value;
            }
        };

        $filterChips = collect([
            filled($statusGroupFilter)
                ? ['property' => 'statusGroupFilter', 'label' => 'Grup', 'value' => $groups->get($statusGroupFilter, $statusGroupFilter)]
                : null,
            filled($statusFilter)
                ? [
                    'property' => 'statusFilter',
                    'label' => 'Status',
                    'value' => collect(explode(',', $statusFilter))
                        ->map(fn ($status) => trim($status))
                        ->filter()
                        ->map(fn ($status) => $statuses->get($status, $status))
                        ->implode(', '),
                ]
                : null,
            filled($categoryFilter)
                ? ['property' => 'categoryFilter', 'label' => 'Jenis', 'value' => $changeTypes[$categoryFilter] ?? $categoryFilter]
                : null,
            filled($applicationFilter)
                ? ['property' => 'applicationFilter', 'label' => 'Aplikasi', 'value' => $applications->firstWhere('id', (int) $applicationFilter)?->name ?? 'Aplikasi terpilih']
                : null,
            filled($opdFilter)
                ? ['property' => 'opdFilter', 'label' => 'Unit', 'value' => $opds->firstWhere('id', (int) $opdFilter)?->name ?? 'Unit terpilih']
                : null,
            filled($dateFrom)
                ? ['property' => 'dateFrom', 'label' => 'Dari', 'value' => $formatFilterDate($dateFrom)]
                : null,
            filled($dateTo)
                ? ['property' => 'dateTo', 'label' => 'Sampai', 'value' => $formatFilterDate($dateTo)]
                : null,
        ])->filter()->values();

        $activeFilterCount = $filterChips->count();
        $totalRfc = (int) ($stats['total'] ?? $rfcs->total());
        $statusPercent = fn (int $value): float => $totalRfc > 0 ? ($value / $totalRfc) * 100 : 0.0;
    @endphp

    {{-- Header halaman --}}
    <x-ui.page-header class="dashboard-rise" :eyebrow="$pageEyebrows[$roleView] ?? 'Manajemen Perubahan'"
        :title="$heroTitles[$roleView] ?? 'Daftar Permintaan Perubahan'"
        :description="$heroQuotes[$roleView] ?? $heroQuotes['change_manager']"
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                @if ($roleView === 'pemohon')
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M14 3v4a1 1 0 0 0 1 1h4M6 3h8l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M9 12h6M9 16h4" />
                @elseif ($roleView === 'release_team')
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M8.25 6.75h9M8.25 12h9M8.25 17.25h9M4.5 6.75h.008v.008H4.5V6.75Zm0 5.25h.008v.008H4.5V12Zm0 5.25h.008v.008H4.5v-.008Z" />
                @endif
            </svg>
        </x-slot:icon>

        @if ($roleView === 'pemohon')
            <x-slot:actions>
                <a href="{{ route('change-requests.create') }}" wire:navigate
                    class="group relative inline-flex items-center gap-2.5 overflow-hidden rounded-lg bg-gradient-to-br from-emerald-700 via-green-600 to-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-600/40 ring-1 ring-inset ring-white/25 transition duration-200 hover:-translate-y-0.5 hover:from-emerald-800 hover:via-green-700 hover:to-teal-700 hover:shadow-lg hover:shadow-emerald-600/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 active:translate-y-0">
                    <span class="pointer-events-none absolute inset-0 overflow-hidden rounded-lg" aria-hidden="true">
                        <span
                            class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/35 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full motion-reduce:transition-none"></span>
                    </span>
                    <span
                        class="relative grid h-7 w-7 shrink-0 place-items-center rounded-md bg-white/20 shadow-inner shadow-black/10">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                    </span>
                    <span class="relative">Ajukan RFC Baru</span>
                </a>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    {{-- Notifikasi status --}}
    @if ($statusMessage)
        <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-800 shadow-sm"
            role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor"
                viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <p class="flex-1 font-medium">{{ $statusMessage }}</p>
            <button type="button" wire:click="$set('statusMessage', '')" class="text-emerald-500 hover:text-emerald-700"
                aria-label="Tutup notifikasi">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    @endif

    {{-- Kartu statistik --}}
    @if ($roleView === 'pemohon')


        @php
            $pemohonStatusDistributionItems = collect([
                [
                    'key' => 'draft',
                    'label' => 'Draft',
                    'count' => (int) $stats['draft'],
                    'color' => 'bg-slate-400',
                    'order' => 1,
                ],
                [
                    'key' => 'in_process',
                    'label' => 'Dalam Proses',
                    'count' => (int) $stats['in_process'],
                    'color' => 'bg-blue-500',
                    'order' => 2,
                ],
                [
                    'key' => 'needs_revision',
                    'label' => 'Perlu Revisi',
                    'count' => (int) $stats['needs_revision'],
                    'color' => 'bg-violet-500',
                    'order' => 3,
                ],
                [
                    'key' => 'approved',
                    'label' => 'Disetujui',
                    'count' => (int) $stats['approved'],
                    'color' => 'bg-emerald-500',
                    'order' => 4,
                ],
                [
                    'key' => 'not_successful',
                    'label' => 'Belum Berhasil',
                    'count' => (int) $stats['not_successful'],
                    'color' => 'bg-orange-500',
                    'order' => 5,
                ],
                [
                    'key' => 'rejected',
                    'label' => 'Ditolak',
                    'count' => (int) $stats['rejected'],
                    'color' => 'bg-rose-500',
                    'order' => 6,
                ],
                [
                    'key' => 'cancelled',
                    'label' => 'Dibatalkan',
                    'count' => (int) $stats['cancelled'],
                    'color' => 'bg-slate-600',
                    'order' => 7,
                ],
            ])->sort(function (array $a, array $b): int {
                return ($a['count'] <=> $b['count'])
                    ?: ($a['order'] <=> $b['order']);
            })->values();

            $pemohonStatusDistributionTotal = $pemohonStatusDistributionItems->sum('count');

            $pemohonChangeTypeItems = collect([
                [
                    'key' => 'standard',
                    'label' => 'Standard',
                    'count' => (int) $stats['standard'],
                    'color' => 'bg-blue-500',
                    'order' => 1,
                ],
                [
                    'key' => 'normal',
                    'label' => 'Normal',
                    'count' => (int) $stats['normal'],
                    'color' => 'bg-violet-600',
                    'order' => 2,
                ],
                [
                    'key' => 'emergency',
                    'label' => 'Darurat (Emergency)',
                    'count' => (int) $stats['emergency'],
                    'color' => 'bg-amber-500',
                    'order' => 3,
                ],
            ])->sort(function (array $a, array $b): int {
                return ($a['count'] <=> $b['count'])
                    ?: ($a['order'] <=> $b['order']);
            })->values();

            $pemohonChangeTypeDistributionTotal = $pemohonChangeTypeItems->sum('count');
        @endphp

        <section class="dashboard-rise dashboard-rise-1 rounded-2xl border border-slate-200/80 bg-white px-5 py-5 shadow-sm sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">Distribusi RFC Saya</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Sebaran status dari seluruh RFC yang Anda ajukan</p>
                </div>

                <div class="flex items-baseline gap-2">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Total RFC</span>
                    <span class="text-2xl font-bold tracking-tight text-slate-800 tabular-nums">
                        {{ number_format((int) $stats['my_rfc'], 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <div class="relative mt-5" x-data="{ tooltipText: '' }">
                <div class="mb-2.5 flex items-center justify-between gap-3">
                    <h4 class="text-xs font-semibold text-slate-700">Berdasarkan Status</h4>
                    <span class="text-[10px] font-medium tabular-nums text-slate-400">
                        {{ number_format($pemohonStatusDistributionTotal, 0, ',', '.') }} RFC
                    </span>
                </div>

                @php
                    $distributionOffset = 0;
                @endphp

                <div class="relative flex h-5 w-full overflow-hidden rounded-full"
                    role="img" aria-label="Distribusi RFC Pemohon berdasarkan status">
                    @foreach ($pemohonStatusDistributionItems as $item)
                        @php
                            $segmentWidth = $pemohonStatusDistributionTotal > 0
                                ? ($item['count'] / $pemohonStatusDistributionTotal) * 100
                                : 0;
                        @endphp

                        @if ($segmentWidth > 0)
                            <div class="relative h-full shrink-0 {{ $item['color'] }} transition-all duration-500 {{ $distributionOffset <= 0 ? 'rounded-l-full' : '' }} {{ ($distributionOffset + $segmentWidth) >= 99.999 ? 'rounded-r-full' : '' }}"
                                data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($pemohonStatusDistributionTotal > 0 ? ($item['count'] / $pemohonStatusDistributionTotal) * 100 : 0, 1, '.', '') }}%)"
                                x-on:mouseenter="tooltipText = $el.dataset.tooltip"
                                x-on:mouseleave="tooltipText = ''"
                                style="width: {{ $segmentWidth }}%;">
                            </div>
                        @endif

                        @php
                            $distributionOffset += $segmentWidth;
                        @endphp
                    @endforeach
                </div>

                <div class="mt-2 flex min-h-5 items-center">
                    <div x-show="tooltipText" x-cloak x-transition.opacity.duration.100ms
                        class="pointer-events-none text-[11px] font-semibold whitespace-nowrap text-slate-600"
                        x-text="tooltipText"></div>
                </div>

                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach ($pemohonStatusDistributionItems as $item)
                        <div data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($pemohonStatusDistributionTotal > 0 ? ($item['count'] / $pemohonStatusDistributionTotal) * 100 : 0, 1, '.', '') }}%)"
                            x-on:mouseenter="tooltipText = $el.dataset.tooltip"
                            x-on:mouseleave="tooltipText = ''"
                            class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1.5">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $item['color'] }}"></span>
                            <span class="text-[11px] text-slate-500">{{ $item['label'] }}</span>
                            <span class="text-[11px] font-bold tabular-nums text-slate-700">
                                {{ number_format($item['count'], 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Distribusi berdasarkan jenis perubahan --}}
                <div class="relative mt-5 border-t border-slate-100 pt-4" x-data="{ tooltipText: '' }">

                    <div class="mb-2.5 flex items-center justify-between gap-3">
                        <h4 class="text-xs font-semibold text-slate-700">Berdasarkan Jenis Perubahan</h4>
                        <span class="text-[10px] font-medium tabular-nums text-slate-400">
                            {{ number_format($pemohonChangeTypeDistributionTotal, 0, ',', '.') }} RFC
                        </span>
                    </div>

                    @php
                        $distributionOffset = 0;
                    @endphp

                    <div class="relative flex h-5 w-full overflow-hidden rounded-full"
                        role="img" aria-label="Distribusi RFC Pemohon berdasarkan jenis perubahan">
                        @foreach ($pemohonChangeTypeItems as $item)
                            @php
                                $segmentWidth = $pemohonChangeTypeDistributionTotal > 0
                                    ? ($item['count'] / $pemohonChangeTypeDistributionTotal) * 100
                                    : 0;
                            @endphp

                            @if ($segmentWidth > 0)
                                <div class="relative h-full shrink-0 {{ $item['color'] }} transition-all duration-500 {{ $distributionOffset <= 0 ? 'rounded-l-full' : '' }} {{ ($distributionOffset + $segmentWidth) >= 99.999 ? 'rounded-r-full' : '' }}"
                                    data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($pemohonChangeTypeDistributionTotal > 0 ? ($item['count'] / $pemohonChangeTypeDistributionTotal) * 100 : 0, 1, '.', '') }}%)"
                                    x-on:mouseenter="tooltipText = $el.dataset.tooltip"
                                    x-on:mouseleave="tooltipText = ''"
                                    style="width: {{ $segmentWidth }}%;">
                                </div>
                            @endif

                            @php
                                $distributionOffset += $segmentWidth;
                            @endphp
                        @endforeach
                    </div>

                    <div class="mt-2 flex min-h-5 items-center">
                        <div x-show="tooltipText" x-cloak x-transition.opacity.duration.100ms
                            class="pointer-events-none text-[11px] font-semibold whitespace-nowrap text-slate-600"
                            x-text="tooltipText"></div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-3">
                        @foreach ($pemohonChangeTypeItems as $item)
                            <div data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($pemohonChangeTypeDistributionTotal > 0 ? ($item['count'] / $pemohonChangeTypeDistributionTotal) * 100 : 0, 1, '.', '') }}%)"
                                x-on:mouseenter="tooltipText = $el.dataset.tooltip"
                                x-on:mouseleave="tooltipText = ''"
                                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1.5">
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $item['color'] }}"></span>
                                <span class="text-[11px] text-slate-500">{{ $item['label'] }}</span>
                                <span class="text-[11px] font-bold tabular-nums text-slate-700">
                                    {{ number_format($item['count'], 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @elseif ($roleView === 'admin')
        <div
            class="dashboard-rise dashboard-rise-1 grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <a href="{{ route('change-requests.index') }}" class="block h-full">
                <x-dashboard.stat-card label="RFC Masuk" :value="$stats['incoming']"
                    hint="Lihat seluruh RFC" tone="blue" class="h-full">
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M3.75 7.5h16.5v9H3.75v-9Zm0 4.5h4.5l1.5 2.25h4.5l1.5-2.25h4.5" />
                        </svg>
                    </x-slot:icon>
                </x-dashboard.stat-card>
            </a>

            <x-dashboard.stat-card label="Perlu Revisi" :value="$stats['needs_revision']"
                hint="Dikembalikan ke pemohon" tone="amber">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M11.42 6.42a4.5 4.5 0 0 0 6.16 6.16l3.17 3.17a2.25 2.25 0 0 1-3.18 3.18l-3.17-3.17a4.5 4.5 0 0 1-6.16-6.16l2.12 2.12 3.18-3.18-2.12-2.12Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card label="Diteruskan" :value="$stats['forwarded']"
                hint="Sudah dibuatkan tiket change" tone="emerald">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="m9 5 7 7-7 7" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <button type="button" wire:click="$set('statusGroupFilter', 'not_successful')"
                class="block h-full rounded-2xl text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-amber-200 {{ $statusGroupFilter === 'not_successful' ? 'ring-2 ring-amber-400' : '' }}"
                aria-pressed="{{ $statusGroupFilter === 'not_successful' ? 'true' : 'false' }}">
                <x-dashboard.stat-card :label="\App\Enums\RfcStatus::groupLabel('not_successful')"
                    :value="$stats['not_successful']" hint="Pelaksanaan belum berhasil" tone="amber"
                    class="h-full">
                    <x-slot:icon>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                    </x-slot:icon>
                </x-dashboard.stat-card>
            </button>

            <x-dashboard.stat-card :label="\App\Enums\RfcStatus::groupLabel('rejected')" :value="$stats['rejected']"
                hint="Ditolak" tone="rose">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M9.75 9.75l4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>
        </div>
    @elseif ($roleView === 'release_team')
        @php
            $rfcBarTotal = (int) $stats['assigned'];

            $rfcStatusItems = collect([
                ['label' => 'Menunggu Dimulai', 'count' => (int) $stats['pending'], 'color' => 'bg-slate-400'],
                ['label' => 'Sedang Dikerjakan', 'count' => (int) $stats['in_progress'], 'color' => 'bg-indigo-500'],
                ['label' => 'Menunggu Evaluasi', 'count' => (int) $stats['waiting_evaluation'], 'color' => 'bg-amber-400'],
                ['label' => 'Ditutup', 'count' => (int) $stats['closed'], 'color' => 'bg-emerald-500'],
            ]);

            $rfcBarItems = $rfcStatusItems->filter(
                fn (array $item): bool => $item['count'] > 0
            )->values();
        @endphp

        <section class="dashboard-rise dashboard-rise-1 mt-4 rounded-2xl border border-slate-200/80 bg-white px-5 py-5 shadow-sm sm:px-6">
                        <div>
                <h3 class="text-sm font-semibold text-slate-800">Distribusi Status Pengerjaan</h3>
                <p class="mt-0.5 text-xs text-slate-500">Sebaran status RFC yang ditugaskan kepada Anda</p>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-[220px_minmax(0,1fr)] lg:items-stretch">
                <div class="flex flex-col justify-center rounded-xl border border-slate-200 bg-slate-50/70 px-5 py-5">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Total RFC</span>
                    <span class="mt-2 text-3xl font-bold tracking-tight text-slate-800 tabular-nums">{{ number_format($rfcBarTotal, 0, ',', '.') }}</span>
                    <span class="mt-1 text-xs text-slate-500">RFC ditugaskan kepada Anda</span>
                </div>
<div class="relative min-w-0" x-data="{ tooltipText: '' }">
                <div class="mb-2.5 flex items-center justify-between gap-3">
                    <h4 class="text-xs font-semibold text-slate-700">Berdasarkan Status</h4>

                </div>

                @php $distributionOffset = 0; @endphp
                <div class="relative flex h-5 w-full overflow-hidden rounded-full" role="img" aria-label="Distribusi status RFC Tim Rilis">
                    @foreach ($rfcBarItems as $item)
                        @php
                            $segmentWidth = $rfcBarTotal > 0 ? ($item['count'] / $rfcBarTotal) * 100 : 0;
                        @endphp
                        <div class="relative h-full shrink-0 {{ $item['color'] }} transition-all duration-500 {{ $distributionOffset <= 0 ? 'rounded-l-full' : '' }} {{ ($distributionOffset + $segmentWidth) >= 99.999 ? 'rounded-r-full' : '' }}"
                            data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($rfcBarTotal > 0 ? ($item['count'] / $rfcBarTotal) * 100 : 0, 1, '.', '') }}%)"
                            x-on:mouseenter="tooltipText = $el.dataset.tooltip"
                            x-on:mouseleave="tooltipText = ''"
                            style="width: {{ $segmentWidth }}%;">
                        </div>
                        @php $distributionOffset += $segmentWidth; @endphp
                    @endforeach
                </div>

                <div class="mt-2 flex min-h-5 items-center">
                    <div x-show="tooltipText" x-cloak x-transition.opacity.duration.100ms
                        class="pointer-events-none text-[11px] font-semibold whitespace-nowrap text-slate-600"
                        x-text="tooltipText"></div>
                </div>

                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach ($rfcStatusItems as $item)
                        <div data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($rfcBarTotal > 0 ? ($item['count'] / $rfcBarTotal) * 100 : 0, 1, '.', '') }}%)"
                            x-on:mouseenter="tooltipText = $el.dataset.tooltip"
                            x-on:mouseleave="tooltipText = ''"
                            class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1.5">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $item['color'] }}"></span>
                            <span class="text-[11px] text-slate-500">{{ $item['label'] }}</span>
                            <span class="text-[11px] font-bold tabular-nums text-slate-700">{{ number_format($item['count'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
                    </div>
</section>
    @else
        @php
            $statusDistributionItems = collect([
                [
                    'key' => 'pending_approval',
                    'label' => 'Menunggu Persetujuan',
                    'count' => (int) $stats['pending_approval'],
                    'color' => 'bg-blue-500',
                    'order' => 1,
                ],
                [
                    'key' => 'approved',
                    'label' => 'Disetujui',
                    'count' => (int) $stats['approved'],
                    'color' => 'bg-emerald-500',
                    'order' => 2,
                ],
                [
                    'key' => 'not_successful',
                    'label' => 'Belum Berhasil',
                    'count' => (int) $stats['not_successful'],
                    'color' => 'bg-amber-500',
                    'order' => 3,
                ],
                [
                    'key' => 'rejected',
                    'label' => 'Ditolak',
                    'count' => (int) $stats['rejected'],
                    'color' => 'bg-rose-500',
                    'order' => 4,
                ],
            ])->sort(function (array $a, array $b): int {
                return ($a['count'] <=> $b['count'])
                    ?: ($a['order'] <=> $b['order']);
            })->values();

            $changeTypeItems = collect([
                [
                    'key' => 'standard',
                    'label' => 'Standard',
                    'count' => (int) $stats['standard'],
                    'color' => 'bg-blue-500',
                    'order' => 1,
                ],
                [
                    'key' => 'normal',
                    'label' => 'Normal',
                    'count' => (int) $stats['normal'],
                    'color' => 'bg-violet-600',
                    'order' => 2,
                ],
                [
                    'key' => 'emergency',
                    'label' => 'Darurat (Emergency)',
                    'count' => (int) $stats['emergency'],
                    'color' => 'bg-amber-500',
                    'order' => 3,
                ],
            ])->sort(function (array $a, array $b): int {
                return ($a['count'] <=> $b['count'])
                    ?: ($a['order'] <=> $b['order']);
            })->values();

            $statusDistributionTotal = $statusDistributionItems->sum('count');
            $changeTypeDistributionTotal = $changeTypeItems->sum('count');
        @endphp

        <section class="dashboard-rise dashboard-rise-1 rounded-2xl border border-slate-200/80 bg-white px-5 py-5 shadow-sm sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800">Distribusi RFC</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Sebaran berdasarkan status dan jenis perubahan</p>
                </div>

                <div class="flex items-baseline gap-2">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Total RFC</span>
                    <span class="text-2xl font-bold tracking-tight text-slate-800 tabular-nums">
                        {{ number_format((int) $stats['total'], 0, ',', '.') }}
                    </span>
                </div>
            </div>

            {{-- Distribusi berdasarkan status --}}
            <div class="relative mt-5" x-data="{ tooltipText: '' }">

                <div class="mb-2.5 flex items-center justify-between gap-3">
                    <h4 class="text-xs font-semibold text-slate-700">Berdasarkan Status</h4>
                    <span class="text-[10px] font-medium tabular-nums text-slate-400">
                        {{ number_format($statusDistributionTotal, 0, ',', '.') }} RFC
                    </span>
                </div>

                @php
                    $distributionOffset = 0;
                @endphp

                <div class="relative flex h-5 w-full overflow-hidden rounded-full"
                    role="img" aria-label="Distribusi RFC berdasarkan status">
                    @foreach ($statusDistributionItems as $item)
                        @php
                            $segmentWidth = $statusDistributionTotal > 0
                                ? ($item['count'] / $statusDistributionTotal) * 100
                                : 0;
                        @endphp

                        <div class="relative h-full shrink-0 {{ $item['color'] }} transition-all duration-500 {{ $distributionOffset <= 0 ? 'rounded-l-full' : '' }} {{ ($distributionOffset + $segmentWidth) >= 99.999 ? 'rounded-r-full' : '' }}"
                            data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($statusDistributionTotal > 0 ? ($item['count'] / $statusDistributionTotal) * 100 : 0, 1, '.', '') }}%)"
                            x-on:mouseenter="tooltipText = $el.dataset.tooltip"
                            x-on:mouseleave="tooltipText = ''"
                            style="width: {{ $segmentWidth }}%;">
                        </div>

                        @php
                            $distributionOffset += $segmentWidth;
                        @endphp
                    @endforeach
                </div>

                <div class="mt-2 flex min-h-5 items-center">
                    <div x-show="tooltipText" x-cloak x-transition.opacity.duration.100ms
                        class="pointer-events-none text-[11px] font-semibold whitespace-nowrap text-slate-600"
                        x-text="tooltipText"></div>
                </div>

                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach ($statusDistributionItems as $item)
                        <div data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($statusDistributionTotal > 0 ? ($item['count'] / $statusDistributionTotal) * 100 : 0, 1, '.', '') }}%)"
                            x-on:mouseenter="tooltipText = $el.dataset.tooltip"
                            x-on:mouseleave="tooltipText = ''"
                            class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1.5">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $item['color'] }}"></span>
                            <span class="text-[11px] text-slate-500">{{ $item['label'] }}</span>
                            <span class="text-[11px] font-bold tabular-nums text-slate-700">
                                {{ number_format($item['count'], 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
            {{-- Distribusi berdasarkan jenis perubahan --}}
            <div class="relative mt-5 border-t border-slate-100 pt-4" x-data="{ tooltipText: '' }">

                <div class="mb-2.5 flex items-center justify-between gap-3">
                    <h4 class="text-xs font-semibold text-slate-700">Berdasarkan Jenis Perubahan</h4>
                    <span class="text-[10px] font-medium tabular-nums text-slate-400">
                        {{ number_format($changeTypeDistributionTotal, 0, ',', '.') }} RFC
                    </span>
                </div>

                @php
                    $distributionOffset = 0;
                @endphp
                <div class="relative flex h-5 w-full overflow-hidden rounded-full"
                    role="img" aria-label="Distribusi RFC berdasarkan jenis perubahan">
                    @foreach ($changeTypeItems as $item)
                        @php
                            $segmentWidth = $changeTypeDistributionTotal > 0
                                ? ($item['count'] / $changeTypeDistributionTotal) * 100
                                : 0;
                        @endphp

                        @if ($segmentWidth > 0)
                            <div class="absolute inset-y-0 {{ $item['color'] }} flex items-center justify-center transition-all duration-500 {{ $distributionOffset <= 0 ? 'rounded-l-full' : '' }} {{ ($distributionOffset + $segmentWidth) >= 99.999 ? 'rounded-r-full' : '' }}"
                                data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($changeTypeDistributionTotal > 0 ? ($item['count'] / $changeTypeDistributionTotal) * 100 : 0, 1, '.', '') }}%)" x-on:mouseenter="tooltipText = $el.dataset.tooltip" x-on:mouseleave="tooltipText = ''" style="left: {{ $distributionOffset }}%; width: {{ $segmentWidth }}%;">
                            </div>
                        @endif

                        @php
                            $distributionOffset += $segmentWidth;
                        @endphp
                    @endforeach
                </div>

                <div class="mt-2 flex min-h-5 items-center">
                    <div x-show="tooltipText" x-cloak x-transition.opacity.duration.100ms
                        class="pointer-events-none text-[11px] font-semibold whitespace-nowrap text-slate-600"
                        x-text="tooltipText"></div>
                </div>

                <div class="mt-3 flex flex-wrap gap-3">
                    @foreach ($changeTypeItems as $item)
                        <div data-tooltip="{{ $item['label'] }}: {{ number_format($item['count'], 0, ',', '.') }} RFC ({{ number_format($changeTypeDistributionTotal > 0 ? ($item['count'] / $changeTypeDistributionTotal) * 100 : 0, 1, '.', '') }}%)" x-on:mouseenter="tooltipText = $el.dataset.tooltip" x-on:mouseleave="tooltipText = ''" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1.5">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $item['color'] }}"></span>
                            <span class="text-[11px] text-slate-500">{{ $item['label'] }}</span>
                            <span class="text-[11px] font-bold tabular-nums text-slate-700">
                                {{ number_format($item['count'], 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>    @endif

    {{-- Panel daftar RFC --}}
    <x-dashboard.panel class="dashboard-rise dashboard-rise-2" id="daftar-rfc"
        :title="$listTitles[$roleView] ?? 'Daftar Permintaan Perubahan (RFC)'"
        :description="$listDescriptions[$roleView] ?? $listDescriptions['change_manager']">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M8.25 6.75h9M8.25 12h9M8.25 17.25h9M4.5 6.75h.008v.008H4.5V6.75Zm0 5.25h.008v.008H4.5V12Zm0 5.25h.008v.008H4.5v-.008Z" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <div class="flex flex-nowrap items-center justify-center gap-2">
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                        </svg>
                    </span>
                    <input wire:model.live.debounce.300ms="search" type="text" aria-label="Cari RFC"
                        placeholder="Cari No. RFC / Judul..."
                        class="h-9 w-56 rounded-xl border border-slate-200 bg-slate-50/70 pl-9 pr-8 text-xs text-slate-700 placeholder:text-slate-400 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100 sm:w-64">
                    @if (filled($search))
                        <button type="button" wire:click="$set('search', '')"
                            class="absolute right-2 top-1/2 grid h-5 w-5 -translate-y-1/2 place-items-center rounded-full text-slate-400 transition hover:bg-slate-200 hover:text-slate-600"
                            aria-label="Bersihkan pencarian">
                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @endif
                </div>

                @if ($roleView === 'change_manager')
                    @can('exportList', \App\Models\ChangeRequest::class)
                        <details class="relative">
                            <summary
                                class="flex cursor-pointer list-none items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-blue-300 hover:text-blue-700 [&::-webkit-details-marker]:hidden">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Ekspor
                            </summary>
                            <div
                                class="absolute right-0 z-30 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                                <p class="px-2 pb-2 text-[10px] leading-relaxed text-slate-500">
                                    Mengikuti filter yang sedang aktif.
                                </p>
                                <button type="button" wire:click="export('xlsx')"
                                    class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    <svg class="h-4 w-4 text-emerald-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M14 3v4a1 1 0 0 0 1 1h4M6 3h8l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M9 13h6M9 17h6" />
                                    </svg>
                                    Excel (.xlsx)
                                </button>
                                <button type="button" wire:click="export('csv')"
                                    class="flex w-full flex-col items-start gap-0.5 rounded-lg px-2 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    <span class="flex items-center gap-2">
                                        <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                d="M7.5 3h9M7.5 21h9M4.5 8.25v7.5M19.5 8.25v7.5M8.25 8.25v7.5M15.75 8.25v7.5" />
                                        </svg>
                                        CSV (.csv)
                                    </span>
                                    <span class="pl-6 text-[10px] font-normal text-slate-400">Pemisah titik koma,
                                        cocok untuk Excel Indonesia.</span>
                                </button>
                            </div>
                        </details>
                    @endcan
                @endif
            </div>
        </x-slot:actions>

        {{-- Filter lanjutan --}}
        <div class="border-b border-slate-100 bg-slate-50/60"
            x-data="{ filtersOpen: {{ $activeFilterCount > 0 ? 'true' : 'false' }} }">
            <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" x-on:click="filtersOpen = !filtersOpen" x-bind:aria-expanded="filtersOpen"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M4 6h16M7 12h10M10 18h4" />
                        </svg>
                        Filter lanjutan
                        @if ($activeFilterCount > 0)
                            <span
                                class="rounded-full bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-700">{{ $activeFilterCount }}</span>
                        @endif
                        <svg class="h-3.5 w-3.5 transition-transform" x-bind:class="filtersOpen ? 'rotate-180' : ''"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    @foreach ($filterChips as $chip)
                        <button type="button" wire:click="$set('{{ $chip['property'] }}', '')"
                            wire:key="filter-chip-{{ $chip['property'] }}"
                            class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-blue-800 shadow-sm transition hover:border-blue-300 hover:bg-blue-50"
                            title="Hapus filter {{ $chip['label'] }}">
                            <span class="font-bold uppercase tracking-wide text-blue-500">{{ $chip['label'] }}</span>
                            <span class="max-w-[9rem] truncate">{{ $chip['value'] }}</span>
                            <svg class="h-3 w-3 text-blue-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" wire:click="resetFilters"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-blue-300 hover:text-blue-700">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v6h6M20 20v-6h-6M20 9A8 8 0 0 0 5.3 5.3L4 10m16 4-1.3 4.7A8 8 0 0 1 4 15" />
                        </svg>
                        Reset filter
                    </button>
                </div>
            </div>

            <div x-show="filtersOpen" x-cloak x-transition.opacity.duration.150ms
                class="border-t border-slate-100 px-5 py-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-7">
                    <div>
                        <label for="filter-status-group"
                            class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Grup
                            Status</label>
                        <select id="filter-status-group" wire:model.live="statusGroupFilter"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                            <option value="">Semua grup</option>
                            @foreach ($groups as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-status"
                            class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</label>
                        <select id="filter-status" wire:model.live="statusFilter"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                            <option value="">Semua status</option>
                            @if (str_contains($statusFilter, ','))
                                <option value="{{ $statusFilter }}">
                                    {{ collect(explode(',', $statusFilter))->map(fn ($value) => $statuses[$value] ?? $value)->implode(', ') }}
                                </option>
                            @endif
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-change-type"
                            class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Jenis
                            Perubahan</label>
                        <select id="filter-change-type" wire:model.live="categoryFilter"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                            <option value="">Semua jenis</option>
                            @foreach ($changeTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="filter-application"
                            class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Aplikasi</label>
                        <select id="filter-application" wire:model.live="applicationFilter"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                            <option value="">Semua aplikasi</option>
                            @foreach ($applications as $application)
                                <option value="{{ $application->id }}">{{ $application->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if (! in_array($roleView, ['pemohon', 'release_team'], true))
                        <div>
                            <label for="filter-opd"
                                class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Unit
                                Kerja Pemohon</label>
                            <select id="filter-opd" wire:model.live="opdFilter"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                                <option value="">Semua unit</option>
                                <x-opd-option-groups :opds="$opds" />
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="filter-date-from"
                            class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dari
                            Tanggal</label>
                        <input id="filter-date-from" type="date" wire:model.live="dateFrom"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                    </div>

                    <div>
                        <label for="filter-date-to"
                            class="mb-1 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Sampai
                            Tanggal</label>
                        <input id="filter-date-to" type="date" wire:model.live="dateTo"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                    </div>
                </div>

                @error('dateFrom')
                    <p class="mt-2 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
                @error('dateTo')
                    <p class="mt-2 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Tabel RFC --}}
        <div class="overflow-x-auto transition-opacity duration-200" wire:loading.class="opacity-60">
            <table class="rfc-responsive-table w-full min-w-[1080px] text-left text-xs text-slate-600">
                <caption class="sr-only">Daftar permintaan perubahan (RFC)</caption>
                <thead class="border-b border-slate-100 bg-slate-50/80 text-[10px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-semibold">No. RFC</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Judul Perubahan</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Pemohon</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Tanggal</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3.5 text-left font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100/80">
                    @forelse($rfcs as $rfc)
                        @php
                            $statusVal = \App\Enums\RfcStatus::fromValue($rfc->status);
                            $requester = $rfc->submittedBy;
                            $requesterInitials = collect(explode(' ', trim((string) $requester?->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('');
                            $canUpdateRfc = $roleView === 'pemohon'
                                && (bool) auth()->user()?->can('update', $rfc);
                            $canDeleteRfc = $roleView === 'pemohon'
                                && (bool) auth()->user()?->can('delete', $rfc);
                            $hasRfcActionMenu = $roleView === 'pemohon'
                                && (($statusVal === \App\Enums\RfcStatus::DRAFT && ($canUpdateRfc || $canDeleteRfc))
                                    || ($statusVal === \App\Enums\RfcStatus::NEEDS_REVISION && $canUpdateRfc));
                        @endphp
                        <tr wire:key="rfc-row-{{ $rfc->id }}"
                            class="group transition-colors duration-200 hover:bg-blue-50/40">
                            <td data-label="No. RFC" class="whitespace-nowrap px-5 py-4 align-top">
                                <span
                                    class="inline-flex items-center rounded-lg border border-blue-100 bg-blue-50 px-2 py-1 text-[11px] font-bold text-blue-800">
                                    {{ $rfc->displayIdentifier() }}
                                </span>
                            </td>
                            <td data-label="Judul Perubahan" class="max-w-[340px] px-5 py-4 align-top">
                                <p class="line-clamp-2 font-semibold leading-snug text-slate-800">{{ $rfc->title }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <x-category-badge :kategori="$rfc->change_type" size="sm" />
                                    @if (filled($rfc->application?->name))
                                        <span
                                            class="inline-flex max-w-[12rem] items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                            <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="1.8"
                                                    d="M3.75 5.25h6l1.5 2.25h9v11.25H3.75V5.25Z" />
                                            </svg>
                                            <span class="truncate">{{ $rfc->application->name }}</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Pemohon" class="px-5 py-4 align-top">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-gradient-to-br from-blue-500 to-sky-500 text-[10px] font-bold uppercase text-white shadow-sm"
                                        aria-hidden="true">{{ $requesterInitials ?: '?' }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-700">
                                            {{ $requester?->name ?? '-' }}</p>
                                        @if (filled($requester?->opd?->name))
                                            <p class="mt-0.5 truncate text-[11px] text-slate-400">
                                                {{ $requester->opd->name }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td data-label="Tanggal" class="whitespace-nowrap px-5 py-4 align-top">
                                <p class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M6.75 3v2.25M17.25 3v2.25M3.75 8.25h16.5M5.25 5.25h13.5A1.5 1.5 0 0 1 20.25 6.75v12A1.5 1.5 0 0 1 18.75 20.25H5.25a1.5 1.5 0 0 1-1.5-1.5v-12a1.5 1.5 0 0 1 1.5-1.5Z" />
                                    </svg>
                                    {{ $rfc->created_at?->copy()->locale('id')->translatedFormat('d M Y') }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-400">
                                    {{ $rfc->created_at?->copy()->locale('id')->diffForHumans() }}
                                </p>
                            </td>
                            <td data-label="Status" class="px-5 py-4 align-top">
                                <x-status-badge :status="$rfc->status" :tone="$rfc->displayStatusTone()" :label="$rfc->displayStatusLabel()" />
                                @if ($roleView === 'pemohon'
                                    && $statusVal === \App\Enums\RfcStatus::CLOSED
                                    && ! $rfc->satisfaction_exists)
                                    <span
                                        class="mt-1 inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                        Belum dinilai
                                    </span>
                                @endif
                            </td>
                            <td data-label="Aksi" class="whitespace-nowrap px-5 py-4 align-top text-left">
                                <div class="flex flex-nowrap items-center justify-start gap-2 whitespace-nowrap">
                                    <a href="{{ route('change-requests.show', $rfc) }}"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-blue-300 hover:text-blue-700">
                                        Detail
                                    </a>

                                    @if ($hasRfcActionMenu)
                                        <button type="button"
                                            id="rfc-action-trigger-{{ $rfc->id }}"
                                            data-rfc-action-trigger
                                            x-on:click="toggleRfcActionMenu({{ $rfc->id }}, $el)"
                                            x-on:keydown.arrow-down.prevent="openRfcActionMenuWithFocus({{ $rfc->id }}, $el)"
                                            x-on:keydown.arrow-up.prevent="openRfcActionMenuWithFocus({{ $rfc->id }}, $el, true)"
                                            aria-label="Aksi lainnya untuk {{ $rfc->displayIdentifier() }}"
                                            aria-haspopup="menu"
                                            aria-controls="rfc-action-menu-{{ $rfc->id }}"
                                            x-bind:aria-expanded="openRfcActionMenu === {{ $rfc->id }} ? 'true' : 'false'"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-base font-bold leading-none text-slate-600 shadow-sm transition hover:border-blue-300 hover:bg-slate-50 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-1">
                                            <span aria-hidden="true">&#8943;</span>
                                        </button>
                                    @endif

                                    {{-- Aksi Change Manager --}}
                                    @if ($roleView === 'change_manager'
                                        && in_array($statusVal, [\App\Enums\RfcStatus::SUBMITTED, \App\Enums\RfcStatus::RETURNED_TO_VERIFIER, \App\Enums\RfcStatus::TICKET_CREATED], true))
                                        @can('recordDecision', $rfc)
                                            <a href="{{ route('change-requests.cm-review', $rfc) }}"
                                                class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                                                Tinjau &amp; Putuskan
                                            </a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8">
                                <x-dashboard.empty-state title="Belum ada RFC yang cocok"
                                    description="Belum ada dokumen RFC yang cocok dengan filter yang dipilih." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer daftar --}}
        <div
            class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-[11px] text-slate-500">
                @if ($rfcs->total() > 0)
                    Menampilkan
                    <span class="font-semibold text-slate-700">{{ $rfcs->firstItem() }}–{{ $rfcs->lastItem() }}</span>
                    dari <span class="font-semibold text-slate-700">{{ $rfcs->total() }}</span> RFC
                @else
                    Tidak ada RFC untuk ditampilkan
                @endif
            </p>

            <div class="min-w-0 max-w-full">
                {{ $rfcs->links(data: ['showSummary' => false]) }}
            </div>
        </div>
    </x-dashboard.panel>
    </div>

    @if ($roleView === 'pemohon')
        @foreach ($rfcs as $rfc)
            @php
                $statusVal = \App\Enums\RfcStatus::fromValue($rfc->status);
                $canUpdateRfc = (bool) auth()->user()?->can('update', $rfc);
                $canDeleteRfc = (bool) auth()->user()?->can('delete', $rfc);
                $hasRfcActionMenu = ($statusVal === \App\Enums\RfcStatus::DRAFT && ($canUpdateRfc || $canDeleteRfc))
                    || ($statusVal === \App\Enums\RfcStatus::NEEDS_REVISION && $canUpdateRfc);
            @endphp

            @if ($hasRfcActionMenu)
                <div id="rfc-action-menu-{{ $rfc->id }}"
                    wire:key="rfc-action-menu-{{ $rfc->id }}"
                    data-rfc-action-menu
                    x-show="openRfcActionMenu === {{ $rfc->id }}"
                    x-cloak
                    x-bind:style="rfcActionMenuStyle"
                    role="menu"
                    aria-labelledby="rfc-action-trigger-{{ $rfc->id }}"
                    x-on:keydown.arrow-down.prevent="focusRfcMenuItem(1)"
                    x-on:keydown.arrow-up.prevent="focusRfcMenuItem(-1)"
                    x-on:keydown.home.prevent="focusRfcMenuEdge(false)"
                    x-on:keydown.end.prevent="focusRfcMenuEdge(true)"
                    x-on:keydown.tab.prevent="closeRfcActionMenu(true)"
                    class="fixed z-[60] max-h-[calc(100dvh-1rem)] w-40 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl shadow-slate-900/10">
                    @if ($statusVal === \App\Enums\RfcStatus::DRAFT && $canUpdateRfc)
                        <a href="{{ route('change-requests.edit', $rfc) }}"
                            role="menuitem"
                            x-on:click="closeRfcActionMenu(false)"
                            class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-slate-900 focus:bg-slate-50 focus:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500">
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                            </svg>
                            <span>Edit</span>
                        </a>
                    @elseif ($statusVal === \App\Enums\RfcStatus::NEEDS_REVISION && $canUpdateRfc)
                        <a href="{{ route('change-requests.edit', $rfc) }}"
                            role="menuitem"
                            x-on:click="closeRfcActionMenu(false)"
                            class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-slate-900 focus:bg-slate-50 focus:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-blue-500">
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                            </svg>
                            <span>Revisi</span>
                        </a>
                    @endif

                    @if ($statusVal === \App\Enums\RfcStatus::DRAFT && $canUpdateRfc && $canDeleteRfc)
                        <div role="separator" class="my-1 h-px bg-slate-100"></div>
                    @endif

                    @if ($statusVal === \App\Enums\RfcStatus::DRAFT && $canDeleteRfc)
                        <livewire:change-requests.delete-rfc :rfc="$rfc" variant="menu"
                            :key="'delete-rfc-' . $rfc->id" />
                    @endif
                </div>
            @endif
        @endforeach
    @endif
</div>
