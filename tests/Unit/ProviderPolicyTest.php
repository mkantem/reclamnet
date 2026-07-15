<?php

use App\Domain\Policies\ProviderPolicy;

function validProviderPolicy(): array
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
        'accumulation' => 'carry_forward',
        'compensation_threshold_minutes' => 0,
        'excluded_classifications' => [],
    ];
}

it('rejects a fixed-unit policy without a fixed amount', function () {
    ProviderPolicy::fromArray([
        'eligibility_start' => 'outage_start', 'require_customer_service_report' => false,
        'minimum_outage_minutes' => 0, 'deductible_minutes_per_incident' => 0,
        'credit_unit' => 'hour', 'rounding' => 'floor', 'credit_method' => 'fixed_per_unit',
        'fixed_credit_minor' => null, 'maximum_credit_per_period_minor' => null,
        'accumulation' => 'carry_forward', 'compensation_threshold_minutes' => 0,
        'excluded_classifications' => [],
    ]);
})->throws(InvalidArgumentException::class, 'fixed_credit_minor');

it('round-trips a valid policy array', function () {
    $data = validProviderPolicy();

    expect(ProviderPolicy::fromArray($data)->toArray())->toBe($data);
});

it('rejects unsupported policy values', function (string $field, mixed $value) {
    $data = validProviderPolicy();
    $data[$field] = $value;

    ProviderPolicy::fromArray($data);
})->with([
    ['eligibility_start', 'contact'],
    ['credit_unit', 'minute'],
    ['rounding', 'nearest'],
    ['credit_method', 'flat'],
    ['accumulation', 'forever'],
])->throws(InvalidArgumentException::class);

it('rejects negative policy amounts', function (string $field) {
    $data = validProviderPolicy();
    $data[$field] = -1;

    ProviderPolicy::fromArray($data);
})->with([
    'minimum_outage_minutes',
    'deductible_minutes_per_incident',
    'fixed_credit_minor',
    'maximum_credit_per_period_minor',
    'compensation_threshold_minutes',
])->throws(InvalidArgumentException::class);
