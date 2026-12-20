<div class="space-y-6">
    <x-ui.page-header
        eyebrow="Pengaturan Dashboard"
        title="Kelola Banner"
        description="Kelola informasi banner yang ditampilkan pada dashboard sesuai audiens."
        icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M3 5.25h18v13.5H3zM3 9h18M7 5.25v3.75" />
            </svg>
        </x-slot:icon>
    </x-ui.page-header>

    @if (session()->has('banner-message'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            {{ session('banner-message') }}
        </div>
    @endif

    @if (session()->has('banner-warning'))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
            {{ session('banner-warning') }}
        </div>
    @endif

    @error('form')
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            {{ $message }}
        </div>
    @enderror

    <x-dashboard.panel title="Daftar Banner"
        description="{{ $isChangeManager ? 'Seluruh banner yang dikelola Change Manager dan Tim Rilis.' : 'Banner yang Anda buat dan kelola sendiri.' }}">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-sm">
                <input type="search" wire:model.live.debounce.300ms="search"
                    placeholder="Cari judul atau deskripsi banner..."
                    class="h-10 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm text-slate-700 focus:border-blue-300 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100">
            </div>

            <div class="flex items-center gap-3">
                <p class="text-xs text-slate-500">
                    <span class="font-semibold text-slate-700">{{ $banners->total() }}</span> banner
                </p>
                <button type="button" wire:click="createBanner"
                    class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    Tambah Banner
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Banner</th>
                        <th class="px-5 py-3 font-semibold">Audiens</th>
                        @if ($isChangeManager)
                            <th class="px-5 py-3 font-semibold">Pemilik</th>
                        @endif
                        <th class="px-5 py-3 font-semibold">Periode</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($banners as $banner)
                        <tr wire:key="dashboard-banner-{{ $banner->id }}" class="align-top">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ $banner->title }}</p>
                                @if ($banner->label)
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $banner->label }}</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">
                                    Template: {{ $templateOptions[$banner->template] ?? ucfirst($banner->template) }}
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex max-w-xs flex-wrap gap-1.5">
                                    @foreach ($banner->targets as $target)
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                            {{ $audienceOptions[$target->audience] ?? $target->audience }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            @if ($isChangeManager)
                                <td class="px-5 py-4 text-slate-600">
                                    @if ($banner->owner?->name)
                                        {{ $banner->owner->name }}
                                    @else
                                        <span class="whitespace-nowrap">Change Manager</span>
                                    @endif
                                </td>
                            @endif
                            <td class="px-5 py-4 text-xs text-slate-600">
                                <p>Mulai: {{ $banner->starts_at?->format('d M Y H:i') ?? 'Tanpa batas' }}</p>
                                <p class="mt-1">Selesai: {{ $banner->ends_at?->format('d M Y H:i') ?? 'Tanpa batas' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($banner->ends_at && ! $banner->ends_at->isFuture())
                                    <span class="rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-semibold text-rose-700">Selesai</span>
                                @elseif ($banner->starts_at && $banner->starts_at->isFuture())
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-semibold text-amber-700">Terjadwal</span>
                                @elseif (! $banner->is_active)
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">Nonaktif</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">Aktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-2">
                                    @unless ($banner->is_active && $banner->ends_at && ! $banner->ends_at->isFuture())
                                    <button type="button" wire:click="editBanner({{ $banner->id }})"
                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Edit
                                    </button>
                                    <button type="button" wire:click="toggleBanner({{ $banner->id }})"
                                        wire:confirm="Yakin ingin {{ $banner->is_active ? 'menonaktifkan' : 'mengaktifkan' }} banner ini?"
                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        {{ $banner->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                    @endunless
                                    <button type="button" wire:click="deleteBanner({{ $banner->id }})"
                                        wire:confirm="Yakin ingin menghapus banner ini beserta medianya?"
                                        class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isChangeManager ? 6 : 5 }}" class="px-5 py-10 text-center">
                                <p class="font-semibold text-slate-700">Belum ada banner</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    {{ $search !== '' ? 'Tidak ada banner yang cocok dengan pencarian.' : 'Banner yang Anda kelola akan muncul di sini.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($banners->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $banners->links() }}
            </div>
        @endif
    </x-dashboard.panel>

    @if ($showForm)
        @php
            $isInvitation = $template === \App\Services\DashboardBannerService::TEMPLATE_INVITATION;
            $isSystemUpdate = $template === \App\Services\DashboardBannerService::TEMPLATE_SYSTEM_UPDATE;
            $isPengumuman = $template === \App\Services\DashboardBannerService::TEMPLATE_ANNOUNCEMENT;
            $isQuoteMotivation = $template === \App\Services\DashboardBannerService::TEMPLATE_QUOTE_MOTIVATION;
            $isQuoteTwo = $template === \App\Services\DashboardBannerService::TEMPLATE_QUOTE_TWO;

            $legacyNotices = [];

            if ($editingBannerId !== null) {
                if (
                    $isSystemUpdate
                    && array_key_exists($palette, \App\Services\DashboardBannerService::SYSTEM_UPDATE_LEGACY_PALETTES)
                ) {
                    $legacyNotices[] = 'Banner ini memakai palet lama. Warna lama tetap dipertahankan sampai Anda memilih palet baru.';
                }

                if (
                    $isInvitation
                    && array_key_exists(
                        $invitation_gradient_preset,
                        \App\Services\DashboardBannerService::INVITATION_LEGACY_GRADIENTS
                    )
                ) {
                    $legacyNotices[] = 'Banner ini memakai nuansa warna undangan lama. Nuansa lama tetap dipertahankan sampai Anda memilih nuansa baru.';
                }

                if (
                    $isPengumuman
                    && array_key_exists(
                        $gradient_preset,
                        \App\Services\DashboardBannerService::ANNOUNCEMENT_LEGACY_GRADIENTS
                    )
                ) {
                    $legacyNotices[] = 'Banner ini memakai gradasi pengumuman lama. Gradasi lama tetap dipertahankan sampai Anda memilih gradasi baru.';
                }

                if (($isSystemUpdate || $isPengumuman) && $button_action === 'url') {
                    $legacyNotices[] = 'Banner lama ini memakai tombol tautan eksternal. Tautan tersebut tetap dipertahankan; banner baru hanya mendukung tombol lampiran.';
                }

                if ($isInvitation && $button_action === 'url' && $editingAttachments->isNotEmpty()) {
                    $legacyNotices[] = 'Banner undangan lama ini memakai tombol tautan eksternal sekaligus lampiran. Tautan dan lampiran lama tetap dipertahankan; unggah lampiran baru hanya tersedia jika tombol diubah ke daftar lampiran.';
                }

                if (
                    in_array($template, [
                        \App\Services\DashboardBannerService::TEMPLATE_INVITATION,
                        \App\Services\DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
                        \App\Services\DashboardBannerService::TEMPLATE_ANNOUNCEMENT,
                    ], true)
                    && $editingAttachments->count() > 1
                ) {
                    $legacyNotices[] = 'Banner lama ini memiliki '.$editingAttachments->count().' lampiran. Semua lampiran tetap dipertahankan dan dapat dihapus satu per satu.';
                }

                if (
                    in_array($template, [
                        \App\Services\DashboardBannerService::TEMPLATE_INVITATION,
                        \App\Services\DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
                    ], true)
                    && filled($description)
                ) {
                    $legacyNotices[] = 'Deskripsi lama tetap dipertahankan. Template ini tidak menampilkan kolom deskripsi pada form.';
                }
            }

            $attachmentLimit = in_array($template, [
                \App\Services\DashboardBannerService::TEMPLATE_INVITATION,
                \App\Services\DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
                \App\Services\DashboardBannerService::TEMPLATE_ANNOUNCEMENT,
            ], true)
                ? max(1, $editingAttachments->count())
                : \App\Services\DashboardBannerService::MAX_ATTACHMENTS;

            $previewBackground = preg_match('/^#[0-9A-Fa-f]{6}$/', $background_color)
                ? $background_color
                : '#1E3A8A';

            $previewTextColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $text_color)
                ? $text_color
                : '#FFFFFF';

            $previewGradientEnd = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $gradient_end_color)
                ? $gradient_end_color
                : '#9A3412';

            $previewPalette = $paletteOptions[$palette] ?? $paletteOptions['blue'];
        @endphp

        <div class="dashboard-banner-modal fixed inset-0 z-[60] overflow-y-auto overscroll-contain bg-slate-950/50 px-3 py-6 sm:px-6">
            <div class="mx-auto max-w-6xl rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            {{ $editingBannerId ? 'Edit Banner' : 'Tambah Banner' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Template {{ $templateOptions[$template] ?? $template }} Â· Lengkapi konten dan pengaturan tampilan.
                        </p>
                    </div>
                    <button type="button" wire:click="closeForm"
                        class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-100">Tutup</button>
                </div>

                <form wire:submit="saveBanner" class="p-6">
                    @if ($legacyNotices !== [])
                        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="status">
                            <p class="font-semibold">Data banner lama terdeteksi</p>
                            <ul class="mt-1 list-disc space-y-1 pl-5 text-xs">
                                @foreach ($legacyNotices as $notice)
                                    <li>{{ $notice }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(320px,0.9fr)]">
                        <div class="order-2 min-w-0 space-y-6 lg:order-1">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Template</label>
                                    <select wire:model.live="template"
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                        @foreach ($templateOptions as $value => $labelText)
                                            <option value="{{ $value }}">{{ $labelText }}</option>
                                        @endforeach
                                    </select>
                                    @error('template') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>


                                @unless ($isQuoteMotivation || $isQuoteTwo)


                                @unless ($isPengumuman)
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                                        {{ $isSystemUpdate || $isPengumuman ? 'Label kategori' : 'Label (maks. 20 karakter)' }}
                                    @if ($isSystemUpdate || $isPengumuman)
                                        <span class="text-rose-600">*</span>
                                    @endif
                                    </label>

                                    @if ($isSystemUpdate)
                                        <select wire:model.live="label"
                                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                            @foreach ($categoryOptions as $category)
                                                <option value="{{ $category }}">{{ $category }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input wire:model.live.debounce.300ms="label" maxlength="20" type="text"
                                            placeholder="{{ $isPengumuman ? 'PENGUMUMAN' : ($isInvitation ? 'Contoh: Undangan Rapat' : 'Contoh: Informasi') }}"
                                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                    @endif

                                    @error('label') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                @endunless

                                @if ($isSystemUpdate)
                                    <div class="sm:col-span-2">
                                        <div class="grid gap-2 sm:grid-cols-2">
                                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-3 text-sm transition {{ $system_update_layout === '1' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-100' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                                <input
                                                    type="radio"
                                                    wire:model.live="system_update_layout"
                                                    value="1"
                                                    class="text-blue-600 focus:ring-blue-500">
                                                <span class="font-semibold text-slate-800">Layout 1</span>
                                            </label>

                                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-3 text-sm transition {{ $system_update_layout === '2' ? 'border-sky-500 bg-sky-50 ring-2 ring-sky-100' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                                <input
                                                    type="radio"
                                                    wire:model.live="system_update_layout"
                                                    value="2"
                                                    class="text-sky-600 focus:ring-sky-500">
                                                <span class="font-semibold text-slate-800">Layout 2</span>
                                            </label>
                                        </div>

                                        @error('system_update_layout')
                                            <p class="text-xs text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif

                                    @if ($isInvitation)
                                    <div class="sm:col-span-2 space-y-4 rounded-xl border border-violet-200 bg-violet-50/40 p-4">
                                        <div>
                                            <h4 class="text-sm font-semibold text-slate-800">Layout undangan</h4>
                                            <p class="mt-1 text-xs text-slate-500">Pilih desain tampilan banner undangan.</p>
                                        </div>

                                        <div class="grid gap-2 sm:grid-cols-2">
                                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-3 text-sm transition {{ $invitation_layout === '1' ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-100' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                                <input type="radio" wire:model.live="invitation_layout" value="1" class="text-indigo-600 focus:ring-indigo-500">
                                                <span class="font-semibold text-slate-800">Layout 1</span>
                                            </label>
                                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-3 text-sm transition {{ $invitation_layout === '2' ? 'border-violet-500 bg-violet-50 ring-2 ring-violet-100' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                                <input type="radio" wire:model.live="invitation_layout" value="2" class="text-violet-600 focus:ring-violet-500">
                                                <span class="font-semibold text-slate-800">Layout 2</span>
                                            </label>
                                        </div>
                                        @error('invitation_layout') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                    @endif
                                    @endunless

                            </div>

                            @if ($isPengumuman)
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 transition {{ $announcement_layout === '1' ? 'border-blue-500 bg-blue-50/60 ring-1 ring-blue-500' : 'border-slate-200 hover:border-slate-300' }}">
                                        <input type="radio" wire:model.live="announcement_layout" value="1"
                                            class="h-4 w-4 border-slate-300 text-blue-700 focus:ring-blue-500">
                                        <span>
                                            <span class="block text-sm font-semibold text-slate-800">Layout 1</span>

                                        </span>
                                    </label>

                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 transition {{ $announcement_layout === '2' ? 'border-blue-500 bg-blue-50/60 ring-1 ring-blue-500' : 'border-slate-200 hover:border-slate-300' }}">
                                        <input type="radio" wire:model.live="announcement_layout" value="2"
                                            class="h-4 w-4 border-slate-300 text-blue-700 focus:ring-blue-500">
                                        <span>
                                            <span class="block text-sm font-semibold text-slate-800">Layout 2</span>

                                        </span>
                                    </label>
                                </div>
                                @error('announcement_layout') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                            @endif

                            @unless ($isQuoteMotivation || $isQuoteTwo)
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                                    {{ $isPengumuman ? 'Judul pengumuman' : ($isInvitation ? 'Perihal undangan' : ($isSystemUpdate ? 'Judul pembaruan' : 'Judul (maks. 60 karakter)')) }}
                                    <span class="text-rose-600">*</span>
                                </label>
                                <input wire:model.live.debounce.300ms="title" maxlength="60" required type="text"
                                    placeholder="{{ $isPengumuman ? 'Pedoman Manajemen Risiko Pemerintah Digital Kota Bekasi' : ($isInvitation ? 'Undangan kegiatan' : ($isSystemUpdate ? 'Pembaruan layanan sistem' : 'Masukkan judul')) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            @endunless

                            @unless ($isPengumuman || $isQuoteMotivation || $isQuoteTwo || $isInvitation || $isSystemUpdate)
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">
                                        Deskripsi (maks. 160 karakter)
                                    </label>
                                    <textarea wire:model.live.debounce.300ms="description" maxlength="160" rows="3"
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
                                    @error('description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            @endunless

                            @if ($isInvitation)
                                <div class="space-y-4 rounded-xl border border-amber-200 bg-amber-50/50 p-4">
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-800">Detail Undangan</h3>
                                        <p class="mt-0.5 text-xs text-slate-500">Informasi ini tampil sebagai detail acara pada banner.</p>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Hari/tanggal</label>
                                            <input wire:model.live.debounce.300ms="content.event_date" autocapitalize="off" maxlength="100" type="text"
                                                placeholder="Contoh: Senin, 8 Desember 2026"
                                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm normal-case">
                                            @error('content.event_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Waktu</label>
                                            <input wire:model.live.debounce.300ms="content.event_time" autocapitalize="off" maxlength="80" type="text"
                                                placeholder="Contoh: 09.00 WIB"
                                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm normal-case">
                                            @error('content.event_time') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Tempat atau tautan</label>
                                            <input wire:model.live.debounce.300ms="content.location" autocapitalize="off" maxlength="160" type="text"
                                                placeholder="Contoh: Aula Diskominfostandi / https://meet.example.com"
                                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm normal-case">
                                            @error('content.location') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>

                                    </div>
                                </div>
                            @endif

                            @if ($isSystemUpdate)
                                <div class="space-y-4 rounded-xl border border-sky-200 bg-sky-50/50 p-4">
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-800">Detail Pembaruan</h3>
                                        <p class="mt-0.5 text-xs text-slate-500">Nama sistem, versi, dan kategori pembaruan bersifat opsional.</p>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-3">
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama sistem</label>
                                            <input wire:model.live.debounce.300ms="content.system_name" maxlength="80" type="text"
                                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                            @error('content.system_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Versi</label>
                                            <input wire:model.live.debounce.300ms="content.version" maxlength="40" type="text"
                                                placeholder="Contoh: 2.4.0"
                                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                            @error('content.version') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Kategori pembaruan</label>
                                            <input wire:model.live.debounce.300ms="content.change_category" maxlength="60" type="text"
                                                placeholder="Contoh: Keamanan"
                                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                            @error('content.change_category') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if ($isQuoteMotivation || $isQuoteTwo)
    <div class="space-y-4 rounded-xl border p-4 {{ $quote_layout === '2' ? 'border-amber-200 bg-amber-50/40' : 'border-violet-200 bg-violet-50/50' }}">

        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700">
                Layout kutipan <span class="text-rose-600">*</span>
            </label>
            <div class="grid gap-2 sm:grid-cols-2">
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-3 text-sm transition {{ $quote_layout === '1' ? 'border-violet-500 bg-violet-50 ring-2 ring-violet-100' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                    <input type="radio" wire:model.live="quote_layout" value="1" class="text-violet-600 focus:ring-violet-500">
                    <span class="font-semibold text-slate-800">Layout 1</span>
                </label>
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-3 text-sm transition {{ $quote_layout === '2' ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-100' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                    <input type="radio" wire:model.live="quote_layout" value="2" class="text-amber-600 focus:ring-amber-500">
                    <span class="font-semibold text-slate-800">Layout 2</span>
                </label>
            </div>
            @error('quote_layout') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-700">
                Teks kutipan <span class="text-rose-600">*</span>
            </label>
            <textarea wire:model.live.debounce.300ms="content.quote_text" maxlength="500" rows="4"
                placeholder="Tuliskan kutipan atau pesan inspiratif."
                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
            @error('content.quote_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                    Nama pengutip <span class="text-rose-600">*</span>
                </label>
                <input wire:model.live.debounce.300ms="content.author_name" maxlength="120" type="text"
                    placeholder="Contoh: Budi Santoso"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                @error('content.author_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">Jabatan pengutip</label>
                <input wire:model.live.debounce.300ms="content.author_unit" maxlength="160" type="text"
                    placeholder="Contoh: Kepala Bidang"
                    class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                @error('content.author_unit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="space-y-2 rounded-xl border border-slate-200 bg-white p-3">
            <label class="mb-1.5 block text-sm font-medium text-slate-700">Audio kutipan (opsional)</label>
            <input wire:model="audio" type="file"
                accept=".mp3,.wav,.ogg,.webm,.m4a,audio/mpeg,audio/wav,audio/x-wav,audio/ogg,audio/webm,audio/mp4"
                class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:cursor-pointer file:rounded-lg {{ $quote_layout === '2' ? 'file:bg-amber-700 hover:file:bg-amber-800' : 'file:bg-violet-700 hover:file:bg-violet-800' }} file:px-4 file:py-2 file:font-semibold file:text-white">
            <div wire:loading wire:target="audio" class="mt-1 text-xs text-blue-600">Mengunggah audio...</div>
            @if ($audio)
                <p class="text-xs text-slate-500">File baru: {{ $audio->getClientOriginalName() }}</p>
            @elseif ($editingHasAudio)
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" wire:model="remove_audio" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                    Hapus audio saat ini
                </label>
            @endif
            @error('audio') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>
@endif
@unless ($isQuoteMotivation || $isQuoteTwo)
                            <div class="space-y-4 rounded-xl border border-slate-200 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-800">{{ $isPengumuman ? 'Tombol Utama' : 'Tombol' }}</h3>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ $isPengumuman ? 'Tombol utama wajib diisi dan berdiri sendiri dari aksi unduh.' : ($isInvitation ? 'Undangan wajib menampilkan satu tombol.' : 'Tombol bersifat opsional.') }}
                                        </p>
                                    </div>
                                    @if ($isInvitation || $isPengumuman)
                                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-700">Wajib</span>
                                    @endif
                                </div>

                                @if ($isSystemUpdate)
                                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                                        <input type="checkbox" wire:model.live="button_enabled"
                                            class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                                        Tampilkan tombol pada banner
                                    </label>
                                @endif

                                @if (! $isSystemUpdate || $button_enabled)
                                    <div class="grid gap-4 sm:grid-cols-2">
                                        @unless ($isSystemUpdate || $isPengumuman)
                                            <div>
                                                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                                                    Tujuan tombol <span class="text-rose-600">*</span>
                                                </label>
                                                <select wire:model.live="button_action"
                                                    class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                                    <option value="">Pilih tujuan</option>
                                                    <option value="url">Tautan eksternal (HTTP/HTTPS)</option>
                                                    <option value="attachments">Daftar lampiran</option>
                                                </select>
                                                @error('button_action') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                            </div>
                                        @endunless
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">
                                                Teks tombol <span class="text-rose-600">*</span>
                                            </label>
                                            <input wire:model.live.debounce.300ms="button_text" maxlength="30" type="text"
                                                placeholder="{{ $isPengumuman ? 'Lihat Lampiran' : ($isInvitation ? 'Lihat Undangan' : 'Lihat Detail') }}"
                                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                            @error('button_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    @if ($button_action === 'url')
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">
                                                URL tombol (HTTP/HTTPS) <span class="text-rose-600">*</span>
                                            </label>
                                            <input wire:model.live.debounce.300ms="button_url" type="url"
                                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                            @error('button_url') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                    @elseif ($isSystemUpdate)
                                        <p class="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                                            Tombol akan membuka satu lampiran melalui popup. Unggah satu file pada bagian Lampiran.
                                        </p>
                                    @elseif ($isPengumuman)
                                        <p class="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                                            Tombol akan langsung membuka modal pratinjau dokumen. Maksimal satu lampiran per banner.
                                        </p>
                                    @elseif ($button_action === 'attachments')
                                        <p class="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">
                                            Tombol akan membuka popup daftar lampiran di atas dashboard. Pastikan minimal satu lampiran tersedia.
                                        </p>
                                    @endif
                                @elseif ($isSystemUpdate && ! $button_enabled)
                                    <p class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-500">
                                        Tombol tidak akan ditampilkan pada banner ini.
                                    </p>
                                @endif
                            </div>
                            @endunless
@if (! $isQuoteMotivation && ! $isQuoteTwo && $button_action === 'attachments')
                            <div class="space-y-4 rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <h3 class="text-sm font-semibold text-slate-800">Lampiran</h3>
                                            <p class="mt-0.5 text-xs text-slate-500">
                                                PDF, DOC, DOCX, XLS, XLSX. Maks. {{ $attachmentLimit }} file,
                                                20 MB per file. Disimpan di storage privat.
                                            </p>
                                        </div>
                                        <span class="rounded-full bg-white px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-700 ring-1 ring-emerald-200">
                                            {{ $editingAttachments->count() }} tersimpan
                                        </span>
                                    </div>

                                    @if ($editingAttachments->isNotEmpty())
                                        <div class="space-y-2">
                                            @foreach ($editingAttachments as $attachment)
                                                <label
                                                    class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                                                    <input type="checkbox" wire:model="remove_attachment_ids"
                                                        value="{{ $attachment->id }}"
                                                        class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-[9px] font-black uppercase text-slate-600">
                                                        {{ $attachment->formatLabel() }}
                                                    </span>
                                                    <span class="min-w-0 flex-1">
                                                        <span class="block truncate font-medium text-slate-700">{{ $attachment->original_name }}</span>
                                                        <span class="block text-[11px] text-slate-500">{{ $attachment->formattedFileSize() }}</span>
                                                    </span>
                                                    <span class="text-[11px] font-semibold text-rose-600">Hapus</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div>
                                        <input wire:model="attachments" type="file" @unless ($isInvitation || $isSystemUpdate || $isPengumuman) multiple @endunless
                                            accept=".pdf,.doc,.docx,.xls,.xlsx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                            class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:cursor-pointer file:rounded-lg file:bg-violet-700 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-violet-800">
                                        <div wire:loading wire:target="attachments" class="mt-1 text-xs text-blue-600">
                                            Mengunggah lampiran...
                                        </div>

                                        @if (count($attachments))
                                            <div class="mt-2 space-y-1">
                                                @foreach ($attachments as $file)
                                                    <p class="text-xs text-slate-500">
                                                        File baru: {{ $file->getClientOriginalName() }}
                                                        ({{ number_format($file->getSize() / 1024, 0, ',', '.') }} KB)
                                                    </p>
                                                @endforeach
                                            </div>
                                        @endif

                                        @foreach ($errors->keys() as $errorKey)
                                            @if ($errorKey === 'attachments' || $errorKey === 'remove_attachment_ids' || str_starts_with($errorKey, 'attachments.'))
                                                @foreach ($errors->get($errorKey) as $message)
                                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                                @endforeach
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div class="space-y-4 rounded-xl border border-slate-200 p-4">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-800">
                                        {{ $isPengumuman ? 'Tampilan Pengumuman' : (($isQuoteTwo || $isQuoteMotivation) ? 'Tampilan Kutipan' : ($isSystemUpdate ? 'Palet Warna' : 'Warna')) }}
                                    </h3>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $isPengumuman ? 'Layout 1 mengatur gradasi latar. Layout 2 mengatur warna ornamen pita; latar tetap putih.' : (($isQuoteTwo || $isQuoteMotivation) ? 'Atur warna atau gambar latar; Layout 2 menyediakan pilihan aksen emas.' : ($isSystemUpdate ? 'Layout 1 memakai gradasi, sedangkan Layout 2 memakai gelombang organik. Lima palet tersedia untuk keduanya.' : 'Pastikan teks tetap terbaca di seluruh gradasi.')) }}
                                    </p>
                                </div>

                                @if ($isSystemUpdate)

                                    <div class="flex flex-wrap items-center gap-4">
                                        @foreach ($paletteOptions as $value => $option)
                                            <label
                                                class="flex cursor-pointer items-center justify-center rounded-full p-1 transition {{ $palette === $value ? 'ring-2 ring-blue-500 ring-offset-2' : 'hover:ring-2 hover:ring-slate-300 hover:ring-offset-2' }}">
                                                <input type="radio" wire:model.live="palette" value="{{ $value }}" class="sr-only">
                                                <span class="h-11 w-11 rounded-full border border-slate-200 shadow-sm"
                                                    style="background-image: linear-gradient(135deg, {{ $option['start'] }}, {{ $option['end'] }});"></span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('palette') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                                @elseif ($isPengumuman)


                                    @if ($announcement_layout === '1')
                                        <div class="flex flex-wrap items-center gap-4">
                                            @foreach ($gradientOptions as $value => $option)
                                                <label
                                                    class="flex cursor-pointer items-center justify-center rounded-full p-1 transition {{ $gradient_preset === $value ? 'ring-2 ring-indigo-500 ring-offset-2' : 'hover:ring-2 hover:ring-slate-300 hover:ring-offset-2' }}">
                                                    <input type="radio" wire:model.live="gradient_preset" value="{{ $value }}" class="sr-only">
                                                    <span class="h-11 w-11 rounded-full border border-slate-200 shadow-sm"
                                                        style="background-image: linear-gradient(135deg, {{ $option['start'] }}, {{ $option['end'] }});"></span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('gradient_preset') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                                    @else
                                        <div class="space-y-3">
                                            <p class="text-xs font-semibold text-slate-700">
                                                Warna garis ornamen pita
                                            </p>

                                            <div class="flex flex-wrap items-center gap-4">
                                                @foreach ($announcementLineOptions as $value => $option)
                                                    <label
                                                        class="flex cursor-pointer items-center justify-center rounded-full p-1 transition {{ $announcement_line_preset === $value ? 'ring-2 ring-violet-500 ring-offset-2' : 'hover:ring-2 hover:ring-slate-300 hover:ring-offset-2' }}"
                                                        title="{{ $option['label'] }}">

                                                        <input
                                                            type="radio"
                                                            wire:model.live="announcement_line_preset"
                                                            value="{{ $value }}"
                                                            class="sr-only"
                                                            aria-label="Warna garis {{ $option['label'] }}">

                                                        <span
                                                            class="h-11 w-11 rounded-full border border-slate-200 shadow-sm"
                                                            style="background-color: {{ $option['color'] }}; border-color: {{ $option['color'] }};">
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>

                                            @error('announcement_line_preset')
                                                <p class="text-xs text-rose-600">{{ $message }}</p>
                                            @enderror

                                            @if (array_key_exists($announcement_line_preset, \App\Services\DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LEGACY_LINE_COLORS))
                                                <p class="text-xs text-amber-700">
                                                    Banner ini memakai warna ornamen lama. Warna tersebut tetap dipertahankan sampai Anda memilih warna baru.
                                                </p>
                                            @endif

                                            <p class="text-xs text-slate-500">
                                                Hanya warna ornamen pita yang berubah. Latar Layout 2 tetap putih.
                                            </p>
                                        </div>
                                    @endif
                                @elseif ($isQuoteMotivation || $isQuoteTwo)
                                    @if ($quote_layout === '2')
                                        <div class="flex flex-wrap items-center gap-4">
                                            @foreach ($accentOptions as $value => $option)
                                                <label
                                                    class="flex cursor-pointer items-center justify-center rounded-full p-1 transition {{ $quote2_accent_preset === $value ? 'ring-2 ring-amber-500 ring-offset-2' : 'hover:ring-2 hover:ring-slate-300 hover:ring-offset-2' }}">
                                                    <input type="radio" wire:model.live="quote2_accent_preset" value="{{ $value }}" class="sr-only">
                                                    <span class="h-11 w-11 rounded-full border border-slate-200 shadow-sm"
                                                        style="background-color: {{ $option['value'] }}; border-color: {{ $option['value'] }};"></span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @error('quote2_accent_preset') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                                    @endif

                                    <div class="space-y-4 border-t border-slate-200 pt-4">
                                        <h4 class="text-sm font-semibold text-slate-800">Latar Banner</h4>

                                        <div class="grid gap-2 sm:grid-cols-2">
                                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 text-sm transition {{ $background_mode === 'color' ? ($quote_layout === '2' ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-100' : 'border-violet-500 bg-violet-50 ring-2 ring-violet-100') : 'border-slate-200 hover:border-slate-300' }}">
                                                <input type="radio" wire:model.live="background_mode" value="color" class="sr-only">
                                                <span class="h-9 w-9 shrink-0 rounded-full border border-white/60 shadow-sm" style="background-color: {{ $background_color }};"></span>
                                                <span class="font-semibold text-slate-800">Warna</span>
                                            </label>
                                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 text-sm transition {{ $background_mode === 'image' ? ($quote_layout === '2' ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-100' : 'border-violet-500 bg-violet-50 ring-2 ring-violet-100') : 'border-slate-200 hover:border-slate-300' }}">
                                                <input type="radio" wire:model.live="background_mode" value="image" class="sr-only">
                                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $quote_layout === '2' ? 'bg-amber-100 text-amber-700' : 'bg-violet-100 text-violet-700' }} text-[9px] font-black uppercase">IMG</span>
                                                <span class="font-semibold text-slate-800">Gambar</span>
                                            </label>
                                        </div>
                                        @error('background_mode') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                                        @if ($background_mode === 'color')
                                            <div class="grid gap-4 sm:grid-cols-2">
                                                <div>
                                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Warna latar</label>
                                                    <input wire:model.live="background_color" type="color" class="h-11 w-full rounded-lg border border-slate-300 p-1">
                                                    @error('background_color') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                                </div>
                                                <div>
                                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Warna teks</label>
                                                    <input wire:model.live="text_color" type="color" class="h-11 w-full rounded-lg border border-slate-300 p-1">
                                                    @error('text_color') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                                </div>
                                            </div>
                                        @else
                                            <div class="space-y-3">
                                                <div>
                                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Gambar latar (JPG, PNG, WEBP; maks. 10 MB, 1920 Ã— 1920 px)</label>
                                                    <input wire:model="background_image" type="file"
                                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                                        class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:cursor-pointer file:rounded-lg file:bg-violet-700 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-violet-800">
                                                    <div wire:loading wire:target="background_image" class="mt-1 text-xs text-blue-600">Mengunggah gambar...</div>
                                                    @if ($background_image)
                                                        <p class="mt-1 text-xs text-slate-500">File baru: {{ $background_image->getClientOriginalName() }}</p>
                                                    @elseif ($editingHasBackgroundImage)
                                                        <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                                                            <input type="checkbox" wire:model="remove_background_image" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                            Hapus gambar latar saat ini
                                                        </label>
                                                    @endif
                                                    @error('background_image') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                                </div>


                                                <div class="grid gap-4 sm:grid-cols-2">
                                                    <div>
                                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Warna overlay</label>
                                                        <input wire:model.live="background_color" type="color" class="h-11 w-full rounded-lg border border-slate-300 p-1">
                                                        @error('background_color') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                                    </div>
                                                    <div>
                                                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Warna teks</label>
                                                        <input wire:model.live="text_color" type="color" class="h-11 w-full rounded-lg border border-slate-300 p-1">
                                                        @error('text_color') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                                    </div>
                                                </div>
                                                <p class="text-xs text-slate-500">Gambar memenuhi banner dan diberi overlay warna agar kutipan tetap terbaca.</p>
                                            </div>
                                        @endif
                                    </div>
                                @elseif ($isInvitation)


                                    @if (in_array($invitation_layout, ['1', '2'], true))
                                        <div class="space-y-3">
                                            <div>
                                                <h4 class="text-sm font-semibold text-slate-800">Nuansa warna undangan</h4>
                                                <p class="mt-1 text-xs text-slate-500">
                                                    {{ $invitation_layout === '2' ? 'Pilih latar putih atau hitam.' : 'Pilih salah satu dari lima gradasi formal.' }}
                                                </p>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-4">
                                                @foreach ($invitationGradientOptions as $value => $option)
                                                    @if ($invitation_layout === '2' ? str_starts_with($value, 'layout2_') : $value !== 'layout2_black')
                                                        <label
                                                            class="flex cursor-pointer items-center justify-center rounded-full p-1 transition {{ $invitation_gradient_preset === $value ? 'ring-2 ring-indigo-500 ring-offset-2' : 'hover:ring-2 hover:ring-slate-300 hover:ring-offset-2' }}">
                                                            <input
                                                                type="radio"
                                                                wire:model.live="invitation_gradient_preset"
                                                                value="{{ $value }}"
                                                                class="sr-only">
                                                            <span
                                                                class="h-11 w-11 rounded-full border border-slate-300 shadow-sm"
                                                                title="{{ $option['label'] }}"
                                                                aria-label="Pilih {{ $option['label'] }}"
                                                                style="background-image: linear-gradient(135deg, {{ $option['start'] }}, {{ $option['end'] }});"></span>
                                                        </label>
                                                    @endif
                                                @endforeach
                                            </div>

                                            @error('invitation_gradient_preset')
                                                <p class="text-xs text-rose-600">{{ $message }}</p>
                                            @enderror
                                            <p class="text-xs text-slate-500">Warna teks otomatis menyesuaikan latar yang dipilih.</p>
                                        </div>
                                    @endif
                                @else
                                    <div class="grid gap-4 sm:grid-cols-3">
                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Warna latar</label>
                                            <input wire:model.live="background_color" type="color"
                                                class="h-11 w-full rounded-lg border border-slate-300 p-1">
                                            @error('background_color') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Warna teks</label>
                                            <input wire:model.live="text_color" type="color"
                                                class="h-11 w-full rounded-lg border border-slate-300 p-1">
                                            @error('text_color') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-500">Kontras warna harus minimal 4.5:1.</p>
                                @endif
                            </div>


                            @if ($isChangeManager)
                                <fieldset class="rounded-xl border border-slate-200 p-4">
                                    <legend class="px-1 text-sm font-semibold text-slate-700">
                                        Audiens banner <span class="text-rose-600">*</span>
                                    </legend>
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        @foreach ($audienceOptions as $value => $labelText)
                                            <label class="flex items-center gap-2 text-sm text-slate-700">
                                                <input type="checkbox" wire:model="audiences" value="{{ $value }}"
                                                    class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                                                {{ $labelText }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <p class="mt-2 text-xs text-slate-500">
                                        Jika banner merupakan milik Tim Rilis, target subgroup aslinya akan dipertahankan.
                                    </p>
                                    @error('audiences') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </fieldset>
                            @else
                                <div class="rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-800">
                                    Audiens dan pemilik banner ditentukan otomatis berdasarkan keanggotaan Tim Rilis aktif Anda.
                                </div>
                            @endif

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Mulai ditampilkan</label>
                                    <input wire:model="starts_at" type="datetime-local"
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                    @error('starts_at') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Akhir ditampilkan</label>
                                    <input wire:model="ends_at" type="datetime-local"
                                        class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                    @error('ends_at') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <aside class="order-1 min-w-0 lg:order-2 lg:sticky lg:top-4 lg:self-start">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-slate-800">Pratinjau Hero Banner</h3>
                                <span class="text-xs text-slate-400">Live preview</span>
                            </div>

                            <div class="relative isolate h-[276px] w-full overflow-hidden rounded-2xl shadow-lg">
                                @if ($isInvitation)
                                    <x-dashboard.banner-invitation
                                        :title="filled($title) ? $title : 'Perihal undangan Anda'"
                                        :content="$content"
                                        :design="['background_end' => $previewGradientEnd, 'invitation_layout' => $invitation_layout, 'invitation_gradient_preset' => $invitation_gradient_preset]"
                                        :background-color="$previewBackground" :text-color="$previewTextColor"
                                        :label="$label"
                                        :button-text="filled($button_text) ? $button_text : 'Lihat Undangan'"
                                        :button-action="$button_action ?: 'url'" :button-url="$button_url"
                                        :attachments="$editingAttachments" preview />
                                @elseif ($isSystemUpdate)
                                    <x-dashboard.banner-system-update
                                        :title="filled($title) ? $title : 'Judul pembaruan sistem'"
                                        :content="$content"
                                        :design="['palette' => $palette, 'system_update_layout' => $system_update_layout]"
                                        :label="$label ?: 'Update Sistem'"
                                        :button-text="$button_enabled ? (filled($button_text) ? $button_text : 'Lihat Detail') : null"
                                        :button-action="$button_enabled ? ($button_action ?: 'attachments') : null"
                                        :button-url="$button_enabled ? $button_url : null"
                                        :attachments="$editingAttachments" preview />
                                @elseif ($isPengumuman)
                                    <x-dashboard.banner-announcement
                                        :title="filled($title) ? $title : 'Pedoman Manajemen Risiko Pemerintah Digital Kota Bekasi'"
                                        :content="$content"
                                        :design="['gradient_preset' => $gradient_preset, 'announcement_layout' => $announcement_layout, 'announcement_line_preset' => $announcement_line_preset]"
                                        :label="$label ?: 'PENGUMUMAN'"
                                        :button-text="filled($button_text) ? $button_text : 'Lihat Lampiran'"
                                        :button-action="$button_action ?: 'attachments'" :button-url="$button_url"
                                        :attachments="$editingAttachments"
                                        preview />
                                @elseif ($isQuoteMotivation && $quote_layout !== '2')
    <x-dashboard.banner-quote-motivation
        :content="array_merge($content, ['quote_text' => filled($content['quote_text'] ?? null) ? $content['quote_text'] : 'Keamanan siber bukanlah sebuah proyek yang memiliki garis akhir. Ini adalah komitmen berkelanjutan yang harus kita jaga setiap hari.', 'author_name' => filled($content['author_name'] ?? null) ? $content['author_name'] : 'Tim Keamanan Informasi'])"
        :design="['background_mode' => $background_mode, 'background_attachment_id' => $editingBackgroundAttachmentId ?? null, 'audio_attachment_id' => $editingAudioAttachmentId ?? null]"
        :background-color="$previewBackground" :text-color="$previewTextColor"
        :attachments="$editingAttachments" :banner-id="$editingBannerId"
        :creator="$editingCreator"
        :background-image-url="$background_image?->temporaryUrl()"
        :audio-url="$audio?->temporaryUrl()"
        preview />
@elseif (($isQuoteMotivation && $quote_layout === '2') || $isQuoteTwo)
    <x-dashboard.banner-quote-two
        :content="array_merge($content, ['quote2_text' => filled($content['quote_text'] ?? $content['quote2_text'] ?? null) ? ($content['quote_text'] ?? $content['quote2_text']) : 'Perubahan yang terencana menjaga layanan tetap andal bagi masyarakat.', 'quote2_author_name' => filled($content['author_name'] ?? $content['quote2_author_name'] ?? null) ? ($content['author_name'] ?? $content['quote2_author_name']) : 'Kepala Dinas', 'quote2_author_unit' => filled($content['author_unit'] ?? $content['quote2_author_unit'] ?? null) ? ($content['author_unit'] ?? $content['quote2_author_unit']) : 'Diskominfostandi Kota Bekasi'])"
        :design="['quote2_accent_preset' => $quote2_accent_preset, 'background_mode' => $background_mode, 'background_attachment_id' => $editingBackgroundAttachmentId ?? null, 'audio_attachment_id' => $editingAudioAttachmentId ?? null]"
        :background-color="$previewBackground" :text-color="$previewTextColor"
        :attachments="$editingAttachments" :banner-id="$editingBannerId"
        :creator="$editingCreator"
        :background-image-url="$background_image?->temporaryUrl()"
        :audio-url="$audio?->temporaryUrl()"
        preview />
@endif
                            </div>

                            <p class="mt-2 text-xs leading-relaxed text-slate-500">
                                Pratinjau mengikuti data form. Lampiran ditampilkan melalui popup saat banner tayang.
                            </p>
                        </aside>
                    </div>

                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                        <button type="button" wire:click="closeForm"
                            class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>

                        <button type="submit" wire:loading.attr="disabled" wire:target="saveBanner,attachments"
                            class="rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-50">
                            <span wire:loading.remove wire:target="saveBanner">Simpan Banner</span>
                            <span wire:loading wire:target="saveBanner">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

