<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('sends a password reset notification for an existing email and returns a neutral status for unknown emails', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'member@example.com']);

    Livewire::test(ForgotPassword::class)
        ->set('email', 'member@example.com')
        ->call('sendResetLink')
        ->assertHasNoErrors()
        ->assertSet('statusMessage', 'If an account exists for that email address, a password reset link has been sent.');

    Notification::assertSentTo($user, ResetPasswordNotification::class);

    Livewire::test(ForgotPassword::class)
        ->set('email', 'nobody@example.com')
        ->call('sendResetLink')
        ->assertHasNoErrors()
        ->assertSet('statusMessage', 'If an account exists for that email address, a password reset link has been sent.');
});

it('resets the password using a valid reset token', function () {
    $user = User::factory()->create([
        'email' => 'reset@example.com',
        'password' => 'old-password-123',
    ]);

    $token = Password::broker()->createToken($user);

    Livewire::test(ResetPassword::class, ['token' => $token])
        ->set('email', 'reset@example.com')
        ->set('password', 'brand-new-pass-456')
        ->set('password_confirmation', 'brand-new-pass-456')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('brand-new-pass-456', $user->refresh()->password))->toBeTrue();
});
