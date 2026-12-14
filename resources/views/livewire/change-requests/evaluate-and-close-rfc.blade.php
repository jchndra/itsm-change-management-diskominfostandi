@php
    $implementation = $rfc->implementation;
    $implementationEvidences = $rfc->evidences->where('evidence_type', 'implementation')->values();
@endphp

<x-rfc.action-page :back-href="route('change-requests.show', $rfc->id)" back-label="Kembali ke detail RFC"
    eyebrow="Aksi RFC" title="Evaluasi & Tutup RFC"
    :description="'Evaluasi implementasi dan penutupan untuk '.$rfc->displayIdentifier()" width="4xl">
    <x-slot:actions>
        <x-status-badge :status="$rfc->status" :tone="$rfc->displayStatusTone()" :label="$rfc->displayStatusLabel()" />
    </x-slot:actions>

    @error('status')
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
            {{ $message }}</div>
    @enderror

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="mb-4 border-b border-slate-100 pb-2 text-lg font-bold text-slate-800">Ringkasan Hasil Implementasi</h2>

        @if ($implementation)
            @include('livewire.change-requests.partials.implementation-summary', [
                'implementation' => $implementation,
                'evidences' => $implementationEvidences,
            ])
        @else
            <p class="text-sm text-slate-500">RFC ini belum memiliki catatan implementasi.</p>
        @endif
    </div>

    <form wire:submit="save"
        class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div>
            <label for="notes" class="mb-1 block text-sm font-semibold text-slate-700">
                Catatan Evaluasi & Penutupan <span class="text-red-500">*</span>
            </label>
            <textarea id="notes" wire:model="notes" rows="6" maxlength="1000"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
                placeholder="Tuliskan penilaian terhadap hasil implementasi, pengujian, bukti, tindak lanjut, serta keterangan penutupan RFC..."></textarea>
            <p class="mt-1 text-xs text-slate-500">Minimal 20 karakter, maksimal 1.000 karakter.</p>
            @error('notes')
                <span class="mt-1 block text-xs text-rose-500">{{ $message }}</span>
            @enderror
        </div>

        <label for="confirmed" class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4">
            <input id="confirmed" type="checkbox" wire:model="confirmed"
                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <span class="text-sm text-slate-700">Saya menyatakan RFC ini siap dievaluasi dan ditutup</span>
        </label>
        @error('confirmed')
            <span class="block text-xs text-rose-500">{{ $message }}</span>
        @enderror

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('change-requests.show', $rfc->id) }}" wire:navigate
                class="rounded-lg bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-200">
                Batal
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="save"
                class="rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">
                <span wire:loading.remove wire:target="save">Simpan & Tutup RFC</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </form>
</x-rfc.action-page>
