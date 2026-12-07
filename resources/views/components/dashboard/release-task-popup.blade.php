@props([
    'tasks',
    'title',
    'description',
    'accent' => 'blue',
    'emptyMessage' => 'Tidak ada tiket.',
    'showPin' => true,
    'pinnedTaskIds' => [],
])

@php
    $accentText = match ($accent) {
        'indigo' => 'text-indigo-700',
        'rose' => 'text-rose-700',
        'emerald' => 'text-emerald-700',
        default => 'text-blue-700',
    };
@endphp

<div class="invisible pointer-events-none absolute left-0 top-full z-50 w-full min-w-0 max-w-full pt-2 opacity-0 transition-opacity duration-150 group-hover/status-card:visible group-hover/status-card:pointer-events-auto group-hover/status-card:opacity-100 group-focus-within/status-card:visible group-focus-within/status-card:pointer-events-auto group-focus-within/status-card:opacity-100">
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
        

        <div class="max-h-80 overflow-y-auto overscroll-contain">
            @forelse ($tasks as $popupTask)
                <div wire:key="release-popup-{{ $accent }}-{{ $popupTask['task_id'] }}"
                    class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 last:border-0 hover:bg-slate-50/70">

                    @if ($showPin)
                        <button type="button"
                            wire:click="togglePin({{ $popupTask['task_id'] }})"
                            wire:loading.attr="disabled"
                            aria-label="{{ in_array((int) $popupTask['task_id'], $pinnedTaskIds, true) ? 'Lepas pin tugas' : 'Pin tugas' }}"
                            title="{{ in_array((int) $popupTask['task_id'], $pinnedTaskIds, true) ? 'Lepas pin' : 'Pin tugas' }}"
                            class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg border transition disabled:opacity-50
                                {{ in_array((int) $popupTask['task_id'], $pinnedTaskIds, true)
                                    ? 'border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-100'
                                    : 'border-slate-200 bg-white text-slate-400 hover:border-amber-200 hover:bg-amber-50 hover:text-amber-600' }}">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="m16 3 5 5-4 1-4 4-1 6-2-2-2-2-2-2 6-1 4-4 0-5Z" />
                                <path stroke-linecap="round" stroke-width="1.8" d="m8 16-4 4" />
                            </svg>
                        </button>
                    @else
                        <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m5 12 4 4L19 6" />
                            </svg>
                        </span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="text-[11px] font-bold {{ $accentText }}">
                                {{ $popupTask['rfc_number'] ?: 'RFC' }}
                            </span>

                            @if ($showPin && in_array((int) $popupTask['task_id'], $pinnedTaskIds, true))
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[9px] font-bold text-amber-700">
                                    Dipin
                                </span>
                            @endif

                            @if (! $showPin)
                                <span class="rounded-full px-2 py-0.5 text-[9px] font-bold
                                    {{ $popupTask['state'] === 'successful'
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : 'bg-rose-50 text-rose-700' }}">
                                    {{ $popupTask['state'] === 'successful' ? 'Berhasil' : 'Rolled back' }}
                                </span>
                            @endif
                        </div>

                        <p class="mt-1 text-xs font-semibold leading-5 text-slate-800">
                            {{ $popupTask['title'] }}
                        </p>

                        @if (! empty($popupTask['application_name']))
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                {{ $popupTask['application_name'] }}
                            </p>
                        @endif

                        @if ($showPin)
                            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-[10px] text-slate-500">
                                @if (! empty($popupTask['estimated_days']))
                                    <span>
                                        Estimasi: {{ $popupTask['estimated_days'] }} hari
                                    </span>
                                @endif

                                @if (! empty($popupTask['started_at']))
                                    <span>
                                        Mulai: {{ $popupTask['started_at']->format('d M Y') }}
                                    </span>
                                @endif

                                @if (! empty($popupTask['target_at']))
                                    <span class="{{ $popupTask['state'] === 'late' ? 'font-semibold text-rose-600' : '' }}">
                                        Target: {{ $popupTask['target_at']->format('d M Y') }}
                                    </span>
                                @endif

                                @if ($popupTask['state'] === 'late' && ($popupTask['days_overdue'] ?? 0) > 0)
                                    <span class="font-semibold text-rose-600">
                                        Terlambat {{ $popupTask['days_overdue'] }} hari
                                    </span>
                                @endif
                            </div>
                        @endif

                        <div class="mt-2">
                            <a href="{{ route('change-requests.show', ['rfc' => $popupTask['rfc_id']]) }}#progres-pengerjaan"
                                wire:navigate
                                class="inline-flex items-center gap-1 text-[11px] font-bold text-blue-700 hover:text-blue-900">
                                Buka detail
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <p class="px-4 py-6 text-center text-xs text-slate-400">
                    {{ $emptyMessage }}
                </p>
            @endforelse
        </div>
    </div>
</div>