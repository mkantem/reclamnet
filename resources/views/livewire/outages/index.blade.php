<section>
    <header>
        <h1>Outages</h1>
        <a href="{{ route('outages.create') }}">Record outage</a>
    </header>

    @forelse ($outages as $outage)
        <article>
            <h2>{{ $outage->subscription->provider->name }} — {{ $outage->subscription->name }}</h2>
            <p>{{ $outage->started_at->format('Y-m-d H:i') }} · {{ $outage->status }}</p>
            <a href="{{ route('outages.show', $outage) }}">View outage</a>
        </article>
    @empty
        <p>No outages recorded yet.</p>
    @endforelse
</section>
