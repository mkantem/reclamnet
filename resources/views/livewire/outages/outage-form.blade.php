<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ $outage ? __('Edit outage') : __('Record outage') }}</h1>
            <p>{{ __('Capture the interruption window and supporting notes.') }}</p>
        </div>
    </header>

    <form wire:submit="save">
        <section class="form-section">
            <h2>{{ __('Outage details') }}</h2>

            <div class="form-grid">
                <div class="field">
                    <label>{{ __('Subscription') }}
                        <select wire:model="subscriptionId">
                            <option value="">{{ __('Select a subscription') }}</option>
                            @foreach ($subscriptions as $subscription)
                                <option value="{{ $subscription->id }}">{{ $subscription->provider->name }} — {{ $subscription->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    @error('subscriptionId') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Actual outage start') }} <input id="started-at" wire:model="startedAt" type="datetime-local" aria-describedby="started-at-hint{{ $errors->has('startedAt') ? ' started-at-error' : '' }}" @error('startedAt') aria-invalid="true" @enderror></label>
                    <p id="started-at-hint" class="field-hint">{{ __('When the connection stopped working.') }}</p>
                    @error('startedAt') <p id="started-at-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('First reported to provider — optional') }} <input id="reported-at" wire:model="reportedAt" type="datetime-local" aria-describedby="reported-at-hint{{ $errors->has('reportedAt') ? ' reported-at-error' : '' }}" @error('reportedAt') aria-invalid="true" @enderror></label>
                    <p id="reported-at-hint" class="field-hint">{{ __('Some providers count eligible downtime from this time.') }}</p>
                    @error('reportedAt') <p id="reported-at-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Service restored — optional') }} <input id="restored-at" wire:model="restoredAt" type="datetime-local" @error('restoredAt') aria-describedby="restored-at-error" aria-invalid="true" @enderror></label>
                    @error('restoredAt') <p id="restored-at-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Likely cause') }}
                        <select id="classification" wire:model="classification" @error('classification') aria-describedby="classification-error" aria-invalid="true" @enderror>
                            @foreach ($classificationOptions as $value => $label)
                                <option value="{{ $value }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </label>
                    @error('classification') <p id="classification-error" class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Notes') }} <textarea wire:model="notes"></textarea></label>
                    @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">{{ __('Save outage') }}</span>
            <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
        </button>
    </form>
</section>
