<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class ForgotPassword extends Component
{
    public string $email = '';

    public string $statusMessage = '';

    public function sendResetLink(): void
    {
        $data = $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $throttleKey = 'password-reset|'.Str::transliterate(Str::lower($data['email']).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many reset requests. Try again in {$seconds} seconds.",
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        Password::sendResetLink(['email' => $data['email']]);

        $this->statusMessage = 'If an account exists for that email address, a password reset link has been sent.';
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password')
            ->layout('components.layouts.guest', ['title' => 'Reset password — Connection record']);
    }
}
