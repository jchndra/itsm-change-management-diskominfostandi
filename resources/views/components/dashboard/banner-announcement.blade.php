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
    $design = is_array($design) ? $design : [];

    $announcementLayout = in_array(
        (string) ($design['announcement_layout'] ?? '1'),
        ['1', '2'],
        true
    )
        ? (string) ($design['announcement_layout'] ?? '1')
        : '1';

    $isLayoutTwo = $announcementLayout === '2';

    $presetKey = (string) ($design['gradient_preset'] ?? \App\Services\DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT);

    $allAnnouncementGradients = \App\Services\DashboardBannerService::ANNOUNCEMENT_GRADIENTS
        + \App\Services\DashboardBannerService::ANNOUNCEMENT_LEGACY_GRADIENTS;

    $preset = $allAnnouncementGradients[$presetKey]
        ?? $allAnnouncementGradients[\App\Services\DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT];

    $isLightLayoutOne = ! $isLayoutTwo && $presetKey === 'white';

    $linePresetKey = (string) (
        $design['announcement_line_preset']
        ?? \App\Services\DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_DEFAULT_LINE_COLOR
    );

    $allLinePresets = \App\Services\DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LINE_COLORS
        + \App\Services\DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LEGACY_LINE_COLORS;

    $linePreset = $allLinePresets[$linePresetKey]
        ?? $allLinePresets[
            \App\Services\DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_DEFAULT_LINE_COLOR
        ];

    $lineColor = $linePreset['color'];

    $resolvedLabel = filled($label) ? $label : 'PENGUMUMAN';

    $contentClasses = $isLayoutTwo
        ? ($preview
            ? 'relative z-10 flex max-h-full w-full max-w-[760px] min-w-0 flex-col items-center justify-center overflow-hidden px-5 py-3 text-center sm:px-8'
            : 'relative z-10 flex max-h-full w-full max-w-[760px] min-w-0 flex-col items-center justify-center overflow-hidden px-8 py-5 text-center sm:px-10')
        : ($preview
            ? 'relative z-10 flex max-h-full w-full max-w-2xl min-w-0 flex-col justify-center overflow-hidden px-5 py-3'
            : 'relative z-10 flex max-h-full w-full max-w-2xl min-w-0 flex-col justify-center overflow-hidden px-8 py-5');

    $labelClasses = $isLayoutTwo
        ? 'inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1 text-[9px] font-bold uppercase tracking-[0.18em] text-slate-600'
        : ($isLightLayoutOne
            ? 'text-[9px] font-bold uppercase tracking-[0.22em] text-slate-600'
            : 'text-[9px] font-bold uppercase tracking-[0.22em] text-white/90');

    $titleClasses = $isLayoutTwo
        ? ($preview
            ? 'mt-3 line-clamp-2 max-w-[680px] text-[25px] font-bold leading-[1.25] tracking-[-0.035em] text-slate-900 sm:text-[32px]'
            : 'mt-3 line-clamp-3 max-w-[760px] text-[25px] font-bold leading-[1.25] tracking-[-0.035em] text-slate-900 sm:text-[32px]')
        : ($preview
            ? 'mt-2 line-clamp-2 text-[25px] font-bold leading-[1.25] tracking-[-0.02em]'
            : 'mt-3 line-clamp-3 text-[25px] font-bold leading-[1.25] tracking-[-0.02em] sm:text-[32px]');

    $actionsClasses = $isLayoutTwo
        ? ($preview
            ? 'mt-4 flex w-full flex-wrap items-center justify-center gap-2.5 sm:gap-3'
            : 'mt-5 flex w-full flex-wrap items-center justify-center gap-3 sm:gap-4')
        : ($preview
            ? 'mt-3 flex flex-wrap items-center gap-x-4 gap-y-2'
            : 'mt-6 flex flex-wrap items-center gap-x-6 gap-y-3');

@endphp

<div class="relative isolate flex h-full w-full items-center overflow-hidden font-sans {{ $isLayoutTwo ? 'justify-center border border-[#eef0f3] bg-white px-5 py-5 text-slate-900 sm:px-8 lg:px-10' : ($isLightLayoutOne ? 'text-slate-900' : 'text-white') }}"
    @if ($isLayoutTwo)
        style="background-color: #FAFAFA; color: #0F172A;"
    @elseif ($isLightLayoutOne)
        style="background-color: #FAFAFA; color: #111827;"
    @else
        style="background-image: linear-gradient(120deg, {{ $preset['start'] }} 0%, {{ $preset['end'] }} 100%);"
    @endif>

    @if ($isLayoutTwo)
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            <svg class="absolute inset-0 h-full w-full" viewBox="0 0 1200 276"
                preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <g fill="none" stroke="{{ $lineColor }}" stroke-width="34" stroke-linecap="round"
                    stroke-linejoin="round" vector-effect="non-scaling-stroke">
                    <path d="M -30 260 C 50 195, 85 65, 205 40 C 285 24, 335 72, 300 135 C 265 198, 170 195, 130 245 C 105 275, 130 298, 168 290" />
                    <path d="M 225 315 C 220 225, 340 205, 360 278" />
                    <path d="M 1230 90 C 1135 35, 1010 18, 895 50 C 795 78, 765 155, 825 200 C 885 242, 980 205, 1050 225 C 1120 245, 1170 280, 1230 320" />
                    <path d="M 560 318 C 565 195, 690 185, 730 230 C 765 270, 725 310, 665 300" />
                </g>
            </svg>
        </div>
    @else
    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        {{-- Tekstur pola titik-titik kecil --}}
        <div class="absolute inset-0 opacity-60"
            style="background-image: radial-gradient({{ $isLightLayoutOne ? 'rgba(15,23,42,0.08)' : 'rgba(255,255,255,0.16)' }} 1px, transparent 1.4px); background-size: 22px 22px;">
        </div>

        {{-- Ornamen lengkung geometris besar pada sisi kanan --}}
        <div
            class="absolute -right-[18%] top-[-55%] h-[210%] w-[58%] rotate-[22deg] rounded-[100%] {{ $isLightLayoutOne ? 'bg-slate-900/5' : 'bg-white/10' }}">
        </div>
        <div
            class="absolute -right-[6%] top-[-40%] h-[180%] w-[42%] rotate-[22deg] rounded-[100%] border {{ $isLightLayoutOne ? 'border-slate-900/10' : 'border-white/10' }}">
        </div>

        <svg class="absolute -right-10 top-1/2 hidden h-64 w-64 -translate-y-1/2 {{ $isLightLayoutOne ? 'text-slate-900/10' : 'text-white/15' }} md:block"
            viewBox="0 0 200 200" fill="none">
            <circle cx="100" cy="100" r="82" stroke="currentColor" stroke-width="1.2" />
            <circle cx="100" cy="100" r="60" stroke="currentColor" stroke-width="1" opacity=".7" />
            <circle cx="100" cy="100" r="38" stroke="currentColor" stroke-width="1" opacity=".5" />
            <path d="M100 18v22M100 160v22M18 100h22M160 100h22" stroke="currentColor" stroke-width="1.2"
                stroke-linecap="round" opacity=".7" />
        </svg>

        <div class="absolute -left-24 -top-28 h-64 w-64 rounded-full {{ $isLightLayoutOne ? 'bg-slate-900/5' : 'bg-white/10' }} blur-3xl"></div>
    </div>
    @endif

    <div class="{{ $contentClasses }}">
        <p class="{{ $labelClasses }}">
            {{ $resolvedLabel }}
        </p>

        <h2 class="{{ $titleClasses }}">
            {{ $title }}
        </h2>

        <div class="{{ $actionsClasses }}">
            <x-dashboard.banner-button :text="$buttonText" :action="$buttonAction" :url="$buttonUrl"
                :attachments="$attachments" :banner-id="$bannerId"

                variant="announcement" :layout="$announcementLayout" :light="$isLightLayoutOne" :preview="$preview" />

        </div>
    </div>
</div>
