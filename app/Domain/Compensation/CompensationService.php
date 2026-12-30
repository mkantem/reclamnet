<?php

namespace App\Domain\Compensation;

use App\Domain\Policies\ProviderPolicy;
use App\Models\Contact;
use App\Models\Outage;
use App\Models\Subscription;
use Brick\Math\BigInteger;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class CompensationService
{
    public function calculate(
        Outage $outage,
        ?Contact $firstContact,
        Subscription $subscription,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
    ): CompensationResult {
        $periodMinutes = $this->minutesBetween($periodStart, $periodEnd);

        if ($periodEnd->lessThanOrEqualTo($periodStart) || $periodMinutes < 1) {
            throw new InvalidArgumentException('The billing period must be at least one minute long.');
        }

        if ($outage->restored_at === null) {
            return $this->ineligible('outage_not_restored');
        }

        $policy = $subscription->provider->policyDefinition();
        $outageStart = $this->immutable($outage->started_at);
        $outageEnd = $this->immutable($outage->restored_at);
        $outageMinutes = $this->minutesBetween($outageStart, $outageEnd);
        $validFirstContact = $firstContact !== null && $firstContact->contacted !== false
            ? $firstContact
            : null;
        $firstReportAt = $outage->reported_at !== null
            ? $this->immutable($outage->reported_at)
            : ($validFirstContact === null ? null : $this->immutable($validFirstContact->occurred_at));

        if ($outageEnd->lessThanOrEqualTo($outageStart)) {
            return $this->ineligible('invalid_outage_duration', $outageMinutes);
        }

        $classification = Outage::normalizeClassification($outage->classification);
        $excludedClassifications = array_map(Outage::normalizeClassification(...), $policy->excludedClassifications);

        if ($classification !== null && in_array($classification, $excludedClassifications, true)) {
            return $this->ineligible('excluded_classification', $outageMinutes);
        }

        if (($policy->requireCustomerServiceReport || $policy->eligibilityStart === 'first_report') && $firstReportAt === null) {
            return $this->ineligible('customer_service_report_required', $outageMinutes);
        }

        $effectiveStart = $outageStart;
        if ($policy->eligibilityStart === 'first_report') {
            $effectiveStart = $this->laterOf($effectiveStart, $firstReportAt);
        }

        $effectiveStart = $effectiveStart->addMinutes($policy->deductibleMinutesPerIncident);
        $effectiveEligibleMinutes = $this->minutesBetween($effectiveStart, $outageEnd);

        if ($effectiveEligibleMinutes <= 0) {
            return $this->ineligible('no_eligible_outage_minutes', $outageMinutes);
        }

        if ($effectiveEligibleMinutes < $policy->minimumOutageMinutes) {
            return $this->ineligible('below_minimum_outage_duration', $outageMinutes, $effectiveEligibleMinutes);
        }

        $eligibleStart = $this->laterOf($effectiveStart, $periodStart);
        $eligibleEnd = $this->earlierOf($outageEnd, $periodEnd);
        $eligibleMinutes = $this->minutesBetween($eligibleStart, $eligibleEnd);

        if ($eligibleMinutes <= 0) {
            return $this->ineligible('no_eligible_outage_minutes', $outageMinutes);
        }

        $unitMinutes = $policy->creditUnit === 'hour' ? 60 : 1440;
        $billableUnits = $this->billableUnits($eligibleMinutes, $unitMinutes, $policy->rounding);
        $credit = $this->creditForMinutes(
            $eligibleMinutes,
            $unitMinutes,
            $periodMinutes,
            $subscription->monthly_price_minor,
            $policy,
        );

        return new CompensationResult(true, null, $outageMinutes, $eligibleMinutes, $billableUnits, $credit);
    }

    /**
     * Calculates cumulative period credit from all eligible results in one billing period,
     * applying the policy's unit, rounding, threshold, and period cap to the combined eligible minutes.
     *
     * @param  Collection<int, CompensationResult>  $results
     * @return array{eligible_minutes: int, billable_units: int|float, credit_minor: int}
     */
    public function calculatePeriodCredit(
        Collection $results,
        Subscription $subscription,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
    ): array {
        $periodMinutes = $this->minutesBetween($periodStart, $periodEnd);

        if ($periodEnd->lessThanOrEqualTo($periodStart) || $periodMinutes < 1) {
            throw new InvalidArgumentException('The billing period must be at least one minute long.');
        }

        $policy = $subscription->provider->policyDefinition();
        $totalEligibleMinutes = (int) $results
            ->filter(fn (mixed $result): bool => $result instanceof CompensationResult && $result->eligible)
            ->sum(fn (CompensationResult $result): int => $result->eligibleMinutes);

        if ($totalEligibleMinutes <= 0 || $totalEligibleMinutes < $policy->compensationThresholdMinutes) {
            return [
                'eligible_minutes' => $totalEligibleMinutes,
                'billable_units' => 0,
                'credit_minor' => 0,
            ];
        }

        $unitMinutes = $policy->creditUnit === 'hour' ? 60 : 1440;
        $billableUnits = $this->billableUnits($totalEligibleMinutes, $unitMinutes, $policy->rounding);
        $credit = $this->creditForMinutes(
            $totalEligibleMinutes,
            $unitMinutes,
            $periodMinutes,
            $subscription->monthly_price_minor,
            $policy,
        );

        if ($policy->maximumCreditPerPeriodMinor !== null) {
            $credit = min($credit, $policy->maximumCreditPerPeriodMinor);
        }

        return [
            'eligible_minutes' => $totalEligibleMinutes,
            'billable_units' => $billableUnits,
            'credit_minor' => $credit,
        ];
    }

    /**
     * Totals incident results already scoped to one billing period, then applies that period's credit cap.
     * Task 6 owns selecting the results for the relevant billing period.
     *
     * @param  Collection<int, CompensationResult>  $results
     */
    public function totalPotentialCreditForPeriod(Collection $results, ProviderPolicy $policy): int
    {
        $credit = (int) $results
            ->filter(fn (mixed $result): bool => $result instanceof CompensationResult && $result->eligible)
            ->sum(fn (CompensationResult $result): int => $result->potentialCreditMinor);

        return $policy->maximumCreditPerPeriodMinor === null
            ? $credit
            : min($credit, $policy->maximumCreditPerPeriodMinor);
    }

    /**
     * Returns eligible minutes from results already scoped to the appropriate billing or carry-forward window.
     * Task 6 owns selecting those results from storage.
     *
     * @param  Collection<int, CompensationResult>  $results
     */
    public function unclaimedEligibleMinutes(Collection $results, ProviderPolicy $policy): int
    {
        $minutes = $results
            ->filter(fn (mixed $result): bool => $result instanceof CompensationResult && $result->eligible)
            ->sum(fn (CompensationResult $result): int => $result->eligibleMinutes);

        return $minutes >= $policy->compensationThresholdMinutes ? $minutes : 0;
    }

    private function creditForMinutes(
        int $eligibleMinutes,
        int $unitMinutes,
        int $periodMinutes,
        int $monthlyPriceMinor,
        ProviderPolicy $policy,
    ): int {
        if ($policy->creditMethod === 'fixed_per_unit') {
            return $this->fixedUnitCredit($eligibleMinutes, $unitMinutes, $policy);
        }

        if ($monthlyPriceMinor <= 0 || $eligibleMinutes <= 0) {
            return 0;
        }

        $effectiveMinutes = $policy->rounding === 'exact'
            ? BigInteger::of($eligibleMinutes)
            : BigInteger::of((int) $this->billableUnits($eligibleMinutes, $unitMinutes, $policy->rounding))
                ->multipliedBy($unitMinutes);

        $computed = BigInteger::of($monthlyPriceMinor)
            ->multipliedBy($effectiveMinutes)
            ->quotient($periodMinutes);

        return $computed->isGreaterThan($monthlyPriceMinor)
            ? $monthlyPriceMinor
            : $computed->toInt();
    }

    private function fixedUnitCredit(int $eligibleMinutes, int $unitMinutes, ProviderPolicy $policy): int
    {
        if ($eligibleMinutes <= 0 || ($policy->fixedCreditMinor ?? 0) <= 0) {
            return 0;
        }

        $fixedCredit = BigInteger::of($policy->fixedCreditMinor ?? 0);

        $amount = match ($policy->rounding) {
            'floor' => $fixedCredit->multipliedBy(intdiv($eligibleMinutes, $unitMinutes)),
            'ceil' => $fixedCredit->multipliedBy(
                BigInteger::of($eligibleMinutes)->plus($unitMinutes - 1)->quotient($unitMinutes),
            ),
            'exact' => $fixedCredit->multipliedBy($eligibleMinutes)->quotient($unitMinutes),
        };

        return $amount->isGreaterThan(PHP_INT_MAX)
            ? PHP_INT_MAX
            : $amount->toInt();
    }

    private function billableUnits(int $eligibleMinutes, int $unitMinutes, string $rounding): int|float
    {
        return match ($rounding) {
            'floor' => intdiv($eligibleMinutes, $unitMinutes),
            'ceil' => BigInteger::of($eligibleMinutes)->plus($unitMinutes - 1)->quotient($unitMinutes)->toInt(),
            'exact' => $eligibleMinutes / $unitMinutes,
        };
    }

    private function ineligible(string $reason, int $outageMinutes = 0, int $eligibleMinutes = 0): CompensationResult
    {
        return new CompensationResult(false, $reason, $outageMinutes, $eligibleMinutes, 0, 0);
    }

    private function immutable(DateTimeInterface $value): CarbonImmutable
    {
        return CarbonImmutable::instance($value);
    }

    private function minutesBetween(CarbonImmutable $start, CarbonImmutable $end): int
    {
        return max(0, intdiv($end->getTimestamp() - $start->getTimestamp(), 60));
    }

    private function laterOf(CarbonImmutable $first, CarbonImmutable $second): CarbonImmutable
    {
        return $first->greaterThan($second) ? $first : $second;
    }

    private function earlierOf(CarbonImmutable $first, CarbonImmutable $second): CarbonImmutable
    {
        return $first->lessThan($second) ? $first : $second;
    }
}
