<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('layouts.app')]
class Profile extends Component
{
    use WithFileUploads;

    #[Validate('nullable|string|max:20')]
    public string $phone_number = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?TemporaryUploadedFile $profile_photo = null;

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->phone_number = (string) ($user->phone_number ?? '');
    }

    public function updatedProfilePhoto(): void
    {
        $this->uploadProfilePhoto();
    }

    public function uploadProfilePhoto(): void
    {
        if (! $this->profile_photo instanceof TemporaryUploadedFile) {
            return;
        }

        $this->resetErrorBag('profile_photo');

        /** @var User|null $user */
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        try {
            app(ProfilePhotoService::class)->replace($user, $this->profile_photo);

            $this->discardTemporaryPhoto();
            session()->flash('profile_photo_status', 'Foto profil berhasil diperbarui.');
            $this->redirectRoute('profile.show');
        } catch (ValidationException $exception) {
            foreach ($exception->errors()['profile_photo'] ?? ['Foto profil tidak valid.'] as $message) {
                $this->addError('profile_photo', $message);
            }

            $this->discardTemporaryPhoto();
            $this->dispatch('profile-photo-failed');
        } catch (Throwable $exception) {
            report($exception);

            $this->addError('profile_photo', 'Gagal menyimpan foto profil. Silakan coba lagi.');
            $this->discardTemporaryPhoto();
            $this->dispatch('profile-photo-failed');
        }
    }

    public function removeProfilePhoto(): void
    {
        $this->resetErrorBag('profile_photo');

        /** @var User|null $user */
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        try {
            app(ProfilePhotoService::class)->remove($user);

            session()->flash('profile_photo_status', 'Foto profil berhasil dihapus.');
            $this->redirectRoute('profile.show');
        } catch (Throwable $exception) {
            report($exception);

            $this->addError('profile_photo', 'Gagal menghapus foto profil. Silakan coba lagi.');
        }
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

    private function discardTemporaryPhoto(): void
    {
        if ($this->profile_photo instanceof TemporaryUploadedFile) {
            try {
                $this->profile_photo->delete();
            } catch (Throwable) {
                // Abaikan kegagalan pembersihan file sementara.
            }
        }

        $this->profile_photo = null;
    }
}
