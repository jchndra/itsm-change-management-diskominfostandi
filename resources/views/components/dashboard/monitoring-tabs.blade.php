@props(['activeTab', 'allowedTabs'])

<div class="inline-flex flex-wrap rounded-full border border-slate-200 bg-white p-1 shadow-sm"
    role="tablist" aria-label="Tab pemantauan Tim Rilis">
    @if (in_array(\App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_MEMBERS, $allowedTabs, true))
        <a id="tab-anggota" href="{{ route('change-manager.monitoring', ['tab' => 'anggota']) }}"
            role="tab" aria-selected="{{ $activeTab === 'anggota' ? 'true' : 'false' }}"
            aria-controls="panel-anggota" tabindex="{{ $activeTab === 'anggota' ? '0' : '-1' }}"
            wire:navigate
            @class([
                'rounded-full px-4 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500',
                'bg-blue-600 text-white shadow-sm' => $activeTab === 'anggota',
                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => $activeTab !== 'anggota',
            ])>
            Per Anggota
        </a>
    @endif

    @if (in_array(\App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_RFC, $allowedTabs, true))
        <a id="tab-rfc" href="{{ route('change-manager.monitoring', ['tab' => 'rfc']) }}"
            role="tab" aria-selected="{{ $activeTab === 'rfc' ? 'true' : 'false' }}"
            aria-controls="panel-rfc" tabindex="{{ $activeTab === 'rfc' ? '0' : '-1' }}"
            wire:navigate
            @class([
                'rounded-full px-4 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500',
                'bg-blue-600 text-white shadow-sm' => $activeTab === 'rfc',
                'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => $activeTab !== 'rfc',
            ])>
            Per RFC
        </a>
    @endif
</div>
