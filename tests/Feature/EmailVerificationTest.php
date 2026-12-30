<?php

use App\Livewire\Account\Settings;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('allows unverified users to access the dashboard when email verification is not required', function () {
    config()->set('reclamnet.require_email_verification', false);

    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk();
});

it('redirects unverified users to the verification notice when required and grants access after verifying', function () {
    config()->set('reclamnet.require_email_verification', true);

    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee($user->email);

    $this->actingAs($user)
        ->get(route('account.settings'))
        ->assertOk();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ],
    );

    $this->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect(route('home'))
        ->assertSessionHas('status');

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk();
});

it('redirects newly registered users to the verification notice when verification is required', function () {
    Notification::fake();
    config()->set('reclamnet.require_email_verification', true);

    Livewire::test(Register::class)
        ->set('name', 'Amina Traore')
        ->set('email', 'amina@example.com')
        ->set('password', 'secret-pass-123')
        ->set('password_confirmation', 'secret-pass-123')
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'amina@example.com')->firstOrFail();

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('resends the verification email from the verification notice endpoint', function () {
    Notification::fake();
    config()->set('reclamnet.require_email_verification', true);

    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->withHeader('Referer', 'https://evil.example/phish')
        ->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('status');

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('rate limits registration attempts from the same IP after 5 attempts', function () {
    Notification::fake();
    config()->set('reclamnet.require_email_verification', false);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        Livewire::test(Register::class)
            ->set('name', "User {$attempt}")
            ->set('email', "user{$attempt}@example.com")
            ->set('password', 'secret-pass-123')
            ->set('password_confirmation', 'secret-pass-123')
            ->call('register')
            ->assertHasNoErrors();

        Auth::logout();
    }

    Livewire::test(Register::class)
        ->set('name', 'Blocked User')
        ->set('email', 'user6@example.com')
        ->set('password', 'secret-pass-123')
        ->set('password_confirmation', 'secret-pass-123')
        ->call('register')
        ->assertHasErrors('email');

    expect(User::where('email', 'user6@example.com')->exists())->toBeFalse();
});

it('clears email_verified_at and sends a VerifyEmail notification when changing email in settings', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'old@example.com',
        'password' => 'secret-pass-123',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user);

    Livewire::test(Settings::class)
        ->set('email', 'new@example.com')
        ->set('profileCurrentPassword', 'secret-pass-123')
        ->call('updateProfile')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->email)->toBe('new@example.com')
        ->and($user->email_verified_at)->toBeNull();

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('allows resending verification email from account settings with rate limiting', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $this->actingAs($user);

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        Livewire::test(Settings::class)
            ->call('resendVerificationEmail')
            ->assertHasNoErrors()
            ->assertSet('profileStatus', 'A new verification link has been sent to your email address.');
    }

    Notification::assertSentToTimes($user, VerifyEmail::class, 3);

    Livewire::test(Settings::class)
        ->call('resendVerificationEmail')
        ->assertHasErrors('email');
});
