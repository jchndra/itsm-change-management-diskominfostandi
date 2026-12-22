<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.app')]
class Profile extends Component
{
    #[Validate('nullable|string|max:20')]
    public string $phone_number = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->phone_number = (string) ($user->phone_number ?? '');
    }

    public function updateProfile(): void
    {
        $this->validateOnly('phone_number');

        /** @var User $user */
        $user = Auth::user();

        $user->update(['phone_number' => $this->phone_number ?: null]);

        $this->dispatch('profile-updated');
    }

    public function updatePassword(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $throttleKey = 'profile-password-update|'.$user->id;
        $minPasswordLength = (int) config('account.password_min_length', 12);

        try {
            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Terlalu banyak percobaan. Coba lagi beberapa saat lagi.',
                ]);
            }

            RateLimiter::hit($throttleKey, 60);

            $this->validate(
                [
                    'current_password' => ['required', 'string'],
                    'password' => ['required', 'string', 'min:'.$minPasswordLength, 'confirmed'],
                    'password_confirmation' => ['required', 'string'],
                ],
                [
                    'current_password.required' => 'Kata sandi saat ini wajib diisi.',
                    'current_password.string' => 'Kata sandi saat ini harus berupa teks.',
                    'password.required' => 'Kata sandi baru wajib diisi.',
                    'password.string' => 'Kata sandi baru harus berupa teks.',
                    'password.min' => 'Kata sandi baru minimal '.$minPasswordLength.' karakter.',
                    'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
                    'password_confirmation.required' => 'Konfirmasi kata sandi wajib diisi.',
                    'password_confirmation.string' => 'Konfirmasi kata sandi harus berupa teks.',
                ]
            );

            if (! Hash::check($this->current_password, $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Kata sandi saat ini salah.',
                ]);
            }

            if (Hash::check($this->password, $user->password)) {
                throw ValidationException::withMessages([
                    'password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
                ]);
            }

            $user->update([
                'password' => $this->password,
                'must_change_password' => false,
            ]);

            RateLimiter::clear($throttleKey);

            activity('account')
                ->performedOn($user)
                ->causedBy($user)
                ->withProperties([
                    'event' => 'password_changed',
                    'ip' => request()->ip(),
                ])
                ->log('Kata sandi diganti.');

            $this->dispatch('password-updated');
        } finally {
            $this->reset('current_password', 'password', 'password_confirmation');
            $this->dispatch('password-form-reset');
        }
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('livewire.profile.show', [
            'user' => $user->loadMissing('opd'),
            'roles' => $user->getRoleNames(),
            'minPasswordLength' => (int) config('account.password_min_length', 12),
        ])->title('Profil Saya');
    }
}
