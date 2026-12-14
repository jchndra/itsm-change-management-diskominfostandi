@php
    $status = \App\Enums\RfcStatus::fromValue($rfc->status);
    $opdName = $rfc->submittedBy?->opd?->name ?? $rfc->application?->opd?->name;
    $priority = $rfc->priority instanceof \App\Enums\TicketPriority
        ? $rfc->priority
        : \App\Enums\TicketPriority::tryFrom((string) $rfc->priority);
    $serviceCategory = $rfc->category instanceof \App\Enums\ServiceCategory
        ? $rfc->category
        : \App\Enums\ServiceCategory::tryFrom((string) $rfc->category);
    $hasTicketInformation = filled($rfc->ticket_number)
        || filled($priority)
        || filled($rfc->priority)
        || filled($serviceCategory)
        || filled($rfc->category)
        || filled($rfc->verification_note);
    $attachments = $rfc->relationLoaded('attachments') ? $rfc->attachments : $rfc->attachments()->get();
    $attachmentsAsModal = $attachmentsAsModal ?? false;
@endphp

<div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <span class="rounded-md bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-900">{{ $rfc->displayIdentifier() }}</span>
            <h2 class="mt-2 text-lg font-bold text-slate-800">{{ $rfc->title }}</h2>
        </div>
        <x-status-badge :status="$rfc->status" :tone="$rfc->displayStatusTone()" :label="$rfc->displayStatusLabel()" class="shrink-0 whitespace-nowrap" />
    </div>

    <div class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <p class="text-slate-400">Pemohon</p>
            <p class="mt-0.5 font-semibold text-slate-800">{{ $rfc->submittedBy?->name ?? 'Belum diisi' }}</p>
        </div>
        <div>
            <p class="text-slate-400">OPD / Instansi</p>
            <p class="mt-0.5 font-semibold text-slate-800">{{ filled($opdName) ? $opdName : 'Belum diisi' }}</p>
        </div>
        <div>
            <p class="text-slate-400">Aplikasi / Layanan</p>
            <p class="mt-0.5 font-semibold text-slate-800">{{ $rfc->application?->name ?? 'Belum diisi' }}</p>
        </div>
        <div>
            <p class="text-slate-400">Kategori Perubahan</p>
            <div class="mt-0.5">
                <x-category-badge :kategori="$rfc->change_type" size="sm" />
            </div>
        </div>
        <div>
            <p class="text-slate-400">Tanggal Pengajuan</p>
            <p class="mt-0.5 font-semibold text-slate-800">
                {{ $rfc->created_at?->copy()->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'Belum diisi' }} WIB
            </p>
        </div>
        @if (filled($rfc->target_implementation_date))
            <div>
                <p class="text-slate-400">Target Implementasi</p>
                <p class="mt-0.5 font-semibold text-slate-800">
                    {{ \Illuminate\Support\Carbon::parse($rfc->target_implementation_date)->timezone(config('app.timezone'))->format('d M Y, H:i').' WIB' }}
                </p>
            </div>
        @endif
        @can('viewLeadershipApproval', $rfc)
            <div>
                <p class="text-slate-400">Persetujuan Pimpinan (Eselon II)</p>
                <p class="mt-0.5 font-semibold text-slate-800">
                    @if ($rfc->head_of_department_approved)
                        Disetujui
                        @if ($rfc->head_of_department_approved_at)
                            <span class="block font-normal text-slate-600">
                                {{ $rfc->head_of_department_approved_at->copy()->timezone(config('app.timezone'))->format('d M Y, H:i') }} WIB
                            </span>
                        @endif
                    @else
                        Belum ada pernyataan persetujuan
                    @endif
                </p>
            </div>
        @endcan
        @if ($rfc->is_physical_letter)
            <div>
                <p class="text-slate-400">Nota Dinas</p>
                <p class="mt-0.5 font-semibold text-slate-800">Ya</p>
            </div>
            @if (filled($rfc->physical_letter_number))
                <div>
                    <p class="text-slate-400">Nomor Surat</p>
                    <p class="mt-0.5 font-semibold text-slate-800">{{ $rfc->physical_letter_number }}</p>
                </div>
            @endif
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 border-t border-slate-100 pt-4 text-xs sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <p class="font-semibold text-slate-500">Detail Perubahan</p>
            <p class="mt-1 whitespace-pre-wrap leading-relaxed text-slate-700">{{ filled($rfc->description) ? $rfc->description : 'Belum diisi' }}</p>
        </div>
        <div>
            <p class="font-semibold text-slate-500">Alasan Perubahan</p>
            <p class="mt-1 whitespace-pre-wrap leading-relaxed text-slate-700">{{ filled($rfc->reason_for_change) ? $rfc->reason_for_change : 'Belum diisi' }}</p>
        </div>
        <div>
            <p class="font-semibold text-slate-500">Dasar Hukum</p>
            <p class="mt-1 whitespace-pre-wrap leading-relaxed text-slate-700">{{ filled($rfc->legal_basis) ? $rfc->legal_basis : 'Belum diisi' }}</p>
        </div>
        <div>
            <p class="font-semibold text-slate-500">Risiko Perubahan</p>
            <p class="mt-1 whitespace-pre-wrap leading-relaxed text-slate-700">{{ filled($rfc->change_risk) ? $rfc->change_risk : 'Belum diisi' }}</p>
        </div>
        <div>
            <p class="font-semibold text-slate-500">Keterangan</p>
            <p class="mt-1 whitespace-pre-wrap leading-relaxed text-slate-700">{{ filled($rfc->impact_description) ? $rfc->impact_description : 'Belum diisi' }}</p>
        </div>
    </div>

    @if ($hasTicketInformation)
        <div class="space-y-3 border-t border-slate-100 pt-4">
            <h3 class="text-sm font-bold text-slate-800">Informasi Tiket</h3>
            <div class="grid grid-cols-1 gap-4 text-xs md:grid-cols-3">
                @if (filled($rfc->ticket_number))
                    <div>
                        <p class="text-slate-400">Nomor Tiket</p>
                        <p class="mt-0.5 font-semibold text-slate-800">{{ $rfc->ticket_number }}</p>
                    </div>
                @endif
                @if (filled($priority) || filled($rfc->priority))
                    <div>
                        <p class="text-slate-400">Prioritas</p>
                        <p class="mt-0.5 font-semibold text-slate-800">{{ $priority?->label() ?? $rfc->priority }}</p>
                    </div>
                @endif
                @if (filled($serviceCategory) || filled($rfc->category))
                    <div>
                        <p class="text-slate-400">Kategori Layanan</p>
                        <p class="mt-0.5 font-semibold text-slate-800">{{ $serviceCategory?->label() ?? $rfc->category }}</p>
                    </div>
                @endif
            </div>
            @if (filled($rfc->verification_note))
                <div class="text-xs">
                    <p class="font-semibold text-slate-500">Catatan Pemeriksaan Awal</p>
                    <p class="mt-1 whitespace-pre-wrap leading-relaxed text-slate-700">{{ $rfc->verification_note }}</p>
                </div>
            @endif
        </div>
    @endif

    @if ($attachmentsAsModal)
        <div class="border-t border-slate-100 pt-4" x-data="{ attachmentsOpen: false }"
            x-on:keydown.escape.window="attachmentsOpen = false"
            x-effect="document.body.style.overflow = attachmentsOpen ? 'hidden' : ''">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Lampiran</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($attachments->isEmpty())
                            Belum ada lampiran.
                        @else
                            {{ $attachments->count() }} berkas terlampir. Periksa sebelum mengambil keputusan.
                        @endif
                    </p>
                </div>
                @if ($attachments->isNotEmpty())
                    <button type="button" @click="attachmentsOpen = true"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                        </svg>
                        Lihat Lampiran ({{ $attachments->count() }})
                    </button>
                @endif
            </div>

            {{-- Modal daftar lampiran --}}
            <div x-show="attachmentsOpen" x-cloak x-transition.opacity.duration.150ms
                class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/60 backdrop-blur-sm sm:p-4"
                role="dialog" aria-modal="true" aria-labelledby="attachment-list-title"
                @click.self="attachmentsOpen = false">
                <div
                    class="flex h-full w-full flex-col overflow-hidden bg-white shadow-2xl sm:h-auto sm:max-h-[90vh] sm:max-w-2xl sm:rounded-2xl">
                    <div class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 sm:px-5">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                    d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                            </svg>
                        </span>

                        <div class="min-w-0 flex-1">
                            <p id="attachment-list-title" class="truncate text-sm font-semibold text-slate-800">
                                Lampiran {{ $rfc->displayIdentifier() }}
                            </p>
                            <p class="text-[11px] text-slate-400">{{ $attachments->count() }} berkas terlampir</p>
                        </div>

                        <button type="button" @click="attachmentsOpen = false" aria-label="Tutup daftar lampiran"
                            class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-2 sm:px-5">
                        <ul class="divide-y divide-slate-100">
                            @foreach ($attachments as $attachment)
                                <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-xs">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-700">{{ $attachment->original_name }}</p>
                                        <p class="text-slate-400">
                                            {{ $attachment->isApprovalLetter() ? 'Surat Persetujuan' : 'Lampiran Pendukung' }}
                                            @if ($attachment->size)
                                                &middot; {{ number_format($attachment->size / 1024, 0, ',', '.') }} KB
                                            @endif
                                        </p>
                                    </div>
                                    <div class="flex gap-2">
                                        <a href="{{ route('change-requests.attachments.show', ['rfc' => $rfc, 'attachment' => $attachment]) }}"
                                            target="_blank" rel="noopener"
                                            class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 transition hover:bg-slate-200">
                                            Lihat
                                        </a>
                                        <a href="{{ route('change-requests.attachments.show', ['rfc' => $rfc, 'attachment' => $attachment, 'download' => 1]) }}"
                                            class="rounded-lg bg-blue-600 px-3 py-1.5 font-semibold text-white transition hover:bg-blue-700">
                                            Unduh
                                        </a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 px-4 py-3 sm:px-5">
                        <button type="button" @click="attachmentsOpen = false"
                            class="rounded-lg bg-slate-100 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="border-t border-slate-100 pt-4">
            <h3 class="text-sm font-bold text-slate-800">Lampiran</h3>
            @if ($attachments->isEmpty())
                <p class="mt-2 text-xs text-slate-500">Belum ada lampiran.</p>
            @else
                <ul class="mt-2 divide-y divide-slate-100">
                    @foreach ($attachments as $attachment)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-xs">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-700">{{ $attachment->original_name }}</p>
                                <p class="text-slate-400">
                                    {{ $attachment->isApprovalLetter() ? 'Surat Persetujuan' : 'Lampiran Pendukung' }}
                                    @if ($attachment->size)
                                        &middot; {{ number_format($attachment->size / 1024, 0, ',', '.') }} KB
                                    @endif
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <a href="{{ route('change-requests.attachments.show', ['rfc' => $rfc, 'attachment' => $attachment]) }}"
                                    target="_blank" rel="noopener"
                                    class="rounded-lg bg-slate-100 px-3 py-1.5 font-semibold text-slate-700 transition hover:bg-slate-200">
                                    Lihat
                                </a>
                                <a href="{{ route('change-requests.attachments.show', ['rfc' => $rfc, 'attachment' => $attachment, 'download' => 1]) }}"
                                    class="rounded-lg bg-blue-600 px-3 py-1.5 font-semibold text-white transition hover:bg-blue-700">
                                    Unduh
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
