<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ __('Outage') }}: {{ $outage->subscription->name }}</h1>
            <p>{{ __('Document restoration, provider follow-up, and private evidence.') }}</p>
        </div>
        <div class="dashboard-header-actions">
            <a class="button button-secondary" href="{{ route('outages.edit', $outage) }}">{{ __('Edit outage') }}</a>
            <button
                class="button button-danger"
                type="button"
                wire:click="deleteOutage"
                wire:confirm="{{ __('Delete this outage and its uploaded evidence files?') }}"
            >
                {{ __('Delete outage') }}
            </button>
        </div>
    </header>

    @error('outageDelete') <p class="field-error">{{ $message }}</p> @enderror

    <section class="form-section">
        <h2>{{ __('Outage summary') }}</h2>
        <dl class="metadata-list">
            <dt>{{ __('Provider') }}</dt>
            <dd>{{ $outage->subscription->provider->name }}</dd>
            <dt>{{ __('Started') }}</dt>
            <dd>{{ $outage->started_at->format('Y-m-d H:i') }}</dd>
            @if ($outage->reported_at !== null)
                <dt>{{ __('First reported to provider') }}</dt>
                <dd>{{ $outage->reported_at->format('Y-m-d H:i') }}</dd>
            @endif
            <dt>{{ __('Status') }}</dt>
            <dd><span class="badge">{{ __(ucfirst($outage->status)) }}</span></dd>
        </dl>
    </section>

    @if (! $outage->restored_at)
        <section class="form-section">
            <h2>{{ __('Restoration') }}</h2>
            <form wire:submit="restore">
                <div class="form-grid">
                    <div class="field">
                        <label>{{ __('Restored') }} <input wire:model="restoredAt" type="datetime-local"></label>
                        @error('restoredAt') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="field field-full">
                        <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="restore">
                            <span wire:loading.remove wire:target="restore">{{ __('Mark restored') }}</span>
                            <span wire:loading wire:target="restore">{{ __('Saving…') }}</span>
                        </button>
                    </div>
                </div>
            </form>
        </section>
    @endif

    <section class="form-section">
        <h2>{{ __('Customer-service follow-up') }}</h2>
        <form wire:submit="addContact">
            <div class="form-grid">
                <div class="field">
                    <label>{{ __('When') }} <input wire:model="contactOccurredAt" type="datetime-local"></label>
                    @error('contactOccurredAt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Channel') }} <input wire:model="contactChannel" type="text"></label>
                    @error('contactChannel') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label><input wire:model="contacted" type="checkbox"> {{ __('Contacted customer service') }}</label>
                    @error('contacted') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Ticket number') }} <input wire:model="ticketReference" type="text"></label>
                    @error('ticketReference') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Notes') }} <textarea wire:model="contactSummary"></textarea></label>
                    @error('contactSummary') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="addContact">
                        <span wire:loading.remove wire:target="addContact">{{ __('Add follow-up') }}</span>
                        <span wire:loading wire:target="addContact">{{ __('Saving…') }}</span>
                    </button>
                </div>
            </div>
        </form>

        @error('contactDelete') <p class="field-error">{{ $message }}</p> @enderror

        @if ($outage->contacts->isNotEmpty())
            <div class="timeline-list card-section">
                @foreach ($outage->contacts as $contact)
                    <article class="timeline-item session-item" wire:key="contact-{{ $contact->id }}">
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
                            wire:confirm="{{ __('Remove this customer-service follow-up entry?') }}"
                        >
                            {{ __('Remove') }}
                        </button>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="form-section">
        <h2>{{ __('Private evidence') }}</h2>
        <div class="storage-meter">
            <div class="storage-meter-header">
                <span class="storage-meter-label">{{ __('Evidence storage') }}</span>
                <span class="storage-meter-value">
                    @if ($storageUsage['limit_bytes'] !== null)
                        {{ __(':used / :limit', ['used' => $storageUsedLabel, 'limit' => $storageLimitLabel]) }}
                    @else
                        {{ __('Used: :used', ['used' => $storageUsedLabel]) }}
                    @endif
                </span>
            </div>
            @if ($storageUsage['limit_bytes'] !== null)
                <div
                    class="storage-meter-bar"
                    role="progressbar"
                    aria-label="{{ __('Evidence storage usage') }}"
                    aria-valuenow="{{ $storageUsage['percent'] }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <div
                        class="storage-meter-fill @if ($storageUsage['percent'] >= 90) storage-meter-fill-warning @endif"
                        style="width: {{ $storageUsage['percent'] }}%"
                    ></div>
                </div>
            @endif
        </div>
        <form wire:submit="addEvidence" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="field field-full">
                    <label>{{ __('File') }} <input wire:model="evidenceFile" wire:key="evidence-file-{{ $uploadIteration }}" type="file" accept="image/png,image/jpeg,image/webp,application/pdf,text/plain"></label>
                    @error('evidenceFile') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Captured at') }} <input wire:model="evidenceCapturedAt" type="datetime-local"></label>
                    @error('evidenceCapturedAt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Note') }} <textarea wire:model="evidenceNote"></textarea></label>
                    @error('evidenceNote') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="evidenceFile,addEvidence">
                        <span wire:loading.remove wire:target="evidenceFile,addEvidence">{{ __('Add evidence') }}</span>
                        <span wire:loading wire:target="evidenceFile,addEvidence">{{ __('Uploading…') }}</span>
                    </button>
                </div>
            </div>
        </form>

        @error('evidenceDelete') <p class="field-error">{{ $message }}</p> @enderror

        @if ($outage->evidence->isNotEmpty())
            <div class="timeline-list card-section">
                @foreach ($outage->evidence as $evidence)
                    <article class="timeline-item session-item" wire:key="evidence-{{ $evidence->id }}">
                        <div>
                            <p class="timeline-title">{{ $evidence->original_name }}</p>
                            <p class="timeline-detail">
                                {{ $evidence->mime_type }} · {{ number_format($evidence->size_bytes) }} B
                                @if ($evidence->note) · {{ $evidence->note }} @endif
                            </p>
                        </div>
                        <div class="dashboard-header-actions">
                            <a class="button button-secondary" href="{{ route('evidence.show', $evidence) }}">{{ __('Download') }}</a>
                            <button
                                class="button button-quiet"
                                type="button"
                                wire:click="deleteEvidence({{ $evidence->id }})"
                                wire:confirm="{{ __('Permanently delete this evidence file?') }}"
                            >
                                {{ __('Remove') }}
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="card">
        <h2>{{ __('Audit timeline') }}</h2>
        <ol class="timeline">
            @foreach ($timeline as $event)
                <li wire:key="timeline-{{ $loop->index }}-{{ $event['occurred_at']->timestamp }}"><time>{{ $event['occurred_at']->format('Y-m-d H:i') }}</time> — <strong>{{ $event['label'] }}</strong>@if ($event['detail'] !== '') — {{ $event['detail'] }}@endif</li>
            @endforeach
        </ol>
    </section>
</section>
