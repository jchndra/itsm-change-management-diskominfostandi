@props([
    'title',
    'items',
    'action' => null,
    'activeKey' => null,
    'totalLabel' => 'TOTAL',
    'meta' => null,
])

@php
    $distributionTotal = 0;
    $ariaParts = [];

    foreach ($items as $item) {
        $count = (int) ($item['count'] ?? 0);
        $distributionTotal += $count;
        $ariaParts[] = ($item['label'] ?? $item['key']).' '.number_format($count, 0, ',', '.');
    }

    $ariaLabel = $title.': total '.number_format($distributionTotal, 0, ',', '.').'. '.implode(', ', $ariaParts).'.';
    $visibleItems = array_filter($items, fn (array $item): bool => (int) ($item['count'] ?? 0) > 0);
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
        <div class="flex min-w-0 flex-wrap items-baseline gap-x-2 gap-y-0.5">
            <h3 class="text-sm font-bold text-slate-800">{{ $title }}</h3>
            @if (filled($meta))
                <p class="text-[11px] font-medium text-slate-500">{{ $meta }}</p>
            @endif
        </div>

        <span class="shrink-0 text-[11px] font-bold uppercase tracking-wide text-slate-600 tabular-nums">
            {{ $totalLabel }} {{ number_format($distributionTotal, 0, ',', '.') }}
        </span>
    </div>

    <div class="mt-2.5 flex h-3 w-full gap-[2px] overflow-hidden rounded-full bg-slate-100"
        role="img" aria-label="{{ $ariaLabel }}" data-distribution-bar>
        @foreach ($visibleItems as $item)
            @php
                $count = (int) $item['count'];
                $interactive = filled($action) && ($item['interactive'] ?? true);
                $patterned = (bool) ($item['pattern'] ?? false);
            @endphp

            <span wire:key="distribution-segment-{{ $item['key'] }}"
                data-distribution-segment="{{ $item['key'] }}" data-count="{{ $count }}"
                @if ($interactive) wire:click="{{ $action }}('{{ $item['key'] }}')" @endif
                @class([
                    'h-full min-w-2 basis-0',
                    $item['color'],
                    'distribution-hatch' => $patterned,
                    'cursor-pointer transition-opacity hover:opacity-90' => $interactive,
                ])
                style="flex-grow: {{ $count }};"></span>
        @endforeach
    </div>

    <div class="mt-2.5 flex flex-wrap gap-2">
        @foreach ($items as $item)
            @php
                $count = (int) ($item['count'] ?? 0);
                $key = $item['key'];
                $interactive = filled($action) && ($item['interactive'] ?? true);
                $active = $interactive && (string) $activeKey === (string) $key;
                $patterned = (bool) ($item['pattern'] ?? false);
                $chipTone = $patterned ? 'bg-slate-100 distribution-hatch' : 'bg-white';
                $chipState = $active
                    ? 'border-slate-500 font-bold ring-1 ring-slate-500'
                    : 'border-slate-200 font-semibold '.($interactive ? 'hover:border-slate-300 hover:bg-slate-50' : '');
            @endphp

            @if ($interactive)
                <button type="button" wire:key="distribution-chip-{{ $key }}"
                    wire:click="{{ $action }}('{{ $key }}')"
                    aria-pressed="{{ $active ? 'true' : 'false' }}"
                    data-distribution-chip="{{ $key }}" data-count="{{ $count }}"
                    class="inline-flex min-h-8 items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs text-slate-700 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 {{ $chipTone }} {{ $chipState }}">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $item['color'] }} {{ $patterned ? 'distribution-hatch' : '' }}"
                        aria-hidden="true"></span>
                    <span>{{ $item['label'] }} &middot; <strong class="font-bold tabular-nums text-slate-900">{{ $count }}</strong></span>
                </button>
            @else
                <span wire:key="distribution-chip-{{ $key }}"
                    data-distribution-chip="{{ $key }}" data-count="{{ $count }}"
                    class="inline-flex min-h-8 items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs text-slate-700 {{ $chipTone }} {{ $chipState }}">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $item['color'] }} {{ $patterned ? 'distribution-hatch' : '' }}"
                        aria-hidden="true"></span>
                    <span>{{ $item['label'] }} &middot; <strong class="font-bold tabular-nums text-slate-900">{{ $count }}</strong></span>
                </span>
            @endif
        @endforeach
    </div>
</div>
