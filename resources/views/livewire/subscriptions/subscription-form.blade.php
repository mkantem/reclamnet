<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ $subscription ? __('Edit subscription') : __('Add subscription') }}</h1>
            <p>{{ __('Record billing and monitoring details for this fibre plan.') }}</p>
        </div>
    </header>

    <form wire:submit="save">
        <section class="form-section">
            <h2>{{ __('Subscription details') }}</h2>

            <div class="form-grid">
                <div class="field">
                    <label>{{ __('Provider') }}
                        <select wire:model="providerId"><option value="">{{ __('Select a provider') }}</option>@foreach ($providers as $provider)<option value="{{ $provider->id }}">{{ $provider->name }}</option>@endforeach</select>
                    </label>
                    @error('providerId') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Plan name') }} <input wire:model="name" type="text"></label>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Account reference') }} <input wire:model="accountReference" type="text"></label>
                    @error('accountReference') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Plan price (minor units)') }} <input wire:model="monthlyPriceMinor" type="number" min="0"></label>
                    @error('monthlyPriceMinor') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Currency') }} <input wire:model="currency" type="text"></label>
                    @error('currency') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Billing cycle') }} <input wire:model="billingCycle" type="text"></label>
                    @error('billingCycle') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Billing anchor day') }} <input wire:model="billingAnchorDay" type="number" min="1" max="31"></label>
                    @error('billingAnchorDay') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Time zone') }} <input wire:model="timeZone" type="text"></label>
                    @error('timeZone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label><input wire:model="active" type="checkbox"> {{ __('Active subscription') }}</label>
                    @error('active') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label><input wire:model="monitorEnabled" type="checkbox"> {{ __('Enable monitoring') }}</label>
                    @error('monitorEnabled') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Monitoring URL') }} <input wire:model="monitorUrl" type="url"></label>
                    @error('monitorUrl') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        @error('subscriptionDelete') <p class="field-error">{{ $message }}</p> @enderror

        <div class="card-actions">
            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ __('Save subscription') }}</span>
                <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
            </button>
            @if ($subscription?->exists)
                <button
                    class="button button-danger"
                    type="button"
                    wire:click="deleteSubscription"
                    wire:confirm="{{ __('Delete this subscription and its outages?') }}"
                >
                    {{ __('Delete subscription') }}
                </button>
            @endif
        </div>
    </form>
</section>
