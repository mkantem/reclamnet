<?php

namespace App\Livewire\Claims;

use App\Models\Claim;
use App\Services\CurrentHousehold;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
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

    public function updatedSubscriptionId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('subscriptionId', 'status');
        $this->resetPage();
    }

    public function render(): View
    {
        $household = app(CurrentHousehold::class);

        if ($household->idOrNull() === null) {
            return view('livewire.claims.index', [
                'claims' => new LengthAwarePaginator([], 0, 12),
                'subscriptions' => collect(),
                'hasSubscriptions' => false,
                'hasAnyClaims' => false,
                'hasActiveFilters' => false,
                'statusOptions' => Claim::STATUSES,
            ])->layout('components.layouts.app');
        }

        $baseQuery = $household->claims();
        $hasAnyClaims = (clone $baseQuery)->exists();

        $subscriptionFilter = $this->subscriptionId !== '' && ctype_digit($this->subscriptionId)
            ? (int) $this->subscriptionId
            : null;
        $statusFilter = $this->status !== '' && array_key_exists($this->status, Claim::STATUSES)
            ? $this->status
            : null;
        $hasActiveFilters = $subscriptionFilter !== null || $statusFilter !== null;

        $query = (clone $baseQuery)
            ->with(['subscription.provider'])
            ->withCount('items')
            ->when(
                $subscriptionFilter !== null,
                fn (Builder $q) => $q->where('subscription_id', $subscriptionFilter),
            )
            ->when(
                $statusFilter !== null,
                fn (Builder $q) => $q->where('status', $statusFilter),
            )
            ->latest('period_end')
            ->latest('id');

        $claims = (clone $query)->paginate(12);

        if ($claims->isEmpty() && $claims->currentPage() > 1) {
            $lastPage = max(1, $claims->lastPage());
            $this->setPage($lastPage);
            $claims = $query->paginate(12, ['*'], 'page', $lastPage);
        }

        $subscriptions = $household->subscriptions()->with('provider')->orderBy('name')->get();

        return view('livewire.claims.index', [
            'claims' => $claims,
            'subscriptions' => $subscriptions,
            'hasSubscriptions' => $subscriptions->isNotEmpty(),
            'hasAnyClaims' => $hasAnyClaims,
            'hasActiveFilters' => $hasActiveFilters,
            'statusOptions' => Claim::STATUSES,
        ])->layout('components.layouts.app');
    }
}
