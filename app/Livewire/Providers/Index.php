<?php

namespace App\Livewire\Providers;

use App\Models\Provider;
use Illuminate\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        return view('livewire.providers.index', [
            'providers' => Provider::query()->orderBy('name')->get(),
        ])->layout('components.layouts.app');
    }
}
