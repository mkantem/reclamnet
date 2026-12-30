<?php

use App\Domain\Claims\ClaimGenerationService;
use App\Livewire\Claims\ClaimForm;
use App\Livewire\Claims\Index as ClaimsIndex;
use App\Livewire\Dashboard;
use App\Livewire\Outages\Index as OutagesIndex;
use App\Models\Claim;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function milestoneSubscription(array $policyOverrides = []): Subscription
{
    $user = User::factory()->create();
    test()->actingAs($user);

    $household = Household::create(['user_id' => $user->id, 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov',
        'country_code' => 'ML',
        'policy' => array_merge([
            'eligibility_start' => 'outage_start',
            'require_customer_service_report' => false,
            'minimum_outage_minutes' => 0,
            'deductible_minutes_per_incident' => 0,
            'credit_unit' => 'day',
            'rounding' => 'floor',
            'credit_method' => 'proportional_monthly',
            'fixed_credit_minor' => null,
            'maximum_credit_per_period_minor' => null,
            'accumulation' => 'billing_period',
            'compensation_threshold_minutes' => 0,
            'excluded_classifications' => [],
        ], $policyOverrides),
    ]);

    return Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Main Fibre',
        'account_reference' => 'MOOV-M2',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
    ]);
}

it('carries forward unclaimed prior outages when policy accumulation is carry_forward without double counting', function () {
    $subscription = milestoneSubscription([
        'accumulation' => 'carry_forward',
        'compensation_threshold_minutes' => 2880, // 2 full days threshold
    ]);

    // Prior period (June): 1 full day (below 2-day threshold on its own)
    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-06-15 00:00:00',
        'restored_at' => '2026-06-16 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    // Current period (July): 1 full day
    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-10 00:00:00',
        'restored_at' => '2026-07-11 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    $service = app(ClaimGenerationService::class);
    $julySummary = $service->evaluatePeriod(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($julySummary['carry_forward_outage_count'])->toBe(1)
        ->and($julySummary['carry_forward_minutes'])->toBe(1440)
        ->and($julySummary['billable_units'])->toBe(2)
        ->and($julySummary['calculated_deduction_minor'])->toBe(1000);

    $julyClaim = $service->createClaim(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($julyClaim->items)->toHaveCount(2)
        ->and($julyClaim->requested_minor)->toBe(1000)
        ->and($julySummary['coverage_percent'])->toBe(3.3)
        ->and($julyClaim->items->pluck('requested_minor')->all())->toBe([500, 500]);

    // Re-evaluating the saved July claim still includes its own carried-forward item
    $reEvalJuly = $service->evaluatePeriod(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
        forClaimId: $julyClaim->id,
    );
    expect($reEvalJuly['billable_units'])->toBe(2);

    // August period must NOT double-count already-claimed June or July outages
    $augustSummary = $service->evaluatePeriod(
        $subscription,
        CarbonImmutable::parse('2026-08-01 00:00:00'),
        CarbonImmutable::parse('2026-08-31 00:00:00'),
    );
    expect($augustSummary['carry_forward_outage_count'])->toBe(0)
        ->and($augustSummary['calculated_deduction_minor'])->toBe(0);
});

it('does not lock out below-threshold outages from future carry-forward claims', function () {
    $subscription = milestoneSubscription([
        'accumulation' => 'carry_forward',
        'compensation_threshold_minutes' => 2880,
    ]);

    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-06-15 00:00:00',
        'restored_at' => '2026-06-16 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    $service = app(ClaimGenerationService::class);
    $juneClaim = $service->createClaim(
        $subscription,
        CarbonImmutable::parse('2026-06-01 00:00:00'),
        CarbonImmutable::parse('2026-07-01 00:00:00'),
    );

    expect($juneClaim->requested_minor)->toBe(0)
        ->and($juneClaim->items)->toHaveCount(0);

    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-10 00:00:00',
        'restored_at' => '2026-07-11 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    $julySummary = $service->evaluatePeriod(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($julySummary['carry_forward_outage_count'])->toBe(1)
        ->and($julySummary['calculated_deduction_minor'])->toBe(1000);
});

it('guards against overlapping claims unless explicitly overridden and ignores rejected claims', function () {
    $subscription = milestoneSubscription();

    $existing = Claim::create([
        'subscription_id' => $subscription->id,
        'period_start' => '2026-07-01 00:00:00',
        'period_end' => '2026-07-31 00:00:00',
        'status' => 'draft',
        'requested_minor' => 1000,
    ]);

    Livewire::test(ClaimForm::class)
        ->set('subscriptionId', (string) $subscription->id)
        ->set('periodStart', '2026-07-15T00:00')
        ->set('periodEnd', '2026-08-15T00:00')
        ->call('save')
        ->assertHasErrors('allowOverlap');

    Livewire::test(ClaimForm::class)
        ->set('subscriptionId', (string) $subscription->id)
        ->set('periodStart', '2026-07-15T00:00')
        ->set('periodEnd', '2026-08-15T00:00')
        ->set('allowOverlap', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(Claim::count())->toBe(2);

    // Rejected claims do not block new claims
    Claim::query()->update(['status' => 'rejected']);

    Livewire::test(ClaimForm::class)
        ->set('subscriptionId', (string) $subscription->id)
        ->set('periodStart', '2026-07-01T00:00')
        ->set('periodEnd', '2026-07-31T00:00')
        ->call('save')
        ->assertHasNoErrors();

    expect(Claim::count())->toBe(3);
});

it('filters and paginates outages and claims cleanly', function () {
    $subscription = milestoneSubscription();

    for ($i = 1; $i <= 14; $i++) {
        Outage::create([
            'subscription_id' => $subscription->id,
            'started_at' => now()->subDays($i + 1),
            'restored_at' => $i === 1 ? null : now()->subDays($i),
            'status' => $i === 1 ? 'open' : 'restored',
            'source' => 'manual',
            'notes' => $i === 2 ? 'Unique cabinet fibre cut' : "Incident #{$i}",
        ]);
    }

    Livewire::test(OutagesIndex::class)
        ->assertSee('Page 1 of 2 (14 total)')
        ->set('status', 'open')
        ->assertDontSee('Page 1 of 2')
        ->set('status', '')
        ->set('search', 'Unique cabinet')
        ->assertSee('Main Fibre');

    for ($i = 1; $i <= 13; $i++) {
        Claim::create([
            'subscription_id' => $subscription->id,
            'period_start' => now()->subMonths($i)->startOfMonth(),
            'period_end' => now()->subMonths($i)->endOfMonth(),
            'status' => $i === 1 ? 'approved' : 'draft',
            'requested_minor' => 1000,
        ]);
    }

    Livewire::test(ClaimsIndex::class)
        ->assertSee('Page 1 of 2 (13 total)')
        ->set('status', 'approved')
        ->assertDontSee('Page 1 of 2');
});

it('supports quick-restoring active outages from Dashboard and Outages list with household isolation', function () {
    $subscription = milestoneSubscription();
    $outage1 = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => now()->subHours(4),
        'reported_at' => now()->subHours(3),
        'status' => 'open',
        'source' => 'manual',
    ]);
    $outage2 = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => now()->subHours(2),
        'status' => 'open',
        'source' => 'manual',
    ]);

    Livewire::test(Dashboard::class)
        ->call('restoreOutage', $outage1->id);

    expect($outage1->refresh()->status)->toBe('restored')
        ->and($outage1->restored_at)->not->toBeNull();

    Livewire::test(OutagesIndex::class)
        ->call('restoreOutage', $outage2->id);

    expect($outage2->refresh()->status)->toBe('restored')
        ->and($outage2->restored_at)->not->toBeNull();

    // Another user cannot quick-restore this household's outage
    $otherOutage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => now()->subHour(),
        'status' => 'open',
        'source' => 'manual',
    ]);

    $intruder = User::factory()->create();
    Household::create(['user_id' => $intruder->id, 'name' => 'Intruder', 'time_zone' => 'UTC']);
    $this->actingAs($intruder);

    expect(fn () => Livewire::test(Dashboard::class)->call('restoreOutage', $otherOutage->id))
        ->toThrow(ModelNotFoundException::class);

    expect($otherOutage->refresh()->status)->toBe('open');
});
