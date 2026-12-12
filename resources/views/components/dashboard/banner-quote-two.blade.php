@props([
    'content' => [],
    'design' => [],
    'backgroundColor' => null,
    'textColor' => null,
    'attachments' => null,
    'bannerId' => null,
    'creator' => null,
    'backgroundImageUrl' => null,
    'audioUrl' => null,
    'preview' => false,
])

@php
    $content = is_array($content) ? $content : [];
    $design = is_array($design) ? $design : [];

    $accentKey = (string) ($design['quote2_accent_preset'] ?? \App\Services\DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT);
    $accent = \App\Services\DashboardBannerService::QUOTE_TWO_ACCENTS[$accentKey]
        ?? \App\Services\DashboardBannerService::QUOTE_TWO_ACCENTS[\App\Services\DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT];
    $accentValue = $accent['value'];

    $resolvedBackground = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) ($backgroundColor ?? ''))
        ? $backgroundColor
        : \App\Services\DashboardBannerService::QUOTE_TWO_BACKGROUND;

    $resolvedText = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) ($textColor ?? ''))
        ? $textColor
        : \App\Services\DashboardBannerService::QUOTE_TWO_TEXT;

    $quoteText = (string) ($content['quote2_text'] ?? '');
    $authorName = (string) ($content['quote2_author_name'] ?? '');
    $authorUnit = (string) ($content['quote2_author_unit'] ?? '');

    $backgroundAttachmentId = isset($design['background_attachment_id'])
        ? (int) $design['background_attachment_id']
        : null;
    $audioAttachmentId = isset($design['audio_attachment_id'])
        ? (int) $design['audio_attachment_id']
        : null;

    $backgroundAttachment = null;
    $audioAttachment = null;

    if ($attachments instanceof \Illuminate\Support\Collection) {
        if ($backgroundAttachmentId !== null) {
            $candidate = $attachments->firstWhere('id', $backgroundAttachmentId);
            $backgroundAttachment = $candidate instanceof \App\Models\DashboardBannerAttachment ? $candidate : null;
        }

        if ($audioAttachmentId !== null) {
            $candidate = $attachments->firstWhere('id', $audioAttachmentId);
            $audioAttachment = $candidate instanceof \App\Models\DashboardBannerAttachment ? $candidate : null;
        }
    }

    $resolvedImageUrl = filled($backgroundImageUrl)
        ? $backgroundImageUrl
        : (($backgroundAttachment !== null && $bannerId !== null)
            ? route('dashboard-banners.attachments.show', [
                'banner' => $bannerId,
                'attachment' => $backgroundAttachment->id,
            ])
            : null);

    $resolvedAudioUrl = filled($audioUrl)
        ? $audioUrl
        : (($audioAttachment !== null && $bannerId !== null)
            ? route('dashboard-banners.attachments.show', [
                'banner' => $bannerId,
                'attachment' => $audioAttachment->id,
            ])
            : null);

    $objectPositions = [
        'center' => '50% 50%',
        'top' => '50% 0%',
        'bottom' => '50% 100%',
        'left' => '0% 50%',
        'right' => '100% 50%',
    ];
    $objectPosition = $objectPositions[(string) ($design['background_position'] ?? 'center')]
        ?? $objectPositions['center'];

    $creatorPhotoPath = $creator instanceof \App\Models\User
        ? $creator->getAttribute('profile_photo_path')
        : null;

    $creatorPhotoUrl = null;

    if (filled($creatorPhotoPath)
        && \Illuminate\Support\Facades\Storage::disk('public')->exists((string) $creatorPhotoPath)) {
        $creatorPhotoUrl = \Illuminate\Support\Facades\Storage::disk('public')->url((string) $creatorPhotoPath);
    }

    $initialsSource = $creator instanceof \App\Models\User && filled($creator->name)
        ? (string) $creator->name
        : ($authorName !== '' ? $authorName : 'Pengguna');

    $initials = collect(explode(' ', trim($initialsSource)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $quoteLength = mb_strlen($quoteText);
    $quoteFontSize = $quoteLength > 350 ? '15px' : ($quoteLength > 220 ? '17px' : ($quoteLength > 130 ? '19px' : '22px'));
@endphp

<div class="relative isolate flex h-full w-full items-center justify-center overflow-hidden text-center"
    style="background-color: {{ $resolvedBackground }}; color: {{ $resolvedText }};">

    @if ($resolvedImageUrl !== null)
        <img src="{{ $resolvedImageUrl }}" alt="" aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover"
            style="object-position: {{ $objectPosition }};">
        <div class="pointer-events-none absolute inset-0 opacity-[0.85]" aria-hidden="true"
            style="background-color: {{ $resolvedBackground }};"></div>
    @else
        <div class="pointer-events-none absolute inset-0"
            style="background-image: linear-gradient(120deg, rgba(255,255,255,0.48) 0%, rgba(255,255,255,0) 58%);"
            aria-hidden="true"></div>
    @endif

    <div class="pointer-events-none absolute inset-2.5 rounded-xl border border-[#D9CDB2]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute inset-[18px] rounded-lg border opacity-60" aria-hidden="true"
        style="border-color: {{ $accentValue }};"></div>
    @if ($resolvedAudioUrl !== null)
        <div class="absolute right-4 top-4 z-30" x-data="{ playing: false }">
            <audio class="sr-only" data-banner-audio x-ref="audio" preload="none"
                x-on:play="playing = true" x-on:pause="playing = false" x-on:ended="playing = false">
                <source src="{{ $resolvedAudioUrl }}">
            </audio>
            <button type="button"
                x-on:click="$refs.audio.paused ? $refs.audio.play().catch(() => {}) : $refs.audio.pause()"
                :aria-label="playing ? 'Jeda audio kutipan' : 'Putar audio kutipan'"
                :title="playing ? 'Jeda audio' : 'Putar audio'"
                class="grid h-9 w-9 place-items-center rounded-full border border-current/20 bg-white/90 text-slate-800 shadow-sm transition hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-current">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M11 5 6 9H3v6h3l5 4V5Z" />
                    <g x-show="playing">
                        <path d="M15.5 8.5a5 5 0 0 1 0 7" />
                        <path d="M18.5 5.5a9 9 0 0 1 0 13" />
                    </g>
                    <path x-show="!playing" d="m16 9 5 6m0-6-5 6" />
                </svg>
            </button>
        </div>
    @endif

    <div class="relative z-10 flex max-h-full w-full max-w-2xl flex-col items-center justify-center overflow-hidden px-8 py-5">
        <span
            class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-full font-serif text-base font-bold text-white shadow-sm"
            style="border: 2px solid {{ $accentValue }}; background-color: {{ $resolvedText }};"
            aria-hidden="true">
            @if ($creatorPhotoUrl !== null)
                <img src="{{ $creatorPhotoUrl }}" alt="" class="h-full w-full object-cover">
            @else
                {{ $initials ?: 'P' }}
            @endif
        </span>

        <blockquote
            class="mt-2.5 w-full whitespace-pre-line font-serif italic leading-[1.2]"
            style="font-size: {{ $quoteFontSize }};">
            &ldquo;{{ $quoteText }}&rdquo;
        </blockquote>

        @if ($authorName !== '')
            <p class="mt-2 text-[13px] font-bold leading-tight">{{ $authorName }}</p>
        @endif

        @if ($authorUnit !== '')
            <p class="mt-0.5 text-[11px] leading-tight opacity-70">{{ $authorUnit }}</p>
        @endif

        <div class="mt-3 flex shrink-0 items-center justify-center gap-2.5" aria-hidden="true">
            <span class="h-px w-16 opacity-50" style="background-color: {{ $accentValue }};"></span>
            <span class="h-1.5 w-1.5 rotate-45" style="background-color: {{ $accentValue }};"></span>
            <span class="h-px w-16 opacity-50" style="background-color: {{ $accentValue }};"></span>
        </div>
    </div>
</div>