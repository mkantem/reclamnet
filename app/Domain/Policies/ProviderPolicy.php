<?php

namespace App\Domain\Policies;

use InvalidArgumentException;

final readonly class ProviderPolicy
{
    /**
     * @param  list<string>  $excludedClassifications
     */
    public function __construct(
        public string $eligibilityStart,
        public bool $requireCustomerServiceReport,
        public int $minimumOutageMinutes,
        public int $deductibleMinutesPerIncident,
        public string $creditUnit,
        public string $rounding,
        public string $creditMethod,
        public ?int $fixedCreditMinor,
        public ?int $maximumCreditPerPeriodMinor,
        public string $accumulation,
        public int $compensationThresholdMinutes,
        public array $excludedClassifications,
    ) {
        if (! in_array($eligibilityStart, ['outage_start', 'first_report'], true)) {
            throw new InvalidArgumentException('eligibility_start is invalid.');
        }

        if ($minimumOutageMinutes < 0) {
            throw new InvalidArgumentException('minimum_outage_minutes must be a non-negative integer.');
        }

        if ($deductibleMinutesPerIncident < 0) {
            throw new InvalidArgumentException('deductible_minutes_per_incident must be a non-negative integer.');
        }

        if (! in_array($creditUnit, ['hour', 'day'], true)) {
            throw new InvalidArgumentException('credit_unit is invalid.');
        }

        if (! in_array($rounding, ['floor', 'ceil', 'exact'], true)) {
            throw new InvalidArgumentException('rounding is invalid.');
        }

        if (! in_array($creditMethod, ['proportional_monthly', 'fixed_per_unit'], true)) {
            throw new InvalidArgumentException('credit_method is invalid.');
        }

        if ($fixedCreditMinor !== null && $fixedCreditMinor < 0) {
            throw new InvalidArgumentException('fixed_credit_minor must be a non-negative integer.');
        }

        if ($creditMethod === 'fixed_per_unit' && $fixedCreditMinor === null) {
            throw new InvalidArgumentException('fixed_credit_minor is required for fixed_per_unit policies.');
        }

        if ($creditMethod !== 'fixed_per_unit' && $fixedCreditMinor !== null) {
            throw new InvalidArgumentException('fixed_credit_minor is only allowed for fixed_per_unit policies.');
        }

        if ($maximumCreditPerPeriodMinor !== null && $maximumCreditPerPeriodMinor < 0) {
            throw new InvalidArgumentException('maximum_credit_per_period_minor must be a non-negative integer.');
        }

        if (! in_array($accumulation, ['billing_period', 'carry_forward'], true)) {
            throw new InvalidArgumentException('accumulation is invalid.');
        }

        if ($compensationThresholdMinutes < 0) {
            throw new InvalidArgumentException('compensation_threshold_minutes must be a non-negative integer.');
        }

        if (array_filter($excludedClassifications, fn (mixed $item): bool => ! is_string($item)) !== []) {
            throw new InvalidArgumentException('excluded_classifications must be a list of strings.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $creditMethod = self::enum($data, 'credit_method', ['proportional_monthly', 'fixed_per_unit']);
        $fixedCreditMinor = self::nullableNonNegativeInteger($data, 'fixed_credit_minor');

        if ($creditMethod === 'fixed_per_unit' && $fixedCreditMinor === null) {
            throw new InvalidArgumentException('fixed_credit_minor is required for fixed_per_unit policies.');
        }

        if ($creditMethod !== 'fixed_per_unit' && $fixedCreditMinor !== null) {
            throw new InvalidArgumentException('fixed_credit_minor is only allowed for fixed_per_unit policies.');
        }

        return new self(
            eligibilityStart: self::enum($data, 'eligibility_start', ['outage_start', 'first_report']),
            requireCustomerServiceReport: self::boolean($data, 'require_customer_service_report'),
            minimumOutageMinutes: self::nonNegativeInteger($data, 'minimum_outage_minutes'),
            deductibleMinutesPerIncident: self::nonNegativeInteger($data, 'deductible_minutes_per_incident'),
            creditUnit: self::enum($data, 'credit_unit', ['hour', 'day']),
            rounding: self::enum($data, 'rounding', ['floor', 'ceil', 'exact']),
            creditMethod: $creditMethod,
            fixedCreditMinor: $fixedCreditMinor,
            maximumCreditPerPeriodMinor: self::nullableNonNegativeInteger($data, 'maximum_credit_per_period_minor'),
            accumulation: self::enum($data, 'accumulation', ['billing_period', 'carry_forward']),
            compensationThresholdMinutes: self::nonNegativeInteger($data, 'compensation_threshold_minutes'),
            excludedClassifications: self::stringList($data, 'excluded_classifications'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'eligibility_start' => $this->eligibilityStart,
            'require_customer_service_report' => $this->requireCustomerServiceReport,
            'minimum_outage_minutes' => $this->minimumOutageMinutes,
            'deductible_minutes_per_incident' => $this->deductibleMinutesPerIncident,
            'credit_unit' => $this->creditUnit,
            'rounding' => $this->rounding,
            'credit_method' => $this->creditMethod,
            'fixed_credit_minor' => $this->fixedCreditMinor,
            'maximum_credit_per_period_minor' => $this->maximumCreditPerPeriodMinor,
            'accumulation' => $this->accumulation,
            'compensation_threshold_minutes' => $this->compensationThresholdMinutes,
            'excluded_classifications' => $this->excludedClassifications,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $allowed
     */
    private static function enum(array $data, string $field, array $allowed): string
    {
        $value = $data[$field] ?? null;

        if (! is_string($value) || ! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("{$field} is invalid.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function boolean(array $data, string $field): bool
    {
        $value = $data[$field] ?? null;

        if (! is_bool($value)) {
            throw new InvalidArgumentException("{$field} must be a boolean.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function nonNegativeInteger(array $data, string $field): int
    {
        $value = $data[$field] ?? null;

        if (! is_int($value) || $value < 0) {
            throw new InvalidArgumentException("{$field} must be a non-negative integer.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function nullableNonNegativeInteger(array $data, string $field): ?int
    {
        $value = $data[$field] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_int($value) || $value < 0) {
            throw new InvalidArgumentException("{$field} must be a non-negative integer.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private static function stringList(array $data, string $field): array
    {
        $value = $data[$field] ?? null;

        if (! is_array($value) || array_filter($value, fn (mixed $item): bool => ! is_string($item)) !== []) {
            throw new InvalidArgumentException("{$field} must be a list of strings.");
        }

        return array_values($value);
    }
}
