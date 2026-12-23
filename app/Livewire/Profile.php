<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

    #[Validate('required|string|min:8|max:100')]
    public string $current_password = '';

    #[Validate('required|string|min:8|confirmed')]
    public string $password = '';

    #[Validate('required|string')]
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
        $this->validateOnly('current_password');
        $this->validateOnly('password');

        /** @var User $user */
        $user = Auth::user();

        if (! Hash::check($this->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        if (Hash::check($this->password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi baru tidak boleh sama dengan kata sandi saat ini.',
            ]);
        }

        $user->update([
            'password' => $this->password,
            'must_change_password' => false,
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('livewire.profile.show', [
            'user' => $user->loadMissing('opd'),
            'roles' => $user->getRoleNames(),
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
