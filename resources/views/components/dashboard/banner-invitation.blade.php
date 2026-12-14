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

    $gradientStart = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $backgroundColor)
        ? $backgroundColor
        : '#7F1D1D';

    $gradientEnd = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) ($design['background_end'] ?? ''))
        ? $design['background_end']
        : '#9A3412';

    $resolvedTextColor = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $textColor)
        ? $textColor
        : '#FFFFFF';

    $dateTime = trim(implode(' · ', array_filter([
        $content['event_date'] ?? null,
        $content['event_time'] ?? null,
    ])));

    $metaItems = array_values(array_filter([
        $dateTime !== '' ? $dateTime : null,
        $content['location'] ?? null,

    ]));
@endphp

<div class="relative isolate flex h-full w-full items-center justify-center overflow-hidden px-5 py-5 sm:px-20 lg:px-24"
    style="color: {{ $resolvedTextColor }};
        background-color: {{ $gradientStart }};
        background-image:
            radial-gradient(ellipse 72% 100% at 50% 35%, color-mix(in srgb, {{ $gradientEnd }} 65%, white 35%) 0%, {{ $gradientEnd }} 48%, transparent 82%),
            linear-gradient(135deg, {{ $gradientStart }} 0%, {{ $gradientEnd }} 100%);">

    <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
        {{-- Amplop kiri: sisi atas diagonal menuju bagian tengah --}}
        <svg class="absolute -bottom-[25%] -left-[10%] h-[68%] w-[40%] min-w-0 -rotate-[12deg] drop-shadow-[0_8px_12px_rgba(30,20,70,0.12)]"
            viewBox="0 0 520 360" preserveAspectRatio="none">
            <path d="M18 55H502Q520 55 520 73V342Q520 360 502 360H18Q0 360 0 342V73Q0 55 18 55Z"
                fill="#FFFFFF"/>
            <path d="M0 78L260 238L520 78V342Q520 360 502 360H18Q0 360 0 342Z"
                fill="#F8F7FF"/>
            <path d="M0 78L260 238L0 342Z"
                fill="#FFFFFF"/>
            <path d="M0 342L260 205L520 342Z"
                fill="#FFFFFF"/>
            <path d="M0 78L260 238L520 78"
                fill="none" stroke="#EAE6FF" stroke-width="5"/>
            <path d="M0 342L260 205L520 342"
                fill="none" stroke="#F0EDFF" stroke-width="3"/>
        </svg>

        {{-- Amplop kanan --}}
        <svg class="absolute -bottom-[25%] -right-[10%] h-[68%] w-[40%] min-w-0 rotate-[12deg] -scale-x-100 drop-shadow-[0_8px_12px_rgba(30,20,70,0.12)]"
            viewBox="0 0 520 360" preserveAspectRatio="none">
            <path d="M18 55H502Q520 55 520 73V342Q520 360 502 360H18Q0 360 0 342V73Q0 55 18 55Z"
                fill="#FFFFFF"/>
            <path d="M0 78L260 238L520 78V342Q520 360 502 360H18Q0 360 0 342Z"
                fill="#F8F7FF"/>
            <path d="M0 78L260 238L0 342Z"
                fill="#FFFFFF"/>
            <path d="M0 342L260 205L520 342Z"
                fill="#FFFFFF"/>
            <path d="M0 78L260 238L520 78"
                fill="none" stroke="#EAE6FF" stroke-width="5"/>
            <path d="M0 342L260 205L520 342"
                fill="none" stroke="#F0EDFF" stroke-width="3"/>
        </svg>
    </div>
    <div
        class="relative z-20 flex max-h-full w-full max-w-2xl min-w-0 flex-col items-center overflow-y-auto text-center [scrollbar-width:thin] [&::-webkit-scrollbar]:w-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-white/30">
        <div class="flex flex-wrap items-center justify-center gap-x-2.5 gap-y-1">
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

        <h2 class="mt-1.5 line-clamp-3 max-w-2xl font-sans text-[22px] font-bold leading-[1.2] tracking-[-0.02em] sm:text-[28px]">
            {{ $title }}
        </h2>

        @if (filled($description))
            <p class="mt-1.5 line-clamp-2 max-w-xl text-[11px] leading-relaxed opacity-90 sm:text-xs">
                {{ $description }}
            </p>
        @endif

        @if ($metaItems !== [])
            <div class="mt-2.5 flex flex-wrap items-center justify-center gap-x-2.5 gap-y-1 text-[9px] font-semibold uppercase tracking-[0.08em] opacity-85 sm:text-[10px]">
                @foreach ($metaItems as $item)
                    @if (! $loop->first)
                        <span class="h-1 w-1 rounded-full bg-current/45" aria-hidden="true"></span>
                    @endif
                    <span class="max-w-[16rem] truncate">{{ $item }}</span>
                @endforeach
            </div>
        @endif

        <x-dashboard.banner-button class="mt-3" :text="$buttonText" :action="$buttonAction" :url="$buttonUrl"
            :attachments="$attachments" :banner-id="$bannerId" variant="invitation" :preview="$preview" />
    </div>
</div>
