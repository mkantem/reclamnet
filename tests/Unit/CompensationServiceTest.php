<?php

use App\Domain\Compensation\CompensationResult;
use App\Domain\Compensation\CompensationService;
use App\Domain\Policies\ProviderPolicy;
use App\Models\Contact;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Tests\TestCase;

uses(TestCase::class);

function compensationPolicy(array $overrides = []): array
{
    return array_replace([
        'eligibility_start' => 'outage_start',
        'require_customer_service_report' => false,
        'minimum_outage_minutes' => 0,
        'deductible_minutes_per_incident' => 0,
        'credit_unit' => 'hour',
        'rounding' => 'floor',
        'credit_method' => 'proportional_monthly',
        'fixed_credit_minor' => null,
        'maximum_credit_per_period_minor' => null,
        'accumulation' => 'carry_forward',
        'compensation_threshold_minutes' => 0,
        'excluded_classifications' => [],
    ], $overrides);
}

function subscriptionWithPolicy(array $policy, int $monthlyPriceMinor = 15000): Subscription
{
    $provider = new Provider(['policy' => $policy]);
    $subscription = new Subscription(['monthly_price_minor' => $monthlyPriceMinor]);
    $subscription->setRelation('provider', $provider);

    return $subscription;
}

function outage(string $startedAt, ?string $restoredAt, ?string $classification = null): Outage
{
    return new Outage([
        'started_at' => CarbonImmutable::parse($startedAt),
        'restored_at' => $restoredAt === null ? null : CarbonImmutable::parse($restoredAt),
        'classification' => $classification,
    ]);
}

function contact(string $occurredAt): Contact
{
    return new Contact(['occurred_at' => CarbonImmutable::parse($occurredAt)]);
}

function julyPeriod(): array
{
    return [
        CarbonImmutable::parse('2026-07-01 00:00:00 UTC'),
        CarbonImmutable::parse('2026-07-31 00:00:00 UTC'),
    ];
}

it('calculates a proportional credit for a reported two-day outage', function () {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-07 00:00:00 UTC'),
        contact('2026-07-05 01:00:00 UTC'),
        subscriptionWithPolicy(compensationPolicy(['require_customer_service_report' => true])),
        $start,
        $end,
    );

    expect($result->eligible)->toBeTrue()
        ->and($result->eligibleMinutes)->toBe(2880)
        ->and($result->billableUnits)->toBe(48)
        ->and($result->potentialCreditMinor)->toBe(1000);
});

it('rejects a report-required outage without a contact', function () {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-06 00:00:00 UTC'),
        null,
        subscriptionWithPolicy(compensationPolicy(['require_customer_service_report' => true])),
        $start,
        $end,
    );

    expect($result->reason)->toBe('customer_service_report_required');
});

it('subtracts the deductible before enforcing the minimum outage duration', function () {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-05 01:30:00 UTC'),
        null,
        subscriptionWithPolicy(compensationPolicy([
            'credit_method' => 'fixed_per_unit',
            'fixed_credit_minor' => 100,
            'deductible_minutes_per_incident' => 30,
            'minimum_outage_minutes' => 61,
        ])),
        $start,
        $end,
    );

    expect($result->eligible)->toBeFalse()
        ->and($result->eligibleMinutes)->toBe(60)
        ->and($result->reason)->toBe('below_minimum_outage_duration');
});

it('applies the per-incident deductible before clipping an outage to the billing period', function () {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-06-30 23:00:00 UTC', '2026-07-01 02:00:00 UTC'),
        null,
        subscriptionWithPolicy(compensationPolicy([
            'deductible_minutes_per_incident' => 60,
        ])),
        $start,
        $end,
    );

    expect($result->eligibleMinutes)->toBe(120);
});

it('rejects an excluded outage classification', function (string $classification, string $exclusion) {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-06 00:00:00 UTC', $classification),
        null,
        subscriptionWithPolicy(compensationPolicy(['excluded_classifications' => [$exclusion]])),
        $start,
        $end,
    );

    expect($result->eligible)->toBeFalse()
        ->and($result->reason)->toBe('excluded_classification');
})->with([
    'stable cause' => ['planned_maintenance', 'planned_maintenance'],
    'legacy exclusion' => ['provider_network', 'network'],
    'legacy outage cause' => ['network', 'provider_network'],
    'known cause with uppercase' => ['Network', 'provider_network'],
    'known exclusion with spaces' => ['provider_network', ' network '],
    'stable cause and exclusion with uppercase and spaces' => [' Non_Payment ', 'NON_PAYMENT'],
    'exact historical cause' => ['Splice failure', 'Splice failure'],
]);

it('keeps distinct or missing outage classifications eligible', function (?string $classification, array $exclusions) {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-06 00:00:00 UTC', $classification),
        null,
        subscriptionWithPolicy(compensationPolicy(['excluded_classifications' => $exclusions])),
        $start,
        $end,
    );

    expect($result->eligible)->toBeTrue();
})->with([
    'distinct historical cause' => ['splice failure', ['Splice failure', 'unknown', 'other']],
    'historical cause with spaces' => [' Splice failure ', ['Splice failure', 'unknown', 'other']],
    'distinct stable cause' => ['customer_equipment', ['network', 'provider_network', 'planned_maintenance']],
    'missing cause' => [null, ['unknown', '', 'other']],
]);

it('starts eligibility at the first report when policy requires it', function () {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-05 03:00:00 UTC'),
        contact('2026-07-05 01:00:00 UTC'),
        subscriptionWithPolicy(compensationPolicy([
            'eligibility_start' => 'first_report',
            'credit_method' => 'fixed_per_unit',
            'fixed_credit_minor' => 100,
        ])),
        $start,
        $end,
    );

    expect($result->eligibleMinutes)->toBe(120)
        ->and($result->billableUnits)->toBe(2)
        ->and($result->potentialCreditMinor)->toBe(200);
});

it('prefers explicit report time over a later supplied contact', function () {
    [$periodStart, $periodEnd] = julyPeriod();
    $incident = outage('2026-07-05 00:00:00 UTC', '2026-07-06 08:00:00 UTC');
    $incident->reported_at = CarbonImmutable::parse('2026-07-05 09:00:00 UTC');
    $subscription = subscriptionWithPolicy(compensationPolicy([
        'eligibility_start' => 'first_report',
    ]));

    $result = app(CompensationService::class)->calculate(
        $incident,
        contact('2026-07-05 12:00:00 UTC'),
        $subscription,
        $periodStart,
        $periodEnd,
    );

    expect($result->eligibleMinutes)->toBe(1380);
});

it('continues to use a contact when explicit report time is absent', function () {
    [$periodStart, $periodEnd] = julyPeriod();
    $incident = outage('2026-07-05 00:00:00 UTC', '2026-07-05 03:00:00 UTC');
    $subscription = subscriptionWithPolicy(compensationPolicy([
        'eligibility_start' => 'first_report',
    ]));

    $result = app(CompensationService::class)->calculate(
        $incident,
        contact('2026-07-05 01:00:00 UTC'),
        $subscription,
        $periodStart,
        $periodEnd,
    );

    expect($result->eligible)->toBeTrue()
        ->and($result->eligibleMinutes)->toBe(120);
});

it('uses the configured rounding mode for fixed hourly credits', function (string $rounding, int|float $units, int $credit) {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-05 01:30:00 UTC'),
        null,
        subscriptionWithPolicy(compensationPolicy([
            'credit_method' => 'fixed_per_unit',
            'fixed_credit_minor' => 100,
            'rounding' => $rounding,
        ])),
        $start,
        $end,
    );

    expect($result->billableUnits)->toBe($units)
        ->and($result->potentialCreditMinor)->toBe($credit);
})->with([
    ['floor', 1, 100],
    ['ceil', 2, 200],
    ['exact', 1.5, 150],
]);

it('uses daily units for fixed credits', function () {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-06 12:00:00 UTC'),
        null,
        subscriptionWithPolicy(compensationPolicy([
            'credit_unit' => 'day',
            'rounding' => 'ceil',
            'credit_method' => 'fixed_per_unit',
            'fixed_credit_minor' => 100,
        ])),
        $start,
        $end,
    );

    expect($result->billableUnits)->toBe(2)
        ->and($result->potentialCreditMinor)->toBe(200);
});

it('caps the total potential credit for all outages in the billing period', function () {
    [$start, $end] = julyPeriod();
    $policy = compensationPolicy([
        'credit_method' => 'fixed_per_unit',
        'fixed_credit_minor' => 400,
        'maximum_credit_per_period_minor' => 500,
    ]);
    $subscription = subscriptionWithPolicy($policy);
    $service = app(CompensationService::class);

    $results = new Collection([
        $service->calculate(outage('2026-07-05 00:00:00 UTC', '2026-07-05 01:00:00 UTC'), null, $subscription, $start, $end),
        $service->calculate(outage('2026-07-06 00:00:00 UTC', '2026-07-06 01:00:00 UTC'), null, $subscription, $start, $end),
    ]);

    expect($service->totalPotentialCreditForPeriod($results, ProviderPolicy::fromArray($policy)))->toBe(500);
});

it('returns zero accumulated minutes until the threshold is reached', function () {
    $service = app(CompensationService::class);
    $policy = ProviderPolicy::fromArray(compensationPolicy([
        'compensation_threshold_minutes' => 180,
    ]));

    $belowThreshold = new Collection([
        new CompensationResult(true, null, 60, 60, 1, 100),
        new CompensationResult(true, null, 60, 60, 1, 100),
    ]);
    $atThreshold = (clone $belowThreshold)->push(
        new CompensationResult(true, null, 60, 60, 1, 100),
    );

    expect($service->unclaimedEligibleMinutes($belowThreshold, $policy))->toBe(0)
        ->and($service->unclaimedEligibleMinutes($atThreshold, $policy))->toBe(180);
});

it('applies daily unit and rounding modes to proportional monthly credits', function (string $rounding, int|float $units, int $credit) {
    [$start, $end] = julyPeriod();
    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-06 12:00:00 UTC'),
        null,
        subscriptionWithPolicy(compensationPolicy([
            'credit_unit' => 'day',
            'rounding' => $rounding,
            'credit_method' => 'proportional_monthly',
        ])),
        $start,
        $end,
    );

    expect($result->billableUnits)->toBe($units)
        ->and($result->potentialCreditMinor)->toBe($credit);
})->with([
    'floor full days' => ['floor', 1, 500],
    'ceil full days' => ['ceil', 2, 1000],
    'exact minutes' => ['exact', 1.5, 750],
]);

it('accumulates eligible outage time across a period before rounding to full days', function () {
    [$start, $end] = julyPeriod();
    $policy = compensationPolicy([
        'credit_unit' => 'day',
        'rounding' => 'floor',
        'credit_method' => 'proportional_monthly',
    ]);
    $subscription = subscriptionWithPolicy($policy, 15000);
    $service = app(CompensationService::class);

    // Three 12-hour outages (36 hours total) = 1 cumulative full day = 500 XOF,
    // even though each incident is 0 full days on its own.
    // The ongoing outage adds 0 credit until restored.
    $results = new Collection([
        $service->calculate(outage('2026-07-02 00:00:00 UTC', '2026-07-02 12:00:00 UTC'), null, $subscription, $start, $end),
        $service->calculate(outage('2026-07-04 00:00:00 UTC', '2026-07-04 12:00:00 UTC'), null, $subscription, $start, $end),
        $service->calculate(outage('2026-07-06 00:00:00 UTC', '2026-07-06 12:00:00 UTC'), null, $subscription, $start, $end),
        $service->calculate(outage('2026-07-10 00:00:00 UTC', null), null, $subscription, $start, $end),
    ]);

    expect($results->take(3)->every(fn (CompensationResult $r): bool => $r->potentialCreditMinor === 0))->toBeTrue()
        ->and($service->calculatePeriodCredit($results, $subscription, $start, $end))->toBe([
            'eligible_minutes' => 2160,
            'billable_units' => 1,
            'credit_minor' => 500,
        ]);
});

it('does not treat a failed customer service contact attempt as a valid report', function () {
    [$start, $end] = julyPeriod();
    $failedContact = new Contact([
        'occurred_at' => CarbonImmutable::parse('2026-07-05 01:00:00 UTC'),
        'contacted' => false,
    ]);

    $result = app(CompensationService::class)->calculate(
        outage('2026-07-05 00:00:00 UTC', '2026-07-06 00:00:00 UTC'),
        $failedContact,
        subscriptionWithPolicy(compensationPolicy(['require_customer_service_report' => true])),
        $start,
        $end,
    );

    expect($result->eligible)->toBeFalse()
        ->and($result->reason)->toBe('customer_service_report_required');
});

it('rejects sub-minute billing periods in calculate and calculatePeriodCredit', function () {
    $start = CarbonImmutable::parse('2026-07-01 00:00:00 UTC');
    $end = CarbonImmutable::parse('2026-07-01 00:00:30 UTC');
    $subscription = subscriptionWithPolicy(compensationPolicy());
    $service = app(CompensationService::class);

    expect(fn () => $service->calculate(
        outage('2026-07-01 00:00:00 UTC', '2026-07-01 01:00:00 UTC'),
        null,
        $subscription,
        $start,
        $end,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => $service->calculatePeriodCredit(
        new Collection,
        $subscription,
        $start,
        $end,
    ))->toThrow(InvalidArgumentException::class);
});

it('computes large monetary credits without 64-bit integer overflow', function () {
    [$start, $end] = julyPeriod();
    $service = app(CompensationService::class);

    $proportional = $service->calculate(
        outage('2026-07-01 00:00:00 UTC', '2026-07-31 00:00:00 UTC'),
        null,
        subscriptionWithPolicy(compensationPolicy([
            'credit_method' => 'proportional_monthly',
            'rounding' => 'exact',
        ]), 500_000_000_000_000),
        $start,
        $end,
    );

    expect($proportional->eligible)->toBeTrue()
        ->and($proportional->potentialCreditMinor)->toBe(500_000_000_000_000);

    $fixed = $service->calculate(
        outage('2026-07-01 00:00:00 UTC', '2026-07-08 00:00:00 UTC'),
        null,
        subscriptionWithPolicy(compensationPolicy([
            'credit_method' => 'fixed_per_unit',
            'credit_unit' => 'hour',
            'rounding' => 'exact',
            'fixed_credit_minor' => 1_000_000_000_000_000,
        ])),
        $start,
        $end,
    );

    expect($fixed->eligible)->toBeTrue()
        ->and($fixed->potentialCreditMinor)->toBe(168_000_000_000_000_000);
});
