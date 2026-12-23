<?php

namespace App\Livewire\Subscriptions;

use App\Services\CurrentHousehold;
use Illuminate\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        $household = app(CurrentHousehold::class);

        return view('livewire.subscriptions.index', [
            'subscriptions' => $household->idOrNull() === null
                ? collect()
                : $household->subscriptions()->with('provider')->orderBy('name')->get(),
        ])->layout('components.layouts.app');
    }
}
