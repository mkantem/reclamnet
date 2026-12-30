<?php

use App\Domain\Claims\ClaimGenerationService;
use App\Livewire\Claims\ClaimForm;
use App\Livewire\Claims\Show;
use App\Models\Claim;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function claimPolicy(array $overrides = []): array
{
    return array_merge([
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
    ], $overrides);
}

function claimTestSubscription(array $policyOverrides = []): Subscription
{
    $user = User::factory()->create();
    test()->actingAs($user);

    $household = Household::create([
        'user_id' => $user->id,
        'name' => 'Claim Home',
        'time_zone' => 'UTC',
    ]);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov Africa',
        'country_code' => 'ML',
        'policy' => claimPolicy($policyOverrides),
    ]);

    return Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Fibre 100',
        'account_reference' => 'MOOV-9901',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
    ]);
}

it('calculates full monthly fee deduction when recorded outages reach 30 days', function () {
    $subscription = claimTestSubscription();

    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'reported_at' => '2026-07-01 01:00:00',
        'restored_at' => '2026-07-16 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);
    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-16 00:00:00',
        'reported_at' => '2026-07-16 01:00:00',
        'restored_at' => '2026-07-31 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    Livewire::test(ClaimForm::class)
        ->set('subscriptionId', (string) $subscription->id)
        ->set('periodStart', '2026-07-01T00:00')
        ->set('periodEnd', '2026-07-31T00:00')
        ->set('notes', 'Full 30-day service loss.')
        ->call('save')
        ->assertHasNoErrors();

    $claim = Claim::with('items')->sole();

    expect($claim->status)->toBe('draft')
        ->and($claim->requested_minor)->toBe(15000)
        ->and($claim->items)->toHaveCount(2)
        ->and($claim->notes)->toBe('Full 30-day service loss.');

    $summary = app(ClaimGenerationService::class)->evaluatePeriod(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($summary['outage_count'])->toBe(2)
        ->and($summary['total_recorded_minutes'])->toBe(30 * 1440)
        ->and($summary['meets_full_month_threshold'])->toBeTrue()
        ->and($summary['calculated_deduction_minor'])->toBe(15000);

    $this->get(route('claims.show', $claim))
        ->assertOk()
        ->assertSee('30 days or full billing period reached')
        ->assertSee('15,000 XOF')
        ->assertSee(route('claims.pdf', $claim));
});

it('tracks claim lifecycle transitions and updates dashboard claim totals', function () {
    $subscription = claimTestSubscription();

    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'restored_at' => '2026-07-11 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    $claim = app(ClaimGenerationService::class)->createClaim(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($claim->requested_minor)->toBe(5000);

    Livewire::test(Show::class, ['claim' => $claim])
        ->set('status', 'submitted')
        ->set('providerReference', 'REC-2026-77')
        ->call('updateStatus')
        ->assertHasNoErrors();

    $claim->refresh();
    expect($claim->status)->toBe('submitted')
        ->and($claim->submitted_at)->not->toBeNull()
        ->and($claim->provider_reference)->toBe('REC-2026-77');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('5,000 XOF pending');

    Livewire::test(Show::class, ['claim' => $claim])
        ->set('status', 'applied')
        ->set('approvedMinor', '5000')
        ->set('appliedMinor', '5000')
        ->call('updateStatus')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('5,000 XOF approved');
});

it('recalculates a draft claim when additional outages are recorded', function () {
    $subscription = claimTestSubscription();

    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'restored_at' => '2026-07-07 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    $claim = app(ClaimGenerationService::class)->createClaim(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($claim->requested_minor)->toBe(3000)
        ->and($claim->items)->toHaveCount(1);

    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-10 00:00:00',
        'restored_at' => '2026-07-16 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    Livewire::test(Show::class, ['claim' => $claim])
        ->call('recalculate');

    $claim->refresh()->load('items');

    expect($claim->requested_minor)->toBe(6000)
        ->and($claim->items)->toHaveCount(2);
});

it('calculates cumulative full days across partial-day outages and excludes ongoing outages from credit', function () {
    $subscription = claimTestSubscription([
        'credit_unit' => 'day',
        'rounding' => 'floor',
        'credit_method' => 'proportional_monthly',
    ]);

    foreach ([
        ['2026-07-02 00:00:00', '2026-07-02 12:00:00'],
        ['2026-07-05 00:00:00', '2026-07-05 12:00:00'],
        ['2026-07-08 00:00:00', '2026-07-08 12:00:00'],
    ] as [$startedAt, $restoredAt]) {
        Outage::create([
            'subscription_id' => $subscription->id,
            'started_at' => $startedAt,
            'restored_at' => $restoredAt,
            'status' => 'restored',
            'source' => 'manual',
            'classification' => 'provider_network',
        ]);
    }

    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-10 00:00:00',
        'restored_at' => null,
        'status' => 'open',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    $summary = app(ClaimGenerationService::class)->evaluatePeriod(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($summary['outage_count'])->toBe(4)
        ->and($summary['full_eligible_days'])->toBe(1)
        ->and($summary['billable_units'])->toBe(1)
        ->and($summary['calculated_deduction_minor'])->toBe(500);

    $claim = app(ClaimGenerationService::class)->createClaim(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($claim->requested_minor)->toBe(500);
});

it('merges overlapping outages so durations and credits are never double-counted', function () {
    $subscription = claimTestSubscription();

    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'restored_at' => '2026-07-03 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);
    Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-02 00:00:00',
        'restored_at' => '2026-07-04 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
    ]);

    $summary = app(ClaimGenerationService::class)->evaluatePeriod(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
    );

    expect($summary['total_recorded_minutes'])->toBe(3 * 1440)
        ->and($summary['total_eligible_minutes'])->toBe(3 * 1440)
        ->and($summary['coverage_percent'])->toBe(10.0)
        ->and($summary['meets_full_month_threshold'])->toBeFalse()
        ->and($summary['billable_units'])->toBe(3)
        ->and($summary['calculated_deduction_minor'])->toBe(1500);
});

it('validates claim generation inputs for presets, sub-minute periods, and negative requested amounts', function () {
    $subscription = claimTestSubscription();
    $service = app(ClaimGenerationService::class);

    expect(fn () => $service->presetPeriod($subscription, 'unsupported_preset'))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $service->evaluatePeriod(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-01 00:00:30'),
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => $service->createClaim(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
        requestedMinor: -100,
    ))->toThrow(InvalidArgumentException::class);
});
