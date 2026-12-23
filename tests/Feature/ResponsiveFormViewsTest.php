<?php

use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('groups the provider form into responsive sections', function () {
    $response = $this->get(route('providers.create'));

    $response
        ->assertOk()
        ->assertSee('<legend>Provider details</legend>', false)
        ->assertSee('<legend>Compensation policy</legend>', false)
        ->assertSee('class="form-grid"', false);

    expect(substr_count($response->getContent(), '<fieldset class="form-section">'))->toBe(2);
});

it('presents the outage timeline as a workspace card', function () {
    $household = Household::create(['user_id' => auth()->id(), 'name' => 'Home', 'time_zone' => 'UTC']);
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

    $response = $this->get(route('outages.show', $outage));

    $response
        ->assertOk()
        ->assertSee('Audit timeline')
        ->assertSee('class="timeline"', false);

    expect($response->getContent())->toMatch(
        '/<div class="field field-full">\s*<label>File <input wire:model="evidenceFile"/'
    );
});
