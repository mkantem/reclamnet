<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\CurrentHousehold;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register(): void
    {
        $throttleKey = 'register|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('Too many registration attempts. Try again in :seconds seconds.', ['seconds' => $seconds]),
            ]);
        }

        RateLimiter::hit($throttleKey, 600);

        $this->name = trim($this->name);
        $this->email = Str::lower(trim($this->email));

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $locale = in_array(app()->getLocale(), User::LOCALES, true) ? app()->getLocale() : 'en';

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'locale' => $locale,
        ]);

        event(new Registered($user));

        Auth::login($user);
        app(CurrentHousehold::class)->ensureForUser($user);
        Session::regenerate();

        if (config('reclamnet.require_email_verification') && ! $user->hasVerifiedEmail()) {
            $this->redirectRoute('verification.notice');

            return;
        }

        $this->redirectRoute('home');
    }

    public function render(): View
    {
        return view('livewire.auth.register')->layout('components.layouts.guest', ['title' => __('Create account').' — ReclamNet']);
    }
}
