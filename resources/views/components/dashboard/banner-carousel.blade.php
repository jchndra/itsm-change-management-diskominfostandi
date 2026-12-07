@props(['banners'])

@if ($banners->isNotEmpty())
    <section aria-labelledby="dashboard-banner-heading" class="dashboard-rise relative">
        <div class="mb-3 flex items-center justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-blue-600">
                    Informasi Dashboard
                </p>
                <h2 id="dashboard-banner-heading" class="mt-0.5 text-base font-bold tracking-tight text-slate-900">
                    Informasi untuk Anda
                </h2>
            </div>

            @if ($banners->count() > 1)
                <span class="shrink-0 text-[11px] font-medium text-slate-500">
                    {{ $banners->count() }} informasi
                </span>
            @endif
        </div>

        <div class="flex snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain pb-3"
            aria-label="Daftar banner dashboard">
            @foreach ($banners as $banner)
                @php
                    $backgroundColor = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $banner->background_color)
                        ? $banner->background_color
                        : '#1D4ED8';

                    $textColor = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $banner->text_color)
                        ? $banner->text_color
                        : '#FFFFFF';

                    $buttonScheme = is_string($banner->button_url)
                        ? parse_url($banner->button_url, PHP_URL_SCHEME)
                        : null;

                    $safeButtonUrl = in_array(strtolower((string) $buttonScheme), ['http', 'https'], true)
                        ? $banner->button_url
                        : null;
                @endphp

                <article
                    class="relative flex min-h-52 basis-[min(88vw,34rem)] shrink-0 snap-start flex-col justify-between overflow-hidden rounded-2xl border border-black/5 p-5 shadow-sm sm:p-6"
                    style="background-color: {{ $backgroundColor }}; color: {{ $textColor }};">
                    <div class="pointer-events-none absolute -right-10 -top-12 h-40 w-40 rounded-full border border-current opacity-10"
                        aria-hidden="true"></div>

                    <div class="relative">
                        @if ($banner->label)
                            <p class="mb-3 inline-flex rounded-full border border-current/25 bg-black/10 px-3 py-1 text-[10px] font-bold uppercase tracking-wider">
                                {{ $banner->label }}
                            </p>
                        @endif

                        <h3 class="max-w-2xl text-xl font-bold leading-tight tracking-tight sm:text-2xl">
                            {{ $banner->title }}
                        </h3>

                        @if ($banner->description)
                            <p class="mt-2 max-w-2xl text-sm leading-relaxed opacity-90">
                                {{ $banner->description }}
                            </p>
                        @endif

                        @if ($banner->image_path)
                            <div class="mt-4 overflow-hidden rounded-xl border border-current/20 bg-black/10">
                                <img
                                    src="{{ route('dashboard-banners.media', ['banner' => $banner->id, 'type' => 'image']) }}"
                                    alt="{{ $banner->title }}"
                                    loading="lazy"
                                    class="max-h-64 w-full object-cover"
                                >
                            </div>
                        @endif

                        @if ($banner->highlight_text)
                            <p class="mt-4 inline-flex max-w-full rounded-xl border border-current/20 bg-black/10 px-3 py-2 text-sm font-semibold">
                                {{ $banner->highlight_text }}
                            </p>
                        @endif

                        @if ($banner->quote_text)
                            <blockquote class="mt-4 max-w-2xl border-l-2 border-current/50 pl-3 text-sm italic opacity-90">
                                {{ $banner->quote_text }}
                            </blockquote>
                        @endif
                    </div>

                    @if ($banner->audio_path)
                        <div class="relative mt-4 rounded-xl border border-current/20 bg-black/10 p-3">
                            <p class="mb-2 text-xs font-semibold">Audio informasi</p>
                            <audio
                                controls
                                preload="none"
                                class="w-full"
                            >
                                <source
                                    src="{{ route('dashboard-banners.media', ['banner' => $banner->id, 'type' => 'audio']) }}"
                                >
                                Browser Anda tidak mendukung pemutar audio.
                            </audio>
                        </div>
                    @endif

                    @if ($banner->button_text && $safeButtonUrl)
                        <div class="relative mt-5">
                            <a href="{{ $safeButtonUrl }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center justify-center rounded-xl border border-current/40 bg-black/10 px-4 py-2 text-xs font-bold transition hover:bg-black/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-current">
                                {{ $banner->button_text }}
                                <span class="ml-2" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
@endif