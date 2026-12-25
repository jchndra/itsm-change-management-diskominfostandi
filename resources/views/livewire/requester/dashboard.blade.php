<div class="space-y-5 sm:space-y-6">

    {{-- Banner sambutan --}}
    <x-dashboard.hero-banner class="dashboard-rise" title="Dashboard Pemohon"
        description="Pantau dan kelola permintaan perubahan layanan TI Anda." :user-name="auth()->user()->name"
        role-label="Pemohon" :show-meta="false" :show-location-badge="false" :banners="$dashboardBanners" />

    @if ($statusMessage)
        <x-ui.alert tone="success" dismiss="$set('statusMessage', '')">
            <span class="font-medium">{{ $statusMessage }}</span>
        </x-ui.alert>
    @endif

    {{-- Dokumen pendukung RFC --}}
    <x-dashboard.panel id="dokumen-rfc" title="Form RFC & Pedoman Manajemen Risiko"
        description="Dokumen resmi untuk membantu pengisian formulir RFC serta analisis dampak dan risiko perubahan.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M7 3h7l4 4v5M7 3H5.75A1.75 1.75 0 0 0 4 4.75v14.5C4 20.22 4.78 21 5.75 21h7.5c.97 0 1.75-.78 1.75-1.75V15M14 3v4a1 1 0 0 0 1 1h4M12 14h6m-6 3h4" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <span
                class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[11px] font-bold text-emerald-700 shadow-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                {{ collect($rfcDocuments)->sum(fn (array $document): int => count($document['downloads'])) }} dokumen PDF
            </span>
        </x-slot:actions>

        <div class="p-5"
            x-data="{
                previewOpen: false,
                previewUrl: '',
                previewTitle: '',
                previewDownloadUrl: '',
                openPreview(url, title, downloadUrl) {
                    this.previewUrl = url;
                    this.previewTitle = title;
                    this.previewDownloadUrl = downloadUrl;
                    this.previewOpen = true;
                },
                closePreview() {
                    this.previewOpen = false;
                },
            }"
            x-on:keydown.escape.window="closePreview()"
            x-effect="document.body.style.overflow = previewOpen ? 'hidden' : ''">
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($rfcDocuments as $document)
                    @php
                        $sizeInKb = $document['size'] !== null ? $document['size'] / 1024 : null;
                        $sizeLabel = match (true) {
                            $sizeInKb === null => null,
                            $sizeInKb >= 1024 => number_format($sizeInKb / 1024, 1, ',', '.') . ' MB',
                            default => number_format($sizeInKb, 0, ',', '.') . ' KB',
                        };
                    @endphp

                    <article
                        class="flex h-full flex-col rounded-xl border border-slate-200 bg-gradient-to-br from-white to-slate-50/70 p-5 shadow-sm">
                        <div class="flex items-start gap-3">
                            <span
                                class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-rose-50 to-amber-50 text-rose-600 ring-1 ring-rose-100">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                        d="M14 3v4a1 1 0 0 0 1 1h4M6 3h8l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                        d="M9 13h6M9 17h4" />
                                </svg>
                            </span>

                            <div class="min-w-0">
                                <h3 class="text-sm font-bold leading-snug text-slate-900">{{ $document['title'] }}</h3>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-flex rounded-full border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-600">
                                        {{ $document['format'] }}
                                    </span>
                                    @if ($sizeLabel)
                                        <span class="text-[10px] font-medium text-slate-400">{{ $sizeLabel }}</span>
                                    @endif
                                    @if ($document['status'])
                                    <span
                                        class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                        {{ $document['status'] }}
                                    </span>
                                @endif
                                </div>
                            </div>
                        </div>

                        <p class="mt-3 flex-1 text-[12px] leading-relaxed text-slate-500">{{ $document['description'] }}</p>

                        <div class="mt-4 space-y-2">
                            @foreach ($document['downloads'] as $download)
                                @if ($download['available'])
                                    <div class="flex items-stretch gap-2">
                                        <button type="button"
                                            x-on:click="openPreview($el.dataset.previewUrl, $el.dataset.previewTitle, $el.dataset.downloadUrl)"
                                            data-preview-url="{{ $download['preview_url'] }}"
                                            data-preview-title="{{ $document['title'] }}"
                                            data-download-url="{{ $download['download_url'] }}"
                                            aria-label="Lihat {{ $download['download_name'] }}"
                                            class="group relative inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-gradient-to-br from-blue-700 via-blue-600 to-sky-700 px-3.5 py-2.5 text-xs font-bold text-white shadow-md shadow-blue-600/40 ring-1 ring-inset ring-white/25 transition duration-200 hover:-translate-y-0.5 hover:from-blue-800 hover:via-blue-700 hover:to-sky-800 hover:shadow-lg hover:shadow-blue-600/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 active:translate-y-0">
                                            <span class="pointer-events-none absolute inset-0 overflow-hidden rounded-lg"
                                                aria-hidden="true">
                                                <span
                                                    class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/35 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full motion-reduce:transition-none"></span>
                                            </span>
                                            <span
                                                class="relative grid h-5 w-5 shrink-0 place-items-center rounded-md bg-white/20 shadow-inner shadow-black/10">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                        d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                        d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                </svg>
                                            </span>
                                            <span class="relative">Lihat</span>
                                        </button>

                                        <a href="{{ $download['download_url'] }}"
                                            class="group relative inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-gradient-to-br from-blue-700 via-blue-600 to-sky-700 px-4 py-2.5 text-center text-xs font-bold text-white shadow-md shadow-blue-600/40 ring-1 ring-inset ring-white/25 transition duration-200 hover:-translate-y-0.5 hover:from-blue-800 hover:via-blue-700 hover:to-sky-800 hover:shadow-lg hover:shadow-blue-600/50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 active:translate-y-0"
                                            aria-label="{{ $download['label'] }} - {{ $document['title'] }}">
                                            <span class="pointer-events-none absolute inset-0 overflow-hidden rounded-lg"
                                                aria-hidden="true">
                                                <span
                                                    class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/35 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full motion-reduce:transition-none"></span>
                                            </span>
                                            <span
                                                class="relative grid h-5 w-5 shrink-0 place-items-center rounded-md bg-white/20 shadow-inner shadow-black/10">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14" />
                                                </svg>
                                            </span>
                                            {{ $download['label'] }}
                                        </a>
                                    </div>
                                @else
                                    <button type="button" disabled
                                        class="inline-flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg border border-slate-200 bg-slate-100 px-4 py-2.5 text-xs font-semibold text-slate-400"
                                        aria-label="{{ $download['label'] }} belum tersedia">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14" />
                                        </svg>
                                        Dokumen belum tersedia
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Pratinjau dokumen PDF --}}
            <template x-teleport="body">
                <div x-show="previewOpen" x-cloak x-transition.opacity.duration.150ms
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm sm:p-4"
                    role="dialog" aria-modal="true" aria-labelledby="rfc-document-preview-title"
                    x-on:click.self="closePreview()">
                    <div
                        class="flex h-full w-full flex-col overflow-hidden bg-white shadow-2xl sm:h-auto sm:max-h-[90vh] sm:max-w-5xl sm:rounded-2xl">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                            <span
                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                        d="M14 3v4a1 1 0 0 0 1 1h4M6 3h8l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                        d="M9 13h6M9 17h4" />
                                </svg>
                            </span>

                            <div class="min-w-0 flex-1">
                                <p id="rfc-document-preview-title" class="truncate text-sm font-semibold text-slate-800"
                                    x-text="previewTitle"></p>
                                <p class="text-[11px] text-slate-400">Pratinjau dokumen PDF</p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <a :href="previewUrl" target="_blank" rel="noopener"
                                    class="hidden rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 sm:inline-flex">
                                    Buka di tab baru
                                </a>
                                <a :href="previewDownloadUrl"
                                    class="inline-flex rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-blue-700">
                                    Unduh
                                </a>
                                <button type="button" x-on:click="closePreview()"
                                    aria-label="Tutup pratinjau dokumen"
                                    class="grid h-8 w-8 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="min-h-0 flex-1 bg-slate-100 sm:flex-none">
                            <template x-if="previewOpen">
                                <iframe :src="previewUrl" :title="'Pratinjau ' + previewTitle"
                                    class="h-[calc(100dvh-4.25rem)] w-full sm:h-[75vh]"></iframe>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </x-dashboard.panel>

    {{-- Kartu statistik --}}
    @php
        $cards = [
            [
                'label' => \App\Enums\RfcStatus::groupLabel('draft'),
                'url' => route('change-requests.index', ['grup' => 'draft']) . '#daftar-rfc',
                'value' => $stats['draft'],
                'hint' => 'RFC dalam draft',
                'wrapper' => 'border-slate-200/90 bg-gradient-to-br from-white via-slate-50 to-blue-50/80 hover:border-blue-200',
                'accent' => 'from-slate-400 via-blue-400 to-sky-400',
                'blob' => 'bg-blue-200/50',
                'icon' => 'bg-gradient-to-br from-slate-600 to-blue-600 text-white shadow-blue-500/30 ring-white/50',
                'path' => 'M14 3v4a1 1 0 0 0 1 1h4M6 3h8l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2ZM9 12h6M9 16h4',
                'valueColor' => 'text-slate-900',
                'chevron' => 'text-slate-400 group-hover:text-blue-600',
            ],
            [
                'label' => \App\Enums\RfcStatus::groupLabel('in_process'),
                'url' => route('change-requests.index', ['grup' => 'in_process']) . '#daftar-rfc',
                'value' => $stats['in_process'],
                'hint' => 'Menunggu tindak lanjut',
                'wrapper' => 'border-blue-200/90 bg-gradient-to-br from-white via-blue-50 to-sky-100/70 hover:border-blue-300',
                'accent' => 'from-blue-500 via-sky-400 to-cyan-400',
                'blob' => 'bg-sky-200/60',
                'icon' => 'bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-blue-500/35 ring-white/50',
                'path' => 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                'valueColor' => 'text-blue-950',
                'chevron' => 'text-blue-400 group-hover:text-blue-700',
            ],
            [
                'label' => \App\Enums\RfcStatus::groupLabel('needs_revision'),
                'url' => route('change-requests.index', ['grup' => 'needs_revision']) . '#daftar-rfc',
                'value' => $stats['needs_revision'],
                'hint' => 'Perlu diperbaiki pemohon',
                'wrapper' => 'border-amber-200/90 bg-gradient-to-br from-white via-amber-50 to-orange-100/70 hover:border-amber-300',
                'accent' => 'from-amber-400 via-orange-400 to-yellow-400',
                'blob' => 'bg-amber-200/60',
                'icon' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-amber-500/35 ring-white/50',
                'path' => 'M12 9v4m0 4h.01M10.34 3.94l-8.4 14.53A1.5 1.5 0 0 0 3.23 21h17.54a1.5 1.5 0 0 0 1.3-2.53l-8.4-14.53a1.5 1.5 0 0 0-2.6 0Z',
                'valueColor' => 'text-amber-950',
                'chevron' => 'text-amber-400 group-hover:text-amber-700',
            ],
            [
                'label' => \App\Enums\RfcStatus::groupLabel('approved'),
                'url' => route('change-requests.index', ['grup' => 'approved']) . '#daftar-rfc',
                'value' => $stats['approved'],
                'hint' => 'Telah disetujui',
                'wrapper' => 'border-emerald-200/90 bg-gradient-to-br from-white via-emerald-50 to-teal-100/70 hover:border-emerald-300',
                'accent' => 'from-emerald-500 via-teal-400 to-green-400',
                'blob' => 'bg-emerald-200/60',
                'icon' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-500/35 ring-white/50',
                'path' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                'valueColor' => 'text-emerald-950',
                'chevron' => 'text-emerald-400 group-hover:text-emerald-700',
            ],
            [
                'label' => \App\Enums\RfcStatus::groupLabel('not_successful'),
                'url' => route('change-requests.index', ['grup' => 'not_successful']) . '#daftar-rfc',
                'value' => $stats['not_successful'],
                'hint' => 'Pelaksanaan belum berhasil',
                'wrapper' => 'border-orange-200/90 bg-gradient-to-br from-white via-orange-50 to-amber-100/70 hover:border-orange-300',
                'accent' => 'from-orange-500 via-amber-400 to-yellow-400',
                'blob' => 'bg-orange-200/60',
                'icon' => 'bg-gradient-to-br from-orange-500 to-amber-500 text-white shadow-orange-500/35 ring-white/50',
                'path' => 'M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z',
                'valueColor' => 'text-orange-950',
                'chevron' => 'text-orange-400 group-hover:text-orange-700',
            ],
            [
                'label' => 'Ditolak',
                'url' => route('change-requests.index', ['grup' => 'rejected']) . '#daftar-rfc',
                'value' => $stats['rejected'],
                'hint' => 'Ditolak',
                'wrapper' => 'border-rose-200/90 bg-gradient-to-br from-white via-rose-50 to-red-100/70 hover:border-rose-300',
                'accent' => 'from-rose-500 via-red-400 to-pink-400',
                'blob' => 'bg-rose-200/60',
                'icon' => 'bg-gradient-to-br from-rose-600 to-red-500 text-white shadow-rose-500/35 ring-white/50',
                'path' => 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                'valueColor' => 'text-rose-950',
                'chevron' => 'text-rose-400 group-hover:text-rose-700',
            ],
        ];
    @endphp


    <div
        class="dashboard-rise dashboard-rise-1 relative"
        x-data="{
            paused: false,
            currentPosition: 2,
            totalCards: {{ count($cards) }},
            pushBy: null,
            stopLoop: null,

            destroy() {
                if (this.stopLoop) this.stopLoop();
            },

            scroll(direction) {
                if (this.pushBy) this.pushBy(direction);
            },

            start() {
                const viewport = this.$refs.viewport;
                const track = this.$refs.track;
                const group = this.$refs.firstGroup;
                const cards = Array.from(track.querySelectorAll('[data-focus-card]'));
                if (cards.length === 0) return;

                const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const dpr = window.devicePixelRatio || 1;
                const MAX_SCALE = 1.2;

                let loop = 0, pitch = 0, cardW = 0, viewW = 0, maxScale = MAX_SCALE;
                let offset = 0, pending = 0, velocity = 1;
                let last = 0, raf = 0, ready = false;
                const applied = new Array(cards.length).fill(-1);
                let motionStart = 0, motionFrom = 0, motionDistance = 0;
                let motionDuration = 1150, holdUntil = 0;
                let isMoving = false, hasStarted = false, pauseStarted = 0;
                let needsMeasure = false;

                const measure = () => {
                    const previousLoop = loop;
                    const previousPitch = pitch;
                    const previousCardWidth = cardW;
                    const previousViewWidth = viewW;
                    const previousMaxScale = maxScale;

                    const styles = window.getComputedStyle(viewport);
                    const paddingX = (parseFloat(styles.paddingLeft) || 0) + (parseFloat(styles.paddingRight) || 0);
                    viewW = Math.max(0, viewport.clientWidth - paddingX);

                    const gap = parseFloat(window.getComputedStyle(group).columnGap) || 0;
                    const desktop = window.matchMedia('(min-width: 768px)').matches;

                    cardW = desktop
                        ? Math.max(0, (viewW - gap * 2) / 3)
                        : Math.min(280, viewW);

                    maxScale = Math.max(1, Math.min(MAX_SCALE, viewW / cardW, 1 + (gap * 2) / cardW));

                    cards.forEach(card => {
                        card.style.width = `${cardW}px`;
                    });

                    loop = group.offsetWidth;
                    pitch = loop / (cards.length / 2);

                    if (
                        ready
                        && loop === previousLoop
                        && pitch === previousPitch
                        && cardW === previousCardWidth
                        && viewW === previousViewWidth
                        && maxScale === previousMaxScale
                    ) {
                        return;
                    }

                    if (!ready && loop > 0) {
                        offset = pitch + cardW / 2 - viewW / 2;
                        ready = true;
                    } else if (ready && previousPitch > 0 && pitch > 0) {
                        const ratio = pitch / previousPitch;
                        const anchorShift = (cardW - viewW) / 2
                            - ratio * (previousCardWidth - previousViewWidth) / 2;

                        offset = offset * ratio + anchorShift;
                        motionFrom = motionFrom * ratio + anchorShift;
                        motionDistance *= ratio;
                        pending *= ratio;

                        if (Math.abs(pending) < 1e-6) {
                            pending = 0;
                        }

                        offset = ((offset % loop) + loop) % loop;
                        motionFrom = ((motionFrom % loop) + loop) % loop;
                    }

                    applied.fill(-1);
                };

                const tick = (time) => {
                    if (!last) last = time;
                    last = time;

                    if (needsMeasure || group.offsetWidth !== loop) {
                        needsMeasure = false;
                        measure();
                    }

                    if (loop > 0) {
                        const isPaused = this.paused || reduceMotion;

                        if (!hasStarted) {
                            holdUntil = time + 1400;
                            hasStarted = true;
                        }

                        if (isPaused) {
                            if (!pauseStarted) pauseStarted = time;
                        } else {
                            if (pauseStarted) {
                                const pausedFor = time - pauseStarted;

                                if (isMoving) motionStart += pausedFor;
                                holdUntil += pausedFor;
                                pauseStarted = 0;
                            }

                            if (!isMoving && time >= holdUntil) {
                                let distance = pitch;

                                if (pending !== 0) {
                                    const direction = Math.sign(pending);
                                    distance = direction * pitch;
                                    pending -= distance;

                                    if (Math.abs(pending) < 1e-6) {
                                        pending = 0;
                                    }
                                }

                                motionFrom = offset;
                                motionDistance = distance;
                                motionStart = time;
                                isMoving = true;
                            }
                        }

                        if (isMoving) {
                            const progress = Math.min(
                                1,
                                (time - motionStart) / motionDuration
                            );

                            const eased = 1 - Math.pow(1 - progress, 3);

                            offset = motionFrom + motionDistance * eased;

                            if (progress >= 1) {
                                offset = motionFrom + motionDistance;
                                isMoving = false;
                                holdUntil = time + 1400;
                            }
                        }

                        offset = ((offset % loop) + loop) % loop;

                        const x = Math.round(offset * dpr) / dpr;
                        track.style.transform = `translate3d(${-x}px, 0, 0)`;

                        const viewportRect = viewport.getBoundingClientRect();
                        const center = viewportRect.left + viewportRect.width / 2;

                        let focusedIndex = -1;
                        let focusedDistance = Number.POSITIVE_INFINITY;

                        for (let i = 0; i < cards.length; i++) {
                            const rect = cards[i].getBoundingClientRect();
                            const cardCenter = rect.left + rect.width / 2;
                            const dist = Math.abs(cardCenter - center);

                            if (dist < focusedDistance) {
                                focusedDistance = dist;
                                focusedIndex = i;
                            }

                            const t = Math.max(0, 1 - dist / pitch);
                            const e = Math.pow(t, 2.2);
                            const key = Math.round(e * 1000);

                            if (key === applied[i]) continue;
                            applied[i] = key;

                            cards[i].style.transform =
                                `scale(${(1 + (maxScale - 1) * e).toFixed(4)})`;

                            cards[i].style.setProperty('--glow', e.toFixed(3));
                            cards[i].style.zIndex = e > 0.5 ? 10 : 1;
                        }

                        if (focusedIndex >= 0) {
                            const position = focusedIndex % this.totalCards + 1;

                            if (this.currentPosition !== position) {
                                this.currentPosition = position;
                            }
                        }
                    }

                    raf = requestAnimationFrame(tick);
                };

                measure();

                const observer = new ResizeObserver(() => {
                    needsMeasure = true;
                });
                observer.observe(viewport);

                this.pushBy = (direction) => {
                    if (!ready || pitch <= 0) return;

                    pending += direction * pitch;
                    holdUntil = 0;
                };

                this.stopLoop = () => {
                    cancelAnimationFrame(raf);
                    observer.disconnect();
                };

                raf = requestAnimationFrame(tick);
            }
        }"
        x-init="start()"

    >
        <div class="mb-3 flex items-start gap-3">
            <span class="mt-0.5 h-10 w-1 rounded-full bg-gradient-to-b from-blue-500 via-sky-400 to-amber-300"
                aria-hidden="true"></span>
            <div>
                <p class="text-sm font-bold text-slate-800">Ringkasan RFC Saya</p>
                <p class="mt-1 text-[11px] text-slate-500">Pilih status untuk melihat daftar RFC</p>
            </div>
        </div>

        <div x-ref="viewport"
            class="dashboard-carousel-viewport relative overflow-hidden px-6 pb-10 pt-6"
            x-on:mouseenter="paused = true"
            x-on:mouseleave="paused = false">
            <div x-ref="track" class="flex w-max will-change-transform">
                @foreach ([0, 1] as $copy)
                    <div x-ref="{{ $copy === 0 ? 'firstGroup' : 'secondGroup' }}"
                        class="flex shrink-0 gap-12 pr-12"
                        @if ($copy === 1) aria-hidden="true" @endif>
                        @foreach ($cards as $card)
                            <a href="{{ $card['url'] }}" wire:navigate data-focus-card
                                @if ($copy === 1) tabindex="-1" @endif
                                class="group relative flex h-[118px] w-[280px] shrink-0 items-center gap-4 overflow-hidden rounded-2xl border p-5 shadow-[0_10px_30px_-18px_rgba(15,23,42,0.35)] transition-[border-color,box-shadow] duration-300 hover:shadow-[0_18px_40px_-18px_rgba(37,99,235,0.28)] will-change-transform {{ $card['wrapper'] }}">
                                <span aria-hidden="true"
                                    class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $card['accent'] }}"></span>
                                <span aria-hidden="true"
                                    class="pointer-events-none absolute -right-5 -top-5 h-24 w-24 rounded-full blur-2xl {{ $card['blob'] }}"></span>
                                <span aria-hidden="true"
                                    class="pointer-events-none absolute inset-0 rounded-2xl opacity-[var(--glow,0)] shadow-2xl shadow-slate-900/20"></span>

                                <span
                                    class="relative grid h-12 w-12 shrink-0 place-items-center rounded-xl shadow-lg ring-1 {{ $card['icon'] }}">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="{{ $card['path'] }}" />
                                    </svg>
                                </span>

                                <div class="relative min-w-0 flex-1">
                                    <p class="whitespace-nowrap text-[11px] font-bold uppercase tracking-[0.08em] text-slate-500">
                                        {{ $card['label'] }}</p>
                                    <p class="mt-1 text-[30px] font-extrabold leading-none tracking-tight {{ $card['valueColor'] }}">
                                        {{ $card['value'] }}</p>
                                    <p class="mt-2 truncate text-[11px] font-medium text-slate-500">{{ $card['hint'] }}</p>
                                </div>

                                <span
                                    class="relative grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/80 shadow-sm ring-1 ring-slate-200/80 transition duration-200 group-hover:translate-x-0.5 {{ $card['chevron'] }}">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m9 5 7 7-7 7" />
                                    </svg>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-1 space-y-3 px-1">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-medium text-slate-500">
                    Posisi kartu:
                    <span class="font-semibold text-slate-700" x-text="currentPosition">1</span>
                    dari
                    <span class="font-semibold text-slate-700" x-text="totalCards">{{ count($cards) }}</span>
                </p>

                <p class="inline-flex items-center rounded-full border border-blue-100 bg-blue-50 px-2.5 py-1 text-xs font-bold tabular-nums text-blue-700"
                    x-text="currentPosition + ' / ' + totalCards">
                    1 / 6
                </p>
            </div>

            <div class="h-2 overflow-hidden rounded-full bg-slate-100 ring-1 ring-inset ring-slate-200/70">
                <div class="h-full rounded-full bg-gradient-to-r from-blue-600 to-sky-400 shadow-[0_0_10px_rgba(59,130,246,0.45)] transition-[width] duration-200"
                    :style="'width: ' + ((currentPosition / totalCards) * 100) + '%'">
                </div>
            </div>

            <div class="flex items-center justify-between gap-3">
                <button type="button" x-on:click="scroll(-1)"
                    aria-label="Geser ke kiri"
                    class="group relative z-20 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-blue-200 bg-white text-blue-600 shadow-sm shadow-blue-600/10 transition duration-200 hover:-translate-y-0.5 hover:border-blue-300 hover:bg-blue-600 hover:text-white hover:shadow-md hover:shadow-blue-600/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 active:translate-y-0">
                    <svg class="h-5 w-5 transition group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m15 18-6-6 6-6" />
                    </svg>
                </button>

                <p class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-2 text-[11px] font-semibold text-slate-600 shadow-sm">
                    <span class="grid h-5 w-5 place-items-center rounded-full bg-blue-50 text-blue-600" aria-hidden="true">
                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M7 16l-4-4m0 0 4-4m-4 4h18m-4 4 4-4m0 0-4-4" />
                        </svg>
                    </span>
                    Geser untuk menjelajahi status
                </p>

                <button type="button" x-on:click="scroll(1)"
                    aria-label="Geser ke kanan"
                    class="group relative z-20 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-blue-200 bg-white text-blue-600 shadow-sm shadow-blue-600/10 transition duration-200 hover:-translate-y-0.5 hover:border-blue-300 hover:bg-blue-600 hover:text-white hover:shadow-md hover:shadow-blue-600/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 active:translate-y-0">
                    <svg class="h-5 w-5 transition group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m9 18 6-6-6-6" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Banner ajakan mengajukan RFC --}}
    <section
        class="relative overflow-hidden rounded-2xl border border-sky-100 bg-gradient-to-r from-sky-50 via-blue-50 to-sky-100 shadow-sm">
        <div class="relative z-10 flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex max-w-xl items-start gap-4">
                <span
                    class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-blue-600 text-white shadow-lg shadow-blue-600/25">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M14 3v4a1 1 0 0 0 1 1h4M6 3h8l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 13h6M9 17h4" />
                    </svg>
                </span>

                <div>
                    <h2 class="text-lg font-bold leading-snug text-slate-800 sm:text-xl">
                        Ajukan permintaan perubahan layanan TI
                    </h2>
                    <p class="mt-1.5 max-w-md text-sm leading-relaxed text-slate-600">
                        Sampaikan kebutuhan perubahan sistem atau infrastruktur TI untuk mendukung layanan di lingkungan
                        Diskominfostandi Kota Bekasi.
                    </p>
                </div>
            </div>

            <a href="{{ route('change-requests.create') }}" wire:navigate
                class="group relative z-10 inline-flex w-full items-center justify-between gap-3 overflow-hidden rounded-lg bg-gradient-to-br from-blue-700 via-blue-600 to-sky-700 px-4 py-2.5 text-left text-white shadow-md shadow-blue-600/40 ring-1 ring-inset ring-white/25 transition duration-200 hover:-translate-y-0.5 hover:from-blue-800 hover:via-blue-700 hover:to-sky-800 hover:shadow-lg hover:shadow-blue-600/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2 active:translate-y-0 sm:w-auto">
                <span class="pointer-events-none absolute inset-0 overflow-hidden rounded-lg" aria-hidden="true">
                    <span
                        class="absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/35 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full motion-reduce:transition-none"></span>
                </span>
                <span class="relative flex items-center gap-2.5">
                    <span
                        class="grid h-7 w-7 shrink-0 place-items-center rounded-md bg-white/20 shadow-inner shadow-black/10">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                    </span>
                    <span class="text-sm font-semibold leading-snug text-white">
                        Ajukan RFC Baru
                    </span>
                </span>
                <svg class="relative h-5 w-10 shrink-0 text-white transition group-hover:translate-x-1" fill="none"
                    stroke="currentColor" viewBox="0 0 64 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                        d="M2 12h52m0 0-8-8m8 8-8 8" />
                </svg>
            </a>
        </div>

        {{-- Ilustrasi gedung pemerintahan --}}
        <div class="pointer-events-none absolute inset-y-0 right-0 hidden w-[42%] opacity-80 lg:block" aria-hidden="true">
            <svg viewBox="0 0 520 220" fill="none" preserveAspectRatio="xMaxYMax meet" class="h-full w-full">
                <defs>
                    <linearGradient id="hero-sky" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#dbeafe" stop-opacity="0" />
                        <stop offset="100%" stop-color="#bfdbfe" stop-opacity=".55" />
                    </linearGradient>
                    <linearGradient id="hero-building" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#ffffff" />
                        <stop offset="100%" stop-color="#dbeafe" />
                    </linearGradient>
                    <linearGradient id="hero-tower" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#e0f2fe" />
                        <stop offset="100%" stop-color="#bfdbfe" />
                    </linearGradient>
                    <linearGradient id="hero-fade" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0%" stop-color="#eff6ff" stop-opacity="1" />
                        <stop offset="45%" stop-color="#eff6ff" stop-opacity="0" />
                    </linearGradient>
                </defs>

                <rect width="520" height="220" fill="url(#hero-sky)" />

                {{-- Siluet gedung belakang --}}
                <g fill="#bfdbfe" opacity=".65">
                    <rect x="292" y="96" width="30" height="124" />
                    <rect x="326" y="118" width="22" height="102" />
                    <rect x="352" y="82" width="34" height="138" />
                    <rect x="390" y="126" width="24" height="94" />
                    <rect x="418" y="102" width="28" height="118" />
                    <rect x="450" y="134" width="22" height="86" />
                    <rect x="476" y="112" width="30" height="108" />
                    <rect x="508" y="142" width="12" height="78" />
                </g>

                {{-- Menara utama --}}
                <g>
                    <rect x="238" y="46" width="52" height="174" fill="url(#hero-tower)" stroke="#93c5fd"
                        stroke-width="1" />
                    <path d="M238 46h52l-8-12h-36l-8 12Z" fill="#bfdbfe" stroke="#93c5fd" stroke-width="1" />
                    <rect x="250" y="20" width="28" height="14" rx="2" fill="#dbeafe" stroke="#93c5fd"
                        stroke-width="1" />
                    <path d="M264 4v16" stroke="#93c5fd" stroke-width="1.5" stroke-linecap="round" />
                    <circle cx="264" cy="4" r="2.5" fill="#60a5fa" />
                    <g fill="#bfdbfe" opacity=".85">
                        <rect x="248" y="62" width="6" height="10" rx="1" />
                        <rect x="261" y="62" width="6" height="10" rx="1" />
                        <rect x="274" y="62" width="6" height="10" rx="1" />
                        <rect x="248" y="80" width="6" height="10" rx="1" />
                        <rect x="261" y="80" width="6" height="10" rx="1" />
                        <rect x="274" y="80" width="6" height="10" rx="1" />
                        <rect x="248" y="98" width="6" height="10" rx="1" />
                        <rect x="261" y="98" width="6" height="10" rx="1" />
                        <rect x="274" y="98" width="6" height="10" rx="1" />
                    </g>
                    <rect x="256" y="128" width="16" height="20" rx="1" fill="#93c5fd" opacity=".7" />
                </g>

                {{-- Sayap gedung --}}
                <g>
                    <rect x="160" y="118" width="78" height="102" fill="url(#hero-building)" stroke="#bfdbfe"
                        stroke-width="1" />
                    <path d="M160 118h78l-10-14h-58l-10 14Z" fill="#e0f2fe" stroke="#bfdbfe"
                        stroke-width="1" />
                    <rect x="290" y="118" width="78" height="102" fill="url(#hero-building)" stroke="#bfdbfe"
                        stroke-width="1" />
                    <path d="M290 118h78l10-14h-58l-10 14Z" fill="#e0f2fe" stroke="#bfdbfe"
                        stroke-width="1" />

                    <g fill="#bfdbfe">
                        <rect x="170" y="132" width="8" height="16" rx="1" />
                        <rect x="184" y="132" width="8" height="16" rx="1" />
                        <rect x="198" y="132" width="8" height="16" rx="1" />
                        <rect x="212" y="132" width="8" height="16" rx="1" />
                        <rect x="170" y="158" width="8" height="16" rx="1" />
                        <rect x="184" y="158" width="8" height="16" rx="1" />
                        <rect x="198" y="158" width="8" height="16" rx="1" />
                        <rect x="212" y="158" width="8" height="16" rx="1" />
                        <rect x="300" y="132" width="8" height="16" rx="1" />
                        <rect x="314" y="132" width="8" height="16" rx="1" />
                        <rect x="328" y="132" width="8" height="16" rx="1" />
                        <rect x="342" y="132" width="8" height="16" rx="1" />
                        <rect x="300" y="158" width="8" height="16" rx="1" />
                        <rect x="314" y="158" width="8" height="16" rx="1" />
                        <rect x="328" y="158" width="8" height="16" rx="1" />
                        <rect x="342" y="158" width="8" height="16" rx="1" />
                    </g>

                    {{-- Pintu masuk --}}
                    <rect x="190" y="188" width="20" height="32" rx="2" fill="#93c5fd" opacity=".8" />
                    <rect x="318" y="188" width="20" height="32" rx="2" fill="#93c5fd" opacity=".8" />
                </g>

                {{-- Pohon --}}
                <g fill="#86efac">
                    <circle cx="146" cy="196" r="14" />
                    <circle cx="132" cy="204" r="11" />
                    <circle cx="380" cy="196" r="14" />
                    <circle cx="394" cy="204" r="11" />
                    <circle cx="424" cy="200" r="12" />
                </g>
                <g stroke="#64748b" stroke-width="3" stroke-linecap="round" opacity=".35">
                    <path d="M146 208v12M380 208v12M424 210v10" />
                </g>

                {{-- Tanah --}}
                <rect y="212" width="520" height="8" fill="#bfdbfe" opacity=".7" />

                {{-- Fade ke arah teks --}}
                <rect width="180" height="220" fill="url(#hero-fade)" />
            </svg>
        </div>
    </section>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-3">

        {{-- Tabel RFC terbaru --}}
        <x-dashboard.panel class="overflow-hidden xl:col-span-2" title="RFC Terbaru Saya"
            description="Lima pengajuan terakhir beserta status dan aksinya.">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                        d="M14 3v4a1 1 0 0 0 1 1h4M6 3h8l5 5v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M9 12h6M9 16h4" />
                </svg>
            </x-slot:icon>

            <x-slot:actions>
                <a href="{{ route('change-requests.index') }}" wire:navigate
                    class="text-xs font-semibold text-blue-600 transition hover:text-blue-700">Lihat Semua</a>
            </x-slot:actions>

            <div class="overflow-x-auto">
                <table class="rfc-responsive-table w-full min-w-[640px] text-left">
                    <thead class="border-b border-slate-100 bg-slate-50/70">
                        <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-5 py-3.5">No. RFC</th>
                            <th class="px-5 py-3.5">Judul Perubahan</th>
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentRfcs as $rfc)
                            <tr class="align-middle transition hover:bg-slate-50/60">
                                <td data-label="No. RFC" class="whitespace-nowrap px-5 py-4 text-[13px] font-bold text-blue-700">
                                    {{ $rfc->displayIdentifier() }}
                                </td>
                                <td data-label="Judul Perubahan" class="max-w-[260px] px-5 py-4 text-[13px] font-medium leading-snug text-slate-700">
                                    <p>{{ $rfc->title }}</p>
                                    <x-category-badge :kategori="$rfc->change_type" size="sm" class="mt-1.5" />
                                </td>
                                <td data-label="Tanggal" class="whitespace-nowrap px-5 py-4 text-[12px] leading-tight text-slate-500">
                                    {{ $rfc->created_at?->copy()->locale('id')->translatedFormat('d M Y') }}<br>
                                    <span class="text-slate-400">{{ $rfc->created_at?->copy()->locale('id')->translatedFormat('H:i') }}</span>
                                </td>
                                <td data-label="Status" class="whitespace-nowrap px-5 py-4">
                                    <x-status-badge :status="$rfc->status" :tone="$rfc->displayStatusTone()" :label="$rfc->displayStatusLabel()" />
                                </td>
                                <td data-label="Aksi" class="whitespace-nowrap px-5 py-4">
                                    <div class="flex items-center justify-start gap-1.5">
                                        <a href="{{ route('change-requests.show', $rfc) }}" wire:navigate
                                            class="inline-flex items-center rounded-lg border border-blue-300 bg-white px-3.5 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-400 hover:bg-blue-50">
                                            Lihat Detail
                                        </a>


                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-4">
                                    <x-dashboard.empty-state title="Belum ada permintaan perubahan"
                                        description="RFC yang Anda ajukan akan muncul di sini." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-dashboard.panel>

        {{-- Kolom kanan --}}
        <div class="flex flex-col gap-6">

            {{-- Timeline status --}}
            <x-dashboard.panel class="h-full" title="Status Permohonan Saya"
                description="Tahapan RFC aktif Anda, diperbarui otomatis setiap 30 detik."
                wire:poll.30s aria-label="Status permohonan, diperbarui otomatis setiap 30 detik">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                            d="M9 12h6m-6 4h6M9 8h6M6 3h9l4 4v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                    </svg>
                </x-slot:icon>

                <x-slot:actions>
                    <span title="Diperbarui otomatis setiap 30 detik"
                        class="inline-flex items-center gap-1.5 rounded-full border border-emerald-100 bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">
                        <span class="relative flex h-1.5 w-1.5" aria-hidden="true">
                            <span
                                class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-70"></span>
                            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        </span>
                        Otomatis
                    </span>

                    @if ($latestActiveRfc)
                        <a href="{{ route('change-requests.show', $latestActiveRfc) }}" wire:navigate
                            class="text-xs font-semibold text-blue-600 transition hover:text-blue-700">Lihat Semua</a>
                    @endif
                </x-slot:actions>

                <div class="p-5">

                @if ($latestActiveRfc)
                    <p class="mb-4 inline-flex items-center gap-1.5 rounded-lg bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                        {{ $latestActiveRfc->displayIdentifier() }}
                    </p>

                    <ol class="relative space-y-5 before:absolute before:bottom-3 before:left-[13px] before:top-3 before:w-px before:bg-slate-200">
                        @foreach ($timeline as $step)
                            @php
                                $state = $step['state'];
                                $circle = match ($state) {
                                    'done' => 'bg-emerald-500 text-white ring-emerald-100',
                                    'danger' => 'bg-rose-500 text-white ring-rose-100',
                                    'warning' => 'bg-amber-500 text-white ring-amber-100',
                                    'current' => 'bg-blue-600 text-white ring-blue-100',
                                    default => 'bg-slate-100 text-slate-400 ring-white',
                                };
                                $title = match ($state) {
                                    'pending' => 'text-slate-400',
                                    'current' => 'text-blue-700',
                                    default => 'text-slate-800',
                                };
                            @endphp

                            <li class="relative flex gap-3.5">
                                <span
                                    class="relative z-10 grid h-[27px] w-[27px] shrink-0 place-items-center rounded-full ring-4 {{ $circle }}">
                                    @if ($state === 'done')
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="m5 13 4 4L19 7" />
                                        </svg>
                                    @elseif ($state === 'danger')
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    @elseif ($state === 'warning')
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4"
                                                d="M12 9v4m0 4h.01" />
                                        </svg>
                                    @elseif ($state === 'current')
                                        <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-white"></span>
                                    @else
                                        <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                                    @endif
                                </span>

                                <div class="min-w-0 pt-0.5">
                                    <p class="text-[13px] font-semibold leading-tight {{ $title }}">{{ $step['label'] }}</p>
                                    <p class="mt-0.5 text-[11px] leading-snug {{ $state === 'current' ? 'text-blue-600' : 'text-slate-500' }}">
                                        {{ $step['description'] }}
                                    </p>
                                    @if ($step['time'])
                                        <p class="mt-0.5 text-[10px] text-slate-400">
                                            {{ $step['time']->copy()->locale('id')->translatedFormat('d M Y, H:i') }}
                                        </p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="py-6 text-center">
                        <p class="text-sm text-slate-500">Tidak ada RFC aktif yang sedang diproses.</p>
                        <a href="{{ route('change-requests.create') }}" wire:navigate
                            class="mt-2 inline-block text-xs font-semibold text-blue-600 hover:text-blue-700">Ajukan RFC
                            baru</a>
                    </div>
                @endif
                </div>
            </x-dashboard.panel>
        </div>
    </div>
</div>
