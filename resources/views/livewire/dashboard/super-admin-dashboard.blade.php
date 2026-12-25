<div class="theme-sky space-y-5 sm:space-y-6">
    <x-dashboard.hero-banner class="dashboard-rise holo-shine" title="Ringkasan Akun"
        description="Pantau akun pengguna, distribusi role, dan aktivitas akun terbaru pada sistem ITSM."
        :user-name="$user->name" :show-meta="false" :show-location-badge="false" role-label="Super Admin" />

    <section aria-labelledby="metrik-akun" class="dashboard-rise dashboard-rise-1">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-sky-600">Ikhtisar Akun</p>
                <h2 id="metrik-akun" class="mt-1 text-lg font-bold tracking-tight text-slate-900">
                    Ringkasan Pengguna
                </h2>
                <p class="mt-1 text-xs text-slate-500">
                    {{ number_format($overview['active_users'], 0, ',', '.') }} akun aktif,
                    {{ number_format($overview['inactive_users'], 0, ',', '.') }} nonaktif, dan
                    {{ number_format($overview['deleted_users'], 0, ',', '.') }} terhapus.
                </p>
            </div>

            <span
                class="inline-flex items-center gap-2 rounded-full border border-sky-100 bg-sky-50/80 px-3 py-1.5 text-[11px] font-semibold text-sky-700">
                <span class="h-1.5 w-1.5 rounded-full bg-sky-500" aria-hidden="true"></span>
                Data akun terkini
            </span>
        </div>

        @php
            $accountCards = [
                [
                    'label' => 'Total Akun',
                    'value' => $overview['total_users'],
                    'hint' => number_format($overview['new_users'], 0, ',', '.') . ' akun baru dalam 30 hari',
                    'url' => route('super-admin.users.index'),
                    'wrapper' => 'border-blue-200/90 bg-gradient-to-br from-white via-blue-50 to-sky-100/70 hover:border-blue-300',
                    'accent' => 'from-blue-500 via-sky-400 to-cyan-400',
                    'blob' => 'bg-sky-200/60',
                    'icon' => 'bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-blue-500/35 ring-white/50',
                    'path' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z',
                    'valueColor' => 'text-blue-950',
                    'chevron' => 'text-blue-400 group-hover:text-blue-700',
                ],
                [
                    'label' => 'Akun Aktif',
                    'value' => $overview['active_users'],
                    'hint' => 'Dapat login ke sistem',
                    'url' => route('super-admin.users.index', ['status' => 'active']),
                    'wrapper' => 'border-emerald-200/90 bg-gradient-to-br from-white via-emerald-50 to-teal-100/70 hover:border-emerald-300',
                    'accent' => 'from-emerald-500 via-teal-400 to-green-400',
                    'blob' => 'bg-emerald-200/60',
                    'icon' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-500/35 ring-white/50',
                    'path' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                    'valueColor' => 'text-emerald-950',
                    'chevron' => 'text-emerald-400 group-hover:text-emerald-700',
                ],
                [
                    'label' => 'Akun Nonaktif',
                    'value' => $overview['inactive_users'],
                    'hint' => 'Dinonaktifkan sementara',
                    'url' => route('super-admin.users.index', ['status' => 'inactive']),
                    'wrapper' => 'border-amber-200/90 bg-gradient-to-br from-white via-amber-50 to-orange-100/70 hover:border-amber-300',
                    'accent' => 'from-amber-400 via-orange-400 to-yellow-400',
                    'blob' => 'bg-amber-200/60',
                    'icon' => 'bg-gradient-to-br from-amber-500 to-orange-500 text-white shadow-amber-500/35 ring-white/50',
                    'path' => 'M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636',
                    'valueColor' => 'text-amber-950',
                    'chevron' => 'text-amber-400 group-hover:text-amber-700',
                ],
                [
                    'label' => 'Akun Terhapus',
                    'value' => $overview['deleted_users'],
                    'hint' => 'Soft delete, bisa dipulihkan',
                    'url' => route('super-admin.users.index', ['status' => 'deleted']),
                    'wrapper' => 'border-rose-200/90 bg-gradient-to-br from-white via-rose-50 to-red-100/70 hover:border-rose-300',
                    'accent' => 'from-rose-500 via-red-400 to-pink-400',
                    'blob' => 'bg-rose-200/60',
                    'icon' => 'bg-gradient-to-br from-rose-600 to-red-500 text-white shadow-rose-500/35 ring-white/50',
                    'path' => 'm14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0',
                    'valueColor' => 'text-rose-950',
                    'chevron' => 'text-rose-400 group-hover:text-rose-700',
                ],
            ];
        @endphp

        <div class="grid auto-rows-fr grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($accountCards as $card)
                <a href="{{ $card['url'] }}"
                    class="group relative flex h-[118px] min-w-0 items-center gap-4 overflow-hidden rounded-2xl border p-5 shadow-[0_10px_30px_-18px_rgba(15,23,42,0.35)] transition-[border-color,box-shadow] duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400 focus-visible:ring-offset-2 holo-shine {{ $card['wrapper'] }}">
                    <span aria-hidden="true"
                        class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $card['accent'] }}"></span>
                    <span aria-hidden="true"
                        class="pointer-events-none absolute -right-5 -top-5 h-24 w-24 rounded-full blur-2xl {{ $card['blob'] }}"></span>

                    <span
                        class="relative grid h-12 w-12 shrink-0 place-items-center rounded-xl shadow-lg ring-1 {{ $card['icon'] }}">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="{{ $card['path'] }}" />
                        </svg>
                    </span>

                    <div class="relative min-w-0 flex-1">
                        <p class="whitespace-nowrap text-[11px] font-bold uppercase tracking-[0.08em] text-slate-500">
                            {{ $card['label'] }}</p>
                        <p class="mt-1 text-[30px] font-extrabold leading-none tracking-tight {{ $card['valueColor'] }}">
                            {{ number_format((int) $card['value'], 0, ',', '.') }}</p>
                        <p class="mt-2 truncate text-[11px] font-medium text-slate-500">{{ $card['hint'] }}</p>
                    </div>

                    <span
                        class="relative grid h-8 w-8 shrink-0 place-items-center rounded-full bg-white/80 shadow-sm ring-1 ring-slate-200/80 transition duration-200 group-hover:translate-x-0.5 {{ $card['chevron'] }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m9 5 7 7-7 7" />
                        </svg>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid min-w-0 gap-5 xl:grid-cols-3">
        <x-dashboard.panel class="dashboard-rise dashboard-rise-2 xl:col-span-1 holo-shine" title="Perlu Perhatian"
            id="perlu-perhatian" description="Akun yang perlu ditindaklanjuti.">
            <x-slot:icon>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
            </x-slot:icon>

            <div class="border-b border-sky-100/70 bg-sky-50/50 px-5 py-3">
                <div class="flex gap-2.5">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-sky-500" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                            d="M11.25 11.25h.007v.008H11.25v-.008ZM12 8.25h.007v.008H12V8.25ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <p class="text-[11px] leading-relaxed text-sky-800">
                        <span class="font-semibold">Lama Tidak Login</span> berarti akun masih aktif tetapi tidak
                        login lebih dari 60 hari. Ini berbeda dari akun nonaktif dan bisa tumpang tindih dengan
                        “Belum Pernah Login”.
                    </p>
                </div>
            </div>

            <div class="divide-y divide-sky-50">
                <a href="{{ route('super-admin.users.index', ['status' => 'must_change']) }}"
                    class="group flex items-center gap-3 px-5 py-3.5 transition hover:bg-sky-50/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-300">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-slate-700">Wajib Ganti Sandi</span>
                        <span class="mt-0.5 block text-[11px] text-slate-400">Sandi sementara</span>
                    </span>
                    <span class="text-lg font-bold tabular-nums text-slate-900">
                        {{ number_format($overview['must_change_password'], 0, ',', '.') }}
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-sky-300 transition group-hover:text-sky-500" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                    </svg>
                </a>

                <a href="{{ route('super-admin.users.index', ['status' => 'never_login']) }}"
                    class="group flex items-center gap-3 px-5 py-3.5 transition hover:bg-sky-50/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-300">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-slate-700">Belum Pernah Login</span>
                        <span class="mt-0.5 block text-[11px] text-slate-400">Akun aktif</span>
                    </span>
                    <span class="text-lg font-bold tabular-nums text-slate-900">
                        {{ number_format($overview['never_logged_in'], 0, ',', '.') }}
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-sky-300 transition group-hover:text-sky-500" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                    </svg>
                </a>

                <a href="{{ route('super-admin.users.index', ['status' => 'dormant']) }}"
                    class="group flex items-center gap-3 px-5 py-3.5 transition hover:bg-sky-50/70 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-300">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-slate-700">Lama Tidak Login</span>
                        <span class="mt-0.5 block text-[11px] text-slate-400">Aktif, tidak ada login &gt; 60 hari</span>
                    </span>
                    <span class="text-lg font-bold tabular-nums text-slate-900">
                        {{ number_format($overview['dormant_users'], 0, ',', '.') }}
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-sky-300 transition group-hover:text-sky-500" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7" />
                    </svg>
                </a>

                <div class="flex items-center gap-3 px-5 py-3.5">
                    <span
                        class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-slate-700">Login Gagal 24 Jam</span>
                        <span class="mt-0.5 block text-[11px] text-slate-400">Percobaan gagal</span>
                    </span>
                    <span class="text-lg font-bold tabular-nums text-slate-900">
                        {{ number_format($overview['login_failed_24h'], 0, ',', '.') }}
                    </span>
                    <span class="h-4 w-4 shrink-0" aria-hidden="true"></span>
                </div>
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel class="dashboard-rise dashboard-rise-3 xl:col-span-2 holo-shine" title="Akun Terbaru"
            id="akun-terbaru" description="Lima akun terakhir dibuat.">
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
                        <thead class="border-b border-sky-100/80 bg-sky-50/60 text-[10px] uppercase tracking-wide text-sky-700">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Nama</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Email</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Role</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-50">
                            @foreach ($overview['latest_users'] as $item)
                                <tr wire:key="user-{{ $item['id'] }}" class="transition hover:bg-sky-50/40">
                                    <td class="px-5 py-3 font-semibold text-slate-700">{{ $item['name'] }}</td>
                                    <td class="px-5 py-3 text-slate-500">{{ $item['email'] }}</td>
                                    <td class="px-5 py-3 whitespace-nowrap text-slate-500">{{ $item['roles'] ?: '-' }}</td>
                                    <td class="px-5 py-3">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 {{ $item['is_active'] ? 'bg-emerald-50 text-emerald-700 ring-emerald-100' : 'bg-rose-50 text-rose-700 ring-rose-100' }}">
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

    <div class="grid min-w-0 gap-5 xl:grid-cols-3">
        <x-dashboard.panel class="dashboard-rise dashboard-rise-3 xl:col-span-1 holo-shine" title="Distribusi Role"
            id="distribusi-role" description="Jumlah akun berdasarkan role.">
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
                @php
                    $roleTotal = collect($overview['role_distribution'])->sum('total');
                    $maxRoleTotal = max(1, (int) collect($overview['role_distribution'])->max('total'));
                @endphp

                <div class="space-y-4 p-5">
                    @foreach ($overview['role_distribution'] as $item)
                        @php
                            $roleShare = $roleTotal > 0 ? ($item['total'] / $roleTotal) * 100 : 0;
                            $barWidth = max(6, ($item['total'] / $maxRoleTotal) * 100);
                        @endphp

                        <div wire:key="role-{{ $item['role'] }}">
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="min-w-0 truncate font-semibold text-slate-700">{{ $item['role'] }}</span>
                                <span class="shrink-0 tabular-nums text-slate-500">
                                    <span class="font-bold text-slate-900">{{ number_format($item['total'], 0, ',', '.') }}</span>
                                    akun
                                </span>
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-sky-50" aria-hidden="true">
                                    <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-cyan-400"
                                        style="width: {{ number_format($barWidth, 2, '.', '') }}%"></div>
                                </div>
                                <span class="w-10 text-right text-[11px] tabular-nums text-slate-400">
                                    {{ number_format($roleShare, 0, ',', '.') }}%
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-dashboard.panel>

        <x-dashboard.panel class="dashboard-rise dashboard-rise-4 xl:col-span-2 holo-shine" title="Aktivitas Terkini"
            id="aktivitas-akun" description="Sepuluh kejadian terakhir pada akun.">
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
                <ol class="divide-y divide-sky-50">
                    @foreach ($overview['latest_activities'] as $activity)
                        <li wire:key="aktivitas-{{ $loop->index }}"
                            class="flex gap-3 px-5 py-3.5 transition hover:bg-sky-50/40">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-sky-400" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-700">{{ $activity['description'] }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-400">
                                    {{ $activity['causer'] ?? 'Sistem' }} · {{ optional($activity['occurred_at'])->translatedFormat('d M Y H:i') }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-dashboard.panel>
    </div>
</div>
