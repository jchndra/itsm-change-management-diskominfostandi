<div class="space-y-5 sm:space-y-6">

    @php
        $metricTotal = max(0, (int) ($overview['total'] ?? 0));
        $metricPercent = fn (int $value): float => $metricTotal > 0 ? ($value / $metricTotal) * 100 : 0.0;
    @endphp

    {{-- Banner sambutan --}}
    <x-dashboard.hero-banner class="dashboard-rise" title="Dashboard Change Manager" :user-name="$user->name"
        role-label="Change Manager" :show-meta="false" :show-location-badge="false" :banners="$dashboardBanners" />

    {{-- Enam kartu metrik --}}
    <section aria-labelledby="metrik-change-manager" class="dashboard-rise dashboard-rise-1">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 h-10 w-1 rounded-full bg-gradient-to-b from-blue-500 via-sky-400 to-amber-300"
                    aria-hidden="true"></span>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-blue-600">Ikhtisar Dashboard</p>
                    <div class="mt-0.5 flex flex-wrap items-center gap-2">
                        <h2 id="metrik-change-manager" class="text-lg font-bold tracking-tight text-slate-900">
                            Ringkasan Layanan
                        </h2>
                        @if (($overview['satisfaction']['count'] ?? 0) > 0)
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-800 shadow-sm">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                Kepuasan {{ number_format($overview['satisfaction']['average'], 1, ',', '.') }} / 5
                                &middot; {{ $overview['satisfaction']['count'] }} penilaian
                            </span>
                        @else
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold text-slate-500 shadow-sm">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-300" aria-hidden="true"></span>
                                Belum ada penilaian
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Posisi RFC yang menjadi tanggung jawab Change Manager.</p>
                </div>
            </div>
        </div>

        <div
    x-data="{
        paused: false,
        currentPosition: 2,
        totalCards: 6,
        stopLoop: null,

        destroy() {
            if (this.stopLoop) this.stopLoop();
        },

        scroll(direction) {
            if (this.pushBy) this.pushBy(direction);
        },

        init() {
            this.$nextTick(() => {
                const track = this.$refs.track;
                const viewport = this.$refs.viewport;
                const group = this.$refs.firstGroup;
                const cards = Array.from(track.querySelectorAll('[data-focus-card]'));

                if (!group || cards.length === 0) return;

                cards.forEach(card => {
                    card.style.transformOrigin = 'center center';
                    card.style.position = 'relative';
                    card.style.willChange = 'transform';
                });
                const reduceMotion = window.matchMedia(
                    '(prefers-reduced-motion: reduce)'
                ).matches;
                const dpr = window.devicePixelRatio || 1;
                const MAX_SCALE = 1.2;

                let loop = 0;
                let pitch = 0;
                let cardWidth = 280;
                let viewWidth = 0;
                let maxScale = MAX_SCALE;
                let offset = 0;
                let pending = 0;
                let raf = 0;
                let ready = false;
                let motionStart = 0;
                let motionFrom = 0;
                let motionDistance = 0;
                const motionDuration = 1150;
                let holdUntil = 0;
                let isMoving = false;
                let hasStarted = false;
                let pauseStarted = 0;
                let needsMeasure = false;

                const applied = new Array(cards.length).fill(-1);

                const measure = () => {
                    const previousLoop = loop;
                    const previousPitch = pitch;
                    const previousCardWidth = cardWidth;
                    const previousViewWidth = viewWidth;
                    const previousMaxScale = maxScale;

                    const styles = window.getComputedStyle(viewport);
                    const paddingX = (parseFloat(styles.paddingLeft) || 0) + (parseFloat(styles.paddingRight) || 0);
                    viewWidth = Math.max(0, viewport.clientWidth - paddingX);

                    const gap = parseFloat(
                        window.getComputedStyle(group).columnGap
                    ) || 0;
                    const desktop = window.matchMedia(
                        '(min-width: 768px)'
                    ).matches;

                    cardWidth = desktop
                        ? Math.max(0, (viewWidth - gap * 2) / 3)
                        : Math.min(280, viewWidth);

                    maxScale = Math.max(1, Math.min(MAX_SCALE, viewWidth / cardWidth, 1 + (gap * 2) / cardWidth));

                    cards.forEach(card => {
                        card.style.width = `${cardWidth}px`;
                        card.style.flex = `0 0 ${cardWidth}px`;
                    });

                    loop = group.offsetWidth;
                    pitch = loop / (cards.length / 2);

                    if (
                        ready
                        && loop === previousLoop
                        && pitch === previousPitch
                        && cardWidth === previousCardWidth
                        && viewWidth === previousViewWidth
                        && maxScale === previousMaxScale
                    ) {
                        return;
                    }

                    if (!ready && loop > 0) {
                        offset = pitch + cardWidth / 2 - viewWidth / 2;
                        ready = true;
                    } else if (ready && previousPitch > 0 && pitch > 0) {
                        const ratio = pitch / previousPitch;
                        const anchorShift = (cardWidth - viewWidth) / 2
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

                    pending += Math.sign(direction) * pitch;
                    holdUntil = 0;
                };

                this.stopLoop = () => {
                    cancelAnimationFrame(raf);
                    observer.disconnect();
                };

                raf = requestAnimationFrame(tick);
            });
        }
    }"
    class="relative w-full"
>
    <div
        x-ref="viewport"
        class="dashboard-carousel-viewport overflow-hidden px-6 py-5"
        x-on:mouseenter="paused = true"
        x-on:mouseleave="paused = false"
        x-on:focusin="paused = true"
        x-on:focusout="$nextTick(() => { if (!$el.contains(document.activeElement)) paused = false })"
    >
        <div
            x-ref="track"
            class="flex w-max items-center will-change-transform"
        >
            @foreach ([0, 1] as $copy)
                <div x-ref="{{ $copy === 0 ? 'firstGroup' : 'secondGroup' }}"
                    class="flex shrink-0 items-center gap-12 pr-12"
                    @if ($copy === 1) aria-hidden="true" @endif>
            <a href="{{ route('change-requests.index', ['status' => 'ticket_created']) }}#daftar-rfc"
    wire:navigate data-focus-card @if ($copy === 1) tabindex="-1" @endif
    class="group relative flex h-[112px] w-auto shrink-0 items-center gap-4 rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm transition-colors hover:border-blue-300 will-change-transform">
    <span aria-hidden="true"
        class="pointer-events-none absolute inset-0 rounded-2xl opacity-[var(--glow,0)] shadow-2xl shadow-slate-900/20"></span>
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-blue-100 text-blue-600">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                d="M9 5.25h6M9 5.25V3.75h6v1.5M9 5.25H6.75A1.5 1.5 0 0 0 5.25 6.75v13.5a1.5 1.5 0 0 0 1.5 1.5h10.5a1.5 1.5 0 0 0 1.5-1.5V6.75a1.5 1.5 0 0 0-1.5-1.5H15M8.25 12l2.25 2.25 5.25-5.25" />
        </svg>
    </span>
    <div class="min-w-0 flex-1">
        <p class="whitespace-nowrap text-sm font-semibold text-slate-700">Menunggu Review</p>
        <p class="mt-0.5 text-[26px] font-bold leading-none text-slate-800">{{ $overview['pending_review'] }}</p>
        <p class="mt-1.5 truncate text-[11px] text-slate-500">Menunggu peninjauan RFC</p>
    </div>
    <svg class="h-4 w-4 shrink-0 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m9 5 7 7-7 7" />
    </svg>
</a>

<a href="{{ route('change-requests.index', ['status' => 'approved']) }}#daftar-rfc"
    wire:navigate data-focus-card @if ($copy === 1) tabindex="-1" @endif
    class="group relative flex h-[112px] w-auto shrink-0 items-center gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm transition-colors hover:border-emerald-300 will-change-transform">
    <span aria-hidden="true"
        class="pointer-events-none absolute inset-0 rounded-2xl opacity-[var(--glow,0)] shadow-2xl shadow-slate-900/20"></span>
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-600">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
    </span>
    <div class="min-w-0 flex-1">
        <p class="whitespace-nowrap text-sm font-semibold text-slate-700">Disetujui</p>
        <p class="mt-0.5 text-[26px] font-bold leading-none text-slate-800">{{ $overview['approved'] }}</p>
        <p class="mt-1.5 truncate text-[11px] text-slate-500">Siap memulai implementasi</p>
    </div>
    <svg class="h-4 w-4 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m9 5 7 7-7 7" />
    </svg>
</a>

<a href="{{ route('change-requests.index', ['status' => 'in_progress']) }}#daftar-rfc"
    wire:navigate data-focus-card @if ($copy === 1) tabindex="-1" @endif
    class="group relative flex h-[112px] w-auto shrink-0 items-center gap-4 rounded-2xl border border-indigo-200 bg-indigo-50 p-5 shadow-sm transition-colors hover:border-indigo-300 will-change-transform">
    <span aria-hidden="true"
        class="pointer-events-none absolute inset-0 rounded-2xl opacity-[var(--glow,0)] shadow-2xl shadow-slate-900/20"></span>
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-indigo-100 text-indigo-600">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                d="M11.42 6.42a4.5 4.5 0 0 0 6.16 6.16l3.17 3.17a2.25 2.25 0 0 1-3.18 3.18l-3.17-3.17a4.5 4.5 0 0 1-6.16-6.16l2.12 2.12 3.18-3.18-2.12-2.12Z" />
        </svg>
    </span>
    <div class="min-w-0 flex-1">
        <p class="whitespace-nowrap text-sm font-semibold text-slate-700">Sedang Dikerjakan</p>
        <p class="mt-0.5 text-[26px] font-bold leading-none text-slate-800">{{ $overview['in_progress'] }}</p>
        <p class="mt-1.5 truncate text-[11px] text-slate-500">Implementasi sedang berjalan</p>
    </div>
    <svg class="h-4 w-4 shrink-0 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m9 5 7 7-7 7" />
    </svg>
</a>

<a href="{{ route('change-requests.index', ['statuses' => 'implemented,failed']) }}#daftar-rfc"
    wire:navigate data-focus-card @if ($copy === 1) tabindex="-1" @endif
    class="group relative flex h-[112px] w-auto shrink-0 items-center gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm transition-colors hover:border-amber-300 will-change-transform">
    <span aria-hidden="true"
        class="pointer-events-none absolute inset-0 rounded-2xl opacity-[var(--glow,0)] shadow-2xl shadow-slate-900/20"></span>
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-600">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                d="M12 8.25v3.75l2.25 1.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
    </span>
    <div class="min-w-0 flex-1">
        <p class="whitespace-nowrap text-sm font-semibold text-slate-700">Menunggu Evaluasi</p>
        <p class="mt-0.5 text-[26px] font-bold leading-none text-slate-800">{{ $overview['waiting_evaluation'] }}</p>
        <p class="mt-1.5 truncate text-[11px] text-slate-500">Perlu evaluasi dan penutupan</p>
    </div>
    <svg class="h-4 w-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m9 5 7 7-7 7" />
    </svg>
</a>

<a href="{{ route('change-requests.index', ['status' => 'closed']) }}#daftar-rfc"
    wire:navigate data-focus-card @if ($copy === 1) tabindex="-1" @endif
    class="group relative flex h-[112px] w-auto shrink-0 items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-5 shadow-sm transition-colors hover:border-slate-300 will-change-transform">
    <span aria-hidden="true"
        class="pointer-events-none absolute inset-0 rounded-2xl opacity-[var(--glow,0)] shadow-2xl shadow-slate-900/20"></span>
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-slate-200 text-slate-600">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 0h10.5A2.25 2.25 0 0 1 19.5 12.75v6A2.25 2.25 0 0 1 17.25 21H6.75a2.25 2.25 0 0 1-2.25-2.25v-6a2.25 2.25 0 0 1 2.25-2.25Z" />
        </svg>
    </span>
    <div class="min-w-0 flex-1">
        <p class="whitespace-nowrap text-sm font-semibold text-slate-700">Ditutup</p>
        <p class="mt-0.5 text-[26px] font-bold leading-none text-slate-800">{{ $overview['closed'] }}</p>
        <p class="mt-1.5 truncate text-[11px] text-slate-500">RFC telah ditutup</p>
    </div>
    <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m9 5 7 7-7 7" />
    </svg>
</a>

<a href="{{ route('change-requests.index', ['status' => 'rejected']) }}#daftar-rfc"
    wire:navigate data-focus-card @if ($copy === 1) tabindex="-1" @endif
    class="group relative flex h-[112px] w-auto shrink-0 items-center gap-4 rounded-2xl border border-rose-200 bg-rose-50 p-5 shadow-sm transition-colors hover:border-rose-300 will-change-transform">
    <span aria-hidden="true"
        class="pointer-events-none absolute inset-0 rounded-2xl opacity-[var(--glow,0)] shadow-2xl shadow-slate-900/20"></span>
    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-rose-100 text-rose-600">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                d="M9.75 9.75l4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
    </span>
    <div class="min-w-0 flex-1">
        <p class="whitespace-nowrap text-sm font-semibold text-slate-700">Ditolak</p>
        <p class="mt-0.5 text-[26px] font-bold leading-none text-slate-800">{{ $overview['rejected'] }}</p>
        <p class="mt-1.5 truncate text-[11px] text-slate-500">RFC ditolak</p>
    </div>
    <svg class="h-4 w-4 shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m9 5 7 7-7 7" />
    </svg>
</a>

                </div>
            @endforeach
                </div>
    </div>

            <div class="mt-1 space-y-3 px-1">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs text-slate-500">
                    Posisi kartu:
                    <span x-text="currentPosition">1</span>
                    dari
                    <span x-text="totalCards">6</span>
                </p>

                <p class="text-base font-semibold tabular-nums text-slate-800"
                    x-text="currentPosition + ' / ' + totalCards">
                    1 / 6
                </p>
            </div>

            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-blue-500 transition-[width] duration-150"
                    :style="'width: ' + ((currentPosition / totalCards) * 100) + '%'">
                </div>
            </div>

            <div class="flex items-center justify-between gap-3">
                <button type="button" x-on:click.stop="scroll(-1)"
                    aria-label="Geser ke kiri"
                    class="relative z-20 grid h-12 w-12 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                </button>

                <p class="text-center text-xs text-slate-500">
                    Geser untuk menjelajahi status
                </p>

                <button type="button" x-on:click.stop="scroll(1)"
                    aria-label="Geser ke kanan"
                    class="relative z-20 grid h-12 w-12 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </button>
            </div>
        </div>
</div>
    </section>

    {{-- Grafik --}}
    <div class="grid min-w-0 gap-5 xl:grid-cols-5">
        <x-dashboard.chart-card 
            :actions-full-width="true"
            class="dashboard-rise dashboard-rise-2 xl:col-span-3" title="Tren {{ $periodLabel }}"
            description="Jumlah tiket masuk dan keputusan Change Manager (disetujui atau ditolak) {{ $overview['trend_granularity'] === 'week' ? 'per minggu' : 'setiap hari' }} pada zona waktu WIB.">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M3.75 19.5h16.5M6 16.5l4.5-4.5 3 2.25 4.5-6" />
                </svg>
            </x-slot:icon>

            <x-slot:actions>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500 shadow-sm">
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-500" aria-hidden="true"></span>
                    {{ $periodLabel }}
                </span>

                @can('exportList', \App\Models\ChangeRequest::class)
                    <a href="{{ route('change-requests.export', ['format' => 'xlsx', 'basis' => 'ticket', 'from' => \Illuminate\Support\Carbon::parse($overview['trend']['start'])->format('Y-m-d'), 'to' => \Illuminate\Support\Carbon::parse($overview['trend']['end'])->format('Y-m-d')]) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-2.5 py-1.5 text-[11px] font-semibold text-white shadow-sm transition hover:bg-blue-700"
                        title="Unduh laporan Excel untuk periode tren yang sedang dipilih">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Unduh laporan periode ini
                    </a>
                @endcan

                <select wire:model.live="period" aria-label="Pilih periode tren"
                    class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-600 shadow-sm focus:border-blue-500 focus:ring-blue-500">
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
                            aria-label="Tanggal mulai"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs text-slate-600 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                        <span class="text-xs text-slate-400">s.d.</span>
                        <input type="date" wire:model.live="dateTo" max="{{ now()->format('Y-m-d') }}"
                            aria-label="Tanggal akhir"
                            class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs text-slate-600 shadow-sm focus:border-blue-500 focus:ring-blue-500" />
                    </div>
                @endif

                @if (filled($periodError) && (filled($dateFrom) || filled($dateTo)))
                    <p role="alert" class="basis-full text-left text-[11px] font-medium text-rose-700">
                        {{ $periodError }}
                    </p>
                @endif
            </x-slot:actions>

            <p class="mb-4 text-[11px] text-slate-500">
                Filter periode hanya berlaku untuk grafik tren. Kartu ringkasan menunjukkan posisi saat ini.
            </p>

            <x-dashboard.line-chart id="tren-cm-{{ $period }}" wire:key="tren-cm-{{ $period }}-{{ $dateFrom }}-{{ $dateTo }}"
                title="Tiket masuk dan keputusan Change Manager"
                description="Tren {{ strtolower($periodLabel) }} dengan agregasi {{ $overview['trend_granularity'] === 'week' ? 'per minggu' : 'harian' }}."
                primary-label="Tiket masuk" secondary-label="Keputusan CM"
                :labels="$overview['trend']['labels']" :table-labels="$overview['trend']['table_labels']"
                :primary="$overview['trend']['tickets']" :secondary="$overview['trend']['decisions']" />
        </x-dashboard.chart-card>

        <x-dashboard.chart-card class="dashboard-rise dashboard-rise-3 xl:col-span-2" title="Distribusi RFC per Tim Rilis"
            description="Jumlah RFC yang didisposisikan ke setiap anggota Tim Rilis. RFC terhapus tidak dihitung.">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M4.5 19.5v-7.5m5 7.5v-12m5 12v-5.25m5 5.25V6" />
                </svg>
            </x-slot:icon>

            <x-slot:actions>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500 shadow-sm">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                    Data aktif
                </span>

                <a href="{{ route('change-manager.monitoring', ['tab' => 'anggota']) }}" wire:navigate
                    class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-blue-600 transition hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-200">
                    Lihat detail Tim Rilis
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                    </svg>
                </a>
            </x-slot:actions>

            <x-dashboard.bar-chart id="distribusi-tim-rilis" title="Jumlah RFC per Tim Rilis"
                description="Jumlah dan porsi RFC yang ditugaskan ke setiap anggota Tim Rilis."
                :items="$overview['release_team_distribution']" :palette="true" noun="tim rilis"
                :show-terminal-groups="false" :columns="1"
                empty-description="Belum ada RFC yang didisposisikan ke Tim Rilis." />
        </x-dashboard.chart-card>
    </div>

    {{-- Antrean tindakan Change Manager --}}
    <x-dashboard.panel class="dashboard-rise dashboard-rise-3" title="Antrean Tindakan" id="antrean-tindakan"
        description="Lima RFC terlama yang membutuhkan tindakan Change Manager.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M8.25 6.75h9M8.25 12h9M8.25 17.25h9M4.5 6.75h.008v.008H4.5V6.75Zm0 5.25h.008v.008H4.5V12Zm0 5.25h.008v.008H4.5v-.008Z" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <span
                class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-gradient-to-r from-blue-50 to-white px-3 py-1.5 text-xs font-bold text-blue-700 shadow-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-500" aria-hidden="true"></span>
                {{ number_format($overview['action_required'], 0, ',', '.') }} perlu tindakan
            </span>

            <a href="{{ route('change-requests.index') }}" wire:navigate
                class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-blue-600 transition hover:bg-blue-50 hover:text-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-200">
                Lihat semua
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                </svg>
            </a>
        </x-slot:actions>

        @if ($overview['queue'] === [])
            <div class="p-5">
                <x-dashboard.empty-state title="Belum ada tindakan yang menunggu"
                    description="RFC yang membutuhkan keputusan, implementasi, atau evaluasi akan tampil di sini." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="rfc-responsive-table w-full min-w-[980px] text-left text-xs text-slate-600">
                    <caption class="sr-only">Lima RFC terlama yang membutuhkan tindakan Change Manager</caption>
                    <thead
                        class="border-b border-slate-100 bg-slate-50/80 text-[10px] uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">No. RFC</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Judul</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Pemohon dan Unit</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Kategori</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Usia Tunggu</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100/80">
                        @foreach ($overview['queue'] as $item)
                            @php
                                $requesterInitials = collect(
                                    preg_split('/\s+/', trim($item['requester'])) ?: [],
                                )
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
                                    ->implode('');
                            @endphp

                            <tr wire:key="antrean-cm-{{ $item['id'] }}"
                                class="group transition-colors duration-200 hover:bg-blue-50/40">
                                <td data-label="No. RFC" class="whitespace-nowrap px-5 py-4">
                                    <span
                                        class="inline-flex items-center rounded-lg border border-blue-100 bg-blue-50 px-2 py-1 text-[11px] font-bold text-blue-800">
                                        {{ $item['rfc_number'] }}
                                    </span>
                                </td>
                                <td data-label="Judul" class="max-w-[250px] px-5 py-4">
                                    <p class="line-clamp-2 font-semibold leading-snug text-slate-800">
                                        {{ $item['title'] }}
                                    </p>
                                </td>
                                <td data-label="Pemohon dan Unit" class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-gradient-to-br from-blue-500 to-sky-500 text-[9px] font-bold uppercase text-white shadow-sm"
                                            aria-hidden="true">{{ $requesterInitials ?: '?' }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-700">{{ $item['requester'] }}
                                            </p>
                                            <p class="mt-0.5 truncate text-[11px] text-slate-400">{{ $item['unit'] }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Kategori" class="whitespace-nowrap px-5 py-4">
                                    <x-category-badge :kategori="$item['category']" size="sm" />
                                </td>
                                <td data-label="Usia Tunggu" class="whitespace-nowrap px-5 py-4">
                                    <x-dashboard.wait-age :days="$item['wait_days']" :since="$item['waiting_since']" />
                                </td>
                                <td data-label="Status" class="whitespace-nowrap px-5 py-4">
                                    <x-status-badge :status="$item['status']" />
                                </td>
                                <td data-label="Aksi" class="whitespace-nowrap px-5 py-4 text-left">
                                    <a href="{{ route('change-requests.' . $item['action_route'], $item['id']) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-gradient-to-r from-blue-600 to-sky-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm shadow-blue-500/20 transition duration-200 hover:-translate-y-0.5 hover:from-blue-700 hover:to-sky-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200">
                                        {{ $item['action_label'] }}
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="m9 5 7 7-7 7" />
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dashboard.panel>

    {{-- Aktivitas terkini --}}
    <x-dashboard.panel class="dashboard-rise dashboard-rise-4" title="Aktivitas Terkini" id="aktivitas-terkini-cm"
        description="Lima kejadian terakhir pada RFC yang ditangani Change Manager.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M12 8.25v3.75l2.25 1.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <span
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-500 shadow-sm">
                <span class="h-1.5 w-1.5 rounded-full bg-slate-400" aria-hidden="true"></span>
                5 terakhir
            </span>
        </x-slot:actions>

        @if ($overview['activities'] === [])
            <div class="p-5">
                <x-dashboard.empty-state title="Belum ada aktivitas terkini"
                    description="Kejadian pada RFC akan tampil di sini." />
            </div>
        @else
            <ol class="divide-y divide-slate-100/80">
                @foreach ($overview['activities'] as $activity)
                    <x-dashboard.activity-item wire:key="aktivitas-cm-{{ $loop->index }}"
                        :rfc-number="$activity['rfc_number']" :label="$activity['label']"
                        :actor-name="$activity['actor_name']" :occurred-at="$activity['occurred_at']"
                        :is-last="$loop->last" />
                @endforeach
            </ol>
        @endif
    </x-dashboard.panel>
</div>
