@php
    $taskStatusLabels = [
        'pending' => 'Menunggu',
        'in_progress' => 'Dikerjakan',
        'successful' => 'Selesai',
        'rolled_back' => 'Belum Berhasil',
        'cancelled' => 'Dibatalkan',
    ];
    $taskStatusClasses = [
        'pending' => 'bg-amber-100 text-amber-700',
        'in_progress' => 'bg-blue-100 text-blue-700',
        'successful' => 'bg-emerald-100 text-emerald-700',
        'rolled_back' => 'bg-amber-100 text-amber-800',
        'cancelled' => 'bg-slate-100 text-slate-500',
    ];
@endphp

<div class="space-y-6">
    <x-ui.page-header eyebrow="Manajemen Perubahan" title="Ringkasan Disposisi RFC"
        description="Pantau RFC yang sudah didisposisikan kepada Tim Rilis. Penugasan baru dilakukan melalui Tinjau & Putuskan."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M6 12 3.27 3.125a59.769 59.769 0 0 1 21.485 9.375 59.769 59.769 0 0 1-21.485 9.375L6 12Zm0 0h8.25" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <x-ui.button :href="route('change-manager.release-team')" navigate variant="secondary" size="sm">
                Lihat kinerja per anggota
            </x-ui.button>
        </x-slot:actions>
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

    <section aria-labelledby="ringkasan-disposisi-heading" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="ringkasan-disposisi-heading" class="text-sm font-bold text-slate-800">Ringkasan Disposisi</h2>
            <p class="text-xs font-medium text-slate-500">Periode: {{ $periodLabel }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dashboard.stat-card label="Total didisposisikan" :value="$summary['total']"
                :hint="'Periode '.$periodLabel" tone="blue">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M9 5.25h6M9 5.25V3.75h6v1.5M9 5.25H6.75A1.5 1.5 0 0 0 5.25 6.75v13.5a1.5 1.5 0 0 0 1.5 1.5h10.5a1.5 1.5 0 0 0 1.5-1.5V6.75a1.5 1.5 0 0 0-1.5-1.5H15" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card label="Menunggu dikerjakan" :value="$summary['pending']"
                hint="Klik untuk memfilter tabel" tone="amber"
                :href="route('disposition.index', ['status' => 'pending'])"
                wire:click.prevent="filterByStatus('pending')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M12 6v6l3.75 2.25M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card label="Sedang dikerjakan" :value="$summary['in_progress']"
                hint="Klik untuk memfilter tabel" tone="sky"
                :href="route('disposition.index', ['status' => 'in_progress'])"
                wire:click.prevent="filterByStatus('in_progress')">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M11.42 6.6a4.5 4.5 0 1 0 3.98 3.98m-3.98-3.98 6.72 6.72m-6.72-6.72L9.1 8.92m8.3 8.3-2.38-2.38" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card label="Selesai berhasil" :value="$summary['successful']"
                :hint="$summary['rolled_back'] > 0
                    ? 'Termasuk '.$summary['rolled_back'].' rollback pada periode ini'
                    : 'Tugas berhasil pada periode ini'"
                tone="emerald">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>
        </div>
    </section>

    <x-dashboard.panel title="Daftar Disposisi" description="RFC yang sudah memiliki tugas Tim Rilis.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M3.75 6.75h16.5m-16.5 0v10.5a2.25 2.25 0 0 0 2.25 2.25h12a2.25 2.25 0 0 0 2.25-2.25V6.75m-16.5 0A2.25 2.25 0 0 1 6 4.5h12a2.25 2.25 0 0 1 2.25 2.25" />
            </svg>
        </x-slot:icon>

        <div class="border-b border-slate-100 px-5 py-4">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(4,minmax(0,1fr))_auto] xl:items-end">
                <div>
                    <label for="disposition-search" class="mb-1 block text-xs font-semibold text-slate-600">
                        Pencarian
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                            </svg>
                        </span>
                        <input id="disposition-search" type="search" wire:model.live.debounce.300ms="search"
                            placeholder="Cari nomor RFC, judul, pemohon, atau penerima..."
                            class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                    </div>
                </div>

                <div>
                    <label for="disposition-status" class="mb-1 block text-xs font-semibold text-slate-600">
                        Status tugas
                    </label>
                    <select id="disposition-status" wire:model.live="status"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <option value="">Semua status</option>
                        @foreach ($taskStatusLabels as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="disposition-recipient" class="mb-1 block text-xs font-semibold text-slate-600">
                        Penerima
                    </label>
                    <select id="disposition-recipient" wire:model.live="recipient"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <option value="">Semua penerima</option>
                        @foreach ($members as $member)
                            <option value="{{ $member->id }}">
                                {{ $member->name }}{{ filled($member->role_title) ? ' - '.$member->role_title : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="disposition-period" class="mb-1 block text-xs font-semibold text-slate-600">
                        Periode disposisi
                    </label>
                    <select id="disposition-period" wire:model.live="period"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <option value="all">Semua waktu</option>
                        <option value="7">7 hari terakhir</option>
                        <option value="30">30 hari terakhir</option>
                        <option value="90">90 hari terakhir</option>
                        <option value="this_month">Bulan ini</option>
                    </select>
                </div>

                <div>
                    <label for="disposition-sort" class="mb-1 block text-xs font-semibold text-slate-600">
                        Urutan
                    </label>
                    <select id="disposition-sort" wire:model.live="sort"
                        class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 focus:border-blue-300 focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <option value="newest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                    </select>
                </div>

                <button type="button" wire:click="resetFilters" @disabled(! $filtersActive)
                    class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                    Atur ulang filter
                </button>
            </div>
        </div>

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
                        <tr wire:key="disposition-task-{{ $task->id }}"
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
                                <p class="font-medium text-slate-800">{{ $member?->name ?? '-' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $member?->role_title ?? '-' }}</p>
                            </td>
                            <td data-label="Tanggal Disposisi" class="whitespace-nowrap px-5 py-4 text-slate-600">
                                @if ($task->created_at)
                                    <p>{{ $task->created_at->copy()->locale('id')->translatedFormat('d M Y') }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">
                                        {{ $task->days_since_disposition > 0
                                            ? $task->days_since_disposition.' hari lalu'
                                            : 'Hari ini' }}
                                    </p>
                                @else
                                    -
                                @endif
                            </td>
                            <td data-label="Status Tugas" class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $taskStatusClasses[$taskStatus] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $taskStatusLabels[$taskStatus] ?? ucfirst((string) $taskStatus) }}
                                    </span>
                                    @if ($taskStatus === 'pending')
                                        <span class="text-[11px] font-medium text-amber-700">
                                            Menunggu {{ $task->days_since_disposition }} hari
                                        </span>
                                    @elseif ($task->is_overdue)
                                        <span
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
