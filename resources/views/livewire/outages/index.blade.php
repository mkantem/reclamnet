<section class="page">
    <header class="page-header">
        <div>
            <h1>Outages</h1>
            <p>Review service interruptions and their current status.</p>
        </div>
        <a class="button button-primary" href="{{ route('outages.create') }}">Record outage</a>
    </header>

    <div class="card-grid">
        @forelse ($outages as $outage)
            <article class="card">
                <h2>{{ $outage->subscription->provider->name }} — {{ $outage->subscription->name }}</h2>
                <dl class="metadata-list">
                    <dt>Started</dt>
                    <dd>{{ $outage->started_at->format('Y-m-d H:i') }}</dd>
                    <dt>Status</dt>
                    <dd><span class="badge">{{ ucfirst($outage->status) }}</span></dd>
                </dl>
                <p>
                    <a class="button button-primary" href="{{ route('outages.show', $outage) }}">View outage</a>
                    <a class="button button-secondary" href="{{ route('outages.edit', $outage) }}">Edit outage</a>
                </p>
            </article>
        @empty
            <div class="empty-state">
                <h2>No outages recorded yet.</h2>
                <p>Record an outage when a fibre service is interrupted.</p>
                <a class="button button-primary" href="{{ route('outages.create') }}">Record outage</a>
            </div>
        @endforelse
    </div>
</section>
