<?php

namespace App\Livewire\Providers;

use App\Services\CurrentHousehold;
use Illuminate\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        $household = app(CurrentHousehold::class);

        return view('livewire.providers.index', [
            'providers' => $household->idOrNull() === null
                ? collect()
                : $household->providers()->orderBy('name')->get(),
        ])->layout('components.layouts.app');
    }
}
