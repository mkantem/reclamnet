<section class="page">
    <header class="page-header">
        <div>
            <h1>Outage: {{ $outage->subscription->name }}</h1>
            <p>Document restoration, provider follow-up, and private evidence.</p>
        </div>
        <a class="button button-secondary" href="{{ route('outages.edit', $outage) }}">Edit outage</a>
    </header>

    <section class="form-section">
        <h2>Outage summary</h2>
        <dl class="metadata-list">
            <dt>Provider</dt>
            <dd>{{ $outage->subscription->provider->name }}</dd>
            <dt>Started</dt>
            <dd>{{ $outage->started_at->format('Y-m-d H:i') }}</dd>
            @if ($outage->reported_at !== null)
                <dt>First reported to provider</dt>
                <dd>{{ $outage->reported_at->format('Y-m-d H:i') }}</dd>
            @endif
            <dt>Status</dt>
            <dd><span class="badge">{{ ucfirst($outage->status) }}</span></dd>
        </dl>
    </section>

    @if (! $outage->restored_at)
        <section class="form-section">
            <h2>Restoration</h2>
            <form wire:submit="restore">
                <div class="form-grid">
                    <div class="field">
                        <label>Restored <input wire:model="restoredAt" type="datetime-local"></label>
                        @error('restoredAt') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="field field-full">
                        <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="restore">
                            <span wire:loading.remove wire:target="restore">Mark restored</span>
                            <span wire:loading wire:target="restore">Saving…</span>
                        </button>
                    </div>
                </div>
            </form>
        </section>
    @endif

    <section class="form-section">
        <h2>Customer-service follow-up</h2>
        <form wire:submit="addContact">
            <div class="form-grid">
                <div class="field">
                    <label>When <input wire:model="contactOccurredAt" type="datetime-local"></label>
                    @error('contactOccurredAt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Channel <input wire:model="contactChannel" type="text"></label>
                    @error('contactChannel') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label><input wire:model="contacted" type="checkbox"> Contacted customer service</label>
                    @error('contacted') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Ticket number <input wire:model="ticketReference" type="text"></label>
                    @error('ticketReference') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Notes <textarea wire:model="contactSummary"></textarea></label>
                    @error('contactSummary') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="addContact">
                        <span wire:loading.remove wire:target="addContact">Add follow-up</span>
                        <span wire:loading wire:target="addContact">Saving…</span>
                    </button>
                </div>
            </div>
        </form>
    </section>

    <section class="form-section">
        <h2>Private evidence</h2>
        <form wire:submit="addEvidence" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="field field-full">
                    <label>File <input wire:model="evidenceFile" type="file" accept="image/png,image/jpeg,image/webp,application/pdf,text/plain"></label>
                    @error('evidenceFile') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Captured at <input wire:model="evidenceCapturedAt" type="datetime-local"></label>
                    @error('evidenceCapturedAt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Note <textarea wire:model="evidenceNote"></textarea></label>
                    @error('evidenceNote') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="addEvidence">
                        <span wire:loading.remove wire:target="addEvidence">Add evidence</span>
                        <span wire:loading wire:target="addEvidence">Uploading…</span>
                    </button>
                </div>
            </div>
            @if ($outage->evidence->isNotEmpty())
                <div class="card-actions">
                    @foreach ($outage->evidence as $evidence)
                        <a class="button button-secondary" href="{{ route('evidence.show', $evidence) }}">
                            Download {{ $evidence->original_name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </form>
    </section>

    <section class="card">
        <h2>Audit timeline</h2>
        <ol class="timeline">
            @foreach ($timeline as $event)
                <li><time>{{ $event['occurred_at']->format('Y-m-d H:i') }}</time> — <strong>{{ $event['label'] }}</strong>@if ($event['detail'] !== '') — {{ $event['detail'] }}@endif</li>
            @endforeach
        </ol>
    </section>
</section>
