<div class="space-y-6" x-data="{ tab: 'profil' }">

    <x-ui.page-header eyebrow="Akun" title="Profil Saya"
        description="Informasi akun dan pengaturan keamanan Anda." icon-tone="navy">
        <x-slot:icon>
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                    d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
        </x-slot:icon>
    </x-ui.page-header>

    @if ($user->must_change_password)
        <x-ui.alert tone="warning">
            Anda harus mengganti kata sandi sementara terlebih dahulu. Buka tab Keamanan untuk membuat kata sandi baru.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">

        {{-- Kartu identitas --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            <x-user-avatar :name="$user->name" class="mx-auto h-20 w-20 text-xl" />

            <h2 class="mt-4 text-lg font-bold text-slate-800">{{ $user->name }}</h2>
            <p class="text-sm text-slate-500">{{ $user->position ?? 'Pemohon' }}</p>

            <div class="mt-3 flex flex-wrap justify-center gap-1.5">
                @foreach ($roles as $role)
                    <span
                        class="rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-semibold text-blue-700">{{ $role }}</span>
                @endforeach
            </div>

            <dl class="mt-6 space-y-3 border-t border-slate-100 pt-5 text-left">
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Email</dt>
                    <dd class="truncate text-sm font-medium text-slate-700">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wide text-slate-400">NIP</dt>
                    <dd class="text-sm font-medium text-slate-700">{{ $user->nip ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wide text-slate-400">OPD</dt>
                    <dd class="text-sm font-medium text-slate-700">{{ $user->opd->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Status Akun</dt>
                    <dd class="mt-1">
                        @if ($user->is_active)
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Aktif
                            </span>
                        @else
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-semibold text-rose-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Tidak Aktif
                            </span>
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Form --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
            <div class="flex gap-1 border-b border-slate-100 px-5 pt-4">
                <button type="button" x-on:click="tab = 'profil'"
                    class="border-b-2 px-4 pb-3 text-sm font-semibold transition"
                    :class="tab === 'profil' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-700'">
                    Data Pribadi
                </button>
                <button type="button" x-on:click="tab = 'keamanan'"
                    class="border-b-2 px-4 pb-3 text-sm font-semibold transition"
                    :class="tab === 'keamanan' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-700'">
                    Keamanan
                </button>
            </div>

            {{-- Data pribadi --}}
            <div x-show="tab === 'profil'" class="p-6">
                <form wire:submit="updateProfile" class="space-y-5">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-slate-700">Nama Lengkap</label>
                            <input type="text" value="{{ $user->name }}" disabled
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-slate-700">Alamat Email</label>
                            <input type="email" value="{{ $user->email }}" disabled
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-slate-700">NIP</label>
                            <input type="text" value="{{ $user->nip ?? '-' }}" disabled
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-slate-700">Jabatan</label>
                            <input type="text" value="{{ $user->position ?? '-' }}" disabled
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="phone_number" class="mb-1.5 block text-sm font-semibold text-slate-700">Nomor
                                Telepon</label>
                            <input id="phone_number" type="text" wire:model="phone_number"
                                placeholder="Contoh: 081234567890"
                                class="w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-4 focus:ring-blue-100 {{ $errors->has('phone_number') ? 'border-rose-400' : 'border-slate-200' }}">
                            @error('phone_number')
                                <span class="mt-1 block text-xs text-rose-500">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center gap-3 border-t border-slate-100 pt-5">
                        <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            Simpan Perubahan
                        </button>

                        <span x-data="{ show: false }" x-init="$wire.on('profile-updated', () => { show = true; setTimeout(() => show = false, 3000) })"
                            x-show="show" x-cloak
                            class="text-xs font-semibold text-emerald-600">Profil berhasil diperbarui.</span>
                    </div>
                </form>
            </div>

            {{-- Keamanan --}}
            <div x-show="tab === 'keamanan'" class="p-6">
                <form wire:submit="updatePassword"
                    x-data="window.passwordForm({ minLength: {{ $minPasswordLength }} })"
                    data-user-name="{{ $user->name }}" data-user-email="{{ $user->email }}"
                    x-on:input="syncFromDom()" x-on:change="syncFromDom()" class="space-y-5">
                    <div>
                        <label for="current_password" class="mb-1.5 block text-sm font-semibold text-slate-700">Kata
                            Sandi Saat Ini</label>
                        <x-password-input id="current_password" model="current_password" show="showCurrent"
                            autocomplete="current-password" x-ref="currentPassword"
                            :error="$errors->has('current_password')"
                            :describedby="$errors->has('current_password') ? 'current-password-error' : null" />
                        @error('current_password')
                            <span id="current-password-error" role="alert"
                                class="mt-1 block text-xs text-rose-500">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="min-w-0">
                            <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Kata Sandi
                                Baru</label>
                            <x-password-input id="password" model="password" show="showPassword"
                                autocomplete="new-password" x-ref="password" :error="$errors->has('password')"
                                :describedby="'password-error password-strength password-requirements-summary'" />

                            <div class="mt-2 min-h-[1.75rem]" data-password-meter>
                                <div x-show="strengthVisible" x-cloak>
                                    <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
                                        <span class="h-1 rounded-full transition-colors duration-200"
                                            :class="segmentClass(1)"></span>
                                        <span class="h-1 rounded-full transition-colors duration-200"
                                            :class="segmentClass(2)"></span>
                                        <span class="h-1 rounded-full transition-colors duration-200"
                                            :class="segmentClass(3)"></span>
                                        <span class="h-1 rounded-full transition-colors duration-200"
                                            :class="segmentClass(4)"></span>
                                    </div>
                                    <p id="password-strength" aria-live="polite"
                                        class="mt-1.5 text-[11px] font-medium text-slate-400"
                                        :class="strength.labelClass" x-text="strength.label"></p>
                                </div>
                            </div>
                            <p class="mt-1 text-[11px] leading-relaxed text-slate-500">Meter ini hanya saran. Yang wajib: minimal {{ $minPasswordLength }} karakter dan berbeda dari kata sandi saat ini.
                            </p>

                            @error('password')
                                <span id="password-error" role="alert"
                                    class="mt-1 block text-xs text-rose-500">{{ $message }}</span>
                            @enderror

                            <ul class="mt-3 space-y-1.5" aria-label="Syarat kata sandi baru">
                                <li class="flex items-start gap-2 text-xs transition-colors duration-150"
                                    :class="requirements.minLength ? 'text-emerald-700' : 'text-slate-600'">
                                    <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center">
                                        <svg x-show="requirements.minLength" x-cloak class="h-4 w-4 text-emerald-500"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                        <svg x-show="!requirements.minLength" class="h-4 w-4 text-slate-300"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                        </svg>
                                    </span>
                                    <span>
                                        Minimal {{ $minPasswordLength }} karakter
                                        <span
                                            class="ml-1 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-600">Wajib</span>
                                    </span>
                                </li>
                                <li class="flex items-start gap-2 text-xs transition-colors duration-150"
                                    :class="requirements.mixedCase ? 'text-emerald-700' : 'text-slate-600'">
                                    <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center">
                                        <svg x-show="requirements.mixedCase" x-cloak class="h-4 w-4 text-emerald-500"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                        <svg x-show="!requirements.mixedCase" class="h-4 w-4 text-slate-300"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                        </svg>
                                    </span>
                                    <span>
                                        Mengandung huruf besar dan huruf kecil
                                        <span
                                            class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">disarankan</span>
                                    </span>
                                </li>
                                <li class="flex items-start gap-2 text-xs transition-colors duration-150"
                                    :class="requirements.number ? 'text-emerald-700' : 'text-slate-600'">
                                    <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center">
                                        <svg x-show="requirements.number" x-cloak class="h-4 w-4 text-emerald-500"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                        <svg x-show="!requirements.number" class="h-4 w-4 text-slate-300"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                        </svg>
                                    </span>
                                    <span>
                                        Mengandung angka
                                        <span
                                            class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">disarankan</span>
                                    </span>
                                </li>
                                <li class="flex items-start gap-2 text-xs transition-colors duration-150"
                                    :class="requirements.symbol ? 'text-emerald-700' : 'text-slate-600'">
                                    <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center">
                                        <svg x-show="requirements.symbol" x-cloak class="h-4 w-4 text-emerald-500"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                        <svg x-show="!requirements.symbol" class="h-4 w-4 text-slate-300"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                        </svg>
                                    </span>
                                    <span>
                                        Mengandung simbol
                                        <span
                                            class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">disarankan</span>
                                    </span>
                                </li>
                                <li class="flex items-start gap-2 text-xs transition-all duration-150"
                                    :class="[
                                        confirmation.length > 0 ? '' : 'invisible',
                                        requirements.confirmation ? 'text-emerald-700' : 'text-slate-600',
                                    ]"
                                    :aria-hidden="confirmation.length === 0 ? 'true' : 'false'">
                                    <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center">
                                        <svg x-show="requirements.confirmation" x-cloak
                                            class="h-4 w-4 text-emerald-500" fill="none" viewBox="0 0 24 24"
                                            stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M5 13l4 4L19 7" />
                                        </svg>
                                        <svg x-show="!requirements.confirmation" class="h-4 w-4 text-slate-300"
                                            fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                            aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                        </svg>
                                    </span>
                                    <span>Konfirmasi sama dengan kata sandi baru</span>
                                </li>
                            </ul>
                            <p id="password-requirements-summary" class="sr-only" aria-live="polite"
                                x-text="requirementSummary">Syarat minimal {{ $minPasswordLength }} karakter belum
                                terpenuhi.</p>
                        </div>
                        <div class="min-w-0">
                            <label for="password_confirmation"
                                class="mb-1.5 block text-sm font-semibold text-slate-700">Konfirmasi Kata Sandi</label>
                            <x-password-input id="password_confirmation" model="password_confirmation"
                                show="showConfirmation" autocomplete="new-password" x-ref="passwordConfirmation"
                                :error="$errors->has('password_confirmation')"
                                :describedby="$errors->has('password_confirmation') ? 'password-confirmation-error' : null" />
                            @error('password_confirmation')
                                <span id="password-confirmation-error" role="alert"
                                    class="mt-1 block text-xs text-rose-500">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="flex items-center gap-3 border-t border-slate-100 pt-5">
                        <button type="submit" :disabled="! canSubmit"
                            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-slate-900">
                            Perbarui Kata Sandi
                        </button>

                        <span x-data="{ show: false }" x-init="$wire.on('password-updated', () => { show = true; setTimeout(() => show = false, 3000) })"
                            x-show="show" x-cloak
                            class="text-xs font-semibold text-emerald-600">Kata sandi berhasil diubah.</span>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>
