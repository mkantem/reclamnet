<?php

namespace App\Livewire\Outages;

use App\Models\Outage;
use App\Services\CurrentHousehold;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $subscriptionId = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $search = '';

    public function updatedSubscriptionId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('subscriptionId', 'status', 'search');
        $this->resetPage();
    }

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
            return view('livewire.outages.index', [
                'outages' => new LengthAwarePaginator([], 0, 12),
                'subscriptions' => collect(),
                'hasAnyOutages' => false,
                'hasActiveFilters' => false,
            ])->layout('components.layouts.app');
        }

        $baseQuery = $household->outages();
        $hasAnyOutages = (clone $baseQuery)->exists();

        $subscriptionFilter = $this->subscriptionId !== '' && ctype_digit($this->subscriptionId)
            ? (int) $this->subscriptionId
            : null;
        $statusFilter = in_array($this->status, ['open', 'restored'], true) ? $this->status : null;
        $search = mb_substr(trim($this->search), 0, 100);
        $hasActiveFilters = $subscriptionFilter !== null || $statusFilter !== null || $search !== '';

        $query = (clone $baseQuery)
            ->with('subscription.provider')
            ->when(
                $subscriptionFilter !== null,
                fn (Builder $q) => $q->where('subscription_id', $subscriptionFilter),
            )
            ->when($statusFilter === 'open', fn (Builder $q) => $q->whereNull('restored_at'))
            ->when($statusFilter === 'restored', fn (Builder $q) => $q->whereNotNull('restored_at'))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = '%'.addcslashes($search, '\\%_').'%';
                $q->where(function (Builder $nested) use ($term): void {
                    $nested->where('notes', 'like', $term)
                        ->orWhere('classification', 'like', $term)
                        ->orWhereHas('subscription', fn (Builder $sub) => $sub->where('name', 'like', $term))
                        ->orWhereHas('subscription.provider', fn (Builder $prov) => $prov->where('name', 'like', $term));
                });
            })
            ->latest('started_at')
            ->latest('id');

        $outages = (clone $query)->paginate(12);

        if ($outages->isEmpty() && $outages->currentPage() > 1) {
            $lastPage = max(1, $outages->lastPage());
            $this->setPage($lastPage);
            $outages = $query->paginate(12, ['*'], 'page', $lastPage);
        }

        return view('livewire.outages.index', [
            'outages' => $outages,
            'subscriptions' => $household->subscriptions()->with('provider')->orderBy('name')->get(),
            'hasAnyOutages' => $hasAnyOutages,
            'hasActiveFilters' => $hasActiveFilters,
        ])->layout('components.layouts.app');
    }
}
