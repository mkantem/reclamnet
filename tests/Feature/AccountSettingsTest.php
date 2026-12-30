<?php

use App\Livewire\Account\Settings;
use App\Models\Evidence;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('redirects guests away from account settings', function () {
    $this->get(route('account.settings'))->assertRedirect(route('login'));
});

it('updates personal profile and enforces unique email', function () {
    $other = User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'old@example.com',
        'password' => 'secret-pass-123',
        'email_verified_at' => now(),
    ]);

    DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->insert([
        'email' => 'old@example.com',
        'token' => 'stale-token',
        'created_at' => now(),
    ]);

    $this->actingAs($user);

    Livewire::test(Settings::class)
        ->set('name', 'Updated Name')
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($user->refresh()->name)->toBe('Updated Name')
        ->and($user->email)->toBe('old@example.com')
        ->and($user->email_verified_at)->not->toBeNull();

    Livewire::test(Settings::class)
        ->set('email', 'amina@example.com')
        ->call('updateProfile')
        ->assertHasErrors('profileCurrentPassword');

    expect($user->refresh()->email)->toBe('old@example.com');

    Livewire::test(Settings::class)
        ->set('email', $other->email)
        ->set('profileCurrentPassword', 'secret-pass-123')
        ->call('updateProfile')
        ->assertHasErrors('email');

    Livewire::test(Settings::class)
        ->set('name', 'Amina Traore')
        ->set('email', 'AMINA@EXAMPLE.COM')
        ->set('profileCurrentPassword', 'secret-pass-123')
        ->call('updateProfile')
        ->assertHasNoErrors()
        ->assertSet('profileCurrentPassword', '');

    $user->refresh();

    expect($user->name)->toBe('Amina Traore')
        ->and($user->email)->toBe('amina@example.com')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->initials())->toBe('AT')
        ->and(DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', 'old@example.com')->exists())->toBeFalse();
});

it('updates household contact details without affecting another user', function () {
    $otherUser = User::factory()->create();
    $otherHousehold = Household::create([
        'user_id' => $otherUser->id,
        'name' => 'Other Home',
        'time_zone' => 'UTC',
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Settings::class)
        ->set('householdName', 'Bamako Residence')
        ->set('householdTimeZone', 'Africa/Bamako')
        ->set('householdPhone', '+223 70 11 22 33')
        ->set('householdAddress', 'ACI 2000, Bamako')
        ->call('updateHousehold')
        ->assertHasNoErrors();

    $household = Household::where('user_id', $user->id)->firstOrFail();

    expect($household->name)->toBe('Bamako Residence')
        ->and($household->time_zone)->toBe('Africa/Bamako')
        ->and($household->phone)->toBe('+223 70 11 22 33')
        ->and($household->address)->toBe('ACI 2000, Bamako')
        ->and($otherHousehold->refresh()->name)->toBe('Other Home');
});

it('persists theme and density preferences and renders them on the HTML root', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(Settings::class)
        ->call('setTab', 'appearance')
        ->call('setThemePreference', 'dark')
        ->assertDispatched('appearance-updated', theme: 'dark', density: 'comfortable')
        ->call('setUiDensity', 'compact')
        ->assertDispatched('appearance-updated', theme: 'dark', density: 'compact');

    $user->refresh();

    expect($user->theme_preference)->toBe('dark')
        ->and($user->ui_density)->toBe('compact');

    $this->get(route('account.settings'))
        ->assertOk()
        ->assertSee('data-user-theme="dark"', false)
        ->assertSee('data-density="compact"', false);

    Livewire::test(Settings::class)
        ->call('setTab', 'appearance')
        ->call('setLocale', 'fr')
        ->assertRedirect(route('account.settings', ['tab' => 'appearance']));

    expect($user->refresh()->locale)->toBe('fr');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Accueil')
        ->assertSee('Fournisseurs')
        ->assertSee('Réclamations');
});

it('validates current password before updating password', function () {
    $user = User::factory()->create(['password' => 'old-secret-123']);
    $this->actingAs($user);

    Livewire::test(Settings::class)
        ->set('currentPassword', 'wrong-password')
        ->set('newPassword', 'new-secret-456')
        ->set('newPassword_confirmation', 'new-secret-456')
        ->call('updatePassword')
        ->assertHasErrors('currentPassword');

    expect(Hash::check('old-secret-123', $user->refresh()->password))->toBeTrue();

    Livewire::test(Settings::class)
        ->set('currentPassword', 'old-secret-123')
        ->set('newPassword', 'new-secret-456')
        ->set('newPassword_confirmation', 'new-secret-456')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertSet('currentPassword', '')
        ->assertSet('newPassword', '');

    expect(Hash::check('new-secret-456', $user->refresh()->password))->toBeTrue();
});

it('rotates remember token and revokes other database sessions when updating password', function () {
    config()->set('session.driver', 'database');

    $user = User::factory()->create([
        'password' => 'old-secret-123',
        'remember_token' => 'initial-remember-token',
    ]);
    $otherUser = User::factory()->create();
    $this->actingAs($user);

    DB::table('sessions')->insert([
        [
            'id' => 'other-device-session',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'Safari/17 iPhone',
            'payload' => 'other',
            'last_activity' => now()->subMinutes(10)->timestamp,
        ],
        [
            'id' => 'different-user-session',
            'user_id' => $otherUser->id,
            'ip_address' => '10.0.0.9',
            'user_agent' => 'Firefox/120 Linux',
            'payload' => 'foreign',
            'last_activity' => now()->timestamp,
        ],
    ]);

    Livewire::test(Settings::class)
        ->set('currentPassword', 'old-secret-123')
        ->set('newPassword', 'new-secret-456')
        ->set('newPassword_confirmation', 'new-secret-456')
        ->call('updatePassword')
        ->assertHasNoErrors();

    $user->refresh();

    expect(Hash::check('new-secret-456', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('initial-remember-token')
        ->and(DB::table('sessions')->where('id', 'other-device-session')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'different-user-session')->exists())->toBeTrue();
});

it('signs out other database sessions for the current user only', function () {
    config()->set('session.driver', 'database');

    $user = User::factory()->create(['password' => 'secret-pass-123']);
    $otherUser = User::factory()->create();
    $this->actingAs($user);

    $currentSessionId = Session::getId();

    DB::table('sessions')->insert([
        [
            'id' => $currentSessionId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Chrome/120 Windows',
            'payload' => 'current',
            'last_activity' => now()->timestamp,
        ],
        [
            'id' => 'other-device-session',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'Safari/17 iPhone',
            'payload' => 'other',
            'last_activity' => now()->subMinutes(10)->timestamp,
        ],
        [
            'id' => 'different-user-session',
            'user_id' => $otherUser->id,
            'ip_address' => '10.0.0.9',
            'user_agent' => 'Firefox/120 Linux',
            'payload' => 'foreign',
            'last_activity' => now()->timestamp,
        ],
    ]);

    Livewire::test(Settings::class)
        ->set('sessionsPassword', 'secret-pass-123')
        ->call('logoutOtherSessions')
        ->assertHasNoErrors();

    expect(DB::table('sessions')->where('id', $currentSessionId)->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', 'other-device-session')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'different-user-session')->exists())->toBeTrue();
});

it('deletes the account, cascades domain records, and removes stored evidence files', function () {
    Storage::fake('evidence');
    Storage::disk('evidence')->put('outage-evidence/user-proof.txt', 'private');
    Storage::disk('evidence')->put('outage-evidence/other-proof.txt', 'keep');

    $user = User::factory()->create(['password' => 'secret-pass-123']);
    DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->insert([
        'email' => $user->email,
        'token' => 'user-reset-token',
        'created_at' => now(),
    ]);
    $household = Household::create(['user_id' => $user->id, 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov',
        'country_code' => 'ML',
        'policy' => [],
    ]);
    $subscription = Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Fibre',
        'account_reference' => 'ACC-1',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);
    $outage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => now()->subDay(),
        'status' => 'open',
        'source' => 'manual',
    ]);
    Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => 'user-proof.txt',
        'stored_name' => 'outage-evidence/user-proof.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 7,
    ]);

    $this->actingAs($user);

    Livewire::test(Settings::class)
        ->set('deletePassword', 'secret-pass-123')
        ->set('deleteConfirmation', 'delete')
        ->call('deleteAccount')
        ->assertHasErrors('deleteConfirmation');

    expect(User::whereKey($user->id)->exists())->toBeTrue();

    Livewire::test(Settings::class)
        ->set('deletePassword', 'secret-pass-123')
        ->set('deleteConfirmation', 'DELETE')
        ->call('deleteAccount')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    expect(auth()->check())->toBeFalse()
        ->and(User::whereKey($user->id)->exists())->toBeFalse()
        ->and(Household::whereKey($household->id)->exists())->toBeFalse()
        ->and(DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $user->email)->exists())->toBeFalse()
        ->and(Storage::disk('evidence')->exists('outage-evidence/user-proof.txt'))->toBeFalse()
        ->and(Storage::disk('evidence')->exists('outage-evidence/other-proof.txt'))->toBeTrue();
});
