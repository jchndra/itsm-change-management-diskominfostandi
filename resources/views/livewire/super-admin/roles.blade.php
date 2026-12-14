<div class="theme-sky space-y-6">
    <x-ui.page-header eyebrow="Administrasi Akun" title="Kelola Role"
        description="Buat role kustom dan atur permission role bawaan sistem."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        </x-slot:icon>

        <x-slot:actions>
            <button type="button" wire:click="create"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 focus:outline-none focus:ring-4 focus:ring-sky-200">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Role
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($statusMessage)
        <x-ui.alert tone="success" dismiss="$set('statusMessage', '')">
            <span class="font-medium">{{ $statusMessage }}</span>
        </x-ui.alert>
    @endif

    @error('roleForm')
        <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
    @enderror

    @error('roleDelete')
        <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
    @enderror

    @if ($showForm)
        <div class="rounded-2xl border border-sky-200 bg-white p-5 shadow-lg shadow-sky-900/5 sm:p-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ $editingRole ? 'Edit Role' : 'Role Baru' }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        @if ($editingRole)
                            Ubah permission untuk role <span class="font-semibold">{{ $editingRole->name }}</span>.
                        @else
                            Role kustom baru dapat diberikan ke akun melalui menu Kelola Pengguna.
                        @endif
                    </p>
                </div>
                <button type="button" wire:click="cancelForm"
                    class="self-start rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </button>
            </div>

            <div class="mt-5 space-y-5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama Role</label>
                    <input type="text" wire:model="roleName"
                        @if ($editingRole && in_array($editingRole->name, $coreRoles, true)) readonly @endif
                        class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100 read-only:text-slate-500">
                    @error('roleName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    @if ($editingRole && in_array($editingRole->name, $coreRoles, true))
                        <p class="mt-1 text-xs text-slate-500">Nama role bawaan sistem tidak dapat diubah.</p>
                    @endif
                </div>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-slate-700">Permission</p>
                        <p class="text-[11px] text-slate-500">
                            {{ implode(', ', $reservedPermissions) }} hanya untuk Super Admin.
                        </p>
                    </div>

                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($permissions as $permission)
                            <label class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700">
                                <input type="checkbox" wire:model="selectedPermissions" value="{{ $permission }}"
                                    class="mt-0.5 rounded border-slate-300 text-sky-700 focus:ring-sky-500" />
                                <span class="break-all">{{ $permission }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                    Perubahan permission dapat mengubah alur RFC. Pastikan Change Manager tetap memegang permission verifikasi, keputusan, dan disposisi sebelum menyimpan.
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Kata Sandi Anda</label>
                    <input type="password" wire:model="confirmPassword" autocomplete="current-password"
                        placeholder="Konfirmasi kata sandi"
                        class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                    @error('confirmPassword') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
                    <button type="button" wire:click="cancelForm"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50">
                        <span wire:loading.remove wire:target="save">Simpan Role</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <x-dashboard.panel title="Daftar Role" description="Role, jumlah pemakai, dan permission yang melekat.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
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
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari role..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
            </div>

            <p class="text-xs text-slate-500">
                <span class="font-semibold text-slate-700">{{ $roles->count() }}</span> role
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-sky-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Role</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Jumlah Akun</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Permission</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roles as $role)
                        @php
                            $isCore = in_array($role->name, $coreRoles, true);
                            $isSuperAdmin = $role->name === 'Super Admin';
                        @endphp
                        <tr wire:key="role-{{ $role->id }}" class="align-top transition hover:bg-sky-50/50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $role->name }}</p>
                                @if ($isCore)
                                    <span class="mt-1 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                        Role bawaan sistem
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $role->users_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($role->permissions as $permission)
                                        <span class="rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700">
                                            {{ $permission->name }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-slate-400">-</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if ($isSuperAdmin)
                                    <span class="text-xs font-medium text-slate-400">Terkunci</span>
                                @else
                                    <div class="flex flex-wrap justify-end gap-1.5">
                                        <button type="button" wire:click="edit({{ $role->id }})"
                                            class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-100">
                                            Edit
                                        </button>

                                        @if (! $isCore && $role->users_count === 0)
                                            <button type="button" wire:click="confirmDelete({{ $role->id }})"
                                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-semibold text-rose-700 transition hover:bg-rose-100">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-4">
                                <x-dashboard.empty-state title="Role tidak ditemukan"
                                    description="Ubah kata kunci pencarian." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>

    @if ($deletingRoleId !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true"
            aria-labelledby="delete-role-title">
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="cancelDelete"></div>

            <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-rose-200 bg-white shadow-2xl">
                <div class="border-b border-slate-100 px-6 py-5">
                    <h2 id="delete-role-title" class="text-lg font-bold text-slate-900">Hapus Role</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Role <span class="font-semibold">{{ $deletingRoleName }}</span> akan dihapus permanen.
                    </p>
                </div>

                <div class="space-y-4 px-6 py-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Kata Sandi Anda</label>
                        <input type="password" wire:model="confirmPassword" autocomplete="current-password"
                            placeholder="Konfirmasi kata sandi"
                            class="mt-1 h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-700 focus:border-sky-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-sky-100">
                        @error('confirmPassword') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @error('roleDelete')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                        <button type="button" wire:click="cancelDelete"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="button" wire:click="destroy" wire:loading.attr="disabled" wire:target="destroy"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span wire:loading.remove wire:target="destroy">Hapus Role</span>
                            <span wire:loading wire:target="destroy">Memproses...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
