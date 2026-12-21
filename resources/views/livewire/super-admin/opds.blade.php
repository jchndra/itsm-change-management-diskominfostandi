<div class="theme-sky space-y-6">
    <x-ui.page-header eyebrow="Administrasi Master Data" title="Kelola OPD"
        description="Tambah dan hapus data Organisasi Perangkat Daerah (OPD) yang dipakai pada akun dan formulir."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <button type="button" wire:click="openCreateModal"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 focus:outline-none focus:ring-4 focus:ring-sky-200">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah OPD
            </button>
        </x-slot:actions>

        <x-slot:meta>
            <span
                class="inline-flex items-center gap-2 rounded-full border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-700">
                {{ $opds->total() }} OPD pada filter ini
            </span>
        </x-slot:meta>
    </x-ui.page-header>

    @if ($statusMessage)
        <x-ui.alert tone="success" dismiss="$set('statusMessage', '')">
            <span class="font-medium">{{ $statusMessage }}</span>
        </x-ui.alert>
    @endif

    @foreach (['create', 'delete'] as $errorBag)
        @error($errorBag)
            <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
        @enderror
    @endforeach

    <x-dashboard.panel title="Daftar OPD"
        description="Kode OPD dipakai sebagai awalan nomor RFC, misalnya RFC-PD01-1.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6"
                    d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
            </svg>
        </x-slot:icon>

        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-sm">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                    </svg>
                </span>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari kode atau nama OPD..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
            </div>

            <p class="text-xs text-slate-500">
                OPD yang masih dipakai akun atau aplikasi tidak dapat dihapus.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-sky-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Kode OPD</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Nama OPD</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Akun</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Aplikasi</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($opds as $opd)
                        <tr wire:key="opd-{{ $opd->id }}" class="align-top transition hover:bg-sky-50/50">
                            <td class="px-5 py-4">
                                <span
                                    class="inline-flex rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 font-mono text-xs font-semibold text-sky-700">
                                    {{ $opd->code }}
                                </span>
                            </td>
                            <td class="px-5 py-4 font-semibold text-slate-800">{{ $opd->name }}</td>
                            <td class="px-5 py-4">
                                @if ($opd->is_active)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $opd->users_count }} akun</td>
                            <td class="px-5 py-4 text-slate-600">{{ $opd->applications_count }} aplikasi</td>
                            <td class="px-5 py-4 text-right">
                                <button type="button" wire:click="openDeleteModal({{ $opd->id }})"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-100">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-4">
                                <x-dashboard.empty-state title="OPD tidak ditemukan"
                                    description="Ubah kata kunci pencarian atau tambahkan OPD baru." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($opds->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $opds->links() }}
            </div>
        @endif
    </x-dashboard.panel>

    {{-- Modal tambah OPD --}}
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="create-opd-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeCreateModal"></div>

            <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-sky-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 id="create-opd-title" class="text-lg font-bold text-slate-900">Tambah OPD</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            OPD baru langsung aktif dan dapat dipilih pada formulir.
                        </p>
                    </div>
                    <button type="button" wire:click="closeCreateModal"
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="create" class="space-y-5 px-6 py-5">
                    <div>
                        <label for="opd-code" class="block text-xs font-semibold text-slate-700">Kode OPD</label>
                        <input id="opd-code" type="text" wire:model="code" maxlength="20" autocomplete="off"
                            placeholder="Contoh: PD03"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm uppercase text-slate-700 placeholder:normal-case focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        <p class="mt-1 text-xs text-slate-500">
                            Gunakan huruf, angka, atau tanda hubung. Kode dipakai pada nomor RFC.
                        </p>
                        @error('code')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="opd-name" class="block text-xs font-semibold text-slate-700">Nama OPD</label>
                        <input id="opd-name" type="text" wire:model="name" maxlength="255"
                            placeholder="Contoh: Dinas Komunikasi dan Informatika"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        @error('name')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @error('create')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeCreateModal"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="create"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 focus:outline-none focus:ring-4 focus:ring-sky-200 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="create">Simpan OPD</span>
                            <span wire:loading wire:target="create">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal hapus OPD --}}
    @if ($showDeleteModal && $deletingOpd)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="delete-opd-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeDeleteModal"></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-rose-200 bg-white shadow-2xl">
                <div class="border-b border-slate-100 px-6 py-5">
                    <h2 id="delete-opd-title" class="text-lg font-bold text-slate-900">Hapus OPD</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        OPD <span class="font-semibold">{{ $deletingOpd->name }}</span>
                        (<span class="font-mono text-xs">{{ $deletingOpd->code }}</span>) akan dihapus permanen.
                    </p>
                </div>

                <div class="space-y-4 px-6 py-5">
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        Penghapusan tidak dapat dibatalkan. OPD yang masih dipakai oleh akun atau aplikasi akan ditolak.
                    </div>

                    @error('delete')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeDeleteModal"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="button" wire:click="delete" wire:loading.attr="disabled" wire:target="delete"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 focus:outline-none focus:ring-4 focus:ring-rose-200 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="delete">Hapus OPD</span>
                            <span wire:loading wire:target="delete">Memproses...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
