<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ $provider ? __('Edit provider') : __('Add provider') }}</h1>
            <p>{{ __('Record provider contact details and compensation rules.') }}</p>
        </div>
    </header>

    <form wire:submit="save">
        <section class="form-section preset-bar">
            <div class="preset-bar-header">
                <h2>{{ __('Start from a community preset') }}</h2>
                <p class="field-hint">{{ __('Pre-fill typical ISP details and compensation rules, then verify them against your subscriber contract.') }}</p>
            </div>

            <div class="preset-bar-controls">
                <div class="field preset-bar-select">
                    <label>{{ __('ISP preset') }}
                        <select wire:model="selectedPreset">
                            <option value="">{{ __('Select a preset…') }}</option>
                            @foreach ($presets as $presetKey => $preset)
                                <option value="{{ $presetKey }}">{{ __($preset['label']) }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <button type="button" class="button button-secondary preset-bar-apply" wire:click="applyPreset">
                    {{ __('Apply preset') }}
                </button>
            </div>

            @if ($presetStatus !== '')
                <p class="status-banner preset-bar-status" role="status">{{ __($presetStatus) }}</p>
            @endif
        </section>

        <fieldset class="form-section">
            <legend>{{ __('Provider details') }}</legend>

            <div class="form-grid">
                <div class="field">
                    <label>{{ __('Name') }} <input wire:model="name" type="text" aria-describedby="provider-name-hint"></label>
                    <p class="field-hint" id="provider-name-hint">{{ __('Provider name, e.g. Moov Africa.') }}</p>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Country code') }} <input wire:model="countryCode" type="text" maxlength="2" aria-describedby="provider-country-code-hint"></label>
                    <p class="field-hint" id="provider-country-code-hint">{{ __('Two-letter ISO 3166 code, e.g. ML for Mali.') }}</p>
                    @error('countryCode') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Website') }} <span class="optional">{{ __('optional') }}</span> <input wire:model="website" type="url" aria-describedby="provider-website-hint"></label>
                    <p class="field-hint" id="provider-website-hint">{{ __("Provider's website URL.") }}</p>
                    @error('website') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Telephone') }} <span class="optional">{{ __('optional') }}</span> <input wire:model="telephone" type="tel" aria-describedby="provider-telephone-hint"></label>
                    <p class="field-hint" id="provider-telephone-hint">{{ __('Customer-service phone number.') }}</p>
                    @error('telephone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Email') }} <span class="optional">{{ __('optional') }}</span> <input wire:model="email" type="email" aria-describedby="provider-email-hint"></label>
                    <p class="field-hint" id="provider-email-hint">{{ __('Customer-service email address.') }}</p>
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Office address') }} <span class="optional">{{ __('optional') }}</span> <textarea wire:model="office" aria-describedby="provider-office-hint"></textarea></label>
                    <p class="field-hint" id="provider-office-hint">{{ __('Physical address of the local provider office.') }}</p>
                    @error('office') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Contact channels') }} <span class="optional">{{ __('optional') }}</span> <textarea wire:model="contactChannels" aria-describedby="provider-contact-channels-hint"></textarea></label>
                    <p class="field-hint" id="provider-contact-channels-hint">{{ __('How to reach customer service — one per line (e.g. phone, email, app).') }}</p>
                    @error('contactChannels') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Ticket format') }} <span class="optional">{{ __('optional') }}</span> <input wire:model="ticketPattern" type="text" aria-describedby="provider-ticket-pattern-hint"></label>
                    <p class="field-hint" id="provider-ticket-pattern-hint">{{ __('Regex pattern for complaint or ticket reference numbers.') }}</p>
                    @error('ticketPattern') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Response target (minutes)') }} <span class="optional">{{ __('optional') }}</span> <input wire:model="responseTargetMinutes" type="number" min="0" aria-describedby="provider-response-target-hint"></label>
                    <p class="field-hint" id="provider-response-target-hint">{{ __('Expected time before the provider responds to a report.') }}</p>
                    @error('responseTargetMinutes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Restoration target (minutes)') }} <span class="optional">{{ __('optional') }}</span> <input wire:model="restorationTargetMinutes" type="number" min="0" aria-describedby="provider-restoration-target-hint"></label>
                    <p class="field-hint" id="provider-restoration-target-hint">{{ __('Expected time before service is restored after reporting.') }}</p>
                    @error('restorationTargetMinutes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Claim instructions') }} <span class="optional">{{ __('optional') }}</span> <textarea wire:model="claimInstructions" aria-describedby="provider-claim-instructions-hint"></textarea></label>
                    <p class="field-hint" id="provider-claim-instructions-hint">{{ __('How to submit a compensation or billing-credit request to this provider.') }}</p>
                    @error('claimInstructions') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Evidence requirements') }} <span class="optional">{{ __('optional') }}</span> <textarea wire:model="evidenceRequirements" aria-describedby="provider-evidence-requirements-hint"></textarea></label>
                    <p class="field-hint" id="provider-evidence-requirements-hint">{{ __('Documents or information to include with a claim — one per line.') }}</p>
                    @error('evidenceRequirements') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Policy notes') }} <span class="optional">{{ __('optional') }}</span> <textarea wire:model="policyNotes" aria-describedby="provider-policy-notes-hint"></textarea></label>
                    <p class="field-hint" id="provider-policy-notes-hint">{{ __("Internal notes about the provider's compensation policy.") }}</p>
                    @error('policyNotes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="form-section">
            <legend>{{ __('Compensation policy') }}</legend>

            <div class="form-grid">
                <div class="field">
                    <label>{{ __('Eligibility starts') }}
                        <select wire:model="policy.eligibility_start" aria-describedby="provider-eligibility-start-hint"><option value="outage_start">{{ __('Outage start') }}</option><option value="first_report">{{ __('First report') }}</option></select>
                    </label>
                    <p class="field-hint" id="provider-eligibility-start-hint">{{ __('When the outage counter starts: from the actual outage or from the report to the provider.') }}</p>
                    @error('policy.eligibility_start') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label><input wire:model="policy.require_customer_service_report" type="checkbox" aria-describedby="provider-customer-service-report-hint"> {{ __('Customer-service report required') }}</label>
                    <p class="field-hint" id="provider-customer-service-report-hint">{{ __('Requires a call or ticket before an outage becomes eligible.') }}</p>
                    @error('policy.require_customer_service_report') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Minimum outage minutes') }} <input wire:model="policy.minimum_outage_minutes" type="number" min="0" aria-describedby="provider-minimum-outage-hint"></label>
                    <p class="field-hint" id="provider-minimum-outage-hint">{{ __('Shortest outage duration that qualifies for compensation.') }}</p>
                    @error('policy.minimum_outage_minutes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Deductible minutes per incident') }} <input wire:model="policy.deductible_minutes_per_incident" type="number" min="0" aria-describedby="provider-deductible-minutes-hint"></label>
                    <p class="field-hint" id="provider-deductible-minutes-hint">{{ __('Minutes subtracted from each incident before compensation is calculated.') }}</p>
                    @error('policy.deductible_minutes_per_incident') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Credit unit') }} <select wire:model="policy.credit_unit" aria-describedby="provider-credit-unit-hint"><option value="hour">{{ __('Hour') }}</option><option value="day">{{ __('Day') }}</option></select></label>
                    <p class="field-hint" id="provider-credit-unit-hint">{{ __('Whether compensation is calculated per hour or per full day of outage.') }}</p>
                    @error('policy.credit_unit') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Rounding') }} <select wire:model="policy.rounding" aria-describedby="provider-rounding-hint"><option value="floor">{{ __('Floor') }}</option><option value="ceil">{{ __('Ceil') }}</option><option value="exact">{{ __('Exact') }}</option></select></label>
                    <p class="field-hint" id="provider-rounding-hint">{{ __('How partial units are rounded when calculating eligible time.') }}</p>
                    @error('policy.rounding') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Credit method') }} <select wire:model="policy.credit_method" aria-describedby="provider-credit-method-hint"><option value="proportional_monthly">{{ __('Proportional monthly') }}</option><option value="fixed_per_unit">{{ __('Fixed per unit') }}</option></select></label>
                    <p class="field-hint" id="provider-credit-method-hint">{{ __('Proportional monthly divides the subscription price; fixed per unit uses a set amount.') }}</p>
                    @error('policy.credit_method') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Fixed credit (minor units)') }} <input wire:model="policy.fixed_credit_minor" type="number" min="0" aria-describedby="provider-fixed-credit-hint"></label>
                    <p class="field-hint" id="provider-fixed-credit-hint">{{ __('Fixed amount per credit unit when using the fixed-per-unit method.') }}</p>
                    @error('policy.fixed_credit_minor') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Maximum period credit (minor units)') }} <input wire:model="policy.maximum_credit_per_period_minor" type="number" min="0" aria-describedby="provider-maximum-credit-hint"></label>
                    <p class="field-hint" id="provider-maximum-credit-hint">{{ __('Maximum compensation per billing period; leave blank for no cap.') }}</p>
                    @error('policy.maximum_credit_per_period_minor') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Accumulation') }} <select wire:model="policy.accumulation" aria-describedby="provider-accumulation-hint"><option value="billing_period">{{ __('Billing period') }}</option><option value="carry_forward">{{ __('Carry forward') }}</option></select></label>
                    <p class="field-hint" id="provider-accumulation-hint">{{ __('Whether unused outage time resets each period or carries forward to the next.') }}</p>
                    @error('policy.accumulation') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>{{ __('Compensation threshold (minutes)') }} <input wire:model="policy.compensation_threshold_minutes" type="number" min="0" aria-describedby="provider-compensation-threshold-hint"></label>
                    <p class="field-hint" id="provider-compensation-threshold-hint">{{ __('Total outage minutes needed before compensation is triggered.') }}</p>
                    @error('policy.compensation_threshold_minutes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>{{ __('Excluded classifications') }} <textarea wire:model="excludedClassifications" aria-describedby="provider-excluded-classifications-hint"></textarea></label>
                    <p class="field-hint" id="provider-excluded-classifications-hint">{{ __('Outage causes that are not eligible for compensation — one per line.') }}</p>
                    @error('policy.excluded_classifications') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                @error('policy')
                    <div class="field field-full"><p class="field-error">{{ $message }}</p></div>
                @enderror
            </div>
        </fieldset>

        @error('providerDelete') <p class="field-error">{{ $message }}</p> @enderror

        <div class="card-actions">
            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ __('Save provider') }}</span>
                <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
            </button>
            @if ($provider?->exists)
                <button
                    class="button button-danger"
                    type="button"
                    wire:click="deleteProvider"
                    wire:confirm="{{ __('Delete this provider?') }}"
                >
                    {{ __('Delete provider') }}
                </button>
            @endif
        </div>
    </form>
</section>
