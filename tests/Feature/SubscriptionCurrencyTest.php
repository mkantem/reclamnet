<?php

use App\Livewire\Subscriptions\SubscriptionForm;
use App\Models\Household;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CurrentHousehold;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function currencyTestProvider(bool $otherUser = false): Provider
{
    $userId = $otherUser ? User::factory()->create()->id : auth()->id();

    return Household::create(['user_id' => $userId, 'name' => 'Home', 'time_zone' => 'UTC'])->providers()->create([
        'name' => 'TestNet', 'country_code' => 'ML', 'policy' => [],
    ]);
}

function currencyTestSubscription(Provider $provider, string $currency = 'USD'): Subscription
{
    return Subscription::create([
        'household_id' => $provider->household_id,
        'provider_id' => $provider->id,
        'name' => $currency.' fibre',
        'account_reference' => 'TEST-'.$currency,
        'monthly_price_minor' => 123456,
        'currency' => $currency,
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
        'monitor_enabled' => false,
    ]);
}

function addCurrencyTestClaim(Subscription $subscription): void
{
    $subscription->claims()->create([
        'period_start' => '2026-07-01', 'period_end' => '2026-07-31',
        'status' => 'draft', 'requested_minor' => 100,
    ]);
}

function clearCurrencyTestHouseholdSelection(): void
{
    app()->instance(CurrentHousehold::class, new class extends CurrentHousehold
    {
        public function idOrNull(): ?int
        {
            return null;
        }
    });
}

it('normalizes a supported currency when creating a subscription', function () {
    Livewire::test(SubscriptionForm::class)
        ->set('providerId', currencyTestProvider()->id)
        ->set('name', 'Fibre plan')
        ->set('accountReference', 'TEST')
        ->set('monthlyPriceMinor', '1234')
        ->set('currency', ' kwd ')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('subscriptions.index'));

    expect(Subscription::sole()->currency)->toBe('KWD');
});

it('rejects unsupported newly entered currency codes', function (string $currency) {
    $subscription = currencyTestSubscription(currencyTestProvider());

    Livewire::test(SubscriptionForm::class, ['subscription' => $subscription])
        ->set('currency', $currency)
        ->call('save')
        ->assertHasErrors('currency');

    expect($subscription->refresh()->currency)->toBe('USD');
})->with(['ZZZ', 'XAU']);

it('rejects a currency change when a claim is added after the edit form opens', function () {
    $subscription = currencyTestSubscription(currencyTestProvider());
    $form = Livewire::test(SubscriptionForm::class, ['subscription' => $subscription]);
    addCurrencyTestClaim($subscription);

    $form->set('currency', 'XOF')
        ->set('name', 'Changed name')
        ->call('save')
        ->assertHasErrors('currency');

    expect($subscription->refresh()->currency)->toBe('USD')
        ->and($subscription->name)->toBe('USD fibre')
        ->and($subscription->claims()->sole()->requested_minor)->toBe(100);
});

it('accepts an equivalent currency spelling when claims exist', function () {
    $subscription = currencyTestSubscription(currencyTestProvider(), 'usd');
    addCurrencyTestClaim($subscription);

    Livewire::test(SubscriptionForm::class, ['subscription' => $subscription])
        ->set('currency', ' UsD ')
        ->set('name', 'Changed name')
        ->call('save')
        ->assertHasNoErrors();

    expect($subscription->refresh()->currency)->toBe('USD')
        ->and($subscription->name)->toBe('Changed name');
});

it('preserves a stored legacy currency when editing other fields', function () {
    $subscription = currencyTestSubscription(currencyTestProvider(), 'zzz');
    addCurrencyTestClaim($subscription);

    Livewire::test(SubscriptionForm::class, ['subscription' => $subscription])
        ->set('name', 'Changed name')
        ->call('save')
        ->assertHasNoErrors();

    expect($subscription->refresh()->currency)->toBe('zzz')
        ->and($subscription->name)->toBe('Changed name');
});

it('allows a currency change before there are any claims', function () {
    $subscription = currencyTestSubscription(currencyTestProvider(), 'zzz');

    Livewire::test(SubscriptionForm::class, ['subscription' => $subscription])
        ->set('currency', ' gbp ')
        ->call('save')
        ->assertHasNoErrors();

    expect($subscription->refresh()->currency)->toBe('GBP');
});

it('scopes subscription currency edits and provider selection to the current household', function () {
    $subscription = currencyTestSubscription(currencyTestProvider());
    $otherProvider = currencyTestProvider(otherUser: true);
    $otherSubscription = currencyTestSubscription($otherProvider, 'XOF');

    $this->get(route('subscriptions.edit', $otherSubscription))->assertNotFound();
    $this->get(route('subscriptions.index'))->assertDontSee('XOF fibre');

    Livewire::test(SubscriptionForm::class, ['subscription' => $subscription])
        ->set('providerId', $otherProvider->id)
        ->set('currency', 'GBP')
        ->call('save')
        ->assertHasErrors('providerId');

    expect($subscription->refresh()->provider_id)->not->toBe($otherProvider->id)
        ->and($subscription->currency)->toBe('USD');
});

it('shows the subscription empty state when the household resolver has no selection', function () {
    $subscription = currencyTestSubscription(currencyTestProvider());
    clearCurrencyTestHouseholdSelection();

    $this->get(route('subscriptions.index'))
        ->assertOk()
        ->assertSeeText('No subscriptions yet.')
        ->assertDontSeeText($subscription->name);
});

it('rejects provider selection when the household resolver has no selection', function () {
    $provider = currencyTestProvider();
    clearCurrencyTestHouseholdSelection();

    Livewire::test(SubscriptionForm::class)
        ->set('providerId', $provider->id)
        ->set('name', 'Fibre plan')
        ->set('accountReference', 'TEST')
        ->set('monthlyPriceMinor', '1234')
        ->call('save')
        ->assertHasErrors('providerId')
        ->assertDontSee($provider->name);

    expect(Subscription::query()->exists())->toBeFalse();
});

it('displays supported prices in major units and legacy prices in minor units', function () {
    $provider = currencyTestProvider();
    currencyTestSubscription($provider, 'usd');
    currencyTestSubscription($provider, 'XOF');
    currencyTestSubscription($provider, 'ZZZ');

    $this->get(route('subscriptions.index'))
        ->assertOk()
        ->assertSeeText('1,234.56 USD')
        ->assertSeeText('123,456 XOF')
        ->assertSeeText('123,456 ZZZ (minor units)');
});
