<?php

namespace App\Livewire\Claims;

use App\Services\CurrentHousehold;
use Illuminate\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        $household = app(CurrentHousehold::class);

        $claims = $household->idOrNull() === null
            ? collect()
            : $household->claims()
                ->with(['subscription.provider'])
                ->withCount('items')
                ->latest('period_end')
                ->latest('id')
                ->get();

        $hasSubscriptions = $household->idOrNull() !== null && $household->subscriptions()->exists();

        return view('livewire.claims.index', [
            'claims' => $claims,
            'hasSubscriptions' => $hasSubscriptions,
        ])->layout('components.layouts.app');
    }
}
