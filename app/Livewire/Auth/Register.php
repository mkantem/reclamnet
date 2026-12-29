<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\CurrentHousehold;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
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

        Auth::login($user);
        app(CurrentHousehold::class)->ensureForUser($user);
        Session::regenerate();

        $this->redirectRoute('home');
    }

    public function render(): View
    {
        return view('livewire.auth.register')->layout('components.layouts.guest', ['title' => 'Create account — Connection record']);
    }
}
