<?php

namespace App\Livewire\Outages;

use App\Models\Outage;
use App\Services\CurrentHousehold;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OutageForm extends Component
{
    #[Locked]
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

        $existingOutage = $this->currentOutage();
        $subscription = $currentHousehold->subscription((int) $data['subscriptionId']);
        $newClassification = Outage::normalizeClassification($data['classification']);

        if ($existingOutage !== null) {
            $outage = DB::transaction(function () use ($existingOutage, $subscription, $data, $newClassification): Outage {
                $lockedOutage = Outage::whereKey($existingOutage->id)->lockForUpdate()->firstOrFail();

                if ($subscription->id !== $lockedOutage->subscription_id && $lockedOutage->claimItems()->exists()) {
                    throw ValidationException::withMessages([
                        'subscriptionId' => 'Cannot reassign the subscription of an outage that is linked to a claim.',
                    ]);
                }

                $linkedToLockedClaim = $lockedOutage->claimItems()
                    ->whereHas('claim', fn ($query) => $query->where('status', '!=', 'draft'))
                    ->exists();

                $existingNormalizedClassification = Outage::normalizeClassification($lockedOutage->classification) ?? '';
                $existingClassification = trim($existingNormalizedClassification) === '' ? 'unknown' : $existingNormalizedClassification;

                $timestampsOrClassificationChanged = $data['startedAt'] !== $lockedOutage->started_at->format('Y-m-d\TH:i')
                    || ($data['reportedAt'] ?: null) !== $lockedOutage->reported_at?->format('Y-m-d\TH:i')
                    || ($data['restoredAt'] ?: null) !== $lockedOutage->restored_at?->format('Y-m-d\TH:i')
                    || $newClassification !== $existingClassification;

                if ($linkedToLockedClaim && $timestampsOrClassificationChanged) {
                    throw ValidationException::withMessages([
                        'startedAt' => 'Outage timestamps and cause cannot be changed while linked to a submitted or finalized claim.',
                    ]);
                }

                $lockedOutage->fill([
                    'subscription_id' => $subscription->id,
                    'started_at' => $data['startedAt'],
                    'reported_at' => ($data['reportedAt'] ?? '') === '' ? null : $data['reportedAt'],
                    'restored_at' => ($data['restoredAt'] ?? '') === '' ? null : $data['restoredAt'],
                    'status' => ($data['restoredAt'] ?? '') === '' ? 'open' : 'restored',
                    'source' => $lockedOutage->exists ? $lockedOutage->source : 'manual',
                    'classification' => $newClassification,
                    'notes' => ($data['notes'] ?? '') === '' ? null : $data['notes'],
                ])->save();

                return $lockedOutage;
            });
        } else {
            $outage = new Outage;
            $outage->fill([
                'subscription_id' => $subscription->id,
                'started_at' => $data['startedAt'],
                'reported_at' => ($data['reportedAt'] ?? '') === '' ? null : $data['reportedAt'],
                'restored_at' => ($data['restoredAt'] ?? '') === '' ? null : $data['restoredAt'],
                'status' => ($data['restoredAt'] ?? '') === '' ? 'open' : 'restored',
                'source' => 'manual',
                'classification' => $newClassification,
                'notes' => ($data['notes'] ?? '') === '' ? null : $data['notes'],
            ])->save();
        }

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
            'notes' => ['nullable', 'string', 'max:5000'],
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
