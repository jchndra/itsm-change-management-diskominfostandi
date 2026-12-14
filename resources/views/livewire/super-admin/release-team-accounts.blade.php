<div class="space-y-6">
    <x-ui.page-header eyebrow="Manajemen Admin" title="Akun Tim Rilis"
        description="Kelola bagian anggota Tim Rilis dan tautkan akun pengguna yang sudah ada. Halaman ini tidak membuat akun baru."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
            </svg>
        </x-slot:icon>

        <x-slot:meta>
            <span
                class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-semibold text-blue-700">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                </svg>
                Manajemen akses
            </span>
        </x-slot:meta>
    </x-ui.page-header>

    @if ($statusMessage)
        <x-ui.alert tone="success" dismiss="$set('statusMessage', '')">
            <span class="font-medium">{{ $statusMessage }}</span>
        </x-ui.alert>
    @endif

    <x-ui.alert tone="warning">
        Bagian Tim Rilis hanya <span class="font-semibold">Aplikasi</span>,
        <span class="font-semibold">Infrastruktur Jaringan</span>, atau <span class="font-semibold">Pusat Data</span>.
        Hanya akun aktif yang belum tertaut dan bukan Admin, Change Manager, atau Super Admin yang dapat dipilih.
        Penautan akan memberikan role <span class="font-semibold">Tim Rilis</span> dan dicatat pada activity log.
    </x-ui.alert>

    <x-dashboard.panel title="Daftar Anggota Tim Rilis"
        description="Anggota Tim Rilis dan akun pengguna yang ditautkan kepadanya.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M18 18.72a9.094 9.094 0 0 0 2.013-4.22M2.985 18.72a9.094 9.094 0 0 1-.184-4.22m1.465-5.537a9.112 9.112 0 0 1 5.688-5.219M12 12a3.375 3.375 0 1 0 0-6.75A3.375 3.375 0 0 0 12 12Zm0 0c-2.26 0-4.345.63-6.13 1.72a6.376 6.376 0 0 0 18.36 3.2" />
            </svg>
        </x-slot:icon>

        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-sm">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                    </svg>
                </span>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, NIP/NIK, atau bagian..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
            </div>

            <p class="text-xs text-slate-500">
                <span class="font-semibold text-slate-700">{{ $members->count() }}</span> anggota Tim Rilis
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Anggota</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Bagian</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Akun Tertaut</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($members as $member)
                        <tr wire:key="release-team-member-{{ $member->id }}" class="align-top">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $member->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    NIP/NIK: {{ $member->nip_or_nik ?: '-' }}
                                </p>
                                <p class="text-xs text-slate-500">{{ $member->phone_number ?: 'Nomor telepon belum diisi' }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $member->role_title }}</td>
                            <td class="px-5 py-4">
                                @if ($member->user)
                                    <p class="font-medium text-slate-800">{{ $member->user->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $member->user->email }}</p>
                                    <span class="mt-1.5 inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                                        Sudah tertaut
                                    </span>
                                @else
                                    <p class="text-sm font-medium text-slate-500">Belum tertaut</p>
                                    <p class="mt-0.5 text-xs text-slate-400">Pilih akun pengguna yang sudah ada.</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($member->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Tidak aktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex flex-col items-end gap-2">
                                    <button type="button" wire:click="openEditDivisionModal({{ $member->id }})"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                        </svg>
                                        Ubah Bagian
                                    </button>

                                    @if (! $member->is_active)
                                        <span class="text-xs font-medium text-slate-400">Tidak dapat ditautkan</span>
                                    @elseif ($member->user_id !== null)
                                        <span class="text-xs font-medium text-slate-400">Sudah tertaut</span>
                                    @else
                                        <button type="button" wire:click="openLinkModal({{ $member->id }})"
                                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-semibold text-blue-700 transition hover:border-blue-300 hover:bg-blue-100">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                                    d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                            </svg>
                                            Tautkan Akun
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-4">
                                <x-dashboard.empty-state title="Tidak ada anggota yang cocok"
                                    description="Ubah kata kunci pencarian atau tambahkan data anggota Tim Rilis." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>

    @if ($showLinkModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="link-account-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeLinkModal"></div>

            <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 id="link-account-title" class="text-lg font-bold text-slate-900">Tautkan Akun Tim Rilis</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Akun akan memperoleh akses ke RFC yang ditugaskan kepadanya.
                        </p>
                    </div>
                    <button type="button" wire:click="closeLinkModal"
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="link" class="space-y-5 px-6 py-5">
                    @if ($selectedMember)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Anggota Tim Rilis</p>
                            <p class="mt-1 font-semibold text-slate-800">{{ $selectedMember->name }}</p>
                            <p class="text-xs text-slate-500">{{ $selectedMember->role_title }} &middot; NIP/NIK:
                                {{ $selectedMember->nip_or_nik ?: '-' }}</p>
                        </div>
                    @endif

                    @if ($availableUsers->isEmpty())
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Tidak ada akun aktif yang memenuhi syarat. Akun Admin, Change Manager, Super Admin, akun
                            yang sudah tertaut, dan akun Anda sendiri tidak dapat dipilih.
                        </div>
                    @else
                        <div>
                            <label for="selectedUserId" class="mb-1.5 block text-sm font-semibold text-slate-700">
                                Pilih Akun
                            </label>
                            <select id="selectedUserId" wire:model="selectedUserId"
                                class="w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100 {{ $errors->has('selectedUserId') ? 'border-rose-400' : 'border-slate-200' }}">
                                <option value="">— Pilih akun pengguna —</option>
                                @foreach ($availableUsers as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }} — {{ $user->email }}</option>
                                @endforeach
                            </select>
                            @error('selectedUserId')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    @error('selectedMemberId')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div>
                        <label for="confirmPassword" class="mb-1.5 block text-sm font-semibold text-slate-700">
                            Konfirmasi Kata Sandi Anda
                        </label>
                        <input id="confirmPassword" type="password" wire:model="confirmPassword" autocomplete="current-password"
                            placeholder="Konfirmasi kata sandi"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-blue-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                        @error('confirmPassword')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeLinkModal"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" @disabled($availableUsers->isEmpty())
                            wire:loading.attr="disabled" wire:target="link"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="link">Tautkan Akun</span>
                            <span wire:loading wire:target="link">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showEditDivisionModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="edit-division-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeEditDivisionModal"></div>

            <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 id="edit-division-title" class="text-lg font-bold text-slate-900">Ubah Bagian Tim Rilis</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Pilih bagian yang sesuai untuk anggota Tim Rilis ini.
                        </p>
                    </div>
                    <button type="button" wire:click="closeEditDivisionModal"
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form wire:submit="updateDivision" class="space-y-5 px-6 py-5">
                    @if ($editMember)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Anggota Tim Rilis</p>
                            <p class="mt-1 font-semibold text-slate-800">{{ $editMember->name }}</p>
                            <p class="text-xs text-slate-500">NIP/NIK: {{ $editMember->nip_or_nik ?: '-' }}</p>
                        </div>
                    @endif

                    <div>
                        <label for="editDivision" class="mb-1.5 block text-sm font-semibold text-slate-700">
                            Bagian Tim Rilis
                        </label>
                        <select id="editDivision" wire:model="editDivision"
                            class="w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100 {{ $errors->has('editDivision') ? 'border-rose-400' : 'border-slate-200' }}">
                            @foreach ($divisions as $division)
                                <option value="{{ $division->value }}">{{ $division->label() }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">
                            Hanya Aplikasi, Infrastruktur Jaringan, atau Pusat Data yang dapat dipilih.
                        </p>
                        @error('editDivision')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @error('editMemberId')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div>
                        <label for="confirmPassword" class="mb-1.5 block text-sm font-semibold text-slate-700">
                            Konfirmasi Kata Sandi Anda
                        </label>
                        <input id="confirmPassword" type="password" wire:model="confirmPassword" autocomplete="current-password"
                            placeholder="Konfirmasi kata sandi"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-blue-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                        @error('confirmPassword')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeEditDivisionModal"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="updateDivision"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="updateDivision">Simpan Bagian</span>
                            <span wire:loading wire:target="updateDivision">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
