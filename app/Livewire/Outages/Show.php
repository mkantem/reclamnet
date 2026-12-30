<?php

namespace App\Livewire\Outages;

use App\Models\Contact;
use App\Models\Evidence;
use App\Models\Outage;
use App\Services\CurrentHousehold;
use App\Services\EvidenceQuotaService;
use App\Services\EvidenceStorage;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class Show extends Component
{
    use WithFileUploads;

    #[Locked]
    public Outage $outage;

    public int $uploadIteration = 0;

    public string $restoredAt = '';

    public string $contactOccurredAt = '';

    public string $contactChannel = 'telephone';

    public bool $contacted = true;

    public string $ticketReference = '';

    public string $contactSummary = '';

    public mixed $evidenceFile = null;

    public string $evidenceCapturedAt = '';

    public string $evidenceNote = '';

    public function mount(Outage $outage): void
    {
        $this->outage = app(CurrentHousehold::class)->outage($outage->id);
        $this->restoredAt = $this->outage->restored_at?->format('Y-m-d\TH:i') ?? '';
    }

    public function restore(): void
    {
        $data = $this->validate([
            'restoredAt' => ['required', 'date_format:Y-m-d\TH:i'],
        ]);

        $outage = $this->currentOutage();
        $restoredAt = Carbon::parse($data['restoredAt']);

        DB::transaction(function () use ($outage, $restoredAt): void {
            $lockedOutage = Outage::whereKey($outage->id)->lockForUpdate()->firstOrFail();

            if ($lockedOutage->restored_at !== null) {
                throw ValidationException::withMessages([
                    'restoredAt' => 'This outage is already marked as restored.',
                ]);
            }

            if ($this->isLinkedToLockedClaim($lockedOutage)) {
                throw ValidationException::withMessages([
                    'restoredAt' => 'Cannot modify restoration for an outage linked to a submitted or finalized claim.',
                ]);
            }

            if ($restoredAt->lt($lockedOutage->started_at)) {
                throw ValidationException::withMessages([
                    'restoredAt' => 'Restoration must be after the outage start.',
                ]);
            }

            if ($lockedOutage->reported_at && $restoredAt->lt($lockedOutage->reported_at)) {
                throw ValidationException::withMessages([
                    'restoredAt' => 'Restoration must be at or after the provider report.',
                ]);
            }

            $lockedOutage->update([
                'restored_at' => $restoredAt,
                'status' => 'restored',
            ]);
        });
    }

    public function addContact(): void
    {
        $data = $this->validate([
            'contactOccurredAt' => ['required', 'date_format:Y-m-d\TH:i'],
            'contactChannel' => ['required', 'string', 'max:255'],
            'contacted' => ['boolean'],
            'ticketReference' => ['nullable', 'string', 'max:255'],
            'contactSummary' => ['nullable', 'string', 'max:5000'],
        ]);

        Contact::create([
            'outage_id' => $this->currentOutage()->id,
            'occurred_at' => $data['contactOccurredAt'],
            'channel' => $data['contactChannel'],
            'contacted' => $data['contacted'],
            'ticket_reference' => ($data['ticketReference'] ?? '') === '' ? null : $data['ticketReference'],
            'summary' => ($data['contactSummary'] ?? '') === '' ? null : $data['contactSummary'],
        ]);

        $this->reset('contactOccurredAt', 'ticketReference', 'contactSummary');
        $this->contacted = true;
    }

    public function addEvidence(
        EvidenceStorage $storage,
        EvidenceQuotaService $quota,
        CurrentHousehold $household,
    ): void {
        $data = $this->validate([
            'evidenceFile' => ['required', 'file', 'max:10240'],
            'evidenceCapturedAt' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'evidenceNote' => ['nullable', 'string', 'max:5000'],
        ]);

        /** @var UploadedFile $file */
        $file = $data['evidenceFile'];
        $incomingBytes = $file->getSize();

        if ($incomingBytes === false || $incomingBytes < 0) {
            throw ValidationException::withMessages([
                'evidenceFile' => __('The uploaded file size could not be determined.'),
            ]);
        }

        $outage = $this->currentOutage();
        $householdId = $household->id();

        try {
            Cache::lock('household:'.$householdId.':evidence-quota', 10)->block(5, function () use (
                $storage,
                $quota,
                $household,
                $outage,
                $file,
                $incomingBytes,
                $data,
            ): void {
                if (! Outage::whereKey($outage->id)->exists()) {
                    throw ValidationException::withMessages([
                        'evidenceFile' => __('This outage is no longer available.'),
                    ]);
                }

                $quota->assertCanStore($household, $incomingBytes);

                $stored = $storage->store($file);

                try {
                    Evidence::create(array_merge($stored, [
                        'outage_id' => $outage->id,
                        'captured_at' => $data['evidenceCapturedAt'] ?: now(),
                        'note' => ($data['evidenceNote'] ?? '') === '' ? null : $data['evidenceNote'],
                    ]));
                } catch (Throwable $e) {
                    Storage::disk('evidence')->delete($stored['stored_name']);

                    throw $e;
                }
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'evidenceFile' => __('Another upload is currently in progress. Please try again in a moment.'),
            ]);
        }

        $this->reset('evidenceFile', 'evidenceCapturedAt', 'evidenceNote');
        $this->uploadIteration++;
    }

    public function deleteContact(int $contactId): void
    {
        $outage = $this->currentOutage();

        DB::transaction(function () use ($outage, $contactId): void {
            $lockedOutage = Outage::whereKey($outage->id)->lockForUpdate()->firstOrFail();

            if ($this->isLinkedToLockedClaim($lockedOutage)) {
                throw ValidationException::withMessages([
                    'contactDelete' => 'Cannot remove contacts from an outage linked to a submitted or finalized claim.',
                ]);
            }

            $contact = $lockedOutage->contacts()->whereKey($contactId)->firstOrFail();
            $contact->delete();
        });
    }

    public function deleteEvidence(int $evidenceId): void
    {
        $outage = $this->currentOutage();

        DB::transaction(function () use ($outage, $evidenceId): void {
            $lockedOutage = Outage::whereKey($outage->id)->lockForUpdate()->firstOrFail();

            if ($this->isLinkedToLockedClaim($lockedOutage)) {
                throw ValidationException::withMessages([
                    'evidenceDelete' => 'Cannot remove evidence from an outage linked to a submitted or finalized claim.',
                ]);
            }

            $evidence = $lockedOutage->evidence()->whereKey($evidenceId)->firstOrFail();
            $path = $evidence->stored_name;

            $evidence->delete();

            DB::afterCommit(function () use ($path): void {
                if (is_string($path) && Str::startsWith($path, 'outage-evidence/') && ! str_contains($path, '..')) {
                    Storage::disk('evidence')->delete($path);
                }
            });
        });

        $this->resetValidation('evidenceFile');
    }

    public function deleteOutage(): void
    {
        $household = app(CurrentHousehold::class);
        $outage = $household->outage($this->outage->id);
        $householdId = $household->id();

        try {
            Cache::lock('household:'.$householdId.':evidence-quota', 10)->block(5, function () use ($outage): void {
                DB::transaction(function () use ($outage): void {
                    $lockedOutage = Outage::whereKey($outage->id)->lockForUpdate()->firstOrFail();

                    if ($this->isLinkedToLockedClaim($lockedOutage)) {
                        throw ValidationException::withMessages([
                            'outageDelete' => 'Cannot delete an outage linked to a submitted or finalized claim.',
                        ]);
                    }

                    $evidencePaths = $lockedOutage->evidence()->pluck('stored_name')->all();

                    $lockedOutage->delete();

                    DB::afterCommit(function () use ($evidencePaths): void {
                        $disk = Storage::disk('evidence');
                        foreach ($evidencePaths as $path) {
                            if (is_string($path) && Str::startsWith($path, 'outage-evidence/') && ! str_contains($path, '..')) {
                                $disk->delete($path);
                            }
                        }
                    });
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'outageDelete' => __('An evidence upload is currently in progress. Please try again in a moment.'),
            ]);
        }

        $this->redirectRoute('outages.index', navigate: true);
    }

    public function render(EvidenceQuotaService $quota, CurrentHousehold $household): View
    {
        $outage = $household->outages()
            ->with(['subscription.provider', 'contacts', 'evidence'])
            ->findOrFail($this->outage->id);

        $storageUsage = $quota->summary($household);

        return view('livewire.outages.show', [
            'outage' => $outage,
            'timeline' => $this->timeline($outage),
            'storageUsage' => $storageUsage,
            'storageUsedLabel' => $quota->formatBytes($storageUsage['used_bytes']),
            'storageLimitLabel' => $storageUsage['limit_bytes'] !== null
                ? $quota->formatBytes($storageUsage['limit_bytes'])
                : null,
        ])->layout('components.layouts.app');
    }

    /** @return list<array{occurred_at: Carbon, label: string, detail: string}> */
    private function timeline(Outage $outage): array
    {
        $events = [[
            'occurred_at' => $outage->started_at,
            'label' => __('Outage started'),
            'detail' => $outage->notes ?? '',
        ]];

        if ($outage->reported_at !== null) {
            $events[] = [
                'occurred_at' => $outage->reported_at,
                'label' => __('First reported to provider'),
                'detail' => '',
            ];
        }

        foreach ($outage->contacts as $contact) {
            $events[] = [
                'occurred_at' => $contact->occurred_at,
                'label' => __('Customer-service contact'),
                'detail' => trim($contact->channel.($contact->ticket_reference ? ' — '.$contact->ticket_reference : '').($contact->summary ? ' — '.$contact->summary : '')),
            ];
        }

        foreach ($outage->evidence as $evidence) {
            $events[] = [
                'occurred_at' => $evidence->captured_at ?? $evidence->created_at,
                'label' => __('Evidence:').' '.$evidence->original_name,
                'detail' => $evidence->note ?? '',
            ];
        }

        if ($outage->restored_at) {
            $events[] = [
                'occurred_at' => $outage->restored_at,
                'label' => __('Service restored'),
                'detail' => '',
            ];
        }

        usort($events, fn (array $left, array $right): int => $left['occurred_at'] <=> $right['occurred_at']);

        return $events;
    }

    private function isLinkedToLockedClaim(Outage $outage): bool
    {
        return $outage->claimItems()
            ->whereHas('claim', fn ($query) => $query->where('status', '!=', 'draft'))
            ->exists();
    }

    private function currentOutage(): Outage
    {
        return app(CurrentHousehold::class)->outage($this->outage->id);
    }
}
