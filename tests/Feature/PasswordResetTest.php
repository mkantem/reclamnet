<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

it('normalizes email casing during password reset and revokes active database sessions', function () {
    Notification::fake();
    config()->set('session.driver', 'database');

    $user = User::factory()->create([
        'email' => 'reset-case@example.com',
        'password' => 'old-password-123',
    ]);
    $otherUser = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', '  RESET-CASE@EXAMPLE.COM  ')
        ->call('sendResetLink')
        ->assertHasNoErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class);

    DB::table('sessions')->insert([
        [
            'id' => 'reset-user-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Chrome/120 Linux',
            'payload' => 'session-data',
            'last_activity' => now()->timestamp,
        ],
        [
            'id' => 'other-user-session',
            'user_id' => $otherUser->id,
            'ip_address' => '10.0.0.9',
            'user_agent' => 'Firefox/120 Linux',
            'payload' => 'other-data',
            'last_activity' => now()->timestamp,
        ],
    ]);

    $token = Password::broker()->createToken($user);

    Livewire::test(ResetPassword::class, ['token' => $token])
        ->set('email', '  RESET-CASE@EXAMPLE.COM  ')
        ->set('password', 'brand-new-pass-456')
        ->set('password_confirmation', 'brand-new-pass-456')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('brand-new-pass-456', $user->refresh()->password))->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'reset-user-session')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'other-user-session')->exists())->toBeTrue();
});

it('returns the same neutral error message for invalid tokens and unknown emails', function () {
    $user = User::factory()->create(['email' => 'known@example.com']);

    Livewire::test(ResetPassword::class, ['token' => 'invalid-token'])
        ->set('email', $user->email)
        ->set('password', 'brand-new-pass-456')
        ->set('password_confirmation', 'brand-new-pass-456')
        ->call('resetPassword')
        ->assertHasErrors('email')
        ->assertSee('This password reset link is invalid or has expired.');

    Livewire::test(ResetPassword::class, ['token' => 'invalid-token'])
        ->set('email', 'unknown@example.com')
        ->set('password', 'brand-new-pass-456')
        ->set('password_confirmation', 'brand-new-pass-456')
        ->call('resetPassword')
        ->assertHasErrors('email')
        ->assertSee('This password reset link is invalid or has expired.');
});
