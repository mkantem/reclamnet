<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ $provider ? 'Edit provider' : 'Add provider' }}</h1>
            <p>Record provider contact details and compensation rules.</p>
        </div>
    </header>

    <form wire:submit="save">
        <fieldset class="form-section">
            <legend>Provider details</legend>

            <div class="form-grid">
                <div class="field">
                    <label>Name <input wire:model="name" type="text"></label>
                    @error('name') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Country code <input wire:model="countryCode" type="text" maxlength="2"></label>
                    @error('countryCode') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Website <input wire:model="website" type="url"></label>
                    @error('website') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Telephone <input wire:model="telephone" type="tel"></label>
                    @error('telephone') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Email <input wire:model="email" type="email"></label>
                    @error('email') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Office address <textarea wire:model="office"></textarea></label>
                    @error('office') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Contact channels (one per line) <textarea wire:model="contactChannels"></textarea></label>
                    @error('contactChannels') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Ticket format <input wire:model="ticketPattern" type="text"></label>
                    @error('ticketPattern') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Response target (minutes) <input wire:model="responseTargetMinutes" type="number" min="0"></label>
                    @error('responseTargetMinutes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Restoration target (minutes) <input wire:model="restorationTargetMinutes" type="number" min="0"></label>
                    @error('restorationTargetMinutes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Claim instructions <textarea wire:model="claimInstructions"></textarea></label>
                    @error('claimInstructions') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Evidence requirements (one per line) <textarea wire:model="evidenceRequirements"></textarea></label>
                    @error('evidenceRequirements') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Policy notes <textarea wire:model="policyNotes"></textarea></label>
                    @error('policyNotes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="form-section">
            <legend>Compensation policy</legend>

            <div class="form-grid">
                <div class="field">
                    <label>Eligibility starts
                        <select wire:model="policy.eligibility_start"><option value="outage_start">Outage start</option><option value="first_report">First report</option></select>
                    </label>
                    @error('policy.eligibility_start') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label><input wire:model="policy.require_customer_service_report" type="checkbox"> Customer-service report required</label>
                    @error('policy.require_customer_service_report') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Minimum outage minutes <input wire:model="policy.minimum_outage_minutes" type="number" min="0"></label>
                    @error('policy.minimum_outage_minutes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Deductible minutes per incident <input wire:model="policy.deductible_minutes_per_incident" type="number" min="0"></label>
                    @error('policy.deductible_minutes_per_incident') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Credit unit <select wire:model="policy.credit_unit"><option value="hour">Hour</option><option value="day">Day</option></select></label>
                    @error('policy.credit_unit') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Rounding <select wire:model="policy.rounding"><option value="floor">Floor</option><option value="ceil">Ceil</option><option value="exact">Exact</option></select></label>
                    @error('policy.rounding') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Credit method <select wire:model="policy.credit_method"><option value="proportional_monthly">Proportional monthly</option><option value="fixed_per_unit">Fixed per unit</option></select></label>
                    @error('policy.credit_method') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Fixed credit (minor units) <input wire:model="policy.fixed_credit_minor" type="number" min="0"></label>
                    @error('policy.fixed_credit_minor') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Maximum period credit (minor units) <input wire:model="policy.maximum_credit_per_period_minor" type="number" min="0"></label>
                    @error('policy.maximum_credit_per_period_minor') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Accumulation <select wire:model="policy.accumulation"><option value="billing_period">Billing period</option><option value="carry_forward">Carry forward</option></select></label>
                    @error('policy.accumulation') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field">
                    <label>Compensation threshold (minutes) <input wire:model="policy.compensation_threshold_minutes" type="number" min="0"></label>
                    @error('policy.compensation_threshold_minutes') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div class="field field-full">
                    <label>Excluded classifications (one per line) <textarea wire:model="excludedClassifications"></textarea></label>
                    @error('policy.excluded_classifications') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                @error('policy')
                    <div class="field field-full"><p class="field-error">{{ $message }}</p></div>
                @enderror
            </div>
        </fieldset>

        <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Save provider</span>
            <span wire:loading wire:target="save">Saving…</span>
        </button>
    </form>
</section>
