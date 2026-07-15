<?php

namespace App\Livewire\Subscriptions;

use App\Models\Subscription;
use Illuminate\View\View;
use Livewire\Component;

class Index extends Component
{
    public function render(): View
    {
        return view('livewire.subscriptions.index', [
            'subscriptions' => Subscription::query()->with('provider')->orderBy('name')->get(),
        ])->layout('components.layouts.app');
    }
}
