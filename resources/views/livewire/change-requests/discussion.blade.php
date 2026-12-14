<div wire:poll.30s.visible aria-label="Diskusi RFC, diperbarui otomatis setiap 30 detik">
    @if (filled($statusMessage))
        <x-ui.alert tone="success" class="mb-4">{{ $statusMessage }}</x-ui.alert>
    @endif

    @if ($hasMore)
        <div class="mb-4 flex justify-center">
            <x-ui.button type="button" variant="secondary" size="sm" wire:click="loadMore"
                wire:loading.attr="disabled" wire:target="loadMore">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                </svg>
                <span wire:loading.remove wire:target="loadMore">Muat komentar sebelumnya</span>
                <span wire:loading wire:target="loadMore">Memuat...</span>
            </x-ui.button>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-100 bg-gradient-to-b from-slate-50/80 to-white p-3 sm:p-4">
        @php
            $previousDate = null;
            $previousAuthorId = null;
            $todayKey = now('Asia/Jakarta')->toDateString();
            $yesterdayKey = now('Asia/Jakarta')->subDay()->toDateString();
        @endphp

        <ol role="log" aria-label="Riwayat komentar diskusi RFC" class="flex flex-col">
            @forelse ($comments as $comment)
                @php
                    $author = $comment->user;
                    $authorName = $author?->name ?? 'Pengguna';
                    $initials = collect(explode(' ', trim($authorName)))
                        ->filter()
                        ->take(2)
                        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
                        ->implode('');
                    $roleLabel = $author?->hasRole('Change Manager')
                        ? 'Change Manager'
                        : ($author?->hasRole('Tim Rilis') ? 'Tim Rilis' : 'Pemohon');
                    $avatarTone = match ($roleLabel) {
                        'Change Manager' => 'bg-gradient-to-br from-blue-600 to-sky-500',
                        'Tim Rilis' => 'bg-gradient-to-br from-emerald-600 to-teal-500',
                        default => 'bg-gradient-to-br from-slate-600 to-slate-800',
                    };
                    $createdAt = $comment->created_at?->copy()->timezone('Asia/Jakarta');
                    $absoluteTime = $createdAt?->locale('id')->translatedFormat('d M Y, H:i').' WIB';
                    $isOwn = $comment->user_id === auth()->id();
                    $dateKey = $createdAt?->toDateString();
                    $showsDate = $dateKey !== null && $dateKey !== $previousDate;
                    $dateLabel = match (true) {
                        $dateKey === $todayKey => 'Hari ini',
                        $dateKey === $yesterdayKey => 'Kemarin',
                        default => $createdAt?->locale('id')->translatedFormat('d M Y') ?? '',
                    };
                    $showsHeader = ! $isOwn && ($showsDate || $previousAuthorId !== $comment->user_id);
                    $previousDate = $dateKey;
                    $previousAuthorId = $comment->user_id;
                @endphp

                <li wire:key="discussion-comment-{{ $comment->id }}"
                    @class([
                        'mt-4 first:mt-0' => $showsDate || $showsHeader,
                        'mt-1.5' => ! $showsDate && ! $showsHeader,
                    ])>
                    @if ($showsDate)
                        <div class="mb-3 flex items-center gap-3">
                            <span class="h-px flex-1 bg-slate-200/70" aria-hidden="true"></span>
                            <span
                                class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-slate-500 ring-1 ring-slate-200">
                                {{ $dateLabel }}
                            </span>
                            <span class="h-px flex-1 bg-slate-200/70" aria-hidden="true"></span>
                        </div>
                    @endif

                    <div @class(['flex gap-2.5', 'justify-end' => $isOwn])>
                        @unless ($isOwn)
                            @if ($showsHeader)
                                <span
                                    class="grid h-9 w-9 shrink-0 place-items-center self-start rounded-full text-xs font-bold text-white shadow-sm ring-2 ring-white {{ $avatarTone }}"
                                    aria-hidden="true">
                                    {{ $initials }}
                                </span>
                            @else
                                <span class="w-9 shrink-0" aria-hidden="true"></span>
                            @endif
                        @endunless

                        <div @class([
                            'flex min-w-0 max-w-[85%] flex-col sm:max-w-[75%]',
                            'items-end' => $isOwn,
                            'items-start' => ! $isOwn,
                        ])>
                            @if ($showsHeader)
                                <div class="mb-1.5 flex flex-wrap items-center gap-1.5 px-1">
                                    <span class="text-xs font-semibold text-slate-800">{{ $authorName }}</span>
                                    <span
                                        class="rounded-full bg-white px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500 ring-1 ring-slate-200">
                                        {{ $roleLabel }}
                                    </span>
                                </div>
                            @endif

                            <div @class([
                                'max-w-full rounded-2xl px-4 py-2.5 text-sm leading-relaxed shadow-sm',
                                'rounded-tl-md border border-slate-200 bg-white text-slate-700' => ! $isOwn && ! $comment->is_internal,
                                'rounded-tl-md border border-amber-200 bg-amber-50 text-amber-900' => ! $isOwn && $comment->is_internal,
                                'rounded-tr-md bg-blue-600 text-white shadow-blue-500/20' => $isOwn && ! $comment->is_internal,
                                'rounded-tr-md border border-amber-300 bg-amber-50 text-amber-900' => $isOwn && $comment->is_internal,
                            ])>
                                @if ($comment->is_internal)
                                    <span
                                        class="mb-1 inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700">
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                        </svg>
                                        Internal
                                    </span>
                                @endif

                                <p class="whitespace-pre-wrap break-words">{{ $comment->comment }}</p>
                            </div>

                            @if ($createdAt)
                                <time class="mt-1 px-1 text-[11px] text-slate-400"
                                    datetime="{{ $createdAt->toIso8601String() }}"
                                    title="{{ $absoluteTime }}">{{ $createdAt->diffForHumans() }}</time>
                            @endif
                        </div>
                    </div>
                </li>
            @empty
                <li>
                    <div
                        class="flex flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-slate-200 bg-white px-6 py-10 text-center">
                        <span
                            class="grid h-11 w-11 place-items-center rounded-full bg-slate-50 text-slate-400 ring-1 ring-slate-200">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"
                                    d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                            </svg>
                        </span>
                        <p class="text-sm font-semibold text-slate-600">Belum ada komentar.</p>
                        <p class="max-w-xs text-xs leading-relaxed text-slate-400">
                            Percakapan akan tampil di sini setelah pesan pertama dikirim.
                        </p>
                    </div>
                </li>
            @endforelse
        </ol>
    </div>

    @if ($this->canWrite())
        <form wire:submit="submit" class="mt-5">
            <div
                class="rounded-2xl border border-slate-200 bg-white p-2 shadow-sm transition focus-within:border-blue-400 focus-within:ring-4 focus-within:ring-blue-100">
                <label for="discussion-body" class="sr-only">Komentar</label>
                <textarea id="discussion-body" rows="3" maxlength="1000" wire:model.live.debounce.500ms="body"
                    class="block w-full resize-none rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm text-slate-700 placeholder:text-slate-400 focus:outline-none"
                    placeholder="Tulis pesan atau catatan diskusi..."></textarea>

                <div class="flex flex-wrap items-center justify-between gap-2 px-1 pb-0.5 pt-1.5">
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($this->canWriteInternal())
                            <label class="cursor-pointer select-none">
                                <input type="checkbox" wire:model="internal" class="peer sr-only">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-500 transition hover:bg-slate-50 peer-checked:border-amber-300 peer-checked:bg-amber-50 peer-checked:text-amber-700 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-300">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                    </svg>
                                    Catatan internal
                                </span>
                            </label>
                        @endif

                        <span class="text-[11px] text-slate-400">{{ mb_strlen($body) }}/1000</span>
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                        class="inline-flex items-center gap-2 rounded-full bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm shadow-blue-500/20 transition hover:bg-blue-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                        <span wire:loading.remove wire:target="submit">Kirim</span>
                        <span wire:loading wire:target="submit">Mengirim...</span>
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                    </button>
                </div>
            </div>

            @error('body')
                <p class="mt-2 px-1 text-xs font-medium text-rose-700" role="alert">{{ $message }}</p>
            @enderror
        </form>
    @else
        <div
            class="mt-5 flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-center text-xs font-medium text-slate-500">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
            </svg>
            <span>{{ $this->writeDeniedReason() }}</span>
        </div>
    @endif
</div>
