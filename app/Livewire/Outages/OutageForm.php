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

    public string $reportedAt = '';

    public string $restoredAt = '';

    public string $classification = 'unknown';

    public string $notes = '';

    public function mount(?Outage $outage = null): void
    {
        if (! $outage?->exists) {
            return;
        }

        $this->outage = app(CurrentHousehold::class)->outage($outage->id);
        $this->subscriptionId = (string) $outage->subscription_id;
        $this->startedAt = $outage->started_at->format('Y-m-d\TH:i');
        $this->reportedAt = $outage->reported_at?->format('Y-m-d\TH:i') ?? '';
        $this->restoredAt = $outage->restored_at?->format('Y-m-d\TH:i') ?? '';
        $this->classification = $outage->classification ?: 'unknown';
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
            'reported_at' => $data['reportedAt'] ?: null,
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
            'classificationOptions' => Outage::CLASSIFICATIONS,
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
            'startedAt' => ['required', 'date_format:Y-m-d\TH:i'],
            'reportedAt' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:startedAt'],
            'restoredAt' => [
                'nullable',
                'date_format:Y-m-d\TH:i',
                'after_or_equal:startedAt',
                Rule::when($this->reportedAt !== '', 'after_or_equal:reportedAt'),
            ],
            'classification' => ['required', Rule::in(array_keys(Outage::CLASSIFICATIONS))],
            'notes' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'startedAt' => 'actual outage start',
            'reportedAt' => 'first reported to provider',
            'restoredAt' => 'service restored',
        ];
    }
}
