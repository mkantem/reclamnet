<?php

namespace App\Livewire;

use App\Models\Claim;
use App\Models\Outage;
use App\Services\CurrentHousehold;
use App\Support\Money;
use Brick\Math\BigInteger;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    private const PENDING_CLAIM_STATUSES = ['draft', 'requested', 'pending', 'submitted', 'under_review'];

    private const APPROVED_CLAIM_STATUSES = ['partially_approved', 'approved', 'applied'];

    public function restoreOutage(int $outageId): void
    {
        $outage = app(CurrentHousehold::class)->outage($outageId);

        DB::transaction(function () use ($outage): void {
            $lockedOutage = Outage::whereKey($outage->id)->lockForUpdate()->firstOrFail();

            if ($lockedOutage->restored_at !== null) {
                return;
            }

            $linkedToLockedClaim = $lockedOutage->claimItems()
                ->whereHas('claim', fn ($query) => $query->where('status', '!=', 'draft'))
                ->exists();

            if ($linkedToLockedClaim) {
                return;
            }

            $restoredAt = Carbon::now();

            if ($restoredAt->lt($lockedOutage->started_at)) {
                $restoredAt = $lockedOutage->started_at->copy();
            }

            if ($lockedOutage->reported_at !== null && $restoredAt->lt($lockedOutage->reported_at)) {
                $restoredAt = $lockedOutage->reported_at->copy();
            }

            $lockedOutage->update([
                'restored_at' => $restoredAt,
                'status' => 'restored',
            ]);
        });
    }

    public function render(): View
    {
        $household = app(CurrentHousehold::class);

        if ($household->idOrNull() === null) {
            return view('livewire.dashboard-empty')->layout('components.layouts.app');
        }

        $subscriptionQuery = $household->subscriptions();
        $subscriptions = (clone $subscriptionQuery)
            ->where('active', true)
            ->with('provider')
            ->get();

        $outageQuery = $household->outages();
        $recentOutages = (clone $outageQuery)
            ->with(['subscription.provider'])
            ->latest('started_at')
            ->limit(5)
            ->get();

        $claimQuery = Claim::whereIn('subscription_id', (clone $subscriptionQuery)->select('id'));
        $pendingClaims = (clone $claimQuery)
            ->whereIn('status', [...self::PENDING_CLAIM_STATUSES, 'partially_approved'])
            ->with('subscription:id,name,currency')
            ->latest('period_end')
            ->limit(4)
            ->get();

        $activeOutages = (clone $outageQuery)
            ->whereIn('status', ['open', 'active'])
            ->with('subscription.provider')
            ->oldest('started_at')
            ->get();

        $now = now();
        $windowStart = $now->copy()->subDays(30);
        $outageCount = (clone $outageQuery)->whereBetween('started_at', [$windowStart, $now])->count();

        $totalMinutes = (int) $outageQuery->where('status', 'restored')
            ->whereNotNull('restored_at')
            ->where('started_at', '<', $now)
            ->where('restored_at', '>', $windowStart)
            ->get(['started_at', 'restored_at'])
            ->sum(function (Outage $outage) use ($windowStart, $now): int {
                $start = $outage->started_at->greaterThan($windowStart) ? $outage->started_at : $windowStart;
                $end = $outage->restored_at->lessThan($now) ? $outage->restored_at : $now;

                return max(0, intdiv($end->getTimestamp() - $start->getTimestamp(), 60));
            });

        $claimAmounts = $claimQuery->whereIn('status', [...self::APPROVED_CLAIM_STATUSES, ...self::PENDING_CLAIM_STATUSES])
            ->with('subscription:id,currency')
            ->get(['subscription_id', 'status', 'approved_minor', 'requested_minor'])
            ->groupBy(fn (Claim $claim) => Money::normalizeCurrency($claim->subscription->currency))
            ->sortKeys()
            ->map($this->summarizeClaims(...));

        return view('livewire.dashboard', [
            'subscriptions' => $subscriptions,
            'hasSubscriptions' => $subscriptions->isNotEmpty() || $subscriptionQuery->exists(),
            'recentOutages' => $recentOutages,
            'pendingClaims' => $pendingClaims,
            'stats' => [
                'outages_30d' => $outageCount,
                'total_outage_minutes_30d' => $totalMinutes,
                'total_outage_days_30d' => intdiv($totalMinutes, 1440),
                'total_outage_hours_30d' => round($totalMinutes / 60, 1),
                'claim_amounts' => $claimAmounts,
                'active_subscriptions' => $subscriptions->count(),
            ],
            'serviceHealth' => [
                'active_count' => $activeOutages->count(),
                'primary_outage' => $activeOutages->first(),
                'all_operational' => $activeOutages->isEmpty(),
            ],
        ])->layout('components.layouts.app');
    }

    /** @param Collection<int, Claim> $claims */
    private function summarizeClaims(Collection $claims): array
    {
        $approvedAmounts = $claims->whereIn('status', self::APPROVED_CLAIM_STATUSES)->pluck('approved_minor')->whereNotNull();
        $pendingAmounts = $claims->whereIn('status', self::PENDING_CLAIM_STATUSES)->pluck('requested_minor');
        $knownPendingAmounts = $pendingAmounts->whereNotNull();

        $approved = $approvedAmounts->isEmpty() ? null : BigInteger::sum(...$approvedAmounts);
        $pending = $knownPendingAmounts->isEmpty() ? null : BigInteger::sum(...$knownPendingAmounts);
        $total = $approved === null && $pending === null ? null : BigInteger::sum($approved ?? 0, $pending ?? 0);

        return [
            'approved' => $approved?->__toString(),
            'pending' => $pending?->__toString(),
            'total' => $total?->__toString(),
            'pending_unknown' => $pendingAmounts->count() > $knownPendingAmounts->count(),
        ];
    }
}
