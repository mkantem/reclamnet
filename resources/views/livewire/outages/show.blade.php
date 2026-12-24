<section class="page">
    <header class="page-header">
        <div>
            <h1>Outage: {{ $outage->subscription->name }}</h1>
            <p>Document restoration, provider follow-up, and private evidence.</p>
        </div>
        <div class="dashboard-header-actions">
            <a class="button button-secondary" href="{{ route('outages.edit', $outage) }}">Edit outage</a>
            <button
                class="button button-danger"
                type="button"
                wire:click="deleteOutage"
                wire:confirm="Delete this outage and its uploaded evidence files?"
            >
                Delete outage
            </button>
        </div>
    </header>

    @error('outageDelete') <p class="field-error">{{ $message }}</p> @enderror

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

        @if ($outage->contacts->isNotEmpty())
            <div class="timeline-list card-section">
                @foreach ($outage->contacts as $contact)
                    <article class="timeline-item session-item">
                        <div>
                            <p class="timeline-title">
                                {{ $contact->occurred_at->format('Y-m-d H:i') }} · {{ $contact->channel }}
                                @if ($contact->ticket_reference) — {{ $contact->ticket_reference }} @endif
                            </p>
                            @if ($contact->summary)
                                <p class="timeline-detail">{{ $contact->summary }}</p>
                            @endif
                        </div>
                        <button
                            class="button button-quiet"
                            type="button"
                            wire:click="deleteContact({{ $contact->id }})"
                            wire:confirm="Remove this customer-service follow-up entry?"
                        >
                            Remove
                        </button>
                    </article>
                @endforeach
            </div>
        @endif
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
                <div class="timeline-list card-section">
                    @foreach ($outage->evidence as $evidence)
                        <article class="timeline-item session-item">
                            <div>
                                <p class="timeline-title">{{ $evidence->original_name }}</p>
                                <p class="timeline-detail">
                                    {{ $evidence->mime_type }} · {{ number_format($evidence->size_bytes) }} B
                                    @if ($evidence->note) · {{ $evidence->note }} @endif
                                </p>
                            </div>
                            <div class="dashboard-header-actions">
                                <a class="button button-secondary" href="{{ route('evidence.show', $evidence) }}">Download</a>
                                <button
                                    class="button button-quiet"
                                    type="button"
                                    wire:click="deleteEvidence({{ $evidence->id }})"
                                    wire:confirm="Permanently delete this evidence file?"
                                >
                                    Remove
                                </button>
                            </div>
                        </article>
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
