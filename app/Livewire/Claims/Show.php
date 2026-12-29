<?php

namespace App\Livewire\Claims;

use App\Domain\Claims\ClaimGenerationService;
use App\Models\Claim;
use App\Services\CurrentHousehold;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;

class Show extends Component
{
    public Claim $claim;

    public string $status = 'draft';

    public string $providerReference = '';

    public string $requestedMinor = '';

    public string $approvedMinor = '';

    public string $appliedMinor = '';

    public string $notes = '';

    public string $flashMessage = '';

    public function mount(Claim $claim): void
    {
        $this->claim = app(CurrentHousehold::class)->claim($claim->id);
        $this->fillFromClaim($this->claim);
    }

    public function updateStatus(): void
    {
        $data = $this->validate([
            'status' => ['required', Rule::in(array_keys(Claim::STATUSES))],
            'providerReference' => ['nullable', 'string', 'max:255'],
            'requestedMinor' => ['nullable', 'integer', 'min:0'],
            'approvedMinor' => ['nullable', 'integer', 'min:0'],
            'appliedMinor' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $claim = app(CurrentHousehold::class)->claim($this->claim->id);
        $submittedAt = $claim->submitted_at;

        if ($submittedAt === null && in_array($data['status'], ['submitted', 'under_review', 'partially_approved', 'approved', 'applied', 'rejected'], true)) {
            $submittedAt = now();
        }

        $claim->update([
            'status' => $data['status'],
            'submitted_at' => $submittedAt,
            'provider_reference' => $data['providerReference'] ?: null,
            'requested_minor' => $data['requestedMinor'] === '' ? null : (int) $data['requestedMinor'],
            'approved_minor' => $data['approvedMinor'] === '' ? null : (int) $data['approvedMinor'],
            'applied_minor' => $data['appliedMinor'] === '' ? null : (int) $data['appliedMinor'],
            'notes' => $data['notes'] ?: null,
        ]);

        $this->claim = $claim->fresh();
        $this->fillFromClaim($this->claim);
        $this->flashMessage = 'Reclamation updated.';
    }

    public function recalculate(ClaimGenerationService $service): void
    {
        $claim = app(CurrentHousehold::class)->claim($this->claim->id);

        if ($claim->status !== 'draft') {
            return;
        }

        $this->claim = $service->syncDraftClaim($claim);
        $this->fillFromClaim($this->claim);
        $this->flashMessage = 'Outages and calculated deduction refreshed.';
    }

    public function deleteClaim(): void
    {
        $claim = app(CurrentHousehold::class)->claim($this->claim->id);

        if ($claim->status !== 'draft') {
            throw ValidationException::withMessages([
                'claimDelete' => 'Only draft claims can be deleted.',
            ]);
        }

        $claim->delete();

        $this->redirectRoute('claims.index', navigate: true);
    }

    public function render(ClaimGenerationService $service): View
    {
        $claim = app(CurrentHousehold::class)->claims()
            ->with(['subscription.provider', 'items.outage.contacts', 'items.outage.evidence'])
            ->findOrFail($this->claim->id);

        $summary = $service->evaluatePeriod(
            $claim->subscription,
            CarbonImmutable::instance($claim->period_start),
            CarbonImmutable::instance($claim->period_end),
            forClaimId: $claim->id,
        );

        return view('livewire.claims.show', [
            'claim' => $claim,
            'summary' => $summary,
            'statusOptions' => Claim::STATUSES,
        ])->layout('components.layouts.app');
    }

    private function fillFromClaim(Claim $claim): void
    {
        $this->status = array_key_exists($claim->status, Claim::STATUSES) ? $claim->status : 'draft';
        $this->providerReference = $claim->provider_reference ?? '';
        $this->requestedMinor = $claim->requested_minor === null ? '' : (string) $claim->requested_minor;
        $this->approvedMinor = $claim->approved_minor === null ? '' : (string) $claim->approved_minor;
        $this->appliedMinor = $claim->applied_minor === null ? '' : (string) $claim->applied_minor;
        $this->notes = $claim->notes ?? '';
    }
}
