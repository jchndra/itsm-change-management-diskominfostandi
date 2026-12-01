<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

trait ConfirmsActorPassword
{
    public string $confirmPassword = '';

    protected function confirmActorPassword(): bool
    {
        $actor = auth()->user();

        if (! $actor) {
            return false;
        }

        $key = 'confirm-password|'.$actor->id.'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('confirmPassword', 'Terlalu banyak percobaan. Silakan coba lagi nanti.');

            return false;
        }

        if (! Hash::check($this->confirmPassword, $actor->password)) {
            RateLimiter::hit($key);

            activity('account')
                ->causedBy($actor)
                ->withProperties(['event' => 'reauth_failed', 'ip' => request()->ip()])
                ->log("{$actor->name} gagal konfirmasi password.");

            $this->addError('confirmPassword', 'Kata sandi yang Anda masukkan salah.');

            $this->confirmPassword = '';

            return false;
        }

        RateLimiter::clear($key);
        $this->confirmPassword = '';

        return true;
    }

    public function clearConfirmPassword(): void
    {
        $this->confirmPassword = '';
    }
}
