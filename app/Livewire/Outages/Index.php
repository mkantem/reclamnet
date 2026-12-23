<?php

namespace App\Livewire\Outages;

use App\Services\CurrentHousehold;
use Illuminate\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        $household = app(CurrentHousehold::class);

        return view('livewire.outages.index', [
            'outages' => $household->idOrNull() === null
                ? collect()
                : $household->outages()
                    ->with('subscription.provider')
                    ->latest('started_at')
                    ->get(),
        ])->layout('components.layouts.app');
    }
}
