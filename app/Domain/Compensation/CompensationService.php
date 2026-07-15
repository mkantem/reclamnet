<?php

namespace App\Domain\Compensation;

use App\Domain\Policies\ProviderPolicy;
use App\Models\Contact;
use App\Models\Outage;
use App\Models\Subscription;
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
        if ($periodEnd->lessThanOrEqualTo($periodStart)) {
            throw new InvalidArgumentException('The billing period must have a positive duration.');
        }

        if ($outage->restored_at === null) {
            return $this->ineligible('outage_not_restored');
        }

        $policy = $subscription->provider->policyDefinition();
        $outageStart = $this->immutable($outage->started_at);
        $outageEnd = $this->immutable($outage->restored_at);
        $outageMinutes = $this->minutesBetween($outageStart, $outageEnd);

        if ($outageEnd->lessThanOrEqualTo($outageStart)) {
            return $this->ineligible('invalid_outage_duration', $outageMinutes);
        }

        if ($outage->classification !== null && in_array($outage->classification, $policy->excludedClassifications, true)) {
            return $this->ineligible('excluded_classification', $outageMinutes);
        }

        if (($policy->requireCustomerServiceReport || $policy->eligibilityStart === 'first_report') && $firstContact === null) {
            return $this->ineligible('customer_service_report_required', $outageMinutes);
        }

        $eligibleStart = $outageStart;
        if ($policy->eligibilityStart === 'first_report') {
            $eligibleStart = $this->laterOf($eligibleStart, $this->immutable($firstContact->occurred_at));
        }

        $eligibleStart = $this->laterOf($eligibleStart, $periodStart);
        $eligibleEnd = $this->earlierOf($outageEnd, $periodEnd);
        $eligibleMinutes = $this->minutesBetween($eligibleStart, $eligibleEnd);

        if ($eligibleMinutes <= 0) {
            return $this->ineligible('no_eligible_outage_minutes', $outageMinutes);
        }

        $eligibleMinutes = max(0, $eligibleMinutes - $policy->deductibleMinutesPerIncident);

        if ($eligibleMinutes === 0) {
            return $this->ineligible('no_eligible_outage_minutes', $outageMinutes);
        }

        if ($eligibleMinutes < $policy->minimumOutageMinutes) {
            return $this->ineligible('below_minimum_outage_duration', $outageMinutes, $eligibleMinutes);
        }

        $unitMinutes = $policy->creditUnit === 'hour' ? 60 : 1440;
        $billableUnits = $this->billableUnits($eligibleMinutes, $unitMinutes, $policy->rounding);
        $credit = $policy->creditMethod === 'proportional_monthly'
            ? intdiv($subscription->monthly_price_minor * $eligibleMinutes, $this->minutesBetween($periodStart, $periodEnd))
            : $this->fixedUnitCredit($eligibleMinutes, $unitMinutes, $policy);

        if ($policy->maximumCreditPerPeriodMinor !== null) {
            $credit = min($credit, $policy->maximumCreditPerPeriodMinor);
        }

        return new CompensationResult(true, null, $outageMinutes, $eligibleMinutes, $billableUnits, $credit);
    }

    public function unclaimedEligibleMinutes(Collection $results, ProviderPolicy $policy): int
    {
        $minutes = $results
            ->filter(fn (mixed $result): bool => $result instanceof CompensationResult && $result->eligible)
            ->sum(fn (CompensationResult $result): int => $result->eligibleMinutes);

        return $minutes >= $policy->compensationThresholdMinutes ? $minutes : 0;
    }

    private function fixedUnitCredit(int $eligibleMinutes, int $unitMinutes, ProviderPolicy $policy): int
    {
        return match ($policy->rounding) {
            'floor' => $policy->fixedCreditMinor * intdiv($eligibleMinutes, $unitMinutes),
            'ceil' => $policy->fixedCreditMinor * intdiv($eligibleMinutes + $unitMinutes - 1, $unitMinutes),
            'exact' => intdiv($policy->fixedCreditMinor * $eligibleMinutes, $unitMinutes),
        };
    }

    private function billableUnits(int $eligibleMinutes, int $unitMinutes, string $rounding): int|float
    {
        return match ($rounding) {
            'floor' => intdiv($eligibleMinutes, $unitMinutes),
            'ceil' => intdiv($eligibleMinutes + $unitMinutes - 1, $unitMinutes),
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
