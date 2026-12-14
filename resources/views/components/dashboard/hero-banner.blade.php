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
                        this.$nextTick(() => this.syncBannerAudio());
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
                        this.syncBannerAudio();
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
                syncBannerAudio() {
                    const scroller = this.$refs.scroller;

                    if (!scroller) {
                        return;
                    }

                    const slides = Array.from(scroller.children);
                    const hasClones = slides.some((slide) => slide.hasAttribute('data-banner-clone'));
                    const activeSlideIndex = hasClones ? this.index + 1 : this.index;

                    slides.forEach((slide, slideIndex) => {
                        slide.querySelectorAll('audio[data-banner-audio]').forEach((audio) => {
                            if (slideIndex !== activeSlideIndex) {
                                audio.pause();

                                try {
                                    audio.currentTime = 0;
                                } catch (_) {
                                    // Metadata audio mungkin belum tersedia.
                                }
                            }
                        });
                    });

                    const activeSlide = slides[activeSlideIndex];

                    if (!activeSlide) {
                        return;
                    }

                    const activeAudio = activeSlide.querySelector('audio[data-banner-audio]');

                    if (!activeAudio || !activeAudio.paused) {
                        return;
                    }

                    const playAttempt = activeAudio.play();

                    if (playAttempt && typeof playAttempt.catch === 'function') {
                        playAttempt.catch(() => {});
                    }
                },
                startAutoplay() {
                    this.stopAutoplay();

                    if (!this.autoplay || this.count <= 1) {
                        return;
                    }

                    this.autoTimer = setInterval(() => {
                        if (!this.paused && !this.scrolling && !document.hidden) {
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
            x-effect="syncBannerAudio(index)"
            x-on:mouseenter="pauseAutoplay()"
            x-on:mouseleave="resumeAutoplay()"
            x-on:focusin="pauseAutoplay()"
            x-on:focusout="$nextTick(() => { if (!$el.contains(document.activeElement)) resumeAutoplay() })"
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
                    @endphp

                    <div class="relative isolate flex h-full w-full min-w-0 shrink-0 snap-start items-center"
                        role="group"
                        aria-roledescription="slide"
                        aria-label="{{ $loop->iteration }} dari {{ $bannerCount }}"
                        style="background-color: {{ $bannerBackground }}; color: {{ $bannerText }};">

                        @if ($banner->template === 'invitation')
                            <x-dashboard.banner-invitation :title="$banner->title" :description="$banner->description"
                                :content="$banner->detail?->content ?? []" :design="$banner->detail?->design_settings ?? []"
                                :background-color="$banner->background_color" :text-color="$banner->text_color"
                                :label="$banner->label" :button-text="$banner->button_text"
                                :button-action="$banner->button_action" :button-url="$banner->button_url"
                                :attachments="$banner->attachments" :banner-id="$banner->id" />
                        @elseif ($banner->template === 'system_update')
                            <x-dashboard.banner-system-update :title="$banner->title" :description="$banner->description"
                                :content="$banner->detail?->content ?? []" :design="$banner->detail?->design_settings ?? []"
                                :label="$banner->label" :button-text="$banner->button_text"
                                :button-action="$banner->button_action" :button-url="$banner->button_url"
                                :attachments="$banner->attachments" :banner-id="$banner->id" />
                        @elseif ($banner->template === 'announcement')
                            <x-dashboard.banner-announcement :title="$banner->title"
                                :content="$banner->detail?->content ?? []" :design="$banner->detail?->design_settings ?? []"
                                :label="$banner->label" :button-text="$banner->button_text"
                                :button-action="$banner->button_action" :button-url="$banner->button_url"
                                :attachments="$banner->attachments" :banner-id="$banner->id"
                                :download-attachment-id="data_get($banner->detail?->design_settings, 'download_attachment_id')" />
                        @elseif ($banner->template === 'quote_motivation')
    @if (data_get($banner->detail?->design_settings, 'quote_layout', '1') === '2')
        <x-dashboard.banner-quote-two
            :content="[
                'quote2_text' => data_get($banner->detail?->content, 'quote_text'),
                'quote2_author_name' => data_get($banner->detail?->content, 'author_name'),
                'quote2_author_unit' => data_get($banner->detail?->content, 'author_unit'),
            ]"
            :design="$banner->detail?->design_settings ?? []"
            :background-color="$banner->background_color" :text-color="$banner->text_color"
            :attachments="$banner->attachments" :banner-id="$banner->id"
            :creator="$banner->creator" />
    @else
        <x-dashboard.banner-quote-motivation
            :content="$banner->detail?->content ?? []" :design="$banner->detail?->design_settings ?? []"
            :background-color="$banner->background_color" :text-color="$banner->text_color"
            :attachments="$banner->attachments" :banner-id="$banner->id"
            :creator="$banner->creator" />
    @endif
                        @elseif ($banner->template === 'quote_2')
                            <x-dashboard.banner-quote-two
                                :content="$banner->detail?->content ?? []" :design="$banner->detail?->design_settings ?? []"
                                :background-color="$banner->background_color" :text-color="$banner->text_color"
                                :attachments="$banner->attachments" :banner-id="$banner->id"
                                :creator="$banner->creator" />
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="sr-only" aria-live="polite" x-text="`Banner ${index + 1} dari ${count}`"></p>

            @if ($bannerCount > 1)
                <div class="pointer-events-none absolute inset-x-0 bottom-0 z-30 grid grid-cols-[1fr_auto_1fr] items-center gap-3 bg-gradient-to-t from-slate-950/45 via-slate-950/10 to-transparent px-4 pb-3 pt-8 sm:px-6">

                    <div class="pointer-events-auto col-start-2 flex items-center gap-2 justify-self-center">
                        <template x-for="dot in count" :key="dot">
                            <button type="button" x-on:click="goTo(dot - 1)"
                                :aria-label="`Banner ${dot}`"
                                :aria-current="index === dot - 1 ? 'true' : 'false'"
                                :class="index === dot - 1 ? 'w-7 bg-white' : 'w-1.5 bg-white/45 hover:bg-white/75'"
                                class="h-1.5 rounded-full transition-all duration-300"></button>
                        </template>
                    </div>

                    <div class="pointer-events-auto col-start-3 flex items-center gap-1.5 justify-self-end">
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
