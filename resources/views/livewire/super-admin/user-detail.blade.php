<div class="theme-sky space-y-6">
    <x-ui.page-header eyebrow="Administrasi Akun" title="Detail Akun"
        description="Profil, status, dan sesi aktif pengguna."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a8.25 8.25 0 0 1 15 0" />
            </svg>
        </x-slot:icon>
    </x-ui.page-header>

    @if ($statusMessage)
        <x-ui.alert tone="success" dismiss="$set('statusMessage', '')">
            <span class="font-medium">{{ $statusMessage }}</span>
        </x-ui.alert>
    @endif

    @error('revoke')
        <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
    @enderror

    <x-dashboard.panel title="Profil" description="Informasi akun pengguna.">
        <div class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 sm:p-6">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Nama</p>
                <p class="mt-1 text-sm font-medium text-slate-800">{{ $user->name }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Email</p>
                <p class="mt-1 text-sm font-medium text-slate-800">{{ $user->email }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">NIP</p>
                <p class="mt-1 text-sm font-medium text-slate-800">{{ $user->nip ?: '-' }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Role</p>
                <p class="mt-1 text-sm font-medium text-slate-800">{{ $user->roles->pluck('name')->implode(', ') ?: '-' }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Status</p>
                <p class="mt-1 text-sm font-medium text-slate-800">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</p>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Terakhir login</p>
                <p class="mt-1 text-sm font-medium text-slate-800">
                    {{ $user->last_login_at ? $user->last_login_at->timezone(config('app.timezone'))->format('d M Y H:i') : 'Belum pernah' }}
                </p>
            </div>
        </div>
    </x-dashboard.panel>

    <x-dashboard.panel title="Sesi Aktif" description="Daftar sesi login pengguna.">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">IP</th>
                        <th scope="col" class="px-5 py-3 font-semibold">User Agent</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Aktivitas terakhir</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($this->sessions as $session)
                        <tr wire:key="session-{{ $session['id'] }}">
                            <td class="px-5 py-4 text-slate-600">{{ $session['ip_address'] ?: '-' }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $session['user_agent'] ?: '-' }}</td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $session['last_activity']->format('d M Y H:i') }}
                                @if ($session['is_current'])
                                    <span class="ml-2 rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700">Sesi ini</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if (! $session['is_current'])
                                    <button type="button" wire:click="$set('sessionToRevoke', '{{ $session['id'] }}')"
                                        class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                                        Akhiri
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-4 text-center text-sm text-slate-500">Tidak ada sesi aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($sessionToRevoke)
            <div class="border-t border-slate-100 px-5 py-4">
                <p class="text-sm text-slate-600">Konfirmasi password untuk mengakhiri sesi.</p>
                <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input type="password" wire:model="confirmPassword" placeholder="Kata sandi Anda"
                        class="h-10 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-700 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                    @error('confirmPassword')
                        <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                    <button type="button" wire:click="revokeOne" wire:loading.attr="disabled" wire:target="revokeOne"
                        class="inline-flex items-center justify-center rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:opacity-50">
                        Akhiri Sesi
                    </button>
                    <button type="button" wire:click="$set('sessionToRevoke', null)"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        Batal
                    </button>
                </div>
            </div>
        @endif

        <div class="border-t border-slate-100 px-5 py-4">
            <button type="button" wire:click="$set('showRevokeAll', true)"
                class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                Akhiri Semua Sesi
            </button>
        </div>

        @if ($showRevokeAll)
            <div class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" wire:click="$set('showRevokeAll', false)"></div>
                <div class="relative w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl p-6">
                    <h2 class="text-lg font-bold text-slate-900">Akhiri semua sesi</h2>
                    <p class="mt-1 text-sm text-slate-500">Konfirmasi dengan kata sandi Anda.</p>
                    <div class="mt-4">
                        <input type="password" wire:model="confirmPassword" placeholder="Kata sandi Anda"
                            class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-700 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                        @error('confirmPassword')
                            <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="mt-4 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showRevokeAll', false)"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="button" wire:click="revokeAll" wire:loading.attr="disabled" wire:target="revokeAll"
                            class="inline-flex items-center justify-center rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:opacity-50">
                            Akhiri Semua
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Riwayat Akun" description="Log perubahan akun ini.">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Waktu</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Pelaksana</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Event</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Ringkasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($this->auditLogs as $log)
                        <tr wire:key="audit-{{ $log['id'] }}">
                            <td class="px-5 py-4 text-slate-600">{{ $log['time']?->format('d M Y H:i') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $log['causer'] }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700">
                                    {{ \App\Livewire\SuperAdmin\AccountAuditLog::labelFor($log['event']) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                <pre class="max-h-32 overflow-auto rounded-lg bg-slate-50 p-2 text-[11px] text-slate-700">{{ json_encode($log['properties'], JSON_UNESCAPED_UNICODE) }}</pre>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-4 text-center text-sm text-slate-500">Belum ada riwayat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>
</div>
