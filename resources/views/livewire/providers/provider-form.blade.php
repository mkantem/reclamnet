<section>
    <h1>{{ $provider ? 'Edit provider' : 'Add provider' }}</h1>

    <form wire:submit="save">
        <fieldset>
            <legend>Provider details</legend>
            <label>Name <input wire:model="name" type="text"></label> @error('name') <p>{{ $message }}</p> @enderror
            <label>Country code <input wire:model="countryCode" type="text" maxlength="2"></label> @error('countryCode') <p>{{ $message }}</p> @enderror
            <label>Website <input wire:model="website" type="url"></label> @error('website') <p>{{ $message }}</p> @enderror
            <label>Telephone <input wire:model="telephone" type="tel"></label> @error('telephone') <p>{{ $message }}</p> @enderror
            <label>Email <input wire:model="email" type="email"></label> @error('email') <p>{{ $message }}</p> @enderror
            <label>Office address <textarea wire:model="office"></textarea></label> @error('office') <p>{{ $message }}</p> @enderror
            <label>Contact channels (one per line) <textarea wire:model="contactChannels"></textarea></label> @error('contactChannels') <p>{{ $message }}</p> @enderror
            <label>Ticket format <input wire:model="ticketPattern" type="text"></label> @error('ticketPattern') <p>{{ $message }}</p> @enderror
            <label>Response target (minutes) <input wire:model="responseTargetMinutes" type="number" min="0"></label> @error('responseTargetMinutes') <p>{{ $message }}</p> @enderror
            <label>Restoration target (minutes) <input wire:model="restorationTargetMinutes" type="number" min="0"></label> @error('restorationTargetMinutes') <p>{{ $message }}</p> @enderror
            <label>Claim instructions <textarea wire:model="claimInstructions"></textarea></label> @error('claimInstructions') <p>{{ $message }}</p> @enderror
            <label>Evidence requirements (one per line) <textarea wire:model="evidenceRequirements"></textarea></label> @error('evidenceRequirements') <p>{{ $message }}</p> @enderror
            <label>Policy notes <textarea wire:model="policyNotes"></textarea></label> @error('policyNotes') <p>{{ $message }}</p> @enderror
        </fieldset>

        <fieldset>
            <legend>Compensation policy</legend>
            <label>Eligibility starts
                <select wire:model="policy.eligibility_start"><option value="outage_start">Outage start</option><option value="first_report">First report</option></select>
            </label> @error('policy.eligibility_start') <p>{{ $message }}</p> @enderror
            <label><input wire:model="policy.require_customer_service_report" type="checkbox"> Customer-service report required</label> @error('policy.require_customer_service_report') <p>{{ $message }}</p> @enderror
            <label>Minimum outage minutes <input wire:model="policy.minimum_outage_minutes" type="number" min="0"></label> @error('policy.minimum_outage_minutes') <p>{{ $message }}</p> @enderror
            <label>Deductible minutes per incident <input wire:model="policy.deductible_minutes_per_incident" type="number" min="0"></label> @error('policy.deductible_minutes_per_incident') <p>{{ $message }}</p> @enderror
            <label>Credit unit <select wire:model="policy.credit_unit"><option value="hour">Hour</option><option value="day">Day</option></select></label> @error('policy.credit_unit') <p>{{ $message }}</p> @enderror
            <label>Rounding <select wire:model="policy.rounding"><option value="floor">Floor</option><option value="ceil">Ceil</option><option value="exact">Exact</option></select></label> @error('policy.rounding') <p>{{ $message }}</p> @enderror
            <label>Credit method <select wire:model="policy.credit_method"><option value="proportional_monthly">Proportional monthly</option><option value="fixed_per_unit">Fixed per unit</option></select></label> @error('policy.credit_method') <p>{{ $message }}</p> @enderror
            <label>Fixed credit (minor units) <input wire:model="policy.fixed_credit_minor" type="number" min="0"></label> @error('policy.fixed_credit_minor') <p>{{ $message }}</p> @enderror
            <label>Maximum period credit (minor units) <input wire:model="policy.maximum_credit_per_period_minor" type="number" min="0"></label> @error('policy.maximum_credit_per_period_minor') <p>{{ $message }}</p> @enderror
            <label>Accumulation <select wire:model="policy.accumulation"><option value="billing_period">Billing period</option><option value="carry_forward">Carry forward</option></select></label> @error('policy.accumulation') <p>{{ $message }}</p> @enderror
            <label>Compensation threshold (minutes) <input wire:model="policy.compensation_threshold_minutes" type="number" min="0"></label> @error('policy.compensation_threshold_minutes') <p>{{ $message }}</p> @enderror
            <label>Excluded classifications (one per line) <textarea wire:model="excludedClassifications"></textarea></label> @error('policy.excluded_classifications') <p>{{ $message }}</p> @enderror
            @error('policy') <p>{{ $message }}</p> @enderror
        </fieldset>

        <button type="submit">Save provider</button>
    </form>
</section>
