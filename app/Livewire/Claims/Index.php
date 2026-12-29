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

        $claims = (clone $baseQuery)
            ->with(['subscription.provider'])
            ->withCount('items')
            ->when(
                $this->subscriptionId !== '' && ctype_digit($this->subscriptionId),
                fn (Builder $q) => $q->where('subscription_id', (int) $this->subscriptionId),
            )
            ->when(
                $this->status !== '' && array_key_exists($this->status, Claim::STATUSES),
                fn (Builder $q) => $q->where('status', $this->status),
            )
            ->latest('period_end')
            ->latest('id')
            ->paginate(12);

        return view('livewire.claims.index', [
            'claims' => $claims,
            'subscriptions' => $household->subscriptions()->with('provider')->orderBy('name')->get(),
            'hasSubscriptions' => $household->subscriptions()->exists(),
            'hasAnyClaims' => $hasAnyClaims,
            'hasActiveFilters' => $this->subscriptionId !== '' || $this->status !== '',
            'statusOptions' => Claim::STATUSES,
        ])->layout('components.layouts.app');
    }
}
