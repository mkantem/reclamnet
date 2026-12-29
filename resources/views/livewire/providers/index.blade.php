<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ __('Providers') }}</h1>
            <p>{{ __('Manage provider details and compensation policies.') }}</p>
        </div>
        <a class="button button-primary" href="{{ route('providers.create') }}">{{ __('Add provider') }}</a>
    </header>

    <div class="card-grid">
        @forelse ($providers as $provider)
            <article class="card">
                <h2>{{ $provider->name }}</h2>
                <dl class="metadata-list">
                    <dt>{{ __('Country') }}</dt>
                    <dd>{{ $provider->country_code }}</dd>
                </dl>
                <p>
                    <a class="button button-secondary" href="{{ route('providers.edit', $provider) }}">{{ __('Edit') }} {{ $provider->name }}</a>
                </p>
            </article>
        @empty
            <div class="empty-state">
                <h2>{{ __('No providers yet.') }}</h2>
                <p>{{ __('Add a provider before recording a fibre subscription.') }}</p>
                <a class="button button-primary" href="{{ route('providers.create') }}">{{ __('Add provider') }}</a>
            </div>
        @endforelse
    </div>
</section>
