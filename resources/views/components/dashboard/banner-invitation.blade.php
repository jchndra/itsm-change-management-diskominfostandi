@props([
    'title',
    'description' => null,
    'content' => [],
    'design' => [],
    'backgroundColor' => '#7F1D1D',
    'textColor' => '#FFFFFF',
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

    $invitationLayout = in_array(
        (string) ($design['invitation_layout'] ?? '1'),
        ['1', '2'],
        true
    )
        ? (string) ($design['invitation_layout'] ?? '1')
        : '1';

    $gradientStart = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $backgroundColor)
        ? $backgroundColor
        : '#7F1D1D';

    $gradientEnd = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) ($design['background_end'] ?? ''))
        ? $design['background_end']
        : '#9A3412';

    $isLayoutTwoDark = $invitationLayout === '2'
        && (string) ($design['invitation_gradient_preset'] ?? '') === 'layout2_black';

    $resolvedTextColor = $isLayoutTwoDark
        ? '#FFFFFF'
        : (preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $textColor)
            ? $textColor
            : '#FFFFFF');

    $resolvedBackground = $invitationLayout === '2'
        ? ($isLayoutTwoDark ? '#1A0C13' : '#FAFAFA')
        : $gradientStart;

    $envelopeBaseFill = $isLayoutTwoDark ? '#FFFFFF' : '#F3EEFF';
    $envelopeFoldFill = $isLayoutTwoDark ? '#F8F7FF' : '#E8DFFF';
    $envelopeTopStroke = $isLayoutTwoDark ? '#EAE6FF' : '#B9A6E8';
    $envelopeBottomStroke = $isLayoutTwoDark ? '#F0EDFF' : '#C4B5FD';

    $backgroundImage = $invitationLayout === '2'
        ? 'none'
        : "radial-gradient(ellipse 72% 100% at 50% 35%, color-mix(in srgb, {$gradientEnd} 65%, white 35%) 0%, {$gradientEnd} 48%, transparent 82%), linear-gradient(135deg, {$gradientStart} 0%, {$gradientEnd} 100%)";

    $dateTime = trim(implode(' · ', array_filter([
        $content['event_date'] ?? null,
        $content['event_time'] ?? null,
    ])));

    $location = trim((string) ($content['location'] ?? ''));
@endphp

<div class="relative isolate flex h-full w-full items-center justify-center overflow-hidden font-sans px-5 py-5 {{ $invitationLayout === '2' ? 'sm:px-8 lg:px-10' : 'sm:px-20 lg:px-24' }}"
    style="color: {{ $resolvedTextColor }}; background-color: {{ $resolvedBackground }}; background-image: {{ $backgroundImage }};">

    @if ($invitationLayout === '2')
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            <div class="absolute -bottom-[70px] -left-[70px] h-[250px] w-[250px] -rotate-45 rounded-full border-[35px] border-violet-500 [mask-image:linear-gradient(45deg,#000_30%,transparent_80%)] drop-shadow-[0_0_25px_rgba(139,92,246,0.6)]"></div>
            <div class="absolute -right-[70px] -top-[70px] h-[250px] w-[250px] rotate-[135deg] rounded-full border-[35px] border-violet-500 [mask-image:linear-gradient(45deg,#000_30%,transparent_80%)] drop-shadow-[0_0_25px_rgba(139,92,246,0.6)]"></div>
        </div>
    @else
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            {{-- Amplop kiri: sisi atas diagonal menuju bagian tengah --}}
            <svg class="absolute -bottom-[25%] -left-[10%] h-[68%] w-[40%] min-w-0 -rotate-[12deg] drop-shadow-[0_8px_12px_rgba(30,20,70,0.12)]"
                viewBox="0 0 520 360" preserveAspectRatio="none">
                <path d="M18 55H502Q520 55 520 73V342Q520 360 502 360H18Q0 360 0 342V73Q0 55 18 55Z"
                    fill="{{ $envelopeBaseFill }}"/>
                <path d="M0 78L260 238L520 78V342Q520 360 502 360H18Q0 360 0 342Z"
                    fill="{{ $envelopeFoldFill }}"/>
                <path d="M0 78L260 238L0 342Z"
                    fill="{{ $envelopeBaseFill }}"/>
                <path d="M0 342L260 205L520 342Z"
                    fill="{{ $envelopeBaseFill }}"/>
                <path d="M0 78L260 238L520 78"
                    fill="none" stroke="{{ $envelopeTopStroke }}" stroke-width="5"/>
                <path d="M0 342L260 205L520 342"
                    fill="none" stroke="{{ $envelopeBottomStroke }}" stroke-width="3"/>
            </svg>

            {{-- Amplop kanan --}}
            <svg class="absolute -bottom-[25%] -right-[10%] h-[68%] w-[40%] min-w-0 rotate-[12deg] -scale-x-100 drop-shadow-[0_8px_12px_rgba(30,20,70,0.12)]"
                viewBox="0 0 520 360" preserveAspectRatio="none">
                <path d="M18 55H502Q520 55 520 73V342Q520 360 502 360H18Q0 360 0 342V73Q0 55 18 55Z"
                    fill="{{ $envelopeBaseFill }}"/>
                <path d="M0 78L260 238L520 78V342Q520 360 502 360H18Q0 360 0 342Z"
                    fill="{{ $envelopeFoldFill }}"/>
                <path d="M0 78L260 238L0 342Z"
                    fill="{{ $envelopeBaseFill }}"/>
                <path d="M0 342L260 205L520 342Z"
                    fill="{{ $envelopeBaseFill }}"/>
                <path d="M0 78L260 238L520 78"
                    fill="none" stroke="{{ $envelopeTopStroke }}" stroke-width="5"/>
                <path d="M0 342L260 205L520 342"
                    fill="none" stroke="{{ $envelopeBottomStroke }}" stroke-width="3"/>
            </svg>
        </div>
    @endif
    <div
        class="relative z-20 flex max-h-full w-full {{ $invitationLayout === '2' ? 'max-w-[720px]' : 'max-w-2xl' }} min-w-0 flex-col items-center overflow-y-auto text-center [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-slate-300/50">
        <div class="{{ $invitationLayout === '2'
            ? ($isLayoutTwoDark
                ? 'mb-3 inline-flex flex-wrap items-center justify-center gap-x-2 gap-y-1 rounded-full bg-white/10 px-3.5 py-1.5 text-violet-100'
                : 'mb-3 inline-flex flex-wrap items-center justify-center gap-x-2 gap-y-1 rounded-full bg-violet-50 px-3.5 py-1.5 text-violet-700')
            : 'flex flex-wrap items-center justify-center gap-x-2.5 gap-y-1' }}">
            @if ($invitationLayout === '2')
                <svg class="h-3 w-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 16v-4M12 8h.01"/>
                </svg>
            @endif
            <p class="text-[9px] font-bold uppercase tracking-[0.32em] opacity-90">
                {{ filled($label) ? $label : 'Undangan' }}
            </p>

            @if (filled($content['letter_number'] ?? null))
                <span class="h-1 w-1 rounded-full bg-current/50" aria-hidden="true"></span>
                <p class="text-[9px] font-semibold uppercase tracking-[0.14em] opacity-75">
                    Nomor: {{ $content['letter_number'] }}
                </p>
            @endif
        </div>

        @if (filled($content['invitation_target'] ?? null))
            <p class="mt-1.5 text-[10px] font-medium uppercase tracking-[0.16em] opacity-80">
                Kepada Yth. {{ $content['invitation_target'] }}
            </p>
        @endif

        <h2 class="mt-1.5 line-clamp-3 max-w-2xl font-sans leading-[1.25] {{ $invitationLayout === '2' ? 'text-[25px] font-bold tracking-[-0.04em] sm:text-[32px]' : 'text-[25px] font-bold tracking-[-0.02em] sm:text-[32px]' }}">
            {{ $title }}
        </h2>

        @if (filled($description))
            <p class="mt-1.5 line-clamp-2 max-w-xl text-[11px] leading-relaxed {{ $invitationLayout === '2' ? ($isLayoutTwoDark ? 'text-white/70 sm:text-[12.5px]' : 'text-slate-500 sm:text-[12.5px]') : 'opacity-90 sm:text-[12.5px]' }}">
                {{ $description }}
            </p>
        @endif

        @if ($dateTime !== '' || $location !== '')
            <div class="mt-2.5 flex flex-col items-center justify-center gap-1 text-[9px] font-semibold tracking-[0.08em] {{ $invitationLayout === '2' ? ($isLayoutTwoDark ? 'text-white/70 sm:text-[10px]' : 'text-slate-500 sm:text-[10px]') : 'opacity-85 sm:text-[10px]' }}">
                @if ($dateTime !== '')
                    <p class="text-center">{{ $dateTime }}</p>
                @endif

                @if ($location !== '')
                    <div class="inline-flex max-w-full items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 shrink-0 text-violet-600"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="1.8"
                                d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" />
                            <circle cx="12" cy="10" r="2.5"
                                stroke-width="1.8" />
                        </svg>

                        <span class="max-w-[24rem] truncate sm:max-w-[32rem]">
                            {{ $location }}
                        </span>
                    </div>
                @endif
            </div>
        @endif

        <x-dashboard.banner-button class="mt-3" :text="$buttonText" :action="$buttonAction" :url="$buttonUrl"
            :attachments="$attachments" :banner-id="$bannerId" :variant="$invitationLayout === '2' ? 'invitation-purple' : ((($design['invitation_gradient_preset'] ?? null) === 'layout2_white') ? 'invitation-white' : 'invitation')" :preview="$preview" />
    </div>
</div>
