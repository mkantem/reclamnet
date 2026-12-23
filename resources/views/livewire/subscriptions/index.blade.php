<section class="page">
    <header class="page-header">
        <div>
            <h1>Subscriptions</h1>
            <p>Manage household fibre plans and billing details.</p>
        </div>
        <a class="button button-primary" href="{{ route('subscriptions.create') }}">Add subscription</a>
    </header>

    <div class="card-grid">
        @forelse ($subscriptions as $subscription)
            <article class="card">
                <h2>{{ $subscription->name }}</h2>
                <dl class="metadata-list">
                    <dt>Provider</dt>
                    <dd>{{ $subscription->provider->name }}</dd>
                    <dt>Monthly price</dt>
                    <dd>{{ \App\Support\Money::format($subscription->getRawOriginal('monthly_price_minor'), $subscription->currency) }}</dd>
                </dl>
                <p>
                    <a class="button button-secondary" href="{{ route('subscriptions.edit', $subscription) }}">Edit {{ $subscription->name }}</a>
                </p>
            </article>
        @empty
            <div class="empty-state">
                <h2>No subscriptions yet.</h2>
                <p>Add a subscription to start tracking your fibre service.</p>
                <a class="button button-primary" href="{{ route('subscriptions.create') }}">Add subscription</a>
            </div>
        @endforelse
    </div>
</section>
