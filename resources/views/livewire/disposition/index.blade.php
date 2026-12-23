<div class="space-y-4">
    @php
        $taskStatusOptions = \App\Support\ReleaseTaskStatus::options();
    @endphp

    <section aria-labelledby="ringkasan-disposisi-heading" class="space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="ringkasan-disposisi-heading" class="text-sm font-bold text-slate-800">Ringkasan Disposisi</h2>
            <p class="text-xs font-medium text-slate-500">Periode: {{ $periodLabel }}</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.stat-card compact label="Total didisposisikan" :value="$summary['total']"
                :hint="'Periode '.$periodLabel" tone="blue">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M9 5.25h6M9 5.25V3.75h6v1.5M9 5.25H6.75A1.5 1.5 0 0 0 5.25 6.75v13.5a1.5 1.5 0 0 0 1.5 1.5h10.5a1.5 1.5 0 0 0 1.5-1.5V6.75a1.5 1.5 0 0 0-1.5-1.5H15" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card compact label="Menunggu dikerjakan" :value="$summary['pending']"
                hint="Klik untuk memfilter tabel" tone="amber"
                :href="route('change-manager.monitoring', ['tab' => 'rfc', 'rfc_status' => 'pending'])"
                wire:click.prevent="filterByStatus('pending')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M12 6v6l3.75 2.25M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card compact label="Sedang dikerjakan" :value="$summary['in_progress']"
                hint="Klik untuk memfilter tabel" tone="sky"
                :href="route('change-manager.monitoring', ['tab' => 'rfc', 'rfc_status' => 'in_progress'])"
                wire:click.prevent="filterByStatus('in_progress')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M11.42 6.6a4.5 4.5 0 1 0 3.98 3.98m-3.98-3.98 6.72 6.72m-6.72-6.72L9.1 8.92m8.3 8.3-2.38-2.38" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card compact label="Selesai berhasil" :value="$summary['successful']"
                hint="Tugas berhasil pada periode ini"
                :note="$summary['rolled_back'] > 0
                    ? '+ '.$summary['rolled_back'].' belum berhasil (rollback)'
                    : null"
                tone="emerald">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>
        </div>

        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs leading-relaxed text-slate-600">
            <p>Total = menunggu + dikerjakan + selesai + belum berhasil + dibatalkan.</p>
            @if ($summary['cancelled'] > 0)
                <p class="font-semibold text-slate-700">
                    {{ $summary['cancelled'] }} tugas dibatalkan pada periode ini.
                </p>
            @endif
        </div>
    </section>

    <x-dashboard.panel compact title="Daftar Disposisi" description="RFC yang sudah didisposisikan.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M3.75 6.75h16.5m-16.5 0v10.5a2.25 2.25 0 0 0 2.25 2.25h12a2.25 2.25 0 0 0 2.25-2.25V6.75m-16.5 0A2.25 2.25 0 0 1 6 4.5h12a2.25 2.25 0 0 1 2.25 2.25" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <span class="text-[11px] font-medium text-slate-600">Diperbarui {{ $lastUpdatedAt }}</span>
            <button type="button" wire:click="refreshData"
                class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                Muat ulang
            </button>
            <a href="{{ $exportUrl }}"
                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                Ekspor CSV
            </a>
        </x-slot:actions>

        <x-slot:toolbar>
            <div class="grid gap-2.5 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(4,minmax(0,1fr))_auto] xl:items-end">
                <div>
                    <label for="disposition-search" class="mb-1 block text-[11px] font-semibold text-slate-600">
                        Pencarian
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                            </svg>
                        </span>
                        <input id="disposition-search" type="search" wire:model.live.debounce.300ms="search"
                            placeholder="Cari nomor RFC, judul, pemohon, atau penerima..."
                            class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-3 text-xs text-slate-700 placeholder:text-slate-600 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-100">
                    </div>
                </div>

                <div>
                    <label for="disposition-status" class="mb-1 block text-[11px] font-semibold text-slate-600">
                        Status tugas
                    </label>
                    <select id="disposition-status" wire:model.live="status"
                        class="h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Semua status</option>
                        @foreach ($taskStatusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                        <option value="bermasalah">Bermasalah (terlambat/menunggu respons)</option>
                    </select>
                </div>

                <div>
                    <label for="disposition-recipient" class="mb-1 block text-[11px] font-semibold text-slate-600">
                        Penerima
                    </label>
                    <select id="disposition-recipient" wire:model.live="recipient"
                        class="h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="">Semua penerima</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}">
                                {{ $member->name }}{{ filled($member->role_title) ? ' - '.$member->role_title : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="disposition-period" class="mb-1 block text-[11px] font-semibold text-slate-600">
                        Periode disposisi
                    </label>
                    <select id="disposition-period" wire:model.live="period"
                        class="h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="all">Semua waktu</option>
                        <option value="7">7 hari terakhir</option>
                        <option value="30">30 hari terakhir</option>
                        <option value="90">90 hari terakhir</option>
                        <option value="this_month">Bulan ini</option>
                    </select>
                </div>

                <div>
                    <label for="disposition-sort" class="mb-1 block text-[11px] font-semibold text-slate-600">
                        Urutan
                    </label>
                    <select id="disposition-sort" wire:model.live="sort"
                        class="h-9 w-full rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        <option value="newest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                    </select>
                </div>

                <button type="button" wire:click="resetFilters" @disabled(! $filtersActive)
                    class="inline-flex h-9 items-center justify-center whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                    Atur ulang filter
                </button>
            </div>

            @if ($filterChips !== [])
                <div class="mt-2.5 flex flex-wrap items-center gap-2" aria-label="Filter aktif">
                    @foreach ($filterChips as $chip)
                        <a href="{{ $chip['url'] }}" wire:navigate
                            aria-label="{{ $chip['remove_label'] }}: {{ $chip['label'] }}"
                            class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                            {{ $chip['label'] }}
                            <span aria-hidden="true">&times;</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-slot:toolbar>

        <div class="overflow-x-auto">
            <table class="rfc-responsive-table min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-semibold">No. RFC</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Judul &amp; Pemohon</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Penerima &amp; Bagian</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Tanggal Disposisi</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status Tugas</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Estimasi / Tenggat</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold">Status RFC</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tasks as $task)
                        @php
                            $rfc = $task->changeRequest;
                            $member = $task->releaseTeamMember;
                            $taskStatus = $task->execution_status;
                        @endphp
                        <tr wire:key="disposition-task-{{ $task->id }}" data-task-id="{{ $task->id }}"
                            class="align-top transition hover:bg-blue-50/40">
                            <td data-label="No. RFC" class="whitespace-nowrap px-5 py-4 font-semibold text-slate-800">
                                <a href="{{ route('change-requests.show', $rfc) }}" wire:navigate
                                    class="text-blue-700 hover:text-blue-800 hover:underline">
                                    {{ $rfc->displayIdentifier() }}
                                </a>
                            </td>
                            <td data-label="Judul & Pemohon" class="max-w-xs px-5 py-4">
                                <p class="font-medium leading-snug text-slate-800">{{ $rfc->title }}</p>
                                <p class="mt-1 text-xs font-medium text-slate-600">
                                    {{ $rfc->submittedBy?->name ?? '-' }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ $rfc->submittedBy?->opd?->name ?? 'Unit kerja belum diisi' }}
                                </p>
                            </td>
                            <td data-label="Penerima & Bagian" class="px-5 py-4 text-slate-600">
                                <p class="font-medium text-slate-800">
                                    @if ($member)
                                        <a href="{{ route('change-manager.monitoring', ['tab' => 'anggota', 'q' => $member->name]) }}"
                                            wire:navigate
                                            class="rounded text-blue-700 underline-offset-2 transition hover:text-blue-800 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                            {{ $member->name }}
                                        </a>
                                    @else
                                        -
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $member?->role_title ?? '-' }}</p>
                            </td>
                            <td data-label="Tanggal Disposisi" class="whitespace-nowrap px-5 py-4 text-slate-600">
                                @if ($task->created_at)
                                    <p>{{ $task->created_at->copy()->locale('id')->translatedFormat('d M Y') }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-600">
                                        {{ $task->days_since_disposition > 0
                                            ? $task->days_since_disposition.' hari lalu'
                                            : 'Hari ini' }}
                                    </p>
                                @else
                                    -
                                @endif
                            </td>
                            <td data-label="Status Tugas" class="px-5 py-4">
                                <div class="flex flex-col items-start gap-1">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ \App\Support\ReleaseTaskStatus::classes($taskStatus) }}">
                                        {{ \App\Support\ReleaseTaskStatus::label($taskStatus) }}
                                    </span>
                                    @if ($taskStatus === 'pending')
                                        <span @class([
                                            'text-[11px] leading-snug',
                                            'font-semibold text-amber-800' => $task->waiting_tone === 'warning',
                                            'font-medium text-slate-600' => $task->waiting_tone !== 'warning',
                                        ]) data-status-marker="{{ $task->waiting_tone === 'warning' ? 'warning' : 'neutral' }}">
                                            Belum dimulai · {{ $task->days_since_disposition }} hari
                                        </span>
                                    @elseif ($task->is_overdue)
                                        <span data-status-marker="critical"
                                            class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700">
                                            Terlambat
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Estimasi / Tenggat" class="whitespace-nowrap px-5 py-4 text-slate-600">
                                @if ($task->scheduled_end)
                                    {{ $task->scheduled_end->copy()->locale('id')->translatedFormat('d M Y, H:i') }}
                                @elseif ($task->estimated_days !== null)
                                    {{ $task->estimated_days }} hari
                                @else
                                    -
                                @endif
                            </td>
                            <td data-label="Status RFC" class="whitespace-nowrap px-5 py-4">
                                <x-status-badge :status="$rfc->status" :tone="$rfc->displayStatusTone()"
                                    :label="$rfc->displayStatusLabel()" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-4">
                                <x-dashboard.empty-state
                                    :title="$filtersActive ? 'Tidak ada hasil sesuai filter' : 'Belum ada RFC yang didisposisikan'"
                                    :description="$filtersActive
                                        ? 'Ubah kata kunci atau atur ulang filter untuk melihat disposisi lainnya.'
                                        : 'Disposisi yang dikirim melalui Tinjau & Putuskan akan tercatat di sini.'">
                                    @if ($filtersActive)
                                        <button type="button" wire:click="resetFilters"
                                            class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                                            Atur ulang filter
                                        </button>
                                    @endif
                                </x-dashboard.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tasks->hasPages())
            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[11px] font-medium text-slate-500">
                    {{ $tasks->total() }} RFC sudah didisposisikan
                </p>
                {{ $tasks->links() }}
            </div>
        @endif
    </x-dashboard.panel>
</div>
