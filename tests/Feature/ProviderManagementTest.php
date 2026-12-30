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

it('applies the Moov Africa Mali preset and saves a valid provider', function () {
    Livewire::test(ProviderForm::class)
        ->set('selectedPreset', 'moov_africa_ml')
        ->call('applyPreset')
        ->assertSet('name', 'Moov Africa Mali')
        ->assertSet('countryCode', 'ML')
        ->assertSet('website', 'https://www.moovafrica.ml')
        ->assertSet('policy.eligibility_start', 'first_report')
        ->assertSet('policy.require_customer_service_report', true)
        ->assertSet('policy.minimum_outage_minutes', 1440)
        ->assertSet('policy.credit_unit', 'day')
        ->assertSet('policy.rounding', 'floor')
        ->assertSet('policy.credit_method', 'proportional_monthly')
        ->assertSet('policy.fixed_credit_minor', null)
        ->assertSet('excludedClassifications', "customer_equipment\nplanned_maintenance\nnon_payment")
        ->assertSet('policyNotes', 'Community preset — verify terms against your current subscriber contract.')
        ->assertSet('presetStatus', 'Preset applied. Review the details below before saving.')
        ->call('save')
        ->assertHasNoErrors();

    $provider = Provider::where('name', 'Moov Africa Mali')->first();

    expect($provider)->not->toBeNull()
        ->and($provider->country_code)->toBe('ML')
        ->and($provider->website)->toBe('https://www.moovafrica.ml')
        ->and($provider->complaint_channels)->toBe(['Phone', 'WhatsApp', 'Local agency'])
        ->and($provider->required_evidence)->toBe([
            'Outage timestamps & duration log',
            'Customer-service ticket reference',
            'Photo or screenshot of connection loss',
        ])
        ->and($provider->policyDefinition()->creditMethod)->toBe('proportional_monthly')
        ->and($provider->policyDefinition()->fixedCreditMinor)->toBeNull();
});

it('clears fixed_credit_minor when switching to a proportional preset and preserves user metadata for generic presets', function () {
    Livewire::test(ProviderForm::class)
        ->set('name', 'My Local Fibre')
        ->set('countryCode', 'ML')
        ->set('website', 'https://localfibre.example')
        ->set('policy', validPolicy())
        ->assertSet('policy.credit_method', 'fixed_per_unit')
        ->assertSet('policy.fixed_credit_minor', 100)
        ->set('selectedPreset', 'generic_hourly')
        ->call('applyPreset')
        ->assertSet('name', 'My Local Fibre')
        ->assertSet('countryCode', 'ML')
        ->assertSet('website', 'https://localfibre.example')
        ->assertSet('policy.credit_method', 'proportional_monthly')
        ->assertSet('policy.fixed_credit_minor', null)
        ->assertSet('policy.credit_unit', 'hour')
        ->assertSet('policy.rounding', 'exact')
        ->assertSet('policy.minimum_outage_minutes', 60)
        ->call('save')
        ->assertHasNoErrors();

    $provider = Provider::where('name', 'My Local Fibre')->first();

    expect($provider)->not->toBeNull()
        ->and($provider->policyDefinition()->creditMethod)->toBe('proportional_monthly')
        ->and($provider->policyDefinition()->fixedCreditMinor)->toBeNull()
        ->and($provider->policyDefinition()->creditUnit)->toBe('hour')
        ->and($provider->policyDefinition()->rounding)->toBe('exact');
});

it('rejects non-http website schemes and out-of-range numeric bounds on ProviderForm', function () {
    Livewire::test(ProviderForm::class)
        ->set('name', 'TestNet')
        ->set('countryCode', 'ML')
        ->set('website', 'javascript:alert(1)')
        ->set('responseTargetMinutes', '600000')
        ->set('restorationTargetMinutes', '600000')
        ->set('policy', array_merge(validPolicy(), [
            'minimum_outage_minutes' => 600000,
            'deductible_minutes_per_incident' => 600000,
            'compensation_threshold_minutes' => 600000,
            'fixed_credit_minor' => 2000000000000,
            'maximum_credit_per_period_minor' => 2000000000000,
        ]))
        ->call('save')
        ->assertHasErrors([
            'website',
            'responseTargetMinutes',
            'restorationTargetMinutes',
            'policy.minimum_outage_minutes',
            'policy.deductible_minutes_per_incident',
            'policy.compensation_threshold_minutes',
            'policy.fixed_credit_minor',
            'policy.maximum_credit_per_period_minor',
        ]);

    expect(Provider::where('name', 'TestNet')->exists())->toBeFalse();
});
