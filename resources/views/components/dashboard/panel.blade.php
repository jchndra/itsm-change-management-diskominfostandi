@props([
    'title',
    'description' => null,
    'descriptionTooltip' => null,
    'id' => null,
    'titleLive' => false,
    'compact' => false,
])

@php
    $headingId = $id ?: 'panel-' . md5($title);
@endphp

<section
    {{ $attributes->merge(['class' => 'group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04),0_18px_40px_-32px_rgba(15,23,42,0.45)]']) }}
    aria-labelledby="{{ $headingId }}">
    <span class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-blue-300/70 to-transparent"
        aria-hidden="true"></span>

    <div @class([
        'border-b border-slate-100/90 bg-gradient-to-r from-slate-50/80 via-white to-white px-5',
        'py-3' => $compact,
        'py-4' => ! $compact,
    ])>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                @isset($icon)
                    <span
                        class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-md shadow-blue-500/25 ring-1 ring-white/20">
                        {{ $icon }}
                    </span>
                @endisset

                <div class="min-w-0">
                    <div class="flex min-w-0 items-center gap-1.5">
                        <h2 id="{{ $headingId }}" @if ($titleLive) aria-live="polite" @endif
                            class="min-w-0 text-[15px] font-bold tracking-tight text-slate-900">{{ $title }}
                        </h2>
                        @if (filled($descriptionTooltip))
                            <span
                                class="inline-flex h-5 w-5 shrink-0 cursor-help items-center justify-center rounded-full text-slate-400 transition hover:text-slate-600 focus:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                title="{{ $descriptionTooltip }}" tabindex="0" role="img"
                                aria-label="Informasi metrik: {{ $descriptionTooltip }}">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8.25h.008M11.25 11.25h.75v4.5m-.75 0h1.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </span>
                        @endif
                    </div>
                    @if (filled($description))
                        <p class="mt-1 max-w-2xl text-xs leading-relaxed text-slate-500">{{ $description }}</p>
                    @endif
                </div>
            </div>

            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>

        @isset($toolbar)
            <div class="mt-3">
                {{ $toolbar }}
            </div>
        @endisset
    </div>

    {{ $slot }}
</section>
