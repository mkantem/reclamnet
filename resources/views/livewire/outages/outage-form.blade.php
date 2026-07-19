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
                    <label>Classification <input wire:model="classification" type="text"></label>
                    @error('classification') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Outage started <input wire:model="startedAt" type="datetime-local"></label>
                    @error('startedAt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Restored <input wire:model="restoredAt" type="datetime-local"></label>
                    @error('restoredAt') <p class="field-error">{{ $message }}</p> @enderror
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
