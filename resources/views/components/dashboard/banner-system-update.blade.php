@props([
    'title',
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

    $paletteKey = (string) ($design['palette'] ?? \App\Services\DashboardBannerService::SYSTEM_UPDATE_DEFAULT_PALETTE);
    $allSystemPalettes = \App\Services\DashboardBannerService::SYSTEM_UPDATE_ALL_PALETTES;
    $palette = $allSystemPalettes[$paletteKey]
        ?? $allSystemPalettes[\App\Services\DashboardBannerService::SYSTEM_UPDATE_DEFAULT_PALETTE];

    $isLightPalette = $paletteKey === 'white';

    $systemUpdateLayout = in_array(
        (string) ($design['system_update_layout'] ?? '1'),
        ['1', '2'],
        true
    )
        ? (string) ($design['system_update_layout'] ?? '1')
        : '1';

    $isLayoutTwo = $systemUpdateLayout === '2';

    $allLayoutTwoPalettes = \App\Services\DashboardBannerService::SYSTEM_UPDATE_LAYOUT_TWO_WAVES
        + \App\Services\DashboardBannerService::SYSTEM_UPDATE_LAYOUT_TWO_LEGACY_WAVES;
    $layoutTwoPalette = $allLayoutTwoPalettes[$paletteKey]
        ?? $allLayoutTwoPalettes[
            \App\Services\DashboardBannerService::SYSTEM_UPDATE_DEFAULT_PALETTE
        ];

    $svgId = 'system-update-' . str_replace('-', '', (string) \Illuminate\Support\Str::uuid());

    $resolvedTextColor = $isLightPalette ? '#111827' : '#FFFFFF';

    $gradientStart = $isLightPalette
        ? 'color-mix(in srgb, ' . $palette['start'] . ' 88%, #E2E8F0 12%)'
        : 'color-mix(in srgb, ' . $palette['start'] . ' 22%, #020617 78%)';

    $backgroundImage = 'radial-gradient(ellipse 85% 75% at 100% 78%, color-mix(in srgb, ' . $palette['end'] . ' 88%, white 12%) 0%, transparent 68%), '
        . 'radial-gradient(ellipse 68% 48% at 0% 100%, rgba(225, 245, 255, .92) 0%, rgba(190, 225, 255, .58) 32%, transparent 72%), '
        . 'linear-gradient(165deg, ' . $gradientStart . ' 0%, ' . $palette['start'] . ' 48%, ' . $palette['end'] . ' 100%)';





    $containerStyle = $isLayoutTwo
        ? 'color: ' . $resolvedTextColor . '; background-color: ' . $layoutTwoPalette['base']['start'] . ';'
        : 'color: ' . $resolvedTextColor . '; background-color: ' . $palette['start'] . '; background-image: ' . $backgroundImage . ';';

    $metaItems = array_values(array_filter([
        $content['system_name'] ?? null,
        filled($content['version'] ?? null) ? 'Versi '.$content['version'] : null,
        $content['change_category'] ?? null,
    ]));
@endphp
    <div class="relative isolate flex h-full w-full items-center overflow-hidden font-sans px-6 py-5 sm:px-10"
        style="{{ $containerStyle }}">






    @if ($isLayoutTwo)
        <svg
            class="pointer-events-none absolute inset-0 h-full w-full"
            viewBox="0 0 1200 500"
            preserveAspectRatio="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true">
            <defs>
                <linearGradient id="bgBase-{{ $svgId }}" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="{{ $layoutTwoPalette['base']['start'] }}" />
                    <stop offset="50%" stop-color="{{ $layoutTwoPalette['base']['middle'] }}" />
                    <stop offset="100%" stop-color="{{ $layoutTwoPalette['base']['end'] }}" />
                </linearGradient>

                <linearGradient id="waveLight-{{ $svgId }}" x1="0%" y1="20%" x2="90%" y2="80%">
                    <stop offset="0%" stop-color="{{ $layoutTwoPalette['wave']['start'] }}" />
                    <stop offset="45%" stop-color="{{ $layoutTwoPalette['wave']['middle'] }}" />
                    <stop offset="85%" stop-color="{{ $layoutTwoPalette['wave']['late'] }}" />
                    <stop offset="100%" stop-color="{{ $layoutTwoPalette['wave']['end'] }}" />
                </linearGradient>

                <linearGradient id="blobDark-{{ $svgId }}" x1="0%" y1="100%" x2="100%" y2="0%">
                    <stop offset="0%" stop-color="{{ $layoutTwoPalette['blob']['start'] }}" />
                    <stop offset="55%" stop-color="{{ $layoutTwoPalette['blob']['middle'] }}" />
                    <stop offset="100%" stop-color="{{ $layoutTwoPalette['blob']['end'] }}" />
                </linearGradient>
            </defs>

            <rect width="1200" height="500" fill="url(#bgBase-{{ $svgId }})" />

            <path
                d="M 470,0 C 660,-15 830,35 830,165 C 830,275 675,335 585,500 L 0,500 L 0,0 Z"
                fill="url(#waveLight-{{ $svgId }})" />

            <path
                d="M 1200,235 C 1110,195 1015,190 935,235 C 855,280 810,355 815,500 L 1200,500 Z"
                fill="url(#blobDark-{{ $svgId }})" />

            <path
                d="M 660,-15 C 785,15 830,90 830,165 C 830,120 770,35 660,-15 Z"
                fill="#ffffff"
                opacity="0.08" />
        </svg>
    @endif

    <div
        class="relative z-10 flex max-h-full w-full max-w-3xl min-w-0 flex-col overflow-y-auto pr-1 [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1 [&::-webkit-scrollbar-thumb]:rounded-full {{ $isLightPalette ? '[&::-webkit-scrollbar-thumb]:bg-slate-400/40' : '[&::-webkit-scrollbar-thumb]:bg-white/30' }}">
        <div class="flex flex-wrap items-center gap-2">
            <span
                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[9px] font-bold uppercase tracking-[0.18em] backdrop-blur-sm {{ $isLightPalette ? 'border-slate-300 bg-slate-900/5 text-slate-700' : 'border-white/25 bg-white/10 text-white' }}">
                <span class="h-1.5 w-1.5 rounded-full {{ $isLightPalette ? 'bg-slate-700' : 'bg-white shadow-[0_0_10px_rgba(255,255,255,0.8)]' }}"
                    aria-hidden="true"></span>
                {{ filled($label) ? $label : 'Update Sistem' }}
            </span>

            @if (filled($content['version'] ?? null))
                <span class="rounded-full border px-2.5 py-1 text-[9px] font-semibold uppercase tracking-[0.12em] {{ $isLightPalette ? 'border-slate-200 bg-slate-900/5 text-slate-600' : 'border-white/20 bg-slate-950/15 text-white/85' }}">
                    v{{ $content['version'] }}
                </span>
            @endif
        </div>

        <h2 class="mt-2 line-clamp-2 max-w-2xl text-[25px] font-bold leading-[1.25] tracking-[-0.03em] sm:text-[32px]">
            {{ $title }}
        </h2>



        @if ($metaItems !== [])
            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                @foreach ($metaItems as $item)
                    <span
                        class="rounded-md border px-2 py-1 text-[9px] font-semibold tracking-wide backdrop-blur-sm {{ $isLightPalette ? 'border-slate-200 bg-slate-900/5 text-slate-600' : 'border-white/15 bg-white/10 text-white/85' }}">
                        {{ $item }}
                    </span>
                @endforeach
            </div>
        @endif

        <x-dashboard.banner-button class="mt-3" :text="$buttonText" :action="$buttonAction" :url="$buttonUrl"
            :attachments="$attachments" :banner-id="$bannerId"
            :variant="$isLightPalette ? 'system-light' : 'system'" :preview="$preview" />
    </div>
</div>
