<div class="theme-sky space-y-6">
    <x-ui.page-header eyebrow="Administrasi Akun" title="Kelola Pengguna"
        description="Buat, ubah, tautkan akun Tim Rilis, atur role, nonaktifkan, hapus, dan pulihkan akun pengguna."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" wire:click="openLinkModal"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-sky-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-sky-700 transition hover:bg-sky-50 focus:outline-none focus:ring-4 focus:ring-sky-100">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                    </svg>
                    Tautkan Akun Tim Rilis
                </button>
                <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 focus:outline-none focus:ring-4 focus:ring-sky-200">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Buat Akun
                </button>
            </div>
        </x-slot:actions>

        <x-slot:meta>
            <span
                class="inline-flex items-center gap-2 rounded-full border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-700">
                {{ $users->total() }} akun pada filter ini
            </span>
        </x-slot:meta>
    </x-ui.page-header>

    @if ($statusMessage)
        <x-ui.alert tone="success" dismiss="$set('statusMessage', '')">
            <span class="font-medium">{{ $statusMessage }}</span>
        </x-ui.alert>
    @endif

    @foreach (['create', 'link', 'update', 'changeRole', 'deactivate', 'delete', 'restore', 'resetPassword', 'toggleActive', 'unlink'] as $errorBag)
        @error($errorBag)
            <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
        @enderror
    @endforeach

    <x-dashboard.panel title="Daftar Pengguna"
        description="Akun, peran, status akses, dan aktivitas login terakhir.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                    d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07" />
            </svg>
        </x-slot:icon>

        <div class="grid gap-3 border-b border-slate-100 px-5 py-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="relative">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                    </svg>
                </span>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, email, atau NIP..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
            </div>

            <select wire:model.live="roleFilter"
                class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                <option value="">Semua role</option>
                @foreach ($roles as $roleName)
                    <option value="{{ $roleName }}">{{ $roleName }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter"
                class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                <option value="">Semua status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
                <option value="deleted">Terhapus</option>
                <option value="never_login">Belum pernah login</option>
                <option value="must_change">Wajib ganti sandi</option>
                <option value="dormant">Lama Tidak Login</option>
            </select>

            <select wire:model.live="opdFilter"
                class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                <option value="">Semua OPD</option>
                @foreach ($opds as $opd)
                    <option value="{{ $opd->id }}">{{ $opd->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-sky-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Email</th>
                        <th scope="col" class="px-5 py-3 font-semibold">OPD</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Role</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Terakhir Login</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php
                            $isSelf = $user->id === auth()->id();
                            $isTrashed = $user->trashed();
                        @endphp
                        <tr wire:key="managed-user-{{ $user->id }}" class="align-top transition hover:bg-sky-50/50">
                            <td class="px-5 py-4">
                                <div class="flex items-start gap-3">
                                    <x-user-avatar :name="$user->name" />
                                    <div class="min-w-0">
                                        @if ($isTrashed || $isSelf)
                                            <p class="font-semibold text-slate-800">{{ $user->name }}</p>
                                        @else
                                            <a href="{{ route('super-admin.users.show', $user->id) }}"
                                                class="font-semibold text-slate-800 hover:text-sky-700 hover:underline">
                                                {{ $user->name }}
                                            </a>
                                        @endif
                                        <p class="text-xs text-slate-500">{{ $user->nip ?: 'NIP belum diisi' }}</p>
                                        @if ($user->must_change_password)
                                            <span
                                                class="mt-1.5 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700">
                                                Wajib ganti password
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $user->email }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $user->opd?->name ?? '-' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($user->roles as $role)
                                        <span
                                            class="rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700">
                                            {{ $role->name }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-slate-400">-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if ($isTrashed)
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-semibold text-rose-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                        Terhapus
                                    </span>
                                @elseif ($user->is_active)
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
                            <td class="px-5 py-4 text-slate-600">
                                @if ($user->last_login_at)
                                    <span title="{{ $user->last_login_at->timezone(config('app.timezone'))->format('d M Y H:i') }}">
                                        {{ $user->last_login_at->timezone(config('app.timezone'))->diffForHumans() }}
                                    </span>
                                @else
                                    Belum pernah
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    @if (! $isTrashed && ! $isSelf)
                                        <a href="{{ route('super-admin.users.show', $user->id) }}"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50">
                                            Detail
                                        </a>
                                    @endif

                                    @if ($isTrashed)
                                        <button type="button" wire:click="restore({{ $user->id }})"
                                            wire:loading.attr="disabled" wire:target="restore"
                                            class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100 disabled:opacity-50">
                                            Pulihkan
                                        </button>
                                    @elseif (! $isSelf)
                                        <button type="button" wire:click="openResetModal({{ $user->id }})"
                                            class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-100">
                                            Reset Sandi
                                        </button>

                                        @if (! $user->hasRole('Tim Rilis') && ! $user->hasRole('Super Admin'))
                                            <button type="button" wire:click="openRoleModal({{ $user->id }})"
                                                class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1.5 text-[11px] font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                                Ubah Role
                                            </button>
                                        @endif

                                        <button type="button" wire:click="openEditModal({{ $user->id }})"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-50">
                                            Edit
                                        </button>

                                        @if ($user->is_active)
                                            <button type="button" wire:click="openDeactivateModal({{ $user->id }})"
                                                class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] font-semibold text-amber-700 transition hover:bg-amber-100">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="button" wire:click="activate({{ $user->id }})"
                                                wire:loading.attr="disabled" wire:target="activate"
                                                class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100 disabled:opacity-50">
                                                Aktifkan
                                            </button>
                                        @endif

                                        @if (! $user->hasRole('Super Admin'))
                                            <button type="button" wire:click="openDeleteModal({{ $user->id }})"
                                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-100">
                                                Hapus
                                            </button>
                                        @endif
                                    @else
                                        <span class="self-center text-[11px] font-medium text-slate-400">Akun Anda</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-4">
                                <x-dashboard.empty-state title="Tidak ada pengguna yang cocok"
                                    description="Ubah kata kunci atau filter pencarian." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $users->links() }}
            </div>
        @endif
    </x-dashboard.panel>

    {{-- Modal buat akun --}}
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="create-account-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeCreateModal"></div>

            <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-sky-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 id="create-account-title" class="text-lg font-bold text-slate-900">
                            {{ $passwordGenerated ? 'Kata Sandi Sementara' : 'Buat Akun Baru' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            @if ($passwordGenerated)
                                Kata sandi sementara hanya ditampilkan sekali.
                            @else
                                Akun baru wajib mengganti kata sandi saat login pertama.
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="closeCreateModal"
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if ($passwordGenerated)
                    <div class="space-y-5 px-6 py-5">
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Catat sekarang, kata sandi ini tidak akan ditampilkan lagi.
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kata sandi sementara</p>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                                <code class="break-all text-lg font-bold tracking-wide text-slate-900">{{ $temporaryPassword }}</code>
                                <button type="button" x-data="{ copied: false }"
                                    x-on:click="navigator.clipboard.writeText(@js($temporaryPassword)); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                </button>
                            </div>
                        </div>

                        <div class="flex justify-end border-t border-slate-100 pt-5">
                            <button type="button" wire:click="closeCreateModal"
                                class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                                Selesai
                            </button>
                        </div>
                    </div>
                @else
                    <div class="space-y-4 px-6 py-5">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                                <input type="text" wire:model="createName"
                                    class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                @error('createName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">NIP</label>
                                <input type="text" inputmode="numeric" maxlength="18" wire:model="createNip"
                                    class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                @error('createNip') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Email</label>
                                <input type="email" wire:model="createEmail"
                                    class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                @error('createEmail') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">OPD</label>
                                <select wire:model="createOpdId"
                                    class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                    <option value="">Pilih OPD</option>
                                    @foreach ($opds as $opd)
                                        <option value="{{ $opd->id }}">{{ $opd->name }}</option>
                                    @endforeach
                                </select>
                                @error('createOpdId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Jabatan</label>
                                <input type="text" wire:model="createPosition"
                                    class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                @error('createPosition') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Nomor HP (opsional)</label>
                                <input type="text" wire:model="createPhoneNumber"
                                    class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                @error('createPhoneNumber') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Role</label>
                                <select wire:model.live="createRole"
                                    class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                    <option value="Pemohon">Pemohon</option>
                                    <option value="Change Manager">Change Manager</option>
                                    <option value="Tim Rilis">Tim Rilis</option>
                                </select>
                                @error('createRole') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            @if ($createRole === 'Tim Rilis')
                                @if ($availableReleaseTeamMembers->isNotEmpty())
                                    <div class="sm:col-span-2">
                                        <label for="createReleaseTeamMemberId" class="block text-xs font-semibold text-slate-700">
                                            Tautkan ke Anggota Tim Rilis Lama (opsional)
                                        </label>
                                        <select id="createReleaseTeamMemberId" wire:model.live="createReleaseTeamMemberId"
                                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                            <option value="">— Buat data anggota Tim Rilis baru —</option>
                                            @foreach ($availableReleaseTeamMembers as $member)
                                                <option value="{{ $member->id }}">{{ $member->name }} — {{ $member->role_title }}</option>
                                            @endforeach
                                        </select>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Pilih anggota lama agar akun baru melanjutkan riwayat tugasnya, termasuk anggota yang akun sebelumnya sudah dihapus atau dinonaktifkan.
                                        </p>
                                        @error('createReleaseTeamMemberId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                @endif

                                @if ($createReleaseTeamMemberId === '')
                                    <div class="sm:col-span-2">
                                        <label for="createRoleTitle" class="block text-xs font-semibold text-slate-700">Bagian Tim Rilis</label>
                                        <select id="createRoleTitle" wire:model="createRoleTitle"
                                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                            <option value="">— Pilih bagian Tim Rilis —</option>
                                            @foreach ($releaseTeamDivisions as $division)
                                                <option value="{{ $division->value }}">{{ $division->label() }}</option>
                                            @endforeach
                                        </select>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Tim Rilis hanya dapat berada di Aplikasi, Infrastruktur Jaringan, atau Pusat Data.
                                        </p>
                                        @error('createRoleTitle') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                @endif
                            @endif
                        </div>

                        @error('create')
                            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                            <button type="button" wire:click="closeCreateModal"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                Batal
                            </button>
                            <button type="button" wire:click="create" wire:loading.attr="disabled" wire:target="create"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50">
                                <span wire:loading.remove wire:target="create">Buat Akun</span>
                                <span wire:loading wire:target="create">Memproses...</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Modal tautkan akun Tim Rilis yang sudah ada --}}
    @if ($showLinkModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="link-release-team-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeLinkModal"></div>

            <div class="relative max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-sky-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 id="link-release-team-title" class="text-lg font-bold text-slate-900">Tautkan Akun Tim Rilis</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Tautkan akun pengguna yang sudah ada ke anggota Tim Rilis tanpa membuat akun baru.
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

                <div class="space-y-4 px-6 py-5">
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                        Role akun yang dipilih akan diganti menjadi <span class="font-semibold">Tim Rilis</span> dan
                        identitasnya (nama, NIP/NIK, nomor HP) disinkronkan ke data anggota Tim Rilis. Akun yang sudah
                        tertaut ke anggota lain, akun Change Manager/Super Admin/Admin, akun nonaktif, dan akun Anda
                        sendiri tidak dapat dipilih.
                    </div>

                    <div>
                        <label for="linkMemberId" class="block text-xs font-semibold text-slate-700">Anggota Tim Rilis</label>
                        @if ($availableReleaseTeamMembers->isEmpty())
                            <div class="mt-1 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                Tidak ada anggota Tim Rilis aktif yang dapat ditautkan.
                            </div>
                        @else
                            <select id="linkMemberId" wire:model="linkMemberId"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                <option value="">— Pilih anggota Tim Rilis —</option>
                                @foreach ($availableReleaseTeamMembers as $member)
                                    <option value="{{ $member->id }}">{{ $member->name }} — {{ $member->role_title }}</option>
                                @endforeach
                            </select>
                        @endif
                        @error('linkMemberId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="linkUserId" class="block text-xs font-semibold text-slate-700">Akun yang Sudah Ada</label>
                        @if ($linkableUsers->isEmpty())
                            <div class="mt-1 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                Tidak ada akun aktif yang memenuhi syarat untuk ditautkan.
                            </div>
                        @else
                            <select id="linkUserId" wire:model="linkUserId"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                <option value="">— Pilih akun pengguna —</option>
                                @foreach ($linkableUsers as $user)
                                    <option value="{{ $user->id }}">
                                        {{ $user->name }} — {{ $user->email }} ({{ $user->getRoleNames()->implode(', ') ?: 'tanpa role' }})
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        @error('linkUserId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="linkConfirmPassword" class="block text-xs font-semibold text-slate-700">Kata Sandi Anda</label>
                        <input id="linkConfirmPassword" type="password" wire:model="confirmPassword" autocomplete="current-password"
                            placeholder="Konfirmasi kata sandi pelaksana"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        @error('confirmPassword') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @error('link')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeLinkModal"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="button" wire:click="linkExistingAccount" wire:loading.attr="disabled"
                            wire:target="linkExistingAccount"
                            @disabled($availableReleaseTeamMembers->isEmpty() || $linkableUsers->isEmpty())
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="linkExistingAccount">Tautkan Akun</span>
                            <span wire:loading wire:target="linkExistingAccount">Memproses...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal edit akun --}}
    @if ($showEditModal && $editingUser)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="edit-account-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeEditModal"></div>

            <div class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-sky-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 id="edit-account-title" class="text-lg font-bold text-slate-900">Edit Akun</h2>
                        <p class="mt-1 text-sm text-slate-500">Perbarui data profil {{ $editingUser->name }}.</p>
                    </div>
                    <button type="button" wire:click="closeEditModal"
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-4 px-6 py-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                            <input type="text" wire:model="editName"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                            @error('editName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">NIP (opsional)</label>
                            <input type="text" inputmode="numeric" maxlength="18" wire:model="editNip"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                            @error('editNip') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Email</label>
                            <input type="email" wire:model="editEmail"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                            @error('editEmail') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">OPD</label>
                            <select wire:model="editOpdId"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                <option value="">Pilih OPD</option>
                                @foreach ($opds as $opd)
                                    <option value="{{ $opd->id }}">{{ $opd->name }}</option>
                                @endforeach
                            </select>
                            @error('editOpdId') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Jabatan</label>
                            <input type="text" wire:model="editPosition"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                            @error('editPosition') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Nomor HP (opsional)</label>
                            <input type="text" wire:model="editPhoneNumber"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                            @error('editPhoneNumber') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        @if ($editingUser->hasRole('Tim Rilis'))
                            @if ($editingUser->releaseTeamMember)
                                <div class="sm:col-span-2">
                                    <label for="editRoleTitle" class="block text-xs font-semibold text-slate-700">Bagian Tim Rilis</label>
                                    <select id="editRoleTitle" wire:model="editRoleTitle"
                                        class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                                        <option value="">— Pilih bagian Tim Rilis —</option>
                                        @foreach ($releaseTeamDivisions as $division)
                                            <option value="{{ $division->value }}">{{ $division->label() }}</option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Perubahan bagian dicatat di Audit Log. Identitas akun juga disinkronkan ke data anggota Tim Rilis.
                                    </p>
                                    @error('editRoleTitle') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>

                                @if (! $editingUser->is_active)
                                    <div class="sm:col-span-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                                        <p class="text-xs font-medium text-amber-800">
                                            Akun ini nonaktif dan masih tertaut ke anggota Tim Rilis
                                            <span class="font-semibold">{{ $editingUser->releaseTeamMember->name }}</span>.
                                            Lepas tautan bila anggota akan ditautkan ke akun pengganti.
                                        </p>
                                        <button type="button" wire:click="unlinkReleaseTeamMember({{ $editingUser->id }})"
                                            wire:confirm="Lepas tautan anggota Tim Rilis dari akun ini?"
                                            class="mt-2 inline-flex items-center justify-center rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100">
                                            Lepas Tautan Anggota
                                        </button>
                                    </div>
                                @endif
                            @else
                                <div class="sm:col-span-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                    <p class="text-xs text-slate-600">
                                        Akun Tim Rilis ini belum tertaut ke data anggota Tim Rilis. Buat akun pengganti lewat tombol Buat Akun atau tautkan akun yang sudah ada lewat tombol Tautkan Akun Tim Rilis.
                                    </p>
                                </div>
                            @endif
                        @endif
                    </div>

                    @error('update')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeEditModal"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="button" wire:click="saveEdit" wire:loading.attr="disabled" wire:target="saveEdit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="saveEdit">Simpan Perubahan</span>
                            <span wire:loading wire:target="saveEdit">Menyimpan...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal ubah role --}}
    @if ($showRoleModal && $roleUser)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="change-role-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeRoleModal"></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-sky-200 bg-white shadow-2xl">
                <div class="border-b border-slate-100 px-6 py-5">
                    <h2 id="change-role-title" class="text-lg font-bold text-slate-900">Ubah Role</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Role saat ini: <span class="font-semibold">{{ $roleUser->getRoleNames()->implode(', ') ?: '-' }}</span>.
                    </p>
                </div>

                <div class="space-y-4 px-6 py-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Role Baru</label>
                        <select wire:model="newRole"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                            <option value="Pemohon">Pemohon</option>
                            <option value="Change Manager">Change Manager</option>
                        </select>
                        @error('newRole') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                        Akun dengan role Tim Rilis tidak dapat diubah rolenya lewat form ini. Untuk membuat akun Tim Rilis, mengganti akunnya, atau menautkan akun yang sudah ada, gunakan tombol Buat Akun atau Tautkan Akun Tim Rilis. Role Super Admin tidak dapat diberikan lewat form ini.
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Kata Sandi Anda</label>
                        <input type="password" wire:model="confirmPassword" autocomplete="current-password"
                            placeholder="Konfirmasi kata sandi"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        @error('confirmPassword') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @error('changeRole')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeRoleModal"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="button" wire:click="changeRole" wire:loading.attr="disabled" wire:target="changeRole"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="changeRole">Ubah Role</span>
                            <span wire:loading wire:target="changeRole">Memproses...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal nonaktifkan --}}
    @if ($showDeactivateModal && $deactivatingUser)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="deactivate-account-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeDeactivateModal"></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-sky-200 bg-white shadow-2xl">
                <div class="border-b border-slate-100 px-6 py-5">
                    <h2 id="deactivate-account-title" class="text-lg font-bold text-slate-900">Nonaktifkan Akun</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Akun <span class="font-semibold">{{ $deactivatingUser->name }}</span> tidak akan bisa login dan semua sesinya diputus.
                    </p>
                </div>

                <div class="space-y-4 px-6 py-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Alasan Nonaktif</label>
                        <textarea wire:model="deactivateReason" rows="3"
                            class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100"
                            placeholder="Minimal 5 karakter"></textarea>
                        @error('deactivateReason') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Kata Sandi Anda</label>
                        <input type="password" wire:model="confirmPassword" autocomplete="current-password"
                            placeholder="Konfirmasi kata sandi"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        @error('confirmPassword') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @error('deactivate')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="closeDeactivateModal"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="button" wire:click="deactivate" wire:loading.attr="disabled" wire:target="deactivate"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="deactivate">Nonaktifkan</span>
                            <span wire:loading wire:target="deactivate">Memproses...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal hapus --}}
    @if ($showDeleteModal && $deletingUser)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="delete-account-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeDeleteModal"></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-rose-200 bg-white shadow-2xl">
                <div class="border-b border-slate-100 px-6 py-5">
                    <h2 id="delete-account-title" class="text-lg font-bold text-slate-900">Hapus Akun</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Akun <span class="font-semibold">{{ $deletingUser->name }}</span> akan di-soft delete dan dapat dipulihkan.
                    </p>
                </div>

                <div class="space-y-4 px-6 py-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Alasan Hapus</label>
                        <textarea wire:model="deleteReason" rows="2"
                            class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100"
                            placeholder="Minimal 5 karakter"></textarea>
                        @error('deleteReason') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">
                            Ketik <span class="font-bold">{{ $deletingUser->name }}</span> untuk konfirmasi
                        </label>
                        <input type="text" wire:model="deleteConfirmName"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        @error('deleteConfirmName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Kata Sandi Anda</label>
                        <input type="password" wire:model="confirmPassword" autocomplete="current-password"
                            placeholder="Konfirmasi kata sandi"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        @error('confirmPassword') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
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
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="delete">Hapus Akun</span>
                            <span wire:loading wire:target="delete">Memproses...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal reset kata sandi --}}
    @if ($showResetModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="reset-password-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="closeResetModal"></div>

            <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-sky-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 id="reset-password-title" class="text-lg font-bold text-slate-900">
                            {{ $passwordGenerated ? 'Kata Sandi Sementara' : 'Reset Kata Sandi' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            @if ($passwordGenerated)
                                Kata sandi sementara berhasil dibuat untuk {{ $selectedUser?->name ?? 'pengguna' }}.
                            @else
                                Kata sandi lama akan diganti dan pengguna wajib menggantinya saat login.
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="closeResetModal"
                        class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-5 px-6 py-5">
                    @if ($passwordGenerated)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Catat sekarang, tidak akan ditampilkan lagi.
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kata sandi sementara</p>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                                <code class="break-all text-lg font-bold tracking-wide text-slate-900">{{ $temporaryPassword }}</code>
                                <button type="button" x-data="{ copied: false }"
                                    x-on:click="navigator.clipboard.writeText(@js($temporaryPassword)); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                </button>
                            </div>
                        </div>

                        <div class="flex justify-end border-t border-slate-100 pt-5">
                            <button type="button" wire:click="closeResetModal"
                                class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                                Selesai
                            </button>
                        </div>
                    @else
                        @if ($selectedUser)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Pengguna</p>
                                <p class="mt-1 font-semibold text-slate-800">{{ $selectedUser->name }}</p>
                                <p class="text-xs text-slate-500">{{ $selectedUser->email }}</p>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Kata Sandi Anda</label>
                            <input type="password" wire:model="confirmPassword" autocomplete="current-password"
                                placeholder="Konfirmasi kata sandi"
                                class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                            @error('confirmPassword') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        @error('resetPassword')
                            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                            <button type="button" wire:click="closeResetModal"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                Batal
                            </button>
                            <button type="button" wire:click="resetPassword" wire:loading.attr="disabled"
                                wire:target="resetPassword"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50">
                                <span wire:loading.remove wire:target="resetPassword">Reset Password</span>
                                <span wire:loading wire:target="resetPassword">Memproses...</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
