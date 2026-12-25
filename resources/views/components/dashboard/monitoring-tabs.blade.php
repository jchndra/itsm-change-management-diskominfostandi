@props(['activeTab', 'allowedTabs'])

<div class="flex flex-col gap-3 md:flex-row md:items-center">
    <div class="flex w-full border-b border-slate-200 md:w-auto md:flex-none" role="tablist"
        aria-label="Tab pemantauan Tim Rilis">
        @if (in_array(\App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_MEMBERS, $allowedTabs, true))
            <a id="tab-anggota" href="{{ route('change-manager.monitoring', ['tab' => 'anggota']) }}"
                role="tab" aria-selected="{{ $activeTab === 'anggota' ? 'true' : 'false' }}"
                aria-controls="panel-anggota" wire:navigate
                @class([
                    'group -mb-px flex min-h-14 min-w-0 flex-1 items-center gap-3 rounded-t-lg border-b-[3px] px-3.5 py-3 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 md:w-[280px] md:flex-none',
                    'border-blue-600 bg-white text-slate-900' => $activeTab === 'anggota',
                    'border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900' => $activeTab !== 'anggota',
                ])>
                <svg @class([
                    'h-5 w-5 shrink-0',
                    'text-blue-700' => $activeTab === 'anggota',
                    'text-slate-500' => $activeTab !== 'anggota',
                ]) fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M15 19.5v-1.5a3 3 0 0 0-3-3H6.75a3 3 0 0 0-3 3v1.5M9.375 9.75a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.875 9.75v-1.5a3 3 0 0 0-2.25-2.9M14.625 4.02a3 3 0 0 1 0 5.46" />
                </svg>
                <span class="flex min-w-0 items-center gap-1.5 md:whitespace-nowrap">
                    <span @class([
                        'text-sm',
                        'font-bold' => $activeTab === 'anggota',
                        'font-semibold' => $activeTab !== 'anggota',
                    ])>Per Anggota</span>
                    <span class="hidden text-slate-500 md:inline" aria-hidden="true">&middot;</span>
                    <span class="hidden text-xs font-normal text-slate-500 md:inline">kinerja tiap orang</span>
                </span>
            </a>
        @endif

        @if (in_array(\App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_RFC, $allowedTabs, true))
            <a id="tab-rfc" href="{{ route('change-manager.monitoring', ['tab' => 'rfc']) }}"
                role="tab" aria-selected="{{ $activeTab === 'rfc' ? 'true' : 'false' }}"
                aria-controls="panel-rfc" wire:navigate
                @class([
                    'group -mb-px flex min-h-14 min-w-0 flex-1 items-center gap-3 rounded-t-lg border-b-[3px] px-3.5 py-3 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 md:w-[280px] md:flex-none',
                    'border-blue-600 bg-white text-slate-900' => $activeTab === 'rfc',
                    'border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900' => $activeTab !== 'rfc',
                ])>
                <svg @class([
                    'h-5 w-5 shrink-0',
                    'text-blue-700' => $activeTab === 'rfc',
                    'text-slate-500' => $activeTab !== 'rfc',
                ]) fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M8.25 6.75h7.5M8.25 12h7.5M8.25 17.25h4.5m-7.5-10.5h.008m-.008 5.25h.008m-.008 5.25h.008" />
                </svg>
                <span class="flex min-w-0 items-center gap-1.5 md:whitespace-nowrap">
                    <span @class([
                        'text-sm',
                        'font-bold' => $activeTab === 'rfc',
                        'font-semibold' => $activeTab !== 'rfc',
                    ])>Per RFC</span>
                    <span class="hidden text-slate-500 md:inline" aria-hidden="true">&middot;</span>
                    <span class="hidden text-xs font-normal text-slate-500 md:inline">daftar tugas per RFC</span>
                </span>
            </a>
        @endif
    </div>

    @isset($aside)
        <div class="min-w-0 md:ml-auto">
            {{ $aside }}
        </div>
    @endisset
</div>
