<div class="theme-sky space-y-6">
    <x-ui.page-header eyebrow="Administrasi Master Data" title="Kelola OPD"
        description="Kelola data Organisasi Perangkat Daerah (OPD) yang dipakai pada akun dan formulir."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <x-ui.button type="button" wire:click="openCreateModal">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah OPD
            </x-ui.button>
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

    @foreach (['create', 'update', 'toggle'] as $errorBag)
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

        <div class="grid gap-3 border-b border-slate-100 px-5 py-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative lg:col-span-2">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                    </svg>
                </span>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari kode atau nama OPD..."
                    aria-label="Cari kode atau nama OPD"
                    class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
            </div>

            <select wire:model.live="categoryFilter" aria-label="Filter kategori OPD"
                class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                <option value="">Semua kategori</option>
                @foreach ($categories as $categoryOption)
                    <option value="{{ $categoryOption->value }}">{{ $categoryOption->label() }}</option>
                @endforeach
                <option value="lainnya">Lainnya</option>
            </select>

            <select wire:model.live="statusFilter" aria-label="Filter status OPD"
                class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                <option value="">Semua status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-sky-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Kode</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Kategori</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Jumlah Pengguna</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Jumlah Aplikasi</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Status</th>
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
                            <td class="px-5 py-4 text-slate-600">{{ $opd->categoryLabel() }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $opd->users_count }} pengguna</td>
                            <td class="px-5 py-4 text-slate-600">{{ $opd->applications_count }} aplikasi</td>
                            <td class="px-5 py-4">
                                @if ($opd->is_active)
                                    <x-status-badge label="Aktif" tone="bg-emerald-100 text-emerald-700" />
                                @else
                                    <x-status-badge label="Nonaktif" tone="bg-slate-200 text-slate-600" />
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-nowrap justify-end gap-2 whitespace-nowrap">
                                    <x-ui.button type="button" size="sm" variant="secondary"
                                        wire:click="openEditModal({{ $opd->id }})">
                                        Edit
                                    </x-ui.button>

                                    @if ($opd->is_active)
                                        <x-ui.button type="button" size="sm" variant="danger"
                                            wire:click="openToggleModal({{ $opd->id }})">
                                            Nonaktifkan
                                        </x-ui.button>
                                    @else
                                        <x-ui.button type="button" size="sm" variant="success"
                                            wire:click="openToggleModal({{ $opd->id }})">
                                            Aktifkan
                                        </x-ui.button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-4">
                                <x-dashboard.empty-state title="OPD tidak ditemukan"
                                    description="Ubah kata kunci atau filter, atau tambahkan OPD baru." />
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

    {{-- Modal tambah / edit OPD --}}
    @if ($showCreateModal || $showEditModal)
        @php
            $formAction = $showEditModal ? 'update' : 'create';
            $closeAction = $showEditModal ? 'closeEditModal' : 'closeCreateModal';
        @endphp

        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="opd-form-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="{{ $closeAction }}"></div>

            <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-sky-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 id="opd-form-title" class="text-lg font-bold text-slate-900">
                            {{ $showEditModal ? 'Edit OPD' : 'Tambah OPD' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $showEditModal
                                ? 'Perbarui data OPD. Perubahan kode dapat memengaruhi penomoran RFC berikutnya.'
                                : 'OPD baru langsung aktif dan dapat dipilih pada formulir.' }}
                        </p>
                    </div>
                    <button type="button" wire:click="{{ $closeAction }}"
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="{{ $formAction }}" class="space-y-5 px-6 py-5">
                    <div>
                        <label for="opd-code" class="block text-xs font-semibold text-slate-700">Kode OPD</label>
                        <input id="opd-code" type="text" wire:model="code" maxlength="20" autocomplete="off"
                            @readonly($showEditModal && $editingCodeLocked)
                            placeholder="Contoh: DISDIK"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm uppercase text-slate-700 placeholder:normal-case focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100 read-only:bg-slate-100 read-only:text-slate-500">
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($showEditModal && $editingCodeLocked)
                                Kode OPD terkunci karena sudah dipakai pada nomor RFC.
                            @else
                                Huruf besar, 2–20 karakter huruf atau angka. Kode dipakai pada nomor RFC.
                            @endif
                        </p>
                        @error('code')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="opd-name" class="block text-xs font-semibold text-slate-700">Nama OPD</label>
                        <input id="opd-name" type="text" wire:model="name" maxlength="255"
                            placeholder="Contoh: Dinas Pendidikan"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        @error('name')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="opd-category" class="block text-xs font-semibold text-slate-700">Kategori</label>
                        <select id="opd-category" wire:model="category"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $categoryOption)
                                <option value="{{ $categoryOption->value }}">{{ $categoryOption->label() }}</option>
                            @endforeach
                        </select>
                        @error('category')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <x-ui.button type="button" variant="secondary" wire:click="{{ $closeAction }}">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="{{ $formAction }}">
                            <span wire:loading.remove wire:target="{{ $formAction }}">
                                {{ $showEditModal ? 'Simpan Perubahan' : 'Simpan OPD' }}
                            </span>
                            <span wire:loading wire:target="{{ $formAction }}">Menyimpan...</span>
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal konfirmasi aktif / nonaktif OPD --}}
    @if ($showToggleModal && $togglingOpd)
        @php
            $deactivating = $togglingOpd->is_active;
        @endphp

        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="toggle-opd-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeToggleModal"></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="border-b border-slate-100 px-6 py-5">
                    <h2 id="toggle-opd-title" class="text-lg font-bold text-slate-900">
                        {{ $deactivating ? 'Nonaktifkan OPD' : 'Aktifkan OPD' }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        OPD <span class="font-semibold">{{ $togglingOpd->name }}</span>
                        (<span class="font-mono text-xs">{{ $togglingOpd->code }}</span>)
                        akan {{ $deactivating ? 'dinonaktifkan' : 'diaktifkan' }}.
                    </p>
                </div>

                <div class="space-y-4 px-6 py-5">
                    @if ($deactivating)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            @if ($togglingOpd->users_count > 0)
                                OPD ini masih memiliki <span class="font-semibold">{{ $togglingOpd->users_count }}
                                    pengguna</span>. Pindahkan OPD akun tersebut saat mengedit akun agar tidak merujuk ke
                                OPD nonaktif.
                            @else
                                OPD nonaktif tidak dapat dipilih pada formulir akun dan registrasi.
                            @endif
                        </div>
                    @else
                        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                            OPD akan aktif kembali dan dapat dipilih pada formulir akun.
                        </div>
                    @endif

                    @error('toggle')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <x-ui.button type="button" variant="secondary" wire:click="closeToggleModal">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="button" wire:click="toggleActive" wire:loading.attr="disabled"
                            wire:target="toggleActive"
                            variant="{{ $deactivating ? 'danger' : 'success' }}">
                            <span wire:loading.remove wire:target="toggleActive">
                                {{ $deactivating ? 'Nonaktifkan OPD' : 'Aktifkan OPD' }}
                            </span>
                            <span wire:loading wire:target="toggleActive">Memproses...</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
