<x-layouts.app>
    <section class="page">
        <header class="page-header">
            <div>
                <h1>Connection record</h1>
                <p>Keep provider, subscription, and outage details together in one place.</p>
            </div>
        </header>

        <div class="card-grid">
            <article class="card">
                <h2>Providers</h2>
                <p>Save provider details and compensation policies.</p>
                <a class="button button-primary" href="{{ route('providers.create') }}">Add provider</a>
            </article>

            <article class="card">
                <h2>Subscriptions</h2>
                <p>Record the fibre services used by your household.</p>
                <a class="button button-primary" href="{{ route('subscriptions.create') }}">Add subscription</a>
            </article>

            <article class="card">
                <h2>Outages</h2>
                <p>Document service interruptions and supporting evidence.</p>
                <a class="button button-primary" href="{{ route('outages.create') }}">Record outage</a>
            </article>
        </div>
    </section>
</x-layouts.app>
