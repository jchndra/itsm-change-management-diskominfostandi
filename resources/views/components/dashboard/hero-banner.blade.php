@props([
    'title',
    'description' => '',
    'userName',
    'dateTime' => null,
    'roleLabel',
    'showMeta' => true,
    'showGreeting' => true,
    'banners' => null,
])

@php
    $gridId = 'hero-grid-' . md5($title);
@endphp

<section
    {{ $attributes->merge(['class' => 'relative isolate overflow-hidden rounded-3xl border border-[#103f6c] bg-[#08294a] shadow-[0_28px_70px_-38px_rgba(8,41,74,0.8)]']) }}>
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        <div
            class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(56,189,248,0.34),transparent_42%),radial-gradient(circle_at_bottom_left,rgba(245,158,11,0.18),transparent_38%)]">
        </div>
        <div class="absolute -left-24 top-10 h-72 w-72 rounded-full bg-blue-500/20 blur-3xl"></div>
        <div class="absolute -bottom-32 right-20 h-80 w-80 rounded-full bg-sky-400/20 blur-3xl"></div>

        <svg class="absolute inset-0 h-full w-full text-blue-200/15">
            <defs>
                <pattern id="{{ $gridId }}" width="34" height="34" patternUnits="userSpaceOnUse">
                    <path d="M34 0H0V34" fill="none" stroke="currentColor" stroke-width="1" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#{{ $gridId }})" />
        </svg>

        <div class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-blue-300/30 to-transparent">
        </div>
    </div>

    <span class="absolute inset-y-8 left-0 w-1 rounded-r-full bg-gradient-to-b from-amber-300 via-amber-400 to-transparent"
        aria-hidden="true"></span>

    @if ($banners && $banners->isNotEmpty())
        @php
            $bannerCount = $banners->count();
        @endphp
        <div
            x-data="{
                count: {{ $bannerCount }},
                index: 0,
                slideWidth: 0,
                ready: false,
                autoplay: {{ $bannerCount > 1 ? 'true' : 'false' }},
                paused: false,
                mediaPaused: false,
                scrolling: false,
                reducedMotion: false,
                resetting: false,
                autoTimer: null,
                scrollTimer: null,
                sizeObserver: null,
                init() {
                    this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                    if (this.count <= 1) {
                        this.ready = true;
                        this.$nextTick(() => this.syncActiveAudio());
                        return;
                    }

                    this.setupClones();
                    this.measure();
                    this.jumpTo(1);

                    if (typeof ResizeObserver !== 'undefined') {
                        this.sizeObserver = new ResizeObserver(() => this.measure());
                        this.sizeObserver.observe(this.$refs.scroller);
                    }

                    if (this.reducedMotion) {
                        this.autoplay = false;
                    } else {
                        this.startAutoplay();
                    }

                    this.$nextTick(() => {
                        this.ready = true;
                        this.syncActiveAudio();
                    });
                },
                destroy() {
                    this.stopAutoplay();
                    clearTimeout(this.scrollTimer);

                    if (this.sizeObserver) {
                        this.sizeObserver.disconnect();
                        this.sizeObserver = null;
                    }
                },
                setupClones() {
                    const scroller = this.$refs.scroller;
                    scroller.querySelectorAll('[data-banner-clone]').forEach((clone) => clone.remove());

                    const slides = Array.from(scroller.children);

                    if (slides.length !== this.count) {
                        return;
                    }

                    const firstClone = slides[0].cloneNode(true);
                    const lastClone = slides[slides.length - 1].cloneNode(true);

                    [firstClone, lastClone].forEach((clone) => {
                        clone.setAttribute('aria-hidden', 'true');
                        clone.setAttribute('inert', '');
                        clone.setAttribute('data-banner-clone', '');
                    });

                    scroller.prepend(lastClone);
                    scroller.append(firstClone);
                },
                currentWidth() {
                    return this.$refs.scroller ? this.$refs.scroller.clientWidth : 0;
                },
                measure() {
                    const width = this.currentWidth();

                    if (!width || width === this.slideWidth) {
                        return;
                    }

                    this.slideWidth = width;
                    this.jumpTo(this.index + 1);
                },
                rawIndex() {
                    const width = this.currentWidth();

                    if (!width) {
                        return 1;
                    }

                    return Math.round(this.$refs.scroller.scrollLeft / width);
                },
                syncIndex() {
                    const raw = Math.min(this.count + 1, Math.max(0, this.rawIndex()));

                    this.index = raw === 0
                        ? this.count - 1
                        : raw === this.count + 1
                            ? 0
                            : raw - 1;
                },
                syncActiveAudio() {
                    const scroller = this.$refs.scroller;

                    if (!scroller) {
                        return;
                    }

                    const slides = Array.from(scroller.children)
                        .filter((slide) => !slide.hasAttribute('data-banner-clone'));

                    const activeSlide = slides[this.index];
                    const activeAudio = activeSlide
                        ? activeSlide.querySelector('audio')
                        : null;

                    scroller.querySelectorAll('audio').forEach((audio) => {
                        if (audio !== activeAudio && !audio.paused) {
                            audio.pause();
                            audio.currentTime = 0;
                        }
                    });

                    if (activeAudio && activeAudio.paused) {
                        const playback = activeAudio.play();

                        if (playback && typeof playback.catch === 'function') {
                            playback.catch(() => {});
                        }
                    }
                },
                onScroll() {
                    if (this.resetting) {
                        return;
                    }

                    this.scrolling = true;
                    this.syncIndex();

                    clearTimeout(this.scrollTimer);
                    this.scrollTimer = setTimeout(() => this.finishScroll(), 160);
                },
                finishScroll() {
                    this.scrolling = false;

                    const raw = Math.min(this.count + 1, Math.max(0, this.rawIndex()));

                    if (raw === 0) {
                        this.jumpTo(this.count);
                    } else if (raw === this.count + 1) {
                        this.jumpTo(1);
                    }

                    this.syncActiveAudio();
                },
                jumpTo(raw) {
                    const width = this.currentWidth();

                    if (!width) {
                        return;
                    }

                    this.slideWidth = width;
                    this.resetting = true;
                    this.$refs.scroller.scrollTo({
                        left: raw * width,
                        behavior: 'instant',
                    });
                    this.index = raw === 0
                        ? this.count - 1
                        : raw === this.count + 1
                            ? 0
                            : raw - 1;

                    requestAnimationFrame(() => {
                        this.resetting = false;
                    });
                },
                scrollToRaw(raw) {
                    const width = this.currentWidth();

                    if (!width) {
                        return;
                    }

                    this.slideWidth = width;
                    this.scrolling = true;
                    this.$refs.scroller.scrollTo({
                        left: raw * width,
                        behavior: this.reducedMotion ? 'auto' : 'smooth',
                    });

                    clearTimeout(this.scrollTimer);
                    this.scrollTimer = setTimeout(() => this.finishScroll(), 900);
                },
                next() {
                    if (this.count <= 1 || this.scrolling) {
                        return;
                    }

                    const raw = this.rawIndex();
                    this.scrollToRaw(raw >= this.count + 1 ? 1 : raw + 1);
                },
                prev() {
                    if (this.count <= 1 || this.scrolling) {
                        return;
                    }

                    const raw = this.rawIndex();
                    this.scrollToRaw(raw <= 0 ? this.count : raw - 1);
                },
                goTo(target) {
                    if (this.count <= 1 || this.scrolling || target === this.index) {
                        return;
                    }

                    if (this.index === this.count - 1 && target === 0) {
                        this.scrollToRaw(this.count + 1);
                        return;
                    }

                    if (this.index === 0 && target === this.count - 1) {
                        this.scrollToRaw(0);
                        return;
                    }

                    this.scrollToRaw(target + 1);
                },
                startAutoplay() {
                    this.stopAutoplay();

                    if (!this.autoplay || this.count <= 1) {
                        return;
                    }

                    this.autoTimer = setInterval(() => {
                        if (!this.paused && !this.mediaPaused && !this.scrolling && !document.hidden) {
                            this.next();
                        }
                    }, 7000);
                },
                stopAutoplay() {
                    if (!this.autoTimer) {
                        return;
                    }

                    clearInterval(this.autoTimer);
                    this.autoTimer = null;
                },
                toggleAutoplay() {
                    this.autoplay = !this.autoplay;

                    if (this.autoplay) {
                        this.startAutoplay();
                    } else {
                        this.stopAutoplay();
                    }
                },
                pauseAutoplay() {
                    this.paused = true;
                },
                resumeAutoplay() {
                    this.paused = false;
                },
            }"
            x-on:mouseenter="pauseAutoplay()"
            x-on:mouseleave="resumeAutoplay()"
            x-on:focusin="pauseAutoplay()"
            x-on:focusout="$nextTick(() => { if (!$el.contains(document.activeElement)) resumeAutoplay() })"
            x-on:play.capture="mediaPaused = true"
            x-on:pause.capture="mediaPaused = false"
            x-on:ended.capture="mediaPaused = false"
            x-on:resize.window="measure()"
            class="relative z-10"
            role="region"
            aria-roledescription="carousel"
            aria-label="Informasi dashboard"
        >
            <div
                x-ref="scroller"
                x-on:scroll.passive="onScroll()"
                :class="ready ? '' : 'invisible'"
                class="flex h-[276px] snap-x snap-mandatory overflow-x-auto overscroll-x-contain scroll-smooth [scrollbar-width:none] [&::-webkit-scrollbar]:hidden motion-reduce:scroll-auto"
                tabindex="0"
                aria-label="Banner dashboard"
            >
                @foreach ($banners as $banner)
                    @php
                        $bannerBackground = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $banner->background_color)
                            ? $banner->background_color
                            : '#08294a';

                        $bannerText = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $banner->text_color)
                            ? $banner->text_color
                            : '#FFFFFF';

                        $buttonScheme = is_string($banner->button_url)
                            ? parse_url($banner->button_url, PHP_URL_SCHEME)
                            : null;

                        $safeButtonUrl = in_array(strtolower((string) $buttonScheme), ['http', 'https'], true)
                            ? $banner->button_url
                            : null;
                    @endphp

                    <div class="relative isolate flex h-full w-full min-w-0 shrink-0 snap-start items-center"
                        role="group"
                        aria-roledescription="slide"
                        aria-label="{{ $loop->iteration }} dari {{ $bannerCount }}"
                        style="background-color: {{ $bannerBackground }}; color: {{ $bannerText }};">

                        @if ($banner->image_path)
                            <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
                                <img
                                    src="{{ route('dashboard-banners.media', ['banner' => $banner->id, 'type' => 'image']) }}"
                                    alt=""
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                >
                                <div class="absolute inset-0 bg-slate-950/55"></div>
                            </div>
                        @endif

                        <div class="relative z-10 flex h-full w-full items-center px-6 pb-12 pt-4 sm:px-8">
                            <div class="max-h-full w-full min-w-0 max-w-3xl overflow-y-auto overflow-x-hidden overscroll-contain pr-1 [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-white/30">
                                @if ($banner->label)
                                    <p class="mb-2 inline-flex rounded-full border border-current/25 bg-white/10 px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider">
                                        {{ $banner->label }}
                                    </p>
                                @endif

                                <h2 class="line-clamp-2 max-w-3xl text-[26px] font-bold leading-[1.08] tracking-[-0.03em] sm:text-[32px]">
                                    {{ $banner->title }}
                                </h2>

                                @if ($banner->description)
                                    <p class="mt-2 line-clamp-2 max-w-2xl text-xs leading-relaxed opacity-90 sm:text-sm">
                                        {{ $banner->description }}
                                    </p>
                                @endif

                                @if ($banner->highlight_text)
                                    <p class="mt-2.5 line-clamp-1 max-w-full rounded-lg border border-current/25 bg-white/10 px-2.5 py-1.5 text-xs font-semibold">
                                        {{ $banner->highlight_text }}
                                    </p>
                                @endif

                                @if ($banner->quote_text)
                                    <blockquote class="mt-2.5 line-clamp-2 max-w-2xl border-l-2 border-current/50 pl-3 text-xs italic opacity-90">
                                        {{ $banner->quote_text }}
                                    </blockquote>
                                @endif

                                @if ($banner->audio_path)
    <div
        x-data="{
            open: false,
            playing: false,
            currentTime: 0,
            duration: 0,
            toggle() {
                const audio = this.$refs.audio;
                if (audio.paused) {
                    audio.play().catch(() => {});
                } else {
                    audio.pause();
                }
            },
            seek(value) {
                if (this.duration) this.$refs.audio.currentTime = Number(value);
            },
            formatTime(value) {
                const seconds = Math.floor(Number(value) || 0);
                return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
            }
        }"
        class="absolute right-4 top-3 z-30"
    >
        <audio
            x-ref="audio"
            preload="auto"
            class="hidden"
            x-on:loadedmetadata="duration = $refs.audio.duration || 0"
            x-on:timeupdate="currentTime = $refs.audio.currentTime || 0"
            x-on:play="playing = true"
            x-on:pause="playing = false"
            x-on:ended="playing = false; currentTime = 0"
        >
            <source src="{{ route('dashboard-banners.media', ['banner' => $banner->id, 'type' => 'audio']) }}">
        </audio>

        <button
            type="button"
            x-on:click="open = !open"
            :aria-expanded="open.toString()"
            aria-label="Kontrol audio banner"
            class="grid h-9 w-9 place-items-center rounded-full border border-white/25 bg-slate-950/40 text-white shadow-sm backdrop-blur-md transition hover:bg-slate-950/65 focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
        >
            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5 6 9H3v6h3l5 4V5Z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/>
            </svg>
        </button>

        <div
            x-show="open"
            x-transition
            style="display:none"
            class="absolute right-0 top-11 w-64 rounded-xl border border-white/20 bg-slate-950/85 p-3 text-white shadow-xl backdrop-blur-xl"
        >
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    x-on:click="toggle()"
                    :aria-label="playing ? 'Jeda audio' : 'Putar audio'"
                    class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                >
                    <svg x-show="!playing" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z"/>
                    </svg>
                    <svg x-show="playing" style="display:none" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M7 5h3v14H7zM14 5h3v14h-3z"/>
                    </svg>
                </button>

                <div class="min-w-0 flex-1">
                    <input type="range" min="0" step="0.1"
                        :max="duration || 0"
                        :value="currentTime"
                        x-on:input="seek($event.target.value)"
                        :disabled="!duration"
                        aria-label="Posisi audio"
                        class="h-1 w-full cursor-pointer accent-white disabled:cursor-default"
                    >
                    <div class="mt-1 flex justify-between text-[10px] tabular-nums text-white/75">
                        <span x-text="formatTime(currentTime)">0:00</span>
                        <span x-text="formatTime(duration)">0:00</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

                                @if ($banner->button_text && $safeButtonUrl)
                                    <div class="mt-2.5">
                                        <a href="{{ $safeButtonUrl }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex min-h-8 items-center justify-center rounded-lg border border-current/40 bg-white/10 px-3 py-1.5 text-[11px] font-bold transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-current">
                                            {{ $banner->button_text }}
                                            <span class="ml-2" aria-hidden="true">&rarr;</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="sr-only" aria-live="polite" x-text="`Banner ${index + 1} dari ${count}`"></p>

            @if ($bannerCount > 1)
                <div class="pointer-events-none absolute inset-x-0 bottom-0 z-30 flex items-center justify-between gap-3 bg-gradient-to-t from-slate-950/45 via-slate-950/10 to-transparent px-4 pb-3 pt-8 sm:px-6">
                    

                    <div class="pointer-events-auto flex items-center gap-1.5 rounded-full border border-white/15 bg-slate-950/30 px-2.5 py-1.5 backdrop-blur-sm">
                        <template x-for="dot in count" :key="dot">
                            <button type="button" x-on:click="goTo(dot - 1)"
                                :aria-label="`Banner ${dot}`"
                                :aria-current="index === dot - 1 ? 'true' : 'false'"
                                :class="index === dot - 1 ? 'w-5 bg-white' : 'w-1.5 bg-white/45 hover:bg-white/75'"
                                class="h-1.5 rounded-full transition-all duration-300"></button>
                        </template>
                    </div>

                    <div class="pointer-events-auto flex items-center gap-1.5">
                        <button type="button" x-on:click="prev()" aria-label="Banner sebelumnya"
                            class="grid h-8 w-8 place-items-center rounded-full border border-white/20 bg-slate-950/35 text-white/80 backdrop-blur-sm transition hover:bg-slate-950/55 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4"
                                    d="m15 18-6-6 6-6" />
                            </svg>
                        </button>
                        <button type="button" x-on:click="next()" aria-label="Banner berikutnya"
                            class="grid h-8 w-8 place-items-center rounded-full border border-white/20 bg-slate-950/35 text-white/80 backdrop-blur-sm transition hover:bg-slate-950/55 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4"
                                    d="m9 18 6-6-6-6" />
                            </svg>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    @else
    <div
        class="{{ filled($description) || $showMeta ? 'min-h-[228px]' : 'min-h-0' }} relative z-10 grid gap-7 px-6 py-7 sm:px-8 lg:grid-cols-[minmax(0,1fr)_minmax(290px,390px)] lg:items-center lg:py-6">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <span
                    class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.16em] text-blue-50 shadow-sm backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-300 shadow-[0_0_10px_rgba(252,211,77,0.8)]"
                        aria-hidden="true"></span>
                    {{ $roleLabel }}
                </span>
                <span class="text-[10px] font-semibold uppercase tracking-[0.16em] text-blue-200/70">
                    Diskominfostandi Kota Bekasi
                </span>
            </div>

            @if ($showGreeting)
                <p class="mt-5 text-sm font-medium text-blue-100/80">Selamat datang, {{ $userName }}</p>
            @endif

            <h1
                class="{{ $showGreeting ? 'mt-1.5' : 'mt-5' }} text-[30px] font-bold leading-[1.08] tracking-[-0.03em] text-white sm:text-[38px]">
                {{ $title }}
            </h1>

            @if (filled($description))
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-blue-100/75">
                    {{ $description }}
                </p>
            @endif

            @isset($actions)
                <div class="mt-5 flex flex-wrap items-center gap-2.5">
                    {{ $actions }}
                </div>
            @endisset

            @if ($showMeta)
                <div class="mt-6 flex flex-wrap items-center gap-2.5">
                    @if (filled($dateTime))
                        <span
                            class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-white/10 px-3 py-2 text-xs font-medium text-blue-50 backdrop-blur">
                            <svg class="h-4 w-4 text-sky-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M6.75 3v2.25M17.25 3v2.25M3.75 8.25h16.5M5.25 5.25h13.5A1.5 1.5 0 0 1 20.25 6.75v12A1.5 1.5 0 0 1 18.75 20.25H5.25a1.5 1.5 0 0 1-1.5-1.5v-12a1.5 1.5 0 0 1 1.5-1.5Z" />
                            </svg>
                            {{ $dateTime }} WIB
                        </span>
                    @endif

                    <button type="button" wire:click="$refresh" wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-[#08294a] shadow-lg shadow-black/10 transition hover:-translate-y-0.5 hover:bg-blue-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-sky-300/40 disabled:cursor-wait disabled:opacity-70">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true" wire:loading.remove wire:target="$refresh">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v6h6M20 20v-6h-6M20 9A8 8 0 0 0 5.3 5.3L4 10m16 4-1.3 4.7A8 8 0 0 1 4 15" />
                        </svg>
                        <svg class="h-4 w-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true" wire:loading wire:target="$refresh">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 3a9 9 0 1 0 9 9" />
                        </svg>
                        <span wire:loading.remove wire:target="$refresh">Muat ulang</span>
                        <span wire:loading wire:target="$refresh">Memuat...</span>
                    </button>
                </div>
            @endif
        </div>

        <div class="relative hidden min-h-[210px] items-center justify-center lg:flex">
            <span class="absolute inset-y-5 left-0 w-px bg-gradient-to-b from-transparent via-white/20 to-transparent"
                aria-hidden="true"></span>
            <span class="absolute inset-x-6 top-1/2 h-44 -translate-y-1/2 rounded-full bg-sky-300/15 blur-3xl"
                aria-hidden="true"></span>

            <div
                class="relative z-10 w-full max-w-[400px] rounded-2xl border border-white/10 bg-white/[0.07] p-2 shadow-2xl shadow-black/10 backdrop-blur-sm">
                <x-dashboard.hero-illustration class="h-auto w-full drop-shadow-[0_18px_30px_rgba(2,6,23,0.25)]" />
            </div>

            <span
                class="absolute bottom-0 right-1 inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-[#08294a]/80 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-blue-100 shadow-lg backdrop-blur"
                aria-hidden="true">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-300"></span>
                Kota Bekasi
            </span>
        </div>
    </div>
    @endif

    </section>
