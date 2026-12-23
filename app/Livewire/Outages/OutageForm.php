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

    private ?Outage $scopedOutage = null;

    public function mount(?Outage $outage = null): void
    {
        if (! $outage?->exists) {
            return;
        }

        $outage = app(CurrentHousehold::class)->outage($outage->id);
        $this->outage = $this->scopedOutage = $outage;
        $this->subscriptionId = (string) $outage->subscription_id;
        $this->startedAt = $outage->started_at->format('Y-m-d\TH:i');
        $this->reportedAt = $outage->reported_at?->format('Y-m-d\TH:i') ?? '';
        $this->restoredAt = $outage->restored_at?->format('Y-m-d\TH:i') ?? '';
        $classification = Outage::normalizeClassification($outage->classification) ?? '';
        $this->classification = trim($classification) === '' ? 'unknown' : $classification;
        $this->notes = $outage->notes ?? '';
    }

    public function save(): void
    {
        $currentHousehold = app(CurrentHousehold::class);
        $data = $this->validate();

        $outage = $this->currentOutage() ?? new Outage;
        $subscription = $currentHousehold->subscription((int) $data['subscriptionId']);

        $outage->fill([
            'subscription_id' => $subscription->id,
            'started_at' => $data['startedAt'],
            'reported_at' => $data['reportedAt'] ?: null,
            'restored_at' => $data['restoredAt'] ?: null,
            'status' => $data['restoredAt'] === '' ? 'open' : 'restored',
            'source' => 'manual',
            'classification' => Outage::normalizeClassification($data['classification']),
            'notes' => $data['notes'] ?: null,
        ])->save();

        $this->redirectRoute('outages.show', $outage, navigate: true);
    }

    public function render(): View
    {
        $classificationOptions = Outage::CLASSIFICATIONS;
        $classification = Outage::normalizeClassification($this->currentOutage()?->classification) ?? '';

        if (trim($classification) !== '' && ! array_key_exists($classification, $classificationOptions)) {
            $classificationOptions[$classification] = $classification.' (historical cause)';
        }

        $household = app(CurrentHousehold::class);

        return view('livewire.outages.outage-form', [
            'subscriptions' => $household->idOrNull() === null
                ? collect()
                : $household->subscriptions()
                    ->with('provider')
                    ->orderBy('name')
                    ->get(),
            'classificationOptions' => $classificationOptions,
        ])->layout('components.layouts.app');
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'subscriptionId' => [
                'required',
                'integer',
                Rule::exists('subscriptions', 'id')->where('household_id', app(CurrentHousehold::class)->idOrNull() ?? 0),
            ],
            'startedAt' => ['required', 'date_format:Y-m-d\TH:i'],
            'reportedAt' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:startedAt'],
            'restoredAt' => [
                'nullable',
                'date_format:Y-m-d\TH:i',
                'after_or_equal:startedAt',
                Rule::when($this->reportedAt !== '', 'after_or_equal:reportedAt'),
            ],
            'classification' => [
                'required',
                Rule::when(
                    $this->classification !== $this->currentOutage()?->classification,
                    [Rule::in(array_keys(Outage::CLASSIFICATIONS))],
                ),
            ],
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

    private function currentOutage(): ?Outage
    {
        if (! $this->outage?->exists) {
            return null;
        }

        return $this->scopedOutage ??= app(CurrentHousehold::class)->outage($this->outage->id);
    }
}
