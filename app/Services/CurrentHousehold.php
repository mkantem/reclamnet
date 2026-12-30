<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Evidence;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CurrentHousehold
{
    private ?int $cachedUserId = null;

    private ?int $cachedHouseholdId = null;

    private bool $hasCachedHousehold = false;

    public function id(): int
    {
        return $this->idOrNull() ?? throw new NotFoundHttpException;
    }

    public function idOrNull(): ?int
    {
        $userId = Auth::id();

        if ($userId === null) {
            $this->cachedUserId = null;
            $this->cachedHouseholdId = null;
            $this->hasCachedHousehold = false;

            return null;
        }

        $normalizedUserId = (int) $userId;

        if ($this->hasCachedHousehold && $this->cachedUserId === $normalizedUserId) {
            return $this->cachedHouseholdId;
        }

        $householdId = Household::query()
            ->where('user_id', $normalizedUserId)
            ->orderBy('id')
            ->value('id');

        $this->cachedUserId = $normalizedUserId;
        $this->cachedHouseholdId = $householdId !== null ? (int) $householdId : null;
        $this->hasCachedHousehold = true;

        return $this->cachedHouseholdId;
    }

    public function ensureForCurrentUser(): Household
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            throw new NotFoundHttpException;
        }

        return $this->ensureForUser($user);
    }

    public function ensureForUser(User $user): Household
    {
        $existing = Household::query()
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->first();

        if ($existing !== null) {
            return $this->rememberForUser($user, $existing);
        }

        $household = DB::transaction(function () use ($user): Household {
            $owned = Household::query()
                ->where('user_id', $user->id)
                ->orderBy('id')
                ->first();

            if ($owned !== null) {
                return $owned;
            }

            if (User::query()->count() === 1) {
                $legacy = Household::query()
                    ->whereNull('user_id')
                    ->orderBy('id')
                    ->first();

                if ($legacy !== null) {
                    $legacy->update(['user_id' => $user->id]);

                    return $legacy;
                }
            }

            return Household::create([
                'user_id' => $user->id,
                'name' => trim($user->name) !== '' ? $user->name."'s household" : 'Household',
                'time_zone' => 'UTC',
            ]);
        });

        return $this->rememberForUser($user, $household);
    }

    private function rememberForUser(User $user, Household $household): Household
    {
        $userId = (int) $user->id;
        $authUserId = Auth::id();

        if (($authUserId !== null && (int) $authUserId === $userId) || $this->cachedUserId === $userId) {
            $this->cachedUserId = $userId;
            $this->cachedHouseholdId = (int) $household->id;
            $this->hasCachedHousehold = true;
        }

        return $household;
    }

    /** @return Builder<Provider> */
    public function providers(): Builder
    {
        return Provider::query()->where('household_id', $this->id());
    }

    public function provider(int $providerId): Provider
    {
        return $this->providers()->findOrFail($providerId);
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

    /** @return Builder<Claim> */
    public function claims(): Builder
    {
        $householdId = $this->id();

        return Claim::query()->whereHas('subscription', function (Builder $query) use ($householdId) {
            $query->where('household_id', $householdId)
                ->whereHas('provider', fn (Builder $provider) => $provider->where('household_id', $householdId));
        });
    }

    public function claim(int $claimId): Claim
    {
        return $this->claims()->findOrFail($claimId);
    }

    /** @return Builder<Evidence> */
    public function evidence(): Builder
    {
        $householdId = $this->id();

        return Evidence::query()->whereHas('outage.subscription', function (Builder $query) use ($householdId) {
            $query->where('household_id', $householdId)
                ->whereHas('provider', fn (Builder $provider) => $provider->where('household_id', $householdId));
        });
    }

    public function evidenceItem(int $evidenceId): Evidence
    {
        return $this->evidence()->findOrFail($evidenceId);
    }
}
