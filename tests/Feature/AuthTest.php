<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\Claim;
use App\Models\Evidence;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('redirects unauthenticated guests to login for protected routes', function (string $uri) {
    $this->get($uri)->assertRedirect(route('login'));
})->with([
    '/dashboard',
    '/providers',
    '/providers/create',
    '/subscriptions',
    '/outages',
    '/claims',
    '/claims/create',
]);

it('registers a user, creates a household, and logs them in', function () {
    Livewire::test(Register::class)
        ->set('name', 'Amina Traore')
        ->set('email', 'amina@example.com')
        ->set('password', 'secret-pass-123')
        ->set('password_confirmation', 'secret-pass-123')
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));

    $user = User::where('email', 'amina@example.com')->firstOrFail();

    expect(auth()->id())->toBe($user->id)
        ->and(Household::where('user_id', $user->id)->exists())->toBeTrue();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Amina Traore');
});

it('claims an unowned legacy household only for the first registered user', function () {
    $legacy = Household::create(['name' => 'Legacy Home', 'time_zone' => 'UTC']);

    Livewire::test(Register::class)
        ->set('name', 'First User')
        ->set('email', 'first@example.com')
        ->set('password', 'secret-pass-123')
        ->set('password_confirmation', 'secret-pass-123')
        ->call('register')
        ->assertHasNoErrors();

    $firstUser = User::where('email', 'first@example.com')->firstOrFail();
    expect($legacy->refresh()->user_id)->toBe($firstUser->id);

    $this->post(route('logout'))->assertRedirect(route('login'));

    Livewire::test(Register::class)
        ->set('name', 'Second User')
        ->set('email', 'second@example.com')
        ->set('password', 'secret-pass-123')
        ->set('password_confirmation', 'secret-pass-123')
        ->call('register')
        ->assertHasNoErrors();

    $secondUser = User::where('email', 'second@example.com')->firstOrFail();

    expect($legacy->refresh()->user_id)->toBe($firstUser->id)
        ->and(Household::where('user_id', $secondUser->id)->value('id'))->not->toBe($legacy->id);
});

it('authenticates valid credentials, rejects invalid passwords, and rate limits repeated failures', function () {
    $user = User::factory()->create([
        'email' => 'member@example.com',
        'password' => 'correct-password',
    ]);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        Livewire::test(Login::class)
            ->set('email', 'member@example.com')
            ->set('password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors('email');
    }

    Livewire::test(Login::class)
        ->set('email', 'member@example.com')
        ->set('password', 'correct-password')
        ->call('authenticate')
        ->assertHasErrors('email');

    $this->travel(65)->seconds();

    Livewire::test(Login::class)
        ->set('email', 'member@example.com')
        ->set('password', 'correct-password')
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertRedirect(route('home', absolute: false));

    expect(auth()->id())->toBe($user->id);

    $this->post(route('logout'))->assertRedirect(route('login'));
    expect(auth()->check())->toBeFalse();
});

it('prevents cross-user access to providers, subscriptions, outages, claims, PDFs, and evidence', function () {
    Storage::fake('evidence');
    Storage::disk('evidence')->put('outage-evidence/private.txt', 'secret proof');

    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $ownerHousehold = Household::create(['user_id' => $owner->id, 'name' => 'Owner Home', 'time_zone' => 'UTC']);
    Household::create(['user_id' => $intruder->id, 'name' => 'Intruder Home', 'time_zone' => 'UTC']);

    $provider = Provider::create([
        'household_id' => $ownerHousehold->id,
        'name' => 'Owner ISP',
        'country_code' => 'ML',
        'policy' => [
            'eligibility_start' => 'outage_start',
            'require_customer_service_report' => false,
            'minimum_outage_minutes' => 0,
            'deductible_minutes_per_incident' => 0,
            'credit_unit' => 'hour',
            'rounding' => 'exact',
            'credit_method' => 'proportional_monthly',
            'fixed_credit_minor' => null,
            'maximum_credit_per_period_minor' => null,
            'accumulation' => 'billing_period',
            'compensation_threshold_minutes' => 0,
            'excluded_classifications' => [],
        ],
    ]);
    $subscription = Subscription::create([
        'household_id' => $ownerHousehold->id,
        'provider_id' => $provider->id,
        'name' => 'Owner Fibre',
        'account_reference' => 'OWN-01',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);
    $outage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'restored_at' => '2026-07-05 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
    ]);
    $evidence = Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => 'private.txt',
        'stored_name' => 'outage-evidence/private.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 12,
    ]);
    $claim = Claim::create([
        'subscription_id' => $subscription->id,
        'period_start' => '2026-07-01 00:00:00',
        'period_end' => '2026-07-31 00:00:00',
        'status' => 'draft',
        'requested_minor' => 2000,
    ]);

    $this->actingAs($intruder);

    $this->get(route('providers.index'))->assertOk()->assertDontSee('Owner ISP');
    $this->get(route('providers.edit', $provider))->assertNotFound();
    $this->get(route('subscriptions.edit', $subscription))->assertNotFound();
    $this->get(route('outages.show', $outage))->assertNotFound();
    $this->get(route('claims.index'))->assertOk()->assertDontSee('Owner Fibre');
    $this->get(route('claims.show', $claim))->assertNotFound();
    $this->get(route('claims.pdf', $claim))->assertNotFound();
    $this->get(route('evidence.show', $evidence))->assertNotFound();
});

it('authenticates users regardless of email casing or surrounding whitespace', function () {
    $user = User::factory()->create([
        'email' => 'member@example.com',
        'password' => 'correct-password',
    ]);

    Livewire::test(Login::class)
        ->set('email', '  MEMBER@EXAMPLE.COM  ')
        ->set('password', 'correct-password')
        ->call('authenticate')
        ->assertHasNoErrors()
        ->assertRedirect(route('home', absolute: false));

    expect(auth()->id())->toBe($user->id);
});

it('rejects off-host Referer redirects when switching locale', function () {
    $this->withHeader('Referer', 'https://evil.example/phish')
        ->post(route('locale.switch'), ['locale' => 'fr'])
        ->assertRedirect(route('landing'));

    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->withHeader('Referer', 'https://evil.example/phish')
        ->post(route('locale.switch'), ['locale' => 'fr'])
        ->assertRedirect(route('home'));

    expect($user->refresh()->locale)->toBe('fr');
});

it('sets baseline security headers on web responses', function () {
    $this->get(route('landing'))
        ->assertOk()
        ->assertHeader('x-frame-options', 'DENY')
        ->assertHeader('x-content-type-options', 'nosniff')
        ->assertHeader('referrer-policy', 'strict-origin-when-cross-origin')
        ->assertHeader('permissions-policy', 'camera=(), microphone=(), geolocation=()');
});
