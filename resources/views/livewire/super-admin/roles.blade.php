<div class="theme-sky space-y-6">
    <x-ui.page-header eyebrow="Administrasi Akun" title="Kelola Role"
        description="Daftar role dan permission bawaan sistem yang ditetapkan melalui seeder."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        </x-slot:icon>
    </x-ui.page-header>

    <x-ui.alert tone="info">
        Role dan permission merupakan ketentuan bawaan sistem. Perubahan hanya dilakukan melalui
        <span class="font-semibold">PermissionSeeder</span>, bukan dari halaman ini.
    </x-ui.alert>

    <x-dashboard.panel title="Daftar Role" description="Role bawaan sistem, jumlah pemakai, dan permission tetap yang melekat.">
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
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roles as $role)
                        <tr wire:key="role-{{ $role->id }}" class="align-top transition hover:bg-sky-50/50">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $role->name }}</p>
                                <span class="mt-1 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                    Role bawaan sistem
                                </span>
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-4">
                                <x-dashboard.empty-state title="Role tidak ditemukan"
                                    description="Ubah kata kunci pencarian." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>
</div>
