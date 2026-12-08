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
                                <p class="mt-1 text-xs text-slate-500">Template: {{ ucfirst($banner->template) }}</p>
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
                                    {{ $banner->owner?->name ?? 'Change Manager' }}
                                </td>
                            @endif
                            <td class="px-5 py-4 text-xs text-slate-600">
                                <p>Mulai: {{ $banner->starts_at?->format('d M Y H:i') ?? 'Tanpa batas' }}</p>
                                <p class="mt-1">Selesai: {{ $banner->ends_at?->format('d M Y H:i') ?? 'Tanpa batas' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if ($banner->is_active)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="editBanner({{ $banner->id }})"
                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Edit
                                    </button>
                                    <button type="button" wire:click="toggleBanner({{ $banner->id }})"
                                        wire:confirm="Yakin ingin {{ $banner->is_active ? 'menonaktifkan' : 'mengaktifkan' }} banner ini?"
                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        {{ $banner->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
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
        <div class="fixed inset-0 z-[60] overflow-y-auto bg-slate-950/50 px-3 py-6 sm:px-6">
            <div class="mx-auto max-w-6xl rounded-2xl bg-white shadow-2xl">
                <div class="flex items-start justify-between border-b border-slate-100 px-6 py-5">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            {{ $editingBannerId ? 'Edit Banner' : 'Tambah Banner' }}
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">Lengkapi konten dan pengaturan tampilan banner.</p>
                    </div>
                    <button type="button" wire:click="closeForm"
                        class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:bg-slate-100">Tutup</button>
                </div>

                <form wire:submit="saveBanner" class="p-6">
                    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(320px,0.9fr)]">
                        <div class="order-2 min-w-0 space-y-6 lg:order-1">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Template</label>
                            <select wire:model.live="template" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                                <option value="standard">Standard</option>
                                <option value="highlight">Highlight</option>
                                <option value="quote">Quote</option>
                            </select>
                            @error('template') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Label (maks. 20 karakter)</label>
                            <input wire:model.live.debounce.300ms="label" maxlength="20" type="text"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            @error('label') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Judul (maks. 60 karakter) *</label>
                        <input wire:model.live.debounce.300ms="title" maxlength="60" required type="text"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                        @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Deskripsi (maks. 160 karakter)</label>
                        <textarea wire:model.live.debounce.300ms="description" maxlength="160" rows="3"
                            class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
                        @error('description') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($template === 'highlight')
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Teks highlight</label>
                            <input wire:model.live.debounce.300ms="highlight_text" maxlength="100" type="text"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            @error('highlight_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    @if ($template === 'quote')
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Teks kutipan</label>
                            <textarea wire:model.live.debounce.300ms="quote_text" maxlength="255" rows="3"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"></textarea>
                            @error('quote_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">Teks tombol</label>
                            <input wire:model.live.debounce.300ms="button_text" maxlength="30" type="text"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            @error('button_text') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-slate-700">URL tombol (HTTP/HTTPS)</label>
                            <input wire:model.live.debounce.300ms="button_url" type="url"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm">
                            @error('button_url') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if ($isChangeManager)
                        @if ($editingBannerId && $editingBannerId && $editingHasImage !== null)
                            <p class="text-xs text-slate-500">
                                Jika banner merupakan milik Tim Rilis, target subgroup aslinya akan dipertahankan.
                            </p>
                        @endif
                        <fieldset class="rounded-xl border border-slate-200 p-4">
                            <legend class="px-1 text-sm font-semibold text-slate-700">Audiens banner *</legend>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($audienceOptions as $value => $labelText)
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input type="checkbox" wire:model="audiences" value="{{ $value }}"
                                            class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                                        {{ $labelText }}
                                    </label>
                                @endforeach
                            </div>
                            @error('audiences') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </fieldset>
                    @else
                        <div class="rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-800">
                            Audiens dan pemilik banner ditentukan otomatis berdasarkan keanggotaan Tim Rilis aktif Anda.
                        </div>
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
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



                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-slate-700">Gambar (JPG, PNG, WEBP; 1920 × 1920 px)</label>
                            @if ($editingHasImage)
                                <label class="flex items-center gap-2 text-sm text-slate-600">
                                    <input type="checkbox" wire:model.live="remove_image" class="rounded border-slate-300">
                                    Hapus gambar saat ini
                                </label>
                            @endif
                            <input wire:model="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2">
                            <div wire:loading wire:target="image" class="text-xs text-blue-600">Mengunggah gambar...</div>
                            @if ($image)
                                <p class="text-xs text-slate-500">File baru: {{ $image->getClientOriginalName() }}</p>
                            @endif
                            @error('image') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-slate-700">Audio (MP3, WAV, OGG, WEBM, M4A; )</label>
                            @if ($editingHasAudio)
                                <label class="flex items-center gap-2 text-sm text-slate-600">
                                    <input type="checkbox" wire:model.live="remove_audio" class="rounded border-slate-300">
                                    Hapus audio saat ini
                                </label>
                            @endif
                            <input wire:model="audio" type="file" accept=".mp3,.wav,.ogg,.webm,.m4a,audio/*"
                                class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2">
                            <div wire:loading wire:target="audio" class="text-xs text-blue-600">Mengunggah audio...</div>
                            @if ($audio)
                                <p class="text-xs text-slate-500">File baru: {{ $audio->getClientOriginalName() }}</p>
                            @endif
                            @error('audio') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                        </div>

                        @php
                            $previewImageUrl = null;
                            $previewAudioUrl = null;

                            if (
                                $image
                                && in_array(strtolower($image->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)
                                && $image->isPreviewable()
                            ) {
                                $previewImageUrl = $image->temporaryUrl();
                            } elseif ($editingHasImage && !$remove_image && $editingBannerId) {
                                $previewImageUrl = route('dashboard-banners.media', [
                                    'banner' => $editingBannerId,
                                    'type' => 'image',
                                ]);
                            }

                            if (
                                $audio
                                && in_array(strtolower($audio->getClientOriginalExtension()), ['mp3', 'wav', 'ogg', 'webm', 'm4a'], true)
                                && $audio->isPreviewable()
                            ) {
                                $previewAudioUrl = $audio->temporaryUrl();
                            } elseif ($editingHasAudio && !$remove_audio && $editingBannerId) {
                                $previewAudioUrl = route('dashboard-banners.media', [
                                    'banner' => $editingBannerId,
                                    'type' => 'audio',
                                ]);
                            }

                            $previewBackground = preg_match('/^#[0-9A-Fa-f]{6}$/', $background_color)
                                ? $background_color
                                : '#1E3A8A';

                            $previewTextColor = preg_match('/^#[0-9A-Fa-f]{6}$/', $text_color)
                                ? $text_color
                                : '#FFFFFF';
                        @endphp

                        <aside class="order-1 min-w-0 lg:order-2 lg:sticky lg:top-4 lg:self-start">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-slate-800">Pratinjau Hero Banner</h3>
                                <span class="text-xs text-slate-400">Live preview</span>
                            </div>

                            <div
                                class="relative isolate h-[276px] w-full overflow-hidden rounded-2xl p-5 shadow-lg sm:p-6"
                                style="background-color: {{ $previewBackground }}; color: {{ $previewTextColor }};"
                            >
                                @if ($previewImageUrl)
                                    <img
                                        src="{{ $previewImageUrl }}"
                                        alt=""
                                        class="absolute inset-0 z-0 h-full w-full object-cover"
                                    >
                                @endif

                                <div class="absolute inset-0 z-10 bg-slate-950/55"></div>
@if (!$previewAudioUrl && $audio)
    <p class="mt-3 text-xs text-slate-500">Audio baru: {{ $audio->getClientOriginalName() }}</p>
@endif

                                <div class="relative z-20 flex h-full min-w-0 flex-col justify-center gap-2 overflow-hidden">
                                    @if (filled($label))
                                        <p class="truncate text-xs font-semibold uppercase tracking-wider opacity-90">
                                            {{ $label }}
                                        </p>
                                    @endif

                                    <h4 class="line-clamp-2 break-words text-xl font-bold leading-tight sm:text-2xl">
                                        {{ filled($title) ? $title : 'Judul banner Anda' }}
                                    </h4>

                                    @if (filled($description))
                                        <p class="line-clamp-3 break-words text-sm leading-relaxed opacity-95">
                                            {{ $description }}
                                        </p>
                                    @else
                                        <p class="text-sm opacity-75">Deskripsi banner akan tampil di sini.</p>
                                    @endif

                                    @if ($template === 'highlight' && filled($highlight_text))
                                        <div class="line-clamp-2 rounded-lg bg-white/15 px-3 py-2 text-xs font-semibold backdrop-blur-sm">
                                            {{ $highlight_text }}
                                        </div>
                                    @endif

                                    @if ($template === 'quote' && filled($quote_text))
                                        <blockquote class="line-clamp-2 border-l-2 border-current/70 pl-3 text-sm italic">
                                            {{ $quote_text }}
                                        </blockquote>
                                    @endif

                                    @if (filled($button_text) && filled($button_url) && in_array(parse_url($button_url, PHP_URL_SCHEME), ['http', 'https'], true))
                                        <div>
                                            <span class="inline-flex rounded-lg bg-white px-4 py-2 text-xs font-semibold text-slate-900">
                                                {{ $button_text }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if (!$previewAudioUrl && $audio)
    <p class="mt-3 text-xs text-slate-500">Audio baru: {{ $audio->getClientOriginalName() }}</p>
@endif

                            <p class="mt-2 text-xs leading-relaxed text-slate-500">
                                Gambar menjadi latar belakang. Ukuran Hero tetap 228 px.
                            </p>
                        </aside>
                    </div>
                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                        <button type="button" wire:click="closeForm"
                            class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveBanner,image,audio"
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