<?php

namespace App\Livewire\Outages;

use App\Services\CurrentHousehold;
use Carbon\Carbon;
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

        if ($outage->restored_at !== null) {
            return;
        }

        $restoredAt = Carbon::now();

        if ($restoredAt->lt($outage->started_at)) {
            $restoredAt = $outage->started_at->copy();
        }

        if ($outage->reported_at !== null && $restoredAt->lt($outage->reported_at)) {
            $restoredAt = $outage->reported_at->copy();
        }

        $outage->update([
            'restored_at' => $restoredAt,
            'status' => 'restored',
        ]);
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

        $query = (clone $baseQuery)
            ->with('subscription.provider')
            ->when(
                $this->subscriptionId !== '' && ctype_digit($this->subscriptionId),
                fn (Builder $q) => $q->where('subscription_id', (int) $this->subscriptionId),
            )
            ->when($this->status === 'open', fn (Builder $q) => $q->whereNull('restored_at'))
            ->when($this->status === 'restored', fn (Builder $q) => $q->whereNotNull('restored_at'))
            ->when(trim($this->search) !== '', function (Builder $q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function (Builder $nested) use ($term): void {
                    $nested->where('notes', 'like', $term)
                        ->orWhere('classification', 'like', $term)
                        ->orWhereHas('subscription', fn (Builder $sub) => $sub->where('name', 'like', $term))
                        ->orWhereHas('subscription.provider', fn (Builder $prov) => $prov->where('name', 'like', $term));
                });
            })
            ->latest('started_at')
            ->latest('id');

        return view('livewire.outages.index', [
            'outages' => $query->paginate(12),
            'subscriptions' => $household->subscriptions()->with('provider')->orderBy('name')->get(),
            'hasAnyOutages' => $hasAnyOutages,
            'hasActiveFilters' => $this->subscriptionId !== '' || $this->status !== '' || trim($this->search) !== '',
        ])->layout('components.layouts.app');
    }
}
