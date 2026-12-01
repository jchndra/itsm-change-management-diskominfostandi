<div class="theme-sky space-y-5 sm:space-y-6">
    <x-dashboard.hero-banner class="dashboard-rise" title="Ringkasan Akun"
        description="Pantau akun pengguna, distribusi role, dan aktivitas akun terbaru pada sistem PARAF."
        :user-name="$user->name" :date-time="$now->translatedFormat('l, j F Y') . ' pukul ' . $now->format('H:i')"
        role-label="Super Admin" />

    <section aria-labelledby="metrik-akun" class="dashboard-rise dashboard-rise-1">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 h-10 w-1 rounded-full bg-gradient-to-b from-indigo-500 via-blue-400 to-emerald-300"
                    aria-hidden="true"></span>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-indigo-600">Ikhtisar Akun</p>
                    <h2 id="metrik-akun" class="mt-0.5 text-lg font-bold tracking-tight text-slate-900">
                        Ringkasan Pengguna
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">Data akun terkini pada sistem.</p>
                </div>
            </div>
        </div>

        <div class="grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <x-dashboard.stat-card label="Total Akun" :value="$overview['total_users']" hint="Seluruh akun terdaftar" tone="indigo">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card label="Akun Aktif" :value="$overview['active_users']" hint="Dapat login ke sistem" tone="emerald">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card label="Akun Nonaktif" :value="$overview['inactive_users']" hint="Dinonaktifkan" tone="rose">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card label="Wajib Ganti Sandi" :value="$overview['must_change_password']"
                hint="Belum mengganti sandi sementara" tone="amber">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>

            <x-dashboard.stat-card label="Akun Baru 30 Hari" :value="$overview['new_users']" hint="Dibuat dalam 30 hari" tone="blue">
                <x-slot:icon>
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </x-slot:icon>
            </x-dashboard.stat-card>
        </div>
    </section>

    <div class="grid min-w-0 gap-5 xl:grid-cols-2">
        <x-dashboard.panel class="dashboard-rise dashboard-rise-2" title="Distribusi Role" id="distribusi-role"
            description="Jumlah akun berdasarkan role yang dimiliki.">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </x-slot:icon>

            @if ($overview['role_distribution'] === [])
                <div class="p-5">
                    <x-dashboard.empty-state title="Belum ada data role" description="Distribusi role akan tampil di sini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="border-b border-slate-100 bg-slate-50/80 text-[10px] uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Role</th>
                                <th scope="col" class="px-5 py-3 text-right font-semibold">Jumlah Akun</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100/80">
                            @foreach ($overview['role_distribution'] as $item)
                                <tr wire:key="role-{{ $item['role'] }}">
                                    <td class="px-5 py-3 font-semibold text-slate-700">{{ $item['role'] }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-slate-700">{{ number_format($item['total'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel class="dashboard-rise dashboard-rise-3" title="Akun Terbaru" id="akun-terbaru"
            description="Lima akun yang terakhir dibuat.">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
            </x-slot:icon>

            @if ($overview['latest_users'] === [])
                <div class="p-5">
                    <x-dashboard.empty-state title="Belum ada akun" description="Akun terbaru akan tampil di sini." />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="border-b border-slate-100 bg-slate-50/80 text-[10px] uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Email</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Role</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100/80">
                            @foreach ($overview['latest_users'] as $item)
                                <tr wire:key="user-{{ $item['id'] }}">
                                    <td class="px-5 py-3 font-semibold text-slate-700">{{ $item['name'] }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $item['email'] }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $item['roles'] ?: '-' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold {{ $item['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                            {{ $item['is_active'] ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-dashboard.panel>
    </div>

    <x-dashboard.panel class="dashboard-rise dashboard-rise-4" title="Aktivitas Terkini" id="aktivitas-akun"
        description="Lima kejadian terakhir pada sistem.">
        <x-slot:icon>
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M12 8.25v3.75l2.25 1.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        </x-slot:icon>

        @if ($overview['latest_activities'] === [])
            <div class="p-5">
                <x-dashboard.empty-state title="Belum ada aktivitas" description="Kejadian terbaru akan tampil di sini." />
            </div>
        @else
            <ol class="divide-y divide-slate-100/80">
                @foreach ($overview['latest_activities'] as $activity)
                    <li wire:key="aktivitas-{{ $loop->index }}" class="px-5 py-3">
                        <p class="text-xs font-semibold text-slate-700">{{ $activity['description'] }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-400">
                            {{ $activity['causer'] ?? 'Sistem' }} · {{ optional($activity['occurred_at'])->translatedFormat('d M Y H:i') }}
                        </p>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-dashboard.panel>
</div>