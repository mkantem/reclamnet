<section>
    <h1>{{ $subscription ? 'Edit subscription' : 'Add subscription' }}</h1>

    <form wire:submit="save">
        <label>Provider
            <select wire:model="providerId"><option value="">Select a provider</option>@foreach ($providers as $provider)<option value="{{ $provider->id }}">{{ $provider->name }}</option>@endforeach</select>
        </label> @error('providerId') <p>{{ $message }}</p> @enderror
        <label>Plan name <input wire:model="name" type="text"></label> @error('name') <p>{{ $message }}</p> @enderror
        <label>Account reference <input wire:model="accountReference" type="text"></label> @error('accountReference') <p>{{ $message }}</p> @enderror
        <label>Plan price (minor units) <input wire:model="monthlyPriceMinor" type="number" min="0"></label> @error('monthlyPriceMinor') <p>{{ $message }}</p> @enderror
        <label>Currency <input wire:model="currency" type="text" maxlength="3"></label> @error('currency') <p>{{ $message }}</p> @enderror
        <label>Billing cycle <input wire:model="billingCycle" type="text"></label> @error('billingCycle') <p>{{ $message }}</p> @enderror
        <label>Billing anchor day <input wire:model="billingAnchorDay" type="number" min="1" max="31"></label> @error('billingAnchorDay') <p>{{ $message }}</p> @enderror
        <label>Time zone <input wire:model="timeZone" type="text"></label> @error('timeZone') <p>{{ $message }}</p> @enderror
        <label><input wire:model="active" type="checkbox"> Active subscription</label> @error('active') <p>{{ $message }}</p> @enderror
        <label><input wire:model="monitorEnabled" type="checkbox"> Enable monitoring</label> @error('monitorEnabled') <p>{{ $message }}</p> @enderror
        <label>Monitoring URL <input wire:model="monitorUrl" type="url"></label> @error('monitorUrl') <p>{{ $message }}</p> @enderror
        <button type="submit">Save subscription</button>
    </form>
</section>
