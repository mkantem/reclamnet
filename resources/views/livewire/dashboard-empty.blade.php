<section class="page dashboard-page">
    <header class="page-header dashboard-header">
        <div>
            <p class="dashboard-eyebrow">{{ __('Connection record') }}</p>
            <h1>{{ __('Set up outage tracking') }}</h1>
            <p>{{ __('Build a reliable service history and prepare evidence-backed compensation claims.') }}</p>
        </div>
        <a class="button button-primary" href="{{ route('providers.create') }}">{{ __('Add your first provider') }}</a>
    </header>

    <section class="dashboard-onboarding" aria-labelledby="setup-heading">
        <div class="dashboard-section-heading">
            <div>
                <p class="dashboard-eyebrow">{{ __('Getting started') }}</p>
                <h2 id="setup-heading">{{ __('Three steps to a complete record') }}</h2>
            </div>
        </div>

        <ol class="dashboard-steps">
            <li class="dashboard-step">
                <span class="dashboard-step-number">1</span>
                <div>
                    <h3>{{ __('Add a provider') }}</h3>
                    <p>{{ __('Save customer-service channels, office details, and compensation rules.') }}</p>
                    <a href="{{ route('providers.create') }}">{{ __('Set up provider') }}</a>
                </div>
            </li>
            <li class="dashboard-step">
                <span class="dashboard-step-number">2</span>
                <div>
                    <h3>{{ __('Add a subscription') }}</h3>
                    <p>{{ __('Record the account, monthly price, billing cycle, and service timezone.') }}</p>
                    <a href="{{ route('subscriptions.create') }}">{{ __('Add subscription') }}</a>
                </div>
            </li>
            <li class="dashboard-step">
                <span class="dashboard-step-number">3</span>
                <div>
                    <h3>{{ __('Record an outage') }}</h3>
                    <p>{{ __('Keep the actual start, provider report time, evidence, and restoration time.') }}</p>
                    <a href="{{ route('outages.create') }}">{{ __('Record outage') }}</a>
                </div>
            </li>
        </ol>
    </section>
</section>
