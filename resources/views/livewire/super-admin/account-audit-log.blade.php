<div class="theme-sky space-y-6">
    <x-ui.page-header eyebrow="Audit" title="Audit Log Akun"
        description="Riwayat perubahan akun, autentikasi, Tim Rilis, dan master data OPD. Hanya untuk dibaca."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
            </svg>
        </x-slot:icon>
    </x-ui.page-header>

    <x-dashboard.panel title="Audit Log" description="Riwayat perubahan akun, autentikasi, Tim Rilis, dan master data OPD.">
        <div class="grid min-w-0 grid-cols-1 gap-3 border-b border-slate-100 px-5 py-4 sm:grid-cols-2 xl:grid-cols-7">
            <div class="grid min-w-0 grid-cols-1 gap-2 sm:col-span-2 sm:grid-cols-2 xl:col-span-5 xl:grid-cols-4">
                <select wire:model.live="logType"
                    class="h-10 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-700 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                    <option value="all">Semua jenis</option>
                    <option value="account">Akun</option>
                    <option value="auth">Autentikasi</option>
                    <option value="release_team">Tim Rilis</option>
                    <option value="master_data">Master Data OPD</option>
                </select>

                <select wire:model.live="eventFilter"
                    class="h-10 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-700 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                    <option value="">Semua event</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}">{{ \App\Livewire\SuperAdmin\AccountAuditLog::labelFor($event) }}</option>
                    @endforeach
                </select>

                <input type="date" wire:model.live="dateFrom"
                    class="h-10 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-700 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
                <input type="date" wire:model.live="dateTo"
                    class="h-10 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-700 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
            </div>

            <div class="relative w-full min-w-0 sm:col-span-2 xl:col-span-2">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m21 21-4.35-4.35M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" />
                    </svg>
                </span>
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="Cari pelaksana atau target..."
                    class="h-10 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Waktu</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Pelaksana</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Event</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Target</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Ringkasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($activities as $activity)
                        <tr wire:key="audit-{{ $activity->id }}">
                            <td class="whitespace-nowrap px-3 py-4 text-slate-600">
                                <div>{{ $activity->created_at?->timezone(config('app.timezone'))->format('d M Y') }}</div>
                                <div class="mt-0.5 text-[11px] text-slate-400">{{ $activity->created_at?->timezone(config('app.timezone'))->format('H:i') }}</div>
                            </td>
                            <td class="px-3 py-4 text-slate-600">{{ $activity->causer?->name ?? 'Sistem' }}</td>
                            <td class="px-3 py-4">
                                <span class="inline-flex whitespace-nowrap rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700">
                                    {{ \App\Livewire\SuperAdmin\AccountAuditLog::labelFor($activity->properties['event'] ?? null) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $activity->subject?->name ?? '-' }}
                            </td>
                            <td class="px-3 py-4 text-slate-600">
                                <button type="button" wire:click="toggleExpand({{ $activity->id }})"
                                    class="block max-w-[28rem] break-words text-left text-xs text-blue-700 hover:underline">
                                    {{ \Illuminate\Support\Str::limit($activity->description, 60) }}
                                </button>
                                @if ($expandedId === $activity->id)
                                    <pre class="mt-2 max-h-48 overflow-auto rounded-lg bg-slate-50 p-3 text-[11px] text-slate-700">{{ json_encode(\App\Support\ActivityPropertySanitizer::sanitize(is_array($activity->properties) ? $activity->properties : ($activity->properties?->toArray() ?? [])), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-4 text-center text-sm text-slate-500">Tidak ada log.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($activities->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $activities->links() }}
            </div>
        @endif
    </x-dashboard.panel>
</div>
