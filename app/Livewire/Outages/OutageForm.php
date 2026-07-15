<?php

namespace App\Livewire\Outages;

use App\Models\Outage;
use App\Services\CurrentHousehold;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class OutageForm extends Component
{
    public ?Outage $outage = null;

    public string $subscriptionId = '';

    public string $startedAt = '';

    public string $restoredAt = '';

    public string $classification = '';

    public string $notes = '';

    public function mount(?Outage $outage = null): void
    {
        if (! $outage?->exists) {
            return;
        }

        $this->outage = app(CurrentHousehold::class)->outage($outage->id);
        $this->subscriptionId = (string) $outage->subscription_id;
        $this->startedAt = $outage->started_at->format('Y-m-d H:i');
        $this->restoredAt = $outage->restored_at?->format('Y-m-d H:i') ?? '';
        $this->classification = $outage->classification ?? '';
        $this->notes = $outage->notes ?? '';
    }

    public function save(): void
    {
        $currentHousehold = app(CurrentHousehold::class);
        $data = $this->validate();

        $outage = $this->outage?->exists
            ? $currentHousehold->outage($this->outage->id)
            : new Outage;
        $subscription = $currentHousehold->subscription((int) $data['subscriptionId']);

        $outage->fill([
            'subscription_id' => $subscription->id,
            'started_at' => $data['startedAt'],
            'restored_at' => $data['restoredAt'] ?: null,
            'status' => $data['restoredAt'] === '' ? 'open' : 'restored',
            'source' => 'manual',
            'classification' => $data['classification'] ?: null,
            'notes' => $data['notes'] ?: null,
        ])->save();

        $this->redirectRoute('outages.show', $outage, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.outages.outage-form', [
            'subscriptions' => app(CurrentHousehold::class)->subscriptions()
                ->with('provider')
                ->orderBy('name')
                ->get(),
        ])->layout('components.layouts.app');
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'subscriptionId' => [
                'required',
                'integer',
                Rule::exists('subscriptions', 'id')->where('household_id', app(CurrentHousehold::class)->id()),
            ],
            'startedAt' => ['required', 'date_format:Y-m-d H:i'],
            'restoredAt' => ['nullable', 'date_format:Y-m-d H:i', 'after_or_equal:startedAt'],
            'classification' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
