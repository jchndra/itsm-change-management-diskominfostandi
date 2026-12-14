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
    'downloadLabel' => null,
    'downloadAttachmentId' => null,
    'downloadAttachment' => null,
    'preview' => false,
])

@php
    $content = is_array($content) ? $content : [];
    $design = is_array($design) ? $design : [];

    $presetKey = (string) ($design['gradient_preset'] ?? \App\Services\DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT);
    $preset = \App\Services\DashboardBannerService::ANNOUNCEMENT_GRADIENTS[$presetKey]
        ?? \App\Services\DashboardBannerService::ANNOUNCEMENT_GRADIENTS[\App\Services\DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT];

    $resolvedLabel = filled($label) ? $label : 'PENGUMUMAN';

    $resolvedDownloadLabel = filled($downloadLabel)
        ? $downloadLabel
        : ($content['download_label'] ?? 'Unduh PDF');

    $resolvedDownloadId = $downloadAttachmentId !== null
        ? (int) $downloadAttachmentId
        : (isset($design['download_attachment_id']) ? (int) $design['download_attachment_id'] : null);

    $resolvedDownloadAttachment = $downloadAttachment instanceof \App\Models\DashboardBannerAttachment
        ? $downloadAttachment
        : null;

    if ($resolvedDownloadAttachment === null && $resolvedDownloadId !== null && $attachments instanceof \Illuminate\Support\Collection) {
        $candidate = $attachments->firstWhere('id', $resolvedDownloadId);
        $resolvedDownloadAttachment = $candidate instanceof \App\Models\DashboardBannerAttachment ? $candidate : null;
    }

    $downloadHref = (!$preview && $bannerId !== null && $resolvedDownloadAttachment !== null)
        ? route('dashboard-banners.attachments.show', [
            'banner' => $bannerId,
            'attachment' => $resolvedDownloadAttachment->id,
            'download' => 1,
        ])
        : null;

    $pdfPreviewHref = (!$preview
        && $bannerId !== null
        && $resolvedDownloadAttachment !== null
        && strtolower((string) $resolvedDownloadAttachment->mime_type) === 'application/pdf')
            ? route('dashboard-banners.attachments.show', [
                'banner' => $bannerId,
                'attachment' => $resolvedDownloadAttachment->id,
            ])
            : null;
@endphp

<div class="relative isolate flex h-full w-full items-center overflow-hidden text-white"
    style="background-image: linear-gradient(120deg, {{ $preset['start'] }} 0%, {{ $preset['end'] }} 100%);">

    <div class="pointer-events-none absolute inset-0" aria-hidden="true">
        {{-- Tekstur pola titik-titik kecil --}}
        <div class="absolute inset-0 opacity-60"
            style="background-image: radial-gradient(rgba(255,255,255,0.16) 1px, transparent 1.4px); background-size: 22px 22px;">
        </div>

        {{-- Ornamen lengkung geometris besar pada sisi kanan --}}
        <div
            class="absolute -right-[18%] top-[-55%] h-[210%] w-[58%] rotate-[22deg] rounded-[100%] bg-white/10">
        </div>
        <div
            class="absolute -right-[6%] top-[-40%] h-[180%] w-[42%] rotate-[22deg] rounded-[100%] border border-white/10">
        </div>

        <svg class="absolute -right-10 top-1/2 hidden h-64 w-64 -translate-y-1/2 text-white/15 md:block"
            viewBox="0 0 200 200" fill="none">
            <circle cx="100" cy="100" r="82" stroke="currentColor" stroke-width="1.2" />
            <circle cx="100" cy="100" r="60" stroke="currentColor" stroke-width="1" opacity=".7" />
            <circle cx="100" cy="100" r="38" stroke="currentColor" stroke-width="1" opacity=".5" />
            <path d="M100 18v22M100 160v22M18 100h22M160 100h22" stroke="currentColor" stroke-width="1.2"
                stroke-linecap="round" opacity=".7" />
        </svg>

        <div class="absolute -left-24 -top-28 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
    </div>

    <div class="{{ $preview ? 'relative z-10 flex max-h-full w-full max-w-2xl min-w-0 flex-col justify-center overflow-hidden px-5 py-3' : 'relative z-10 flex max-h-full w-full max-w-2xl min-w-0 flex-col justify-center overflow-hidden px-8 py-5' }}">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-white/90 sm:text-xs">
            {{ $resolvedLabel }}
        </p>

        <h2 class="{{ $preview ? 'mt-2 line-clamp-2 text-xl font-extrabold leading-tight tracking-[-0.02em]' : 'mt-3 line-clamp-3 text-[28px] font-extrabold leading-[1.12] tracking-[-0.02em] sm:text-4xl lg:text-[42px]' }}">
            {{ $title }}
        </h2>

        <div class="{{ $preview ? 'mt-3 flex flex-wrap items-center gap-x-4 gap-y-2' : 'mt-6 flex flex-wrap items-center gap-x-6 gap-y-3' }}">
            <x-dashboard.banner-button :text="$buttonText" :action="$buttonAction" :url="$buttonUrl"
                :attachments="$attachments" :banner-id="$bannerId"
                :pdf-preview-url="$pdfPreviewHref"
                :pdf-preview-title="$resolvedDownloadAttachment?->original_name"
                variant="announcement" :preview="$preview" />

            @if (filled($resolvedDownloadLabel))
                @if ($downloadHref !== null)
                    <a href="{{ $downloadHref }}"
                        class="{{ $preview ? 'inline-flex items-center gap-1.5 text-xs font-bold text-white transition hover:text-indigo-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80' : 'inline-flex items-center gap-2 text-sm font-bold text-white transition hover:text-indigo-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80' }}">
                        {{ $resolvedDownloadLabel }}
                        <svg class="{{ $preview ? 'h-3 w-3 shrink-0' : 'h-4 w-4 shrink-0' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                d="M12 3v10m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                        </svg>
                    </a>
                @else
                    <span class="inline-flex items-center gap-2 text-sm font-bold text-white">
                        {{ $resolvedDownloadLabel }}
                        <svg class="{{ $preview ? 'h-3 w-3 shrink-0' : 'h-4 w-4 shrink-0' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                d="M12 3v10m0 0 4-4m-4 4-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                        </svg>
                    </span>
                @endif
            @endif
        </div>
    </div>
</div>
