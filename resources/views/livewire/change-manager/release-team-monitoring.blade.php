<div class="space-y-6">
    <x-ui.page-header eyebrow="Manajemen Perubahan" title="Pemantauan Tim Rilis"
        description="Pantau kinerja anggota Tim Rilis dan disposisi RFC dalam satu halaman."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M15 19.5v-1.5a3 3 0 0 0-3-3H6.75a3 3 0 0 0-3 3v1.5M9.375 9.75a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.875 9.75v-1.5a3 3 0 0 0-2.25-2.9M14.625 4.02a3 3 0 0 1 0 5.46" />
            </svg>
        </x-slot:icon>

        @if ($problematicTaskCount > 0)
            <x-slot:actions>
                <a href="{{ $problematicTasksUrl }}" wire:navigate
                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 {{ $problematicTasksHaveOverdue ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $problematicTasksHaveOverdue ? 'bg-rose-500' : 'bg-amber-500' }}"
                        aria-hidden="true"></span>
                    {{ $problematicTaskCount }} tugas bermasalah
                </a>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($unassignedCount > 0)
        <x-ui.alert tone="warning"
            :title="$unassignedCount.' RFC disetujui tetapi belum didisposisikan'">
            @if ($unassignedCount === 1 && $unassignedRfcs->first())
                @php
                    $unassignedRfc = $unassignedRfcs->first();
                @endphp
                <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                    <p>
                        <span class="font-semibold">{{ $unassignedRfc->displayIdentifier() }}</span>
                        · {{ $unassignedRfc->title }}
                    </p>
                    <x-ui.button :href="route('disposition.assign', $unassignedRfc)" navigate size="sm">
                        Disposisikan
                    </x-ui.button>
                </div>
            @else
                <ul class="mt-2 divide-y divide-amber-200/70">
                    @foreach ($unassignedRfcs as $unassignedRfc)
                        <li wire:key="unassigned-rfc-{{ $unassignedRfc->id }}"
                            class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>
                                <span class="font-semibold">{{ $unassignedRfc->displayIdentifier() }}</span>
                                · {{ $unassignedRfc->title }}
                            </span>
                            <a href="{{ route('disposition.assign', $unassignedRfc) }}" wire:navigate
                                class="font-semibold text-amber-900 underline decoration-amber-400 underline-offset-2 hover:text-amber-950">
                                Disposisikan
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.alert>
    @endif

    <div class="inline-flex flex-wrap rounded-full border border-slate-200 bg-white p-1 shadow-sm"
        role="tablist" aria-label="Tab pemantauan Tim Rilis">
        @if (in_array(\App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_MEMBERS, $allowedTabs, true))
            <a id="tab-anggota" href="{{ route('change-manager.monitoring', ['tab' => 'anggota']) }}"
                role="tab" aria-selected="{{ $tab === 'anggota' ? 'true' : 'false' }}"
                aria-controls="panel-anggota" tabindex="{{ $tab === 'anggota' ? '0' : '-1' }}"
                wire:navigate
                @class([
                    'rounded-full px-4 py-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500',
                    'bg-blue-600 text-white shadow-sm' => $tab === 'anggota',
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => $tab !== 'anggota',
                ])>
                Per Anggota
            </a>
        @endif

        @if (in_array(\App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_RFC, $allowedTabs, true))
            <a id="tab-rfc" href="{{ route('change-manager.monitoring', ['tab' => 'rfc']) }}"
                role="tab" aria-selected="{{ $tab === 'rfc' ? 'true' : 'false' }}"
                aria-controls="panel-rfc" tabindex="{{ $tab === 'rfc' ? '0' : '-1' }}"
                wire:navigate
                @class([
                    'rounded-full px-4 py-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500',
                    'bg-blue-600 text-white shadow-sm' => $tab === 'rfc',
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => $tab !== 'rfc',
                ])>
                Per RFC
            </a>
        @endif
    </div>

    @if ($tab === \App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_MEMBERS)
        <div id="panel-anggota" role="tabpanel" aria-labelledby="tab-anggota">
            <livewire:change-manager.release-team-monitor wire:key="monitoring-tab-anggota" />
        </div>
    @elseif ($tab === \App\Livewire\ChangeManager\ReleaseTeamMonitoring::TAB_RFC)
        <div id="panel-rfc" role="tabpanel" aria-labelledby="tab-rfc">
            <livewire:disposition.index wire:key="monitoring-tab-rfc" />
        </div>
    @endif
</div>
