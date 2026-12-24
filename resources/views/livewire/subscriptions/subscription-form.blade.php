<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ $subscription ? 'Edit subscription' : 'Add subscription' }}</h1>
            <p>Record billing and monitoring details for this fibre plan.</p>
        </div>
    </header>

    <form wire:submit="save">
        <section class="form-section">
            <h2>Subscription details</h2>

            <div class="form-grid">
                <div class="field">
                    <label>Provider
                        <select wire:model="providerId"><option value="">Select a provider</option>@foreach ($providers as $provider)<option value="{{ $provider->id }}">{{ $provider->name }}</option>@endforeach</select>
                    </label>
                    @error('providerId') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Plan name <input wire:model="name" type="text"></label>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Account reference <input wire:model="accountReference" type="text"></label>
                    @error('accountReference') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Plan price (minor units) <input wire:model="monthlyPriceMinor" type="number" min="0"></label>
                    @error('monthlyPriceMinor') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Currency <input wire:model="currency" type="text"></label>
                    @error('currency') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Billing cycle <input wire:model="billingCycle" type="text"></label>
                    @error('billingCycle') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Billing anchor day <input wire:model="billingAnchorDay" type="number" min="1" max="31"></label>
                    @error('billingAnchorDay') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Time zone <input wire:model="timeZone" type="text"></label>
                    @error('timeZone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label><input wire:model="active" type="checkbox"> Active subscription</label>
                    @error('active') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label><input wire:model="monitorEnabled" type="checkbox"> Enable monitoring</label>
                    @error('monitorEnabled') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Monitoring URL <input wire:model="monitorUrl" type="url"></label>
                    @error('monitorUrl') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        @error('subscriptionDelete') <p class="field-error">{{ $message }}</p> @enderror

        <div class="card-actions">
            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Save subscription</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
            @if ($subscription?->exists)
                <button
                    class="button button-danger"
                    type="button"
                    wire:click="deleteSubscription"
                    wire:confirm="Delete this subscription and its outages?"
                >
                    Delete subscription
                </button>
            @endif
        </div>
    </form>
</section>
