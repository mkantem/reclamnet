<?php

namespace App\Livewire\Outages;

use App\Models\Outage;
use Illuminate\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        return view('livewire.outages.index', [
            'outages' => Outage::query()->with('subscription.provider')->latest('started_at')->get(),
        ])->layout('components.layouts.app');
    }
}
