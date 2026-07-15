<section>
    <header>
        <h1>Outage: {{ $outage->subscription->name }}</h1>
        <a href="{{ route('outages.edit', $outage) }}">Edit outage</a>
    </header>

    <p>Status: {{ $outage->status }}</p>
    @if (! $outage->restored_at)
        <form wire:submit="restore">
            <label>Restored <input wire:model="restoredAt" type="datetime-local"></label> @error('restoredAt') <p>{{ $message }}</p> @enderror
            <button type="submit">Mark restored</button>
        </form>
    @endif

    <section>
        <h2>Customer-service follow-up</h2>
        <form wire:submit="addContact">
            <label>When <input wire:model="contactOccurredAt" type="datetime-local"></label> @error('contactOccurredAt') <p>{{ $message }}</p> @enderror
            <label>Channel <input wire:model="contactChannel" type="text"></label> @error('contactChannel') <p>{{ $message }}</p> @enderror
            <label><input wire:model="contacted" type="checkbox"> Contacted customer service</label> @error('contacted') <p>{{ $message }}</p> @enderror
            <label>Ticket number <input wire:model="ticketReference" type="text"></label> @error('ticketReference') <p>{{ $message }}</p> @enderror
            <label>Notes <textarea wire:model="contactSummary"></textarea></label> @error('contactSummary') <p>{{ $message }}</p> @enderror
            <button type="submit">Add follow-up</button>
        </form>
    </section>

    <section>
        <h2>Private evidence</h2>
        <form wire:submit="addEvidence" enctype="multipart/form-data">
            <label>File <input wire:model="evidenceFile" type="file" accept="image/png,image/jpeg,image/webp,application/pdf,text/plain"></label> @error('evidenceFile') <p>{{ $message }}</p> @enderror
            <label>Captured at <input wire:model="evidenceCapturedAt" type="datetime-local"></label> @error('evidenceCapturedAt') <p>{{ $message }}</p> @enderror
            <label>Note <textarea wire:model="evidenceNote"></textarea></label> @error('evidenceNote') <p>{{ $message }}</p> @enderror
            <button type="submit">Add evidence</button>
        </form>
    </section>

    <section>
        <h2>Audit timeline</h2>
        <ol>
            @foreach ($timeline as $event)
                <li><time>{{ $event['occurred_at']->format('Y-m-d H:i') }}</time> — <strong>{{ $event['label'] }}</strong>@if ($event['detail'] !== '') — {{ $event['detail'] }}@endif</li>
            @endforeach
        </ol>
    </section>
</section>
