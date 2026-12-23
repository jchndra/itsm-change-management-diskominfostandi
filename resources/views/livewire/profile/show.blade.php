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

    @if (session('warning') && ! ($user->must_change_password && session('warning') === 'Anda harus mengganti kata sandi sementara terlebih dahulu.'))
        <x-ui.alert tone="warning">
            <span class="font-medium">{{ session('warning') }}</span>
        </x-ui.alert>
    @endif

    @if (session('profile_photo_status'))
        <x-ui.alert tone="success">
            <span class="font-medium">{{ session('profile_photo_status') }}</span>
        </x-ui.alert>
    @endif

    @if ($user->must_change_password)
        <x-ui.alert tone="warning">
            Anda harus mengganti kata sandi sementara terlebih dahulu. Buka tab Keamanan untuk membuat kata sandi baru.
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">

        {{-- Kartu identitas --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            <div class="relative mx-auto h-20 w-20"
                x-data="{ photoMenuOpen: false, photoUploading: false }"
                x-on:click.outside="photoMenuOpen = false"
                x-on:keydown.escape.window="if (photoMenuOpen) { photoMenuOpen = false; $nextTick(() => $refs.photoTrigger?.focus()) }"
                x-on:livewire-upload-start.window="if ($event.detail && $event.detail.property === 'profile_photo') photoUploading = true"
                x-on:livewire-upload-finish.window="if ($event.detail && $event.detail.property === 'profile_photo') photoUploading = false"
                x-on:livewire-upload-error.window="if ($event.detail && $event.detail.property === 'profile_photo') photoUploading = false"
                x-on:livewire-upload-cancel.window="if ($event.detail && $event.detail.property === 'profile_photo') photoUploading = false"
                x-on:profile-photo-failed.window="$refs.photoInput.value = ''">
                <button type="button" x-ref="photoTrigger"
                    x-on:click="photoMenuOpen = !photoMenuOpen; if (photoMenuOpen) { $nextTick(() => $refs.photoMenu?.querySelector('button')?.focus()) }"
                    x-bind:aria-expanded="photoMenuOpen.toString()" aria-haspopup="menu"
                    aria-controls="profile-photo-menu" aria-label="Ganti atau hapus foto profil"
                    class="group relative block h-20 w-20 rounded-full focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
                    <x-user-avatar :user="$user" :name="$user->name" class="h-20 w-20 text-xl" />
                    <span
                        class="pointer-events-none absolute bottom-0 right-0 grid h-7 w-7 place-items-center rounded-full bg-blue-600 text-white ring-2 ring-white transition group-hover:bg-blue-700">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                        </svg>
                    </span>
                    <span x-show="photoUploading" x-cloak
                        class="absolute inset-0 grid place-items-center rounded-full bg-slate-900/60 text-white">
                        <svg class="h-6 w-6 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-30" cx="12" cy="12" r="9" stroke="currentColor"
                                stroke-width="3"></circle>
                            <path class="opacity-90" fill="currentColor" d="M21 12a9 9 0 0 0-9-9v3a6 6 0 0 1 6 6h3Z"></path>
                        </svg>
                    </span>
                </button>

                <div x-ref="photoMenu" x-show="photoMenuOpen" x-cloak x-transition.origin.top.center
                    id="profile-photo-menu" role="menu" aria-label="Opsi foto profil"
                    class="absolute left-1/2 z-30 mt-2 w-48 -translate-x-1/2 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-xl shadow-slate-900/10">
                    <button type="button" role="menuitem" x-on:click="$refs.photoInput.click()"
                        x-bind:disabled="photoUploading"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                        </svg>
                        Ganti Foto
                    </button>
                    <button type="button" role="menuitem" wire:click="removeProfilePhoto"
                        wire:loading.attr="disabled" wire:target="removeProfilePhoto"
                        x-bind:disabled="photoUploading"
                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-50">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                        </svg>
                        Hapus Foto
                        <span wire:loading wire:target="removeProfilePhoto"
                            class="ml-auto inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>
                    </button>
                </div>

                <input x-ref="photoInput" id="profile_photo_input" type="file" wire:model="profile_photo"
                    accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" class="sr-only"
                    aria-label="Pilih foto profil" x-on:change="photoMenuOpen = false"
                    x-on:livewire-upload-error="$refs.photoInput.value = ''">
            </div>

            @error('profile_photo')
                <p role="alert" class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-600">
                    {{ $message }}</p>
            @enderror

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
