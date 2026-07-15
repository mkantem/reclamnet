<section>
    <h1>{{ $outage ? 'Edit outage' : 'Record outage' }}</h1>

    <form wire:submit="save">
        <label>Subscription
            <select wire:model="subscriptionId">
                <option value="">Select a subscription</option>
                @foreach ($subscriptions as $subscription)
                    <option value="{{ $subscription->id }}">{{ $subscription->provider->name }} — {{ $subscription->name }}</option>
                @endforeach
            </select>
        </label> @error('subscriptionId') <p>{{ $message }}</p> @enderror
        <label>Outage started <input wire:model="startedAt" type="datetime-local"></label> @error('startedAt') <p>{{ $message }}</p> @enderror
        <label>Restored <input wire:model="restoredAt" type="datetime-local"></label> @error('restoredAt') <p>{{ $message }}</p> @enderror
        <label>Classification <input wire:model="classification" type="text"></label> @error('classification') <p>{{ $message }}</p> @enderror
        <label>Notes <textarea wire:model="notes"></textarea></label> @error('notes') <p>{{ $message }}</p> @enderror
        <button type="submit">Save outage</button>
    </form>
</section>
