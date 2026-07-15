<section>
    <header>
        <h1>Subscriptions</h1>
        <a href="{{ route('subscriptions.create') }}">Add subscription</a>
    </header>

    @forelse ($subscriptions as $subscription)
        <article>
            <h2>{{ $subscription->name }}</h2>
            <p>{{ $subscription->provider->name }} — {{ $subscription->monthly_price_minor }} {{ $subscription->currency }}</p>
            <a href="{{ route('subscriptions.edit', $subscription) }}">Edit {{ $subscription->name }}</a>
        </article>
    @empty
        <p>No subscriptions yet.</p>
    @endforelse
</section>
