<?php

use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('groups the provider form into responsive sections', function () {
    $this->get(route('providers.create'))
        ->assertOk()
        ->assertSee('class="form-section"', false)
        ->assertSee('class="form-grid"', false);
});

it('presents the outage timeline as a workspace card', function () {
    $household = Household::create(['name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id, 'name' => 'TestNet',
        'country_code' => 'ML', 'policy' => [],
    ]);
    $subscription = Subscription::create([
        'household_id' => $household->id, 'provider_id' => $provider->id,
        'name' => 'Home fibre', 'account_reference' => 'ACC-123',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF', 'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1, 'time_zone' => 'UTC',
    ]);
    $outage = Outage::create([
        'subscription_id' => $subscription->id, 'started_at' => now(),
        'status' => 'open', 'source' => 'manual',
    ]);

    $this->get(route('outages.show', $outage))
        ->assertOk()
        ->assertSee('Audit timeline')
        ->assertSee('class="timeline"', false);
});
