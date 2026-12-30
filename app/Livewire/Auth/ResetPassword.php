<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class ResetPassword extends Component
{
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function resetPassword(): void
    {
        $this->email = Str::lower(trim($this->email));

        $data = $this->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)],
        ]);

        $ip = (string) request()->ip();
        $throttleKey = 'password-reset-submit|'.Str::transliterate(Str::lower($data['email']).'|'.$ip);
        $ipThrottleKey = 'password-reset-submit-ip|'.$ip;

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 20)) {
            $seconds = max(
                RateLimiter::availableIn($throttleKey),
                RateLimiter::availableIn($ipThrottleKey),
            );

            throw ValidationException::withMessages([
                'email' => "Too many password reset attempts. Try again in {$seconds} seconds.",
            ]);
        }

        $status = Password::reset(
            [
                'token' => $data['token'],
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $this->password_confirmation,
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))
                        ->table(config('session.table', 'sessions'))
                        ->where('user_id', $user->id)
                        ->delete();
                }

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($ipThrottleKey, 60);

            $message = in_array($status, [Password::INVALID_USER, Password::INVALID_TOKEN], true)
                ? __('This password reset link is invalid or has expired.')
                : __($status);

            throw ValidationException::withMessages([
                'email' => $message,
            ]);
        }

        RateLimiter::clear($throttleKey);

        session()->flash('status', 'Your password has been reset. You can now log in.');

        $this->redirectRoute('login');
    }

    public function render(): View
    {
        return view('livewire.auth.reset-password')
            ->layout('components.layouts.guest', ['title' => __('Set new password').' — ReclamNet']);
    }
}
