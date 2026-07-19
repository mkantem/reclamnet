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
                    <label>Actual outage start <input wire:model="startedAt" type="datetime-local"></label>
                    <p class="field-hint">When the connection stopped working.</p>
                    @error('startedAt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>First reported to provider — optional <input wire:model="reportedAt" type="datetime-local"></label>
                    <p class="field-hint">Some providers count eligible downtime from this time.</p>
                    @error('reportedAt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Service restored — optional <input wire:model="restoredAt" type="datetime-local"></label>
                    @error('restoredAt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Likely cause
                        <select wire:model="classification">
                            @foreach ($classificationOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    @error('classification') <p class="field-error">{{ $message }}</p> @enderror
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
