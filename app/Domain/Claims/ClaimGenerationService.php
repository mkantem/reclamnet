<?php

namespace App\Domain\Claims;

use App\Domain\Compensation\CompensationResult;
use App\Domain\Compensation\CompensationService;
use App\Domain\Policies\ProviderPolicy;
use App\Models\Claim;
use App\Models\ClaimItem;
use App\Models\Contact;
use App\Models\Outage;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ClaimGenerationService
{
    /** @var array<string, string> */
    private const INELIGIBLE_LABELS = [
        'outage_not_restored' => 'Outage not yet restored',
        'invalid_outage_duration' => 'Invalid outage timestamps',
        'excluded_classification' => 'Excluded by provider policy',
        'customer_service_report_required' => 'Provider report required by policy',
        'no_eligible_outage_minutes' => 'No eligible minutes inside period',
        'below_minimum_outage_duration' => 'Below minimum duration threshold',
    ];

    public function __construct(
        private readonly CompensationService $compensationService = new CompensationService,
    ) {}

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function presetPeriod(Subscription $subscription, string $preset, ?CarbonImmutable $referenceNow = null): array
    {
        if (! in_array($preset, ['current_month', 'previous_month', 'last_30_days'], true)) {
            throw new InvalidArgumentException("Unsupported claim period preset [{$preset}].");
        }

        $tz = $subscription->time_zone ?: 'UTC';
        $now = ($referenceNow ?? CarbonImmutable::now($tz))->setTimezone($tz);

        if ($preset === 'last_30_days') {
            $end = $now->startOfMinute();

            return [
                'start' => $end->subDays(30),
                'end' => $end,
            ];
        }

        $anchorDay = $subscription->billing_cycle === 'calendar_month'
            ? 1
            : max(1, min(31, (int) $subscription->billing_anchor_day));

        $currentStart = $this->anchorDateForMonth($now->year, $now->month, $anchorDay, $tz);

        if ($now->lessThan($currentStart)) {
            $prev = $now->subMonthNoOverflow();
            $currentStart = $this->anchorDateForMonth($prev->year, $prev->month, $anchorDay, $tz);
        }

        if ($preset === 'previous_month') {
            $prev = $currentStart->subMonthNoOverflow();
            $start = $this->anchorDateForMonth($prev->year, $prev->month, $anchorDay, $tz);

            return [
                'start' => $start,
                'end' => $currentStart,
            ];
        }

        $next = $currentStart->addMonthNoOverflow();
        $end = $this->anchorDateForMonth($next->year, $next->month, $anchorDay, $tz);

        return [
            'start' => $currentStart,
            'end' => $end,
        ];
    }

    /** @return EloquentCollection<int, Claim> */
    public function overlappingClaims(
        Subscription $subscription,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
        ?int $ignoreClaimId = null,
    ): EloquentCollection {
        return $subscription->claims()
            ->where('status', '!=', 'rejected')
            ->where('period_start', '<', $periodEnd)
            ->where('period_end', '>', $periodStart)
            ->when($ignoreClaimId !== null, fn ($query) => $query->where('id', '!=', $ignoreClaimId))
            ->orderBy('period_start')
            ->get();
    }

    /**
     * @return array{
     *     subscription: Subscription,
     *     period_start: CarbonImmutable,
     *     period_end: CarbonImmutable,
     *     period_minutes: int,
     *     period_days: float,
     *     outages: list<array{
     *         outage: Outage,
     *         recorded_minutes: int,
     *         result: CompensationResult,
     *         ineligible_label: ?string,
     *         contact_count: int,
     *         evidence_count: int,
     *         carried_forward: bool
     *     }>,
     *     outage_count: int,
     *     restored_outage_count: int,
     *     open_outage_count: int,
     *     carry_forward_outage_count: int,
     *     carry_forward_minutes: int,
     *     total_recorded_minutes: int,
     *     total_eligible_minutes: int,
     *     full_recorded_days: int,
     *     full_eligible_days: int,
     *     billable_units: int|float,
     *     credit_unit: string,
     *     rounding: string,
     *     credit_method: string,
     *     coverage_percent: float,
     *     meets_full_month_threshold: bool,
     *     threshold_minutes: int,
     *     meets_policy_threshold: bool,
     *     calculated_deduction_minor: int,
     *     contact_count: int,
     *     evidence_count: int
     * }
     */
    public function evaluatePeriod(
        Subscription $subscription,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
        ?CarbonImmutable $referenceNow = null,
        ?int $forClaimId = null,
    ): array {
        $periodMinutes = intdiv($periodEnd->getTimestamp() - $periodStart->getTimestamp(), 60);

        if ($periodEnd->lessThanOrEqualTo($periodStart) || $periodMinutes < 1) {
            throw new InvalidArgumentException('The claim period must be at least one minute long.');
        }

        $subscription->loadMissing('provider');
        $policy = $subscription->provider->policyDefinition();
        $now = $referenceNow ?? CarbonImmutable::now();

        $outages = $subscription->outages()
            ->where('started_at', '<', $periodEnd)
            ->where(function ($query) use ($periodStart): void {
                $query->whereNull('restored_at')
                    ->orWhere('restored_at', '>', $periodStart);
            })
            ->with([
                'contacts' => fn ($query) => $query->orderBy('occurred_at'),
                'evidence' => fn ($query) => $query->orderBy('captured_at')->orderBy('id'),
            ])
            ->orderBy('started_at')
            ->get();

        $items = [];
        $carryForwardRecordedIntervals = [];
        $carryForwardEligibleIntervals = [];
        $currentPeriodRecordedIntervals = [];
        $currentPeriodEligibleIntervals = [];
        $restoredCount = 0;
        $openCount = 0;
        $carryForwardOutageCount = 0;
        $contactCount = 0;
        $evidenceCount = 0;

        if ($policy->accumulation === 'carry_forward') {
            $priorOutages = $subscription->outages()
                ->whereNotNull('restored_at')
                ->where('restored_at', '<=', $periodStart)
                ->whereDoesntHave('claimItems', function ($query) use ($forClaimId): void {
                    $query->whereHas('claim', function ($claimQuery) use ($forClaimId): void {
                        $claimQuery->where('status', '!=', 'rejected')
                            ->when($forClaimId !== null, fn ($q) => $q->where('id', '!=', $forClaimId));
                    });
                })
                ->with([
                    'contacts' => fn ($query) => $query->orderBy('occurred_at'),
                    'evidence' => fn ($query) => $query->orderBy('captured_at')->orderBy('id'),
                ])
                ->orderBy('started_at')
                ->get();

            foreach ($priorOutages as $priorOutage) {
                $priorStart = CarbonImmutable::instance($priorOutage->started_at);
                $priorEnd = CarbonImmutable::instance($priorOutage->restored_at);
                $priorDurationMinutes = intdiv($priorEnd->getTimestamp() - $priorStart->getTimestamp(), 60);

                if ($priorEnd->lessThanOrEqualTo($priorStart) || $priorDurationMinutes < 1) {
                    continue;
                }

                $firstContact = $priorOutage->contacts->firstWhere('contacted', true);
                $pricingEnd = $priorStart->addMinutes(max($periodMinutes, $priorDurationMinutes));

                $result = $this->compensationService->calculate(
                    $priorOutage,
                    $firstContact,
                    $subscription,
                    $priorStart,
                    $pricingEnd,
                );

                if (! $result->eligible || $result->eligibleMinutes <= 0) {
                    continue;
                }

                $recordedMinutes = max(0, $priorDurationMinutes);
                $carryForwardOutageCount++;
                $restoredCount++;
                $carryForwardRecordedIntervals[] = [$priorStart->getTimestamp(), $priorEnd->getTimestamp()];

                $eligibleWindow = $this->eligibleWindow($priorOutage, $firstContact, $policy, $priorStart, $priorEnd);
                if ($eligibleWindow !== null) {
                    $carryForwardEligibleIntervals[] = $eligibleWindow;
                }

                $outageContacts = $priorOutage->contacts->count();
                $outageEvidence = $priorOutage->evidence->count();
                $contactCount += $outageContacts;
                $evidenceCount += $outageEvidence;

                $items[] = [
                    'outage' => $priorOutage,
                    'recorded_minutes' => $recordedMinutes,
                    'result' => $result,
                    'ineligible_label' => null,
                    'contact_count' => $outageContacts,
                    'evidence_count' => $outageEvidence,
                    'carried_forward' => true,
                ];
            }
        }

        foreach ($outages as $outage) {
            $outageStart = CarbonImmutable::instance($outage->started_at);
            $effectiveEnd = $outage->restored_at !== null
                ? CarbonImmutable::instance($outage->restored_at)
                : ($now->lessThan($periodEnd) ? $now : $periodEnd);

            $clippedStart = $outageStart->greaterThan($periodStart) ? $outageStart : $periodStart;
            $clippedEnd = $effectiveEnd->lessThan($periodEnd) ? $effectiveEnd : $periodEnd;
            $recordedMinutes = max(0, intdiv($clippedEnd->getTimestamp() - $clippedStart->getTimestamp(), 60));

            if ($clippedEnd->greaterThan($clippedStart)) {
                $currentPeriodRecordedIntervals[] = [$clippedStart->getTimestamp(), $clippedEnd->getTimestamp()];
            }

            if ($outage->restored_at !== null) {
                $restoredCount++;
            } else {
                $openCount++;
            }

            $firstContact = $outage->contacts->firstWhere('contacted', true);
            $result = $this->compensationService->calculate(
                $outage,
                $firstContact,
                $subscription,
                $periodStart,
                $periodEnd,
            );

            if ($result->eligible) {
                $eligibleWindow = $this->eligibleWindow($outage, $firstContact, $policy, $periodStart, $periodEnd);
                if ($eligibleWindow !== null) {
                    $currentPeriodEligibleIntervals[] = $eligibleWindow;
                }
            }

            $outageContacts = $outage->contacts->count();
            $outageEvidence = $outage->evidence->count();
            $contactCount += $outageContacts;
            $evidenceCount += $outageEvidence;

            $items[] = [
                'outage' => $outage,
                'recorded_minutes' => $recordedMinutes,
                'result' => $result,
                'ineligible_label' => $result->reason === null
                    ? null
                    : (self::INELIGIBLE_LABELS[$result->reason] ?? $result->reason),
                'contact_count' => $outageContacts,
                'evidence_count' => $outageEvidence,
                'carried_forward' => false,
            ];
        }

        $carryForwardRecordedMinutes = $this->mergeIntervalMinutes($carryForwardRecordedIntervals);
        $carryForwardMinutes = $this->mergeIntervalMinutes($carryForwardEligibleIntervals);
        $currentPeriodRecordedMinutes = $this->mergeIntervalMinutes($currentPeriodRecordedIntervals);
        $totalRecordedMinutes = $currentPeriodRecordedMinutes + $carryForwardRecordedMinutes;
        $totalEligibleMinutes = $this->mergeIntervalMinutes([
            ...$carryForwardEligibleIntervals,
            ...$currentPeriodEligibleIntervals,
        ]);

        $meetsPolicyThreshold = $totalEligibleMinutes >= $policy->compensationThresholdMinutes;
        $mergedResults = $totalEligibleMinutes > 0
            ? collect([new CompensationResult(true, null, $totalRecordedMinutes, $totalEligibleMinutes, 0, 0)])
            : collect();
        $periodCredit = $this->compensationService->calculatePeriodCredit(
            $mergedResults,
            $subscription,
            $periodStart,
            $periodEnd,
        );

        $meetsFullMonth = $currentPeriodRecordedMinutes >= (30 * 1440) || $currentPeriodRecordedMinutes >= $periodMinutes;
        $coveragePercent = min(100.0, round(($currentPeriodRecordedMinutes / $periodMinutes) * 100, 1));

        return [
            'subscription' => $subscription,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'period_minutes' => $periodMinutes,
            'period_days' => round($periodMinutes / 1440, 1),
            'outages' => $items,
            'outage_count' => count($items),
            'restored_outage_count' => $restoredCount,
            'open_outage_count' => $openCount,
            'carry_forward_outage_count' => $carryForwardOutageCount,
            'carry_forward_minutes' => $carryForwardMinutes,
            'total_recorded_minutes' => $totalRecordedMinutes,
            'total_eligible_minutes' => $totalEligibleMinutes,
            'full_recorded_days' => intdiv($totalRecordedMinutes, 1440),
            'full_eligible_days' => intdiv($totalEligibleMinutes, 1440),
            'billable_units' => $periodCredit['billable_units'],
            'credit_unit' => $policy->creditUnit,
            'rounding' => $policy->rounding,
            'credit_method' => $policy->creditMethod,
            'coverage_percent' => $coveragePercent,
            'meets_full_month_threshold' => $meetsFullMonth,
            'threshold_minutes' => $policy->compensationThresholdMinutes,
            'meets_policy_threshold' => $meetsPolicyThreshold,
            'calculated_deduction_minor' => $periodCredit['credit_minor'],
            'contact_count' => $contactCount,
            'evidence_count' => $evidenceCount,
        ];
    }

    public function createClaim(
        Subscription $subscription,
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
        ?int $requestedMinor = null,
        ?string $notes = null,
    ): Claim {
        if ($requestedMinor !== null && $requestedMinor < 0) {
            throw new InvalidArgumentException('Requested compensation amount must be non-negative.');
        }

        return DB::transaction(function () use ($subscription, $periodStart, $periodEnd, $requestedMinor, $notes): Claim {
            $lockedSubscription = Subscription::query()
                ->whereKey($subscription->id)
                ->lockForUpdate()
                ->firstOrFail();

            $summary = $this->evaluatePeriod($lockedSubscription, $periodStart, $periodEnd);

            $claim = Claim::create([
                'subscription_id' => $lockedSubscription->id,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'status' => 'draft',
                'requested_at' => now(),
                'requested_minor' => $requestedMinor ?? $summary['calculated_deduction_minor'],
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            ]);

            $this->replaceItems($claim, $summary['outages'], $summary['meets_policy_threshold']);

            return $claim->load(['subscription.provider', 'items.outage.contacts', 'items.outage.evidence']);
        });
    }

    public function syncDraftClaim(Claim $claim): Claim
    {
        return DB::transaction(function () use ($claim): Claim {
            $lockedClaim = Claim::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->status !== 'draft') {
                throw new InvalidArgumentException('Only draft claims can be recalculated.');
            }

            $lockedClaim->loadMissing('subscription.provider');
            $summary = $this->evaluatePeriod(
                $lockedClaim->subscription,
                CarbonImmutable::instance($lockedClaim->period_start),
                CarbonImmutable::instance($lockedClaim->period_end),
                forClaimId: $lockedClaim->id,
            );

            $lockedClaim->update([
                'requested_minor' => $summary['calculated_deduction_minor'],
            ]);

            $this->replaceItems($lockedClaim, $summary['outages'], $summary['meets_policy_threshold']);

            return $lockedClaim->fresh(['subscription.provider', 'items.outage.contacts', 'items.outage.evidence']);
        });
    }

    /**
     * @param  list<array{outage: Outage, result: CompensationResult}>  $evaluatedOutages
     */
    private function replaceItems(Claim $claim, array $evaluatedOutages, bool $meetsPolicyThreshold): void
    {
        $claim->items()->delete();

        if (! $meetsPolicyThreshold) {
            return;
        }

        foreach ($evaluatedOutages as $item) {
            if (! $item['result']->eligible || $item['result']->eligibleMinutes <= 0) {
                continue;
            }

            ClaimItem::create([
                'claim_id' => $claim->id,
                'outage_id' => $item['outage']->id,
                'eligible_minutes' => $item['result']->eligibleMinutes,
                'requested_minor' => $item['result']->potentialCreditMinor,
            ]);
        }
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private function eligibleWindow(
        Outage $outage,
        ?Contact $firstContact,
        ProviderPolicy $policy,
        CarbonImmutable $windowStart,
        CarbonImmutable $windowEnd,
    ): ?array {
        if ($outage->restored_at === null) {
            return null;
        }

        $outageStart = CarbonImmutable::instance($outage->started_at);
        $outageEnd = CarbonImmutable::instance($outage->restored_at);
        $effectiveStart = $outageStart;

        if ($policy->eligibilityStart === 'first_report') {
            $firstReportAt = $outage->reported_at !== null
                ? CarbonImmutable::instance($outage->reported_at)
                : ($firstContact !== null && $firstContact->contacted !== false
                    ? CarbonImmutable::instance($firstContact->occurred_at)
                    : null);

            if ($firstReportAt === null) {
                return null;
            }

            if ($firstReportAt->greaterThan($effectiveStart)) {
                $effectiveStart = $firstReportAt;
            }
        }

        $effectiveStart = $effectiveStart->addMinutes($policy->deductibleMinutesPerIncident);

        $eligibleStart = $effectiveStart->greaterThan($windowStart) ? $effectiveStart : $windowStart;
        $eligibleEnd = $outageEnd->lessThan($windowEnd) ? $outageEnd : $windowEnd;

        if ($eligibleEnd->lessThanOrEqualTo($eligibleStart)) {
            return null;
        }

        return [$eligibleStart->getTimestamp(), $eligibleEnd->getTimestamp()];
    }

    /**
     * @param  list<array{0: int, 1: int}>  $intervals
     */
    private function mergeIntervalMinutes(array $intervals): int
    {
        $valid = array_values(array_filter(
            $intervals,
            static fn (array $interval): bool => $interval[1] > $interval[0],
        ));

        if ($valid === []) {
            return 0;
        }

        usort($valid, static fn (array $a, array $b): int => $a[0] <=> $b[0] ?: $a[1] <=> $b[1]);

        $merged = [];

        foreach ($valid as [$start, $end]) {
            if ($merged === [] || $start > $merged[count($merged) - 1][1]) {
                $merged[] = [$start, $end];
            } elseif ($end > $merged[count($merged) - 1][1]) {
                $merged[count($merged) - 1][1] = $end;
            }
        }

        $totalMinutes = 0;

        foreach ($merged as [$start, $end]) {
            $totalMinutes += intdiv($end - $start, 60);
        }

        return $totalMinutes;
    }

    private function anchorDateForMonth(int $year, int $month, int $anchorDay, string $tz): CarbonImmutable
    {
        $daysInMonth = CarbonImmutable::create($year, $month, 1, 0, 0, 0, $tz)->daysInMonth;

        return CarbonImmutable::create($year, $month, min($anchorDay, $daysInMonth), 0, 0, 0, $tz);
    }
}
