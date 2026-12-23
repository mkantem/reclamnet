<?php

namespace App\Services;

use App\Models\Household;
use App\Models\Outage;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CurrentHousehold
{
    public function id(): int
    {
        return $this->idOrNull() ?? throw new NotFoundHttpException;
    }

    public function idOrNull(): ?int
    {
        return Household::query()->orderBy('id')->value('id');
    }

    /** @return Builder<Subscription> */
    public function subscriptions(): Builder
    {
        $householdId = $this->id();

        return Subscription::query()
            ->where('household_id', $householdId)
            ->whereHas('provider', fn (Builder $query) => $query->where('household_id', $householdId));
    }

    public function subscription(int $subscriptionId): Subscription
    {
        return $this->subscriptions()->findOrFail($subscriptionId);
    }

    /** @return Builder<Outage> */
    public function outages(): Builder
    {
        $householdId = $this->id();

        return Outage::query()->whereHas('subscription', function (Builder $query) use ($householdId) {
            $query->where('household_id', $householdId)
                ->whereHas('provider', fn (Builder $provider) => $provider->where('household_id', $householdId));
        });
    }

    public function outage(int $outageId): Outage
    {
        return $this->outages()->findOrFail($outageId);
    }
}
