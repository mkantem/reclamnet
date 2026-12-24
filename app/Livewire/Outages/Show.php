<?php

namespace App\Livewire\Outages;

use App\Models\Contact;
use App\Models\Evidence;
use App\Models\Outage;
use App\Services\CurrentHousehold;
use App\Services\EvidenceStorage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use WithFileUploads;

    public Outage $outage;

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

        if ($restoredAt->lt($outage->started_at)) {
            throw ValidationException::withMessages([
                'restoredAt' => 'Restoration must be after the outage start.',
            ]);
        }

        if ($outage->reported_at && $restoredAt->lt($outage->reported_at)) {
            throw ValidationException::withMessages([
                'restoredAt' => 'Restoration must be at or after the provider report.',
            ]);
        }

        $outage->update([
            'restored_at' => $restoredAt,
            'status' => 'restored',
        ]);
    }

    public function addContact(): void
    {
        $data = $this->validate([
            'contactOccurredAt' => ['required', 'date_format:Y-m-d\TH:i'],
            'contactChannel' => ['required', 'string', 'max:255'],
            'contacted' => ['boolean'],
            'ticketReference' => ['nullable', 'string', 'max:255'],
            'contactSummary' => ['nullable', 'string'],
        ]);

        Contact::create([
            'outage_id' => $this->currentOutage()->id,
            'occurred_at' => $data['contactOccurredAt'],
            'channel' => $data['contactChannel'],
            'contacted' => $data['contacted'],
            'ticket_reference' => $data['ticketReference'] ?: null,
            'summary' => $data['contactSummary'] ?: null,
        ]);

        $this->reset('contactOccurredAt', 'ticketReference', 'contactSummary');
        $this->contacted = true;
    }

    public function addEvidence(EvidenceStorage $storage): void
    {
        $data = $this->validate([
            'evidenceFile' => ['required', 'file', 'max:10240'],
            'evidenceCapturedAt' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'evidenceNote' => ['nullable', 'string'],
        ]);

        Evidence::create(array_merge($storage->store($data['evidenceFile']), [
            'outage_id' => $this->currentOutage()->id,
            'captured_at' => $data['evidenceCapturedAt'] ?: now(),
            'note' => $data['evidenceNote'] ?: null,
        ]));

        $this->reset('evidenceFile', 'evidenceCapturedAt', 'evidenceNote');
    }

    public function deleteContact(int $contactId): void
    {
        $outage = $this->currentOutage();
        $contact = $outage->contacts()->whereKey($contactId)->firstOrFail();
        $contact->delete();
    }

    public function deleteEvidence(int $evidenceId): void
    {
        $outage = $this->currentOutage();
        $evidence = $outage->evidence()->whereKey($evidenceId)->firstOrFail();
        $path = $evidence->stored_name;

        $evidence->delete();

        if (Str::startsWith($path, 'outage-evidence/') && ! str_contains($path, '..')) {
            Storage::disk('evidence')->delete($path);
        }
    }

    public function deleteOutage(): void
    {
        $outage = $this->currentOutage();

        $linkedToLockedClaim = $outage->claimItems()
            ->whereHas('claim', fn ($query) => $query->where('status', '!=', 'draft'))
            ->exists();

        if ($linkedToLockedClaim) {
            throw ValidationException::withMessages([
                'outageDelete' => 'Cannot delete an outage linked to a submitted or finalized claim.',
            ]);
        }

        $evidencePaths = $outage->evidence()->pluck('stored_name')->all();

        DB::transaction(function () use ($outage): void {
            $outage->delete();
        });

        $disk = Storage::disk('evidence');
        foreach ($evidencePaths as $path) {
            if (is_string($path) && Str::startsWith($path, 'outage-evidence/') && ! str_contains($path, '..')) {
                $disk->delete($path);
            }
        }

        $this->redirectRoute('outages.index', navigate: true);
    }

    public function render(): View
    {
        $outage = app(CurrentHousehold::class)->outages()
            ->with(['subscription.provider', 'contacts', 'evidence'])
            ->findOrFail($this->outage->id);

        return view('livewire.outages.show', [
            'outage' => $outage,
            'timeline' => $this->timeline($outage),
        ])->layout('components.layouts.app');
    }

    /** @return list<array{occurred_at: Carbon, label: string, detail: string}> */
    private function timeline(Outage $outage): array
    {
        $events = [[
            'occurred_at' => $outage->started_at,
            'label' => 'Outage started',
            'detail' => $outage->notes ?? '',
        ]];

        if ($outage->reported_at !== null) {
            $events[] = [
                'occurred_at' => $outage->reported_at,
                'label' => 'First reported to provider',
                'detail' => '',
            ];
        }

        foreach ($outage->contacts as $contact) {
            $events[] = [
                'occurred_at' => $contact->occurred_at,
                'label' => 'Customer-service contact',
                'detail' => trim($contact->channel.($contact->ticket_reference ? ' — '.$contact->ticket_reference : '').($contact->summary ? ' — '.$contact->summary : '')),
            ];
        }

        foreach ($outage->evidence as $evidence) {
            $events[] = [
                'occurred_at' => $evidence->captured_at ?? $evidence->created_at,
                'label' => 'Evidence: '.$evidence->original_name,
                'detail' => $evidence->note ?? '',
            ];
        }

        if ($outage->restored_at) {
            $events[] = [
                'occurred_at' => $outage->restored_at,
                'label' => 'Service restored',
                'detail' => '',
            ];
        }

        usort($events, fn (array $left, array $right): int => $left['occurred_at'] <=> $right['occurred_at']);

        return $events;
    }

    private function currentOutage(): Outage
    {
        return app(CurrentHousehold::class)->outage($this->outage->id);
    }
}
