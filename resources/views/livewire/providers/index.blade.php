<section>
    <header>
        <h1>Providers</h1>
        <a href="{{ route('providers.create') }}">Add provider</a>
    </header>

    @forelse ($providers as $provider)
        <article>
            <h2>{{ $provider->name }}</h2>
            <p>{{ $provider->country_code }}</p>
            <a href="{{ route('providers.edit', $provider) }}">Edit {{ $provider->name }}</a>
        </article>
    @empty
        <p>No providers yet.</p>
    @endforelse
</section>
