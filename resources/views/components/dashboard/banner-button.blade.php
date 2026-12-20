@props([
    'text' => null,
    'action' => null,
    'url' => null,
    'attachments' => null,
    'bannerId' => null,

    'variant' => 'glass',
    'layout' => '1',
    'light' => false,
    'preview' => false,
])

@php
    $scheme = is_string($url) ? parse_url($url, PHP_URL_SCHEME) : null;
    $safeUrl = in_array(strtolower((string) $scheme), ['http', 'https'], true) ? $url : null;
    $hasAttachments = $attachments instanceof \Illuminate\Support\Collection && $attachments->isNotEmpty();
    $isInvitationAttachmentButton = in_array($variant, ['invitation', 'invitation-purple', 'invitation-white'], true);
    $isSystemUpdateAttachmentButton = in_array($variant, ['system', 'system-light'], true);
    $usesDirectDocumentPreview = $isInvitationAttachmentButton || $isSystemUpdateAttachmentButton;
    $documentKindLabel = $isSystemUpdateAttachmentButton ? 'pembaruan sistem' : 'undangan';
    $documentModalAriaLabel = $isSystemUpdateAttachmentButton
        ? 'Pratinjau dokumen pembaruan sistem'
        : 'Pratinjau undangan';
    $documentCloseAriaLabel = $isSystemUpdateAttachmentButton
        ? 'Tutup pratinjau dokumen pembaruan sistem'
        : 'Tutup pratinjau undangan';

    $buttonClasses = match ($variant) {
        'invitation' => 'border border-white/80 bg-white/95 text-slate-800 shadow-lg shadow-black/10 backdrop-blur-sm hover:-translate-y-0.5 hover:bg-white focus-visible:ring-white/80',
        'invitation-white' => 'border border-violet-600 bg-white text-violet-800 shadow-lg shadow-violet-900/10 backdrop-blur-sm hover:-translate-y-0.5 hover:bg-violet-600 hover:text-white focus-visible:ring-violet-400',
        'invitation-purple' => 'border border-violet-500 bg-violet-500 text-white shadow-lg shadow-violet-500/20 backdrop-blur-sm hover:-translate-y-0.5 hover:bg-violet-600 focus-visible:ring-violet-400',
        'system-light' => 'border border-slate-800 bg-slate-900 text-white shadow-lg shadow-slate-900/15 hover:-translate-y-0.5 hover:bg-slate-700 focus-visible:ring-slate-500',
        'system' => 'border border-white/30 bg-white/15 text-white shadow-lg shadow-black/10 backdrop-blur-sm hover:-translate-y-0.5 hover:bg-white/25 focus-visible:ring-white/70',
        'announcement' => $layout === '2'
            ? ($preview
                ? 'rounded-full border border-[#102A43] bg-[#102A43] px-4 py-1.5 text-[11px] font-bold text-white shadow-md shadow-slate-900/15 hover:-translate-y-0.5 hover:bg-[#173B60] focus-visible:ring-[#64748B]'
                : 'rounded-full border border-[#102A43] bg-[#102A43] px-6 py-2.5 text-[13px] font-bold text-white shadow-lg shadow-slate-900/15 hover:-translate-y-0.5 hover:bg-[#173B60] focus-visible:ring-[#64748B]')
            : ($light
                ? ($preview
                    ? 'rounded-full border border-slate-900 bg-slate-900 px-4 py-1.5 text-[11px] font-bold text-white shadow-md shadow-slate-900/15 hover:-translate-y-0.5 hover:bg-slate-700 focus-visible:ring-slate-500'
                    : 'rounded-full border border-slate-900 bg-slate-900 px-6 py-2.5 text-[13px] font-bold text-white shadow-lg shadow-slate-900/15 hover:-translate-y-0.5 hover:bg-slate-700 focus-visible:ring-slate-500')
                : ($preview
                    ? 'rounded-full border border-white bg-white px-4 py-1.5 text-[11px] font-bold text-indigo-950 shadow-md shadow-black/15 hover:-translate-y-0.5 hover:bg-indigo-50 focus-visible:ring-white/80'
                    : 'rounded-full border border-white bg-white px-6 py-2.5 text-[13px] font-bold text-indigo-950 shadow-lg shadow-black/15 hover:-translate-y-0.5 hover:bg-indigo-50 focus-visible:ring-white/80')),
        default => 'border border-current/40 bg-white/10 text-current hover:bg-white/20 focus-visible:ring-current',
    };

    $baseClasses = $variant === 'announcement'
        ? 'inline-flex min-h-8 items-center justify-center font-bold transition'
        : 'inline-flex min-h-8 items-center justify-center rounded-lg px-3.5 py-2 text-[11px] font-bold transition';
@endphp

@if (filled($text))
    <div {{ $attributes->merge(['class' => 'inline-flex']) }}>
        @if ($preview || $bannerId === null)
            <span
                class="{{ $baseClasses }} {{ $buttonClasses }}">
                {{ $text }}
                @unless ($variant === 'announcement')<span class="ml-2" aria-hidden="true">&rarr;</span>@endunless
            </span>
        @elseif ($usesDirectDocumentPreview && $action === 'attachments' && $hasAttachments && $bannerId !== null)
            @php
                $previewAttachment = $attachments->first();
                $previewUrl = route('dashboard-banners.attachments.show', [
                    'banner' => $bannerId,
                    'attachment' => $previewAttachment->id,
                ]);
                $previewIsPdf = strtolower((string) $previewAttachment->mime_type) === 'application/pdf';
            @endphp

            <div
                x-data="{ open: false }"
                x-on:keydown.escape.window="open = false"
                x-effect="document.body.style.overflow = open ? 'hidden' : ''"
            >
                <button type="button"
                    x-on:click="open = true"
                    :aria-expanded="open.toString()"
                    class="{{ $baseClasses }} focus:outline-none focus-visible:ring-2 {{ $buttonClasses }}">
                    {{ $text }}
                    <span class="ml-2" aria-hidden="true">&rarr;</span>
                </button>

                <template x-teleport="body">
                    <div x-show="open" x-cloak
                        x-transition.opacity.duration.150ms
                        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm sm:p-4"
                        role="dialog" aria-modal="true"
                        aria-label="{{ $documentModalAriaLabel }}"
                        x-on:click.self="open = false">

                        <div class="flex h-full w-full flex-col overflow-hidden bg-white shadow-2xl sm:h-auto sm:max-h-[90vh] sm:max-w-5xl sm:rounded-2xl"
                            x-on:click.stop>

                            <div class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-indigo-50 text-[9px] font-black uppercase text-indigo-700">
                                    {{ $previewAttachment->formatLabel() }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        {{ $previewAttachment->original_name }}
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        {{ $previewIsPdf ? 'Pratinjau dokumen '.$documentKindLabel : 'Dokumen '.$documentKindLabel }}
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ $previewUrl }}?download=1"
                                        class="rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-800">
                                        Unduh
                                    </a>
                                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
                                        class="hidden rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 sm:inline-flex">
                                        Buka di tab baru
                                    </a>

                                    <button type="button" x-on:click="open = false"
                                        aria-label="{{ $documentCloseAriaLabel }}"
                                        class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            @if ($previewIsPdf)
                                <div class="min-h-0 flex-1 bg-slate-100">
                                    <iframe src="{{ $previewUrl }}"
                                        title="{{ $previewAttachment->original_name }}"
                                        class="h-[calc(100dvh-4.25rem)] w-full sm:h-[75vh]">
                                    </iframe>
                                </div>
                            @else
                                <div class="flex flex-1 flex-col items-center justify-center gap-3 bg-slate-50 px-6 py-12 text-center">
                                    <span class="grid h-16 w-16 place-items-center rounded-2xl bg-indigo-100 text-sm font-black uppercase text-indigo-700">
                                        {{ $previewAttachment->formatLabel() }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">
                                            Dokumen siap dibuka
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Pratinjau langsung tidak tersedia untuk format dokumen ini.
                                        </p>
                                    </div>
                                    <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center justify-center rounded-lg bg-indigo-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-indigo-800">
                                        Buka dokumen
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </template>
            </div>
        @elseif ($variant === 'announcement' && $action === 'attachments' && $hasAttachments && $bannerId !== null)
            @php
                $announcementAttachment = $attachments->first();

                $announcementPreviewUrl = route('dashboard-banners.attachments.show', [
                    'banner' => $bannerId,
                    'attachment' => $announcementAttachment->id,
                ]);

                $announcementDownloadUrl = route('dashboard-banners.attachments.show', [
                    'banner' => $bannerId,
                    'attachment' => $announcementAttachment->id,
                    'download' => 1,
                ]);

                $announcementIsPdf = strtolower((string) $announcementAttachment->mime_type) === 'application/pdf';
            @endphp

            <div
                x-data="{ open: false }"
                x-on:keydown.escape.window="open = false"
                x-effect="document.body.style.overflow = open ? 'hidden' : ''"
            >
                <button type="button"
                    x-on:click="open = true"
                    :aria-expanded="open.toString()"
                    class="{{ $baseClasses }} focus:outline-none focus-visible:ring-2 {{ $buttonClasses }}">
                    {{ $text }}
                </button>

                <template x-teleport="body">
                    <div x-show="open" x-cloak
                        x-transition.opacity.duration.150ms
                        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm sm:p-4"
                        role="dialog" aria-modal="true"
                        aria-label="Pratinjau dokumen lampiran"
                        x-on:click.self="open = false">

                        <div class="flex h-full w-full flex-col overflow-hidden bg-white shadow-2xl sm:h-auto sm:max-h-[90vh] sm:max-w-5xl sm:rounded-2xl"
                            x-on:click.stop>

                            <div class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-indigo-50 text-[10px] font-black uppercase text-indigo-700">
                                    {{ $announcementAttachment->formatLabel() }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        {{ $announcementAttachment->original_name }}
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        {{ $announcementIsPdf ? 'Pratinjau dokumen lampiran' : 'Dokumen lampiran' }}
                                        · {{ $announcementAttachment->formattedFileSize() }}
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ $announcementDownloadUrl }}"
                                        class="rounded-lg bg-indigo-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-800">
                                        Unduh
                                    </a>

                                    <a href="{{ $announcementPreviewUrl }}" target="_blank" rel="noopener"
                                        class="hidden rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 sm:inline-flex">
                                        Buka di tab baru
                                    </a>

                                    <button type="button" x-on:click="open = false"
                                        aria-label="Tutup pratinjau dokumen"
                                        class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            @if ($announcementIsPdf)
                                <div class="min-h-0 flex-1 bg-slate-100">
                                    <iframe src="{{ $announcementPreviewUrl }}"
                                        title="{{ $announcementAttachment->original_name }}"
                                        class="h-[calc(100dvh-4.25rem)] w-full sm:h-[75vh]">
                                    </iframe>
                                </div>
                            @else
                                <div class="flex flex-1 flex-col items-center justify-center gap-3 bg-slate-50 px-6 py-12 text-center">
                                    <span class="grid h-16 w-16 place-items-center rounded-2xl bg-indigo-100 text-sm font-black uppercase text-indigo-700">
                                        {{ $announcementAttachment->formatLabel() }}
                                    </span>
                                    <p class="text-sm font-semibold text-slate-800">
                                        Pratinjau langsung tidak tersedia untuk format dokumen ini.
                                    </p>
                                    <a href="{{ $announcementPreviewUrl }}" target="_blank" rel="noopener"
                                        class="inline-flex items-center justify-center rounded-lg bg-indigo-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-indigo-800">
                                        Buka dokumen
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </template>
            </div>

        @elseif ($action === 'attachments' && $hasAttachments && $variant !== 'announcement')
            <div
                x-data="{
                    open: false,
                    previewOpen: false,
                    previewUrl: '',
                    previewDownloadUrl: '',
                    previewTitle: '',
                    previewFormat: '',
                    previewIsPdf: false,
                }"
                x-on:keydown.escape.window="if (previewOpen) { previewOpen = false; open = true } else { open = false }"
                x-effect="document.body.style.overflow = (open || previewOpen) ? 'hidden' : ''"
            >
                <button type="button" x-on:click="open = true" :aria-expanded="open.toString()"
                    class="{{ $baseClasses }} focus:outline-none focus-visible:ring-2 {{ $buttonClasses }}">
                    {{ $text }}
                    @unless ($variant === 'announcement')<span class="ml-2" aria-hidden="true">&rarr;</span>@endunless
                </button>

                <template x-teleport="body">
                    <div>
                    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                        class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm sm:p-4"
                        role="dialog" aria-modal="true" aria-label="Daftar lampiran banner"
                        x-on:click.self="open = false">

                        <div x-on:click.stop
                            class="flex h-full w-full flex-col overflow-hidden bg-white shadow-2xl sm:h-auto sm:max-h-[90vh] sm:max-w-5xl sm:rounded-2xl">
                            <div class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-indigo-50 text-[9px] font-black uppercase text-indigo-700">
                                    FILE
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        Daftar lampiran banner
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        Pilih dokumen untuk dibuka atau diunduh.
                                    </p>
                                </div>

                                <button type="button" x-on:click="open = false"
                                    aria-label="Tutup daftar lampiran"
                                    class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="min-h-0 flex-1 divide-y divide-slate-100 overflow-y-auto">
                                @foreach ($attachments as $attachment)
                                    @php
                                        $attachmentPreviewUrl = route('dashboard-banners.attachments.show', [
                                            'banner' => $bannerId,
                                            'attachment' => $attachment->id,
                                        ]);
                                        $attachmentDownloadUrl = route('dashboard-banners.attachments.show', [
                                            'banner' => $bannerId,
                                            'attachment' => $attachment->id,
                                            'download' => 1,
                                        ]);
                                        $attachmentIsPdf = strtolower((string) $attachment->mime_type) === 'application/pdf';
                                    @endphp
                                    <div
                                        class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <span
                                                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-[9px] font-black uppercase tracking-wide text-blue-700">
                                                {{ $attachment->formatLabel() }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-slate-800">
                                                    {{ $attachment->original_name }}
                                                </p>
                                                <p class="mt-0.5 text-[11px] text-slate-500">
                                                    {{ $attachment->formatLabel() }} ·
                                                    {{ $attachment->formattedFileSize() }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex shrink-0 items-center gap-2 pl-13 sm:pl-0">
                                            @if ($variant === 'announcement')
                                                <button type="button"
                                                    data-preview-url="{{ $attachmentPreviewUrl }}"
                                                    data-preview-download-url="{{ $attachmentDownloadUrl }}"
                                                    data-preview-title="{{ $attachment->original_name }}"
                                                    data-preview-format="{{ $attachment->formatLabel() }}"
                                                    data-preview-is-pdf="{{ $attachmentIsPdf ? '1' : '0' }}"
                                                    x-on:click="previewUrl = $el.dataset.previewUrl; previewDownloadUrl = $el.dataset.previewDownloadUrl; previewTitle = $el.dataset.previewTitle; previewFormat = $el.dataset.previewFormat; previewIsPdf = $el.dataset.previewIsPdf === '1'; open = false; previewOpen = true"
                                                    class="inline-flex min-h-8 items-center justify-center rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                                    Buka
                                                </button>
                                            @else
                                                <a href="{{ $attachmentPreviewUrl }}"
                                                    target="_blank" rel="noopener noreferrer"
                                                    class="inline-flex min-h-8 items-center justify-center rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                                    Buka
                                                </a>
                                            @endif
                                            @unless ($variant === 'announcement')
                                                <a href="{{ route('dashboard-banners.attachments.show', ['banner' => $bannerId, 'attachment' => $attachment->id, 'download' => 1]) }}"
                                                    class="inline-flex min-h-8 items-center justify-center rounded-lg bg-blue-700 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-blue-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                                    Unduh
                                                </a>
                                            @endunless
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="border-t border-slate-100 bg-slate-50 px-5 py-3 text-right">
                                <button type="button" x-on:click="open = false"
                                    class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-slate-800">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>

                    @if ($variant === 'announcement')
                        <div x-show="previewOpen" x-cloak x-transition.opacity.duration.150ms
                            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm sm:p-4"
                            role="dialog" aria-modal="true" aria-label="Pratinjau dokumen lampiran"
                            x-on:click.self="previewOpen = false; open = true">

                            <div x-on:click.stop
                                class="flex h-full w-full flex-col overflow-hidden bg-white shadow-2xl sm:h-auto sm:max-h-[90vh] sm:max-w-5xl sm:rounded-2xl">

                                <div class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-indigo-50 text-[10px] font-black uppercase text-indigo-700">
                                        <span x-text="previewFormat"></span>
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-slate-800" x-text="previewTitle"></p>
                                        <p class="text-xs text-slate-400"
                                            x-text="previewIsPdf ? 'Pratinjau dokumen lampiran' : 'Dokumen lampiran'"></p>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        <a :href="previewDownloadUrl"
                                            class="rounded-lg bg-indigo-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-indigo-800">
                                            Unduh
                                        </a>

                                        <a :href="previewUrl" target="_blank" rel="noopener"
                                            class="hidden rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 sm:inline-flex">
                                            Buka di tab baru
                                        </a>

                                        <button type="button"
                                            x-on:click="previewOpen = false; open = true"
                                            aria-label="Tutup pratinjau dokumen"
                                            class="grid h-9 w-9 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <template x-if="previewIsPdf">
                                    <div class="min-h-0 flex-1 bg-slate-100">
                                        <iframe :src="previewUrl" :title="previewTitle"
                                            class="h-[calc(100dvh-4.25rem)] w-full sm:h-[75vh]">
                                        </iframe>
                                    </div>
                                </template>

                                <template x-if="!previewIsPdf">
                                    <div class="flex min-h-0 flex-1 flex-col items-center justify-center gap-3 bg-slate-50 px-6 py-12 text-center">
                                        <p class="text-sm font-semibold text-slate-800">
                                            Pratinjau langsung tidak tersedia untuk format dokumen ini.
                                        </p>
                                        <a :href="previewUrl" target="_blank" rel="noopener"
                                            class="inline-flex items-center justify-center rounded-lg bg-indigo-700 px-4 py-2 text-xs font-bold text-white transition hover:bg-indigo-800">
                                            Buka dokumen
                                        </a>
                                    </div>
                                </template>
                            </div>
                        </div>
                    @endif
                    </div>
                </template>
            </div>
        @elseif ($action !== 'attachments' && $safeUrl !== null)
            <a href="{{ $safeUrl }}" target="_blank" rel="noopener noreferrer"
                class="{{ $baseClasses }} focus:outline-none focus-visible:ring-2 {{ $buttonClasses }}">
                {{ $text }}
                @unless ($variant === 'announcement')<span class="ml-2" aria-hidden="true">&rarr;</span>@endunless
            </a>
        @endif
    </div>
@endif
