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
        $this->email = Str::lower(trim($this->email));

        $data = $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $ip = (string) request()->ip();
        $throttleKey = 'password-reset|'.Str::transliterate(Str::lower($data['email']).'|'.$ip);
        $ipThrottleKey = 'password-reset-ip|'.$ip;

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 15)) {
            $seconds = max(
                RateLimiter::availableIn($throttleKey),
                RateLimiter::availableIn($ipThrottleKey),
            );

            throw ValidationException::withMessages([
                'email' => "Too many reset requests. Try again in {$seconds} seconds.",
            ]);
        }

        RateLimiter::hit($throttleKey, 60);
        RateLimiter::hit($ipThrottleKey, 60);

        Password::sendResetLink(['email' => $data['email']]);

        $this->statusMessage = 'If an account exists for that email address, a password reset link has been sent.';
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password')
            ->layout('components.layouts.guest', ['title' => __('Reset password').' — ReclamNet']);
    }
}
