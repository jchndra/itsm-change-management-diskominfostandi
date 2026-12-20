@props([
    'content' => [],
    'design' => [],
    'backgroundColor' => '#D6D6D2',
    'textColor' => '#1E293B',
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

    $resolvedBackground = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $backgroundColor)
        ? $backgroundColor
        : '#D6D6D2';

    $resolvedText = preg_match('/\A#[0-9A-Fa-f]{6}\z/', (string) $textColor)
        ? $textColor
        : '#1E293B';

    $quoteText = (string) ($content['quote_text'] ?? '');
    $authorName = (string) ($content['author_name'] ?? '');
    $authorUnit = (string) ($content['author_unit'] ?? '');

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


    // Foto profil diambil dari akun pembuat banner. Aplikasi saat ini
    // belum menyediakan field foto profil pada User, jadi path dibaca
    // secara defensif dan selalu ada fallback inisial.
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
@endphp

<div class="relative isolate flex h-full w-full items-center overflow-hidden"
    style="background-color: {{ $resolvedBackground }}; color: {{ $resolvedText }};">

    @if ($resolvedImageUrl !== null)
        <img src="{{ $resolvedImageUrl }}" alt="" aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover">

        <div class="pointer-events-none absolute inset-0 opacity-[0.85]" aria-hidden="true"
            style="background-color: {{ $resolvedBackground }};"></div>
    @else
        <div class="pointer-events-none absolute inset-0"
            style="background-color: {{ $resolvedBackground }};"
            aria-hidden="true"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[0.28] mix-blend-multiply"
            style="background-image: url('data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 180 180%22%3E%3Cfilter id=%22n%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%22.85%22 numOctaves=%223%22 stitchTiles=%22stitch%22/%3E%3C/filter%3E%3Crect width=%22100%25%22 height=%22100%25%22 filter=%22url(%23n)%22 opacity=%22.65%22/%3E%3C/svg%3E');"
            aria-hidden="true"></div>
    @endif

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
                class="grid h-9 w-9 place-items-center rounded-full bg-slate-900/85 text-white shadow-lg transition hover:bg-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-current">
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

    <div class="relative z-10 flex max-h-full w-full max-w-2xl flex-col justify-center overflow-hidden px-8 py-5">
        <blockquote class="whitespace-pre-line font-handwriting text-[22px] font-normal leading-[1.2] tracking-[-0.01em]" style="font-size: {{ mb_strlen($quoteText) > 350 ? '15px' : (mb_strlen($quoteText) > 220 ? '17px' : (mb_strlen($quoteText) > 130 ? '19px' : '22px')) }};">
            &ldquo;{{ $quoteText }}&rdquo;
        </blockquote>

        <div class="mt-2.5 flex items-center gap-3">
            <span
                class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-full bg-white text-sm font-bold text-slate-700 shadow-sm ring-2 ring-white"
                aria-hidden="true">
                @if ($creatorPhotoUrl !== null)
                    <img src="{{ $creatorPhotoUrl }}" alt="" class="h-full w-full object-cover">
                @else
                    {{ $initials ?: 'P' }}
                @endif
            </span>

            <div class="min-w-0">
                <p class="truncate font-handwriting text-[13px] font-normal leading-tight">{{ $authorName }}</p>
                @if ($authorUnit !== '')
                    <p class="truncate font-handwriting text-[11px] leading-tight opacity-70">{{ $authorUnit }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
