<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ $outage ? 'Edit outage' : 'Record outage' }}</h1>
            <p>Capture the interruption window and supporting notes.</p>
        </div>
    </header>

    <form wire:submit="save">
        <section class="form-section">
            <h2>Outage details</h2>

            <div class="form-grid">
                <div class="field">
                    <label>Subscription
                        <select wire:model="subscriptionId">
                            <option value="">Select a subscription</option>
                            @foreach ($subscriptions as $subscription)
                                <option value="{{ $subscription->id }}">{{ $subscription->provider->name }} — {{ $subscription->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    @error('subscriptionId') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Actual outage start <input id="started-at" wire:model="startedAt" type="datetime-local" aria-describedby="started-at-hint{{ $errors->has('startedAt') ? ' started-at-error' : '' }}" @error('startedAt') aria-invalid="true" @enderror></label>
                    <p id="started-at-hint" class="field-hint">When the connection stopped working.</p>
                    @error('startedAt') <p id="started-at-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>First reported to provider — optional <input id="reported-at" wire:model="reportedAt" type="datetime-local" aria-describedby="reported-at-hint{{ $errors->has('reportedAt') ? ' reported-at-error' : '' }}" @error('reportedAt') aria-invalid="true" @enderror></label>
                    <p id="reported-at-hint" class="field-hint">Some providers count eligible downtime from this time.</p>
                    @error('reportedAt') <p id="reported-at-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Service restored — optional <input id="restored-at" wire:model="restoredAt" type="datetime-local" @error('restoredAt') aria-describedby="restored-at-error" aria-invalid="true" @enderror></label>
                    @error('restoredAt') <p id="restored-at-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Likely cause
                        <select id="classification" wire:model="classification" @error('classification') aria-describedby="classification-error" aria-invalid="true" @enderror>
                            @foreach ($classificationOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    @error('classification') <p id="classification-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Notes <textarea wire:model="notes"></textarea></label>
                    @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Save outage</span>
            <span wire:loading wire:target="save">Saving…</span>
        </button>
    </form>
</section>
