<?php

use App\Livewire\Providers\ProviderForm;
use App\Livewire\Subscriptions\SubscriptionForm;
use App\Models\Household;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function validPolicy(): array
{
    return [
        'eligibility_start' => 'outage_start',
        'require_customer_service_report' => false,
        'minimum_outage_minutes' => 0,
        'deductible_minutes_per_incident' => 0,
        'credit_unit' => 'hour',
        'rounding' => 'floor',
        'credit_method' => 'fixed_per_unit',
        'fixed_credit_minor' => 100,
        'maximum_credit_per_period_minor' => null,
        'accumulation' => 'billing_period',
        'compensation_threshold_minutes' => 0,
        'excluded_classifications' => [],
    ];
}

it('defaults new provider policies to full-day floor compensation', function () {
    Livewire::test(ProviderForm::class)
        ->assertSet('policy.credit_unit', 'day')
        ->assertSet('policy.rounding', 'floor')
        ->assertSet('policy.credit_method', 'proportional_monthly');
});

it('saves a provider with its policy configuration', function () {
    Livewire::test(ProviderForm::class)
        ->set('name', 'TestNet')
        ->set('countryCode', 'ML')
        ->set('policy', validPolicy())
        ->call('save')
        ->assertHasNoErrors();

    expect(Provider::where('name', 'TestNet')->exists())->toBeTrue();
});

it('saves a subscription for a selected provider', function () {
    $provider = Provider::create([
        'household_id' => Household::create([
            'user_id' => auth()->id(),
            'name' => 'Home',
            'time_zone' => 'UTC',
        ])->id,
        'name' => 'TestNet',
        'country_code' => 'ML',
        'policy' => validPolicy(),
    ]);

    Livewire::test(SubscriptionForm::class)
        ->set('providerId', $provider->id)
        ->set('name', 'Home fibre')
        ->set('accountReference', 'ACC-123')
        ->set('monthlyPriceMinor', 15000)
        ->set('currency', 'XOF')
        ->set('billingCycle', 'monthly')
        ->set('billingAnchorDay', 1)
        ->set('timeZone', 'Africa/Bamako')
        ->call('save')
        ->assertHasNoErrors();

    expect(Subscription::where('account_reference', 'ACC-123')->exists())->toBeTrue();
});
