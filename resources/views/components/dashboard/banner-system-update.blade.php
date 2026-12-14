@props([
    'title',
    'description' => null,
    'content' => [],
    'design' => [],
    'label' => null,
    'buttonText' => null,
    'buttonAction' => null,
    'buttonUrl' => null,
    'attachments' => null,
    'bannerId' => null,
    'preview' => false,
])

@php
    $content = is_array($content) ? $content : [];

    $paletteKey = (string) ($design['palette'] ?? 'blue');
    $palette = \App\Services\DashboardBannerService::SYSTEM_UPDATE_PALETTES[$paletteKey]
        ?? \App\Services\DashboardBannerService::SYSTEM_UPDATE_PALETTES['blue'];



    $systemGridId = 'system-grid-'.md5((string) ($bannerId ?? 'preview').$title);

    $metaItems = array_values(array_filter([
        $content['system_name'] ?? null,
        filled($content['version'] ?? null) ? 'Versi '.$content['version'] : null,
        $content['change_category'] ?? null,
    ]));
@endphp
    <div class="relative isolate flex h-full w-full items-center overflow-hidden px-6 py-5 sm:px-10"
        style="color: #FFFFFF;
            background-color: {{ $palette['start'] }};
            background-image:
                radial-gradient(ellipse 85% 75% at 100% 78%, color-mix(in srgb, {{ $palette['end'] }} 88%, white 12%) 0%, transparent 68%),
                radial-gradient(ellipse 68% 48% at 0% 100%, rgba(225, 245, 255, .92) 0%, rgba(190, 225, 255, .58) 32%, transparent 72%),
                linear-gradient(165deg, color-mix(in srgb, {{ $palette['start'] }} 22%, #020617 78%) 0%, {{ $palette['start'] }} 48%, {{ $palette['end'] }} 100%);
        ">




    <div class="pointer-events-none absolute inset-0 opacity-40" aria-hidden="true">
        <svg class="h-full w-full text-white/25">
            <defs>
                <pattern id="{{ $systemGridId }}" width="34" height="34" patternUnits="userSpaceOnUse">
                    <path d="M34 0H0V34" fill="none" stroke="currentColor" stroke-width="1" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#{{ $systemGridId }})" />
        </svg>
    </div>

    <div
        class="relative z-10 flex max-h-full w-full max-w-3xl min-w-0 flex-col overflow-y-auto pr-1 [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-white/30">
        <div class="flex flex-wrap items-center gap-2">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[9px] font-bold uppercase tracking-[0.18em] backdrop-blur-sm border-white/25 bg-white/10 text-white">
                <span class="h-1.5 w-1.5 rounded-full bg-white shadow-[0_0_10px_rgba(255,255,255,0.8)]"
                    aria-hidden="true"></span>
                {{ filled($label) ? $label : 'Update Sistem' }}
            </span>

            @if (filled($content['version'] ?? null))
                <span class="rounded-full border px-2.5 py-1 text-[9px] font-bold uppercase tracking-[0.12em] border-white/20 bg-slate-950/15 text-white/85">
                    v{{ $content['version'] }}
                </span>
            @endif
        </div>

        <h2 class="mt-2 line-clamp-2 max-w-2xl text-[26px] font-bold leading-[1.06] tracking-[-0.03em] sm:text-[32px]">
            {{ $title }}
        </h2>

        @if (filled($description))
            <p class="mt-1.5 line-clamp-2 max-w-2xl text-[11px] leading-relaxed text-white/85 sm:text-xs">
                {{ $description }}
            </p>
        @endif

        @if ($metaItems !== [])
            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                @foreach ($metaItems as $item)
                    <span
                        class="rounded-md border px-2 py-1 text-[9px] font-semibold tracking-wide backdrop-blur-sm border-white/15 bg-white/10 text-white/85">
                        {{ $item }}
                    </span>
                @endforeach
            </div>
        @endif

        <x-dashboard.banner-button class="mt-3" :text="$buttonText" :action="$buttonAction" :url="$buttonUrl"
            :attachments="$attachments" :banner-id="$bannerId" variant="system" :preview="$preview" />
    </div>
</div>
