<?php

namespace App\Livewire\Claims;

use App\Domain\Claims\ClaimGenerationService;
use App\Models\Claim;
use App\Services\CurrentHousehold;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public Claim $claim;

    public string $status = 'draft';

    public string $providerReference = '';

    public string $requestedMinor = '';

    public string $approvedMinor = '';

    public string $appliedMinor = '';

    public string $notes = '';

    #[Locked]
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
            'requestedMinor' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'approvedMinor' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'appliedMinor' => ['nullable', 'integer', 'min:0', 'max:1000000000000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $requestedMinor = ($data['requestedMinor'] === null || $data['requestedMinor'] === '') ? null : (int) $data['requestedMinor'];
        $approvedMinor = ($data['approvedMinor'] === null || $data['approvedMinor'] === '') ? null : (int) $data['approvedMinor'];
        $appliedMinor = ($data['appliedMinor'] === null || $data['appliedMinor'] === '') ? null : (int) $data['appliedMinor'];

        if ($approvedMinor !== null && $appliedMinor !== null && $appliedMinor > $approvedMinor) {
            throw ValidationException::withMessages([
                'appliedMinor' => 'The applied amount cannot exceed the approved amount.',
            ]);
        }

        $claim = DB::transaction(function () use ($data, $requestedMinor, $approvedMinor, $appliedMinor): Claim {
            $lockedClaim = app(CurrentHousehold::class)
                ->claims()
                ->whereKey($this->claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->status !== 'draft' && $data['status'] === 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'A submitted or finalized claim cannot be reverted to draft.',
                ]);
            }

            $submittedAt = $lockedClaim->submitted_at;

            if ($submittedAt === null && in_array($data['status'], ['submitted', 'under_review', 'partially_approved', 'approved', 'applied', 'rejected'], true)) {
                $submittedAt = now();
            }

            $lockedClaim->update([
                'status' => $data['status'],
                'submitted_at' => $submittedAt,
                'provider_reference' => ($data['providerReference'] ?? '') === '' ? null : $data['providerReference'],
                'requested_minor' => $requestedMinor,
                'approved_minor' => $approvedMinor,
                'applied_minor' => $appliedMinor,
                'notes' => ($data['notes'] ?? '') === '' ? null : $data['notes'],
            ]);

            return $lockedClaim->fresh();
        });

        $this->claim = $claim;
        $this->fillFromClaim($this->claim);
        $this->flashMessage = 'Reclamation updated.';
    }

    public function recalculate(ClaimGenerationService $service): void
    {
        $updated = DB::transaction(function () use ($service): ?Claim {
            $lockedClaim = app(CurrentHousehold::class)
                ->claims()
                ->whereKey($this->claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->status !== 'draft') {
                return null;
            }

            return $service->syncDraftClaim($lockedClaim);
        });

        if ($updated === null) {
            return;
        }

        $this->claim = $updated;
        $this->fillFromClaim($this->claim);
        $this->flashMessage = 'Outages and calculated deduction refreshed.';
    }

    public function deleteClaim(): void
    {
        DB::transaction(function (): void {
            $lockedClaim = app(CurrentHousehold::class)
                ->claims()
                ->whereKey($this->claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->status !== 'draft') {
                throw ValidationException::withMessages([
                    'claimDelete' => 'Only draft claims can be deleted.',
                ]);
            }

            $lockedClaim->delete();
        });

        $this->redirectRoute('claims.index', navigate: true);
    }

    public function render(ClaimGenerationService $service): View
    {
        $claim = app(CurrentHousehold::class)->claims()
            ->with(['subscription.provider'])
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
