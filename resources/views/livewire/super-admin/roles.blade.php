<div class="space-y-5">
    <x-ui.page-header eyebrow="Manajemen Akun" title="Kelola Role" description="Buat, ubah, dan hapus role serta atur permission-nya." />

    <div class="flex justify-end">
        <button type="button" wire:click="create" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white">Tambah Role</button>
    </div>

    @if ($showForm)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700">Nama Role</label>
                    <input type="text" wire:model="roleName" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    @error('roleName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <p class="text-xs font-bold text-slate-700">Permission</p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        @foreach ($permissions as $permission)
                            <label class="flex items-center gap-2 text-xs text-slate-600">
                                <input type="checkbox" wire:model="selectedPermissions" value="{{ $permission }}" />
                                {{ $permission }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex gap-2">
                    <button type="button" wire:click="save" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-bold text-white">Simpan</button>
                    <button type="button" wire:click="$set('showForm', false)" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold text-slate-600">Batal</button>
                </div>
            </div>
        </div>
    @endif

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full text-left text-xs text-slate-600">
            <thead class="border-b border-slate-100 bg-slate-50/80 text-[10px] uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3 font-semibold">Role</th>
                    <th class="px-5 py-3 font-semibold">Jumlah User</th>
                    <th class="px-5 py-3 font-semibold">Permission</th>
                    <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100/80">
                @foreach ($roles as $role)
                    <tr wire:key="role-{{ $role->id }}">
                        <td class="px-5 py-3 font-semibold text-slate-700">{{ $role->name }}</td>
                        <td class="px-5 py-3">{{ $role->users_count }}</td>
                        <td class="px-5 py-3 text-slate-500">{{ $role->permissions->pluck('name')->implode(', ') ?: '-' }}</td>
                        <td class="px-5 py-3 text-right">
                            <button type="button" wire:click="edit({{ $role->id }})" class="text-indigo-600 hover:underline">Edit</button>
                            <button type="button" wire:click="delete({{ $role->id }})" class="ml-3 text-rose-600 hover:underline">Hapus</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>