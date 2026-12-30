@use(App\Models\Outage)
@use(App\Support\Duration)
@use(App\Support\Money)

<section class="page dashboard-page">
    <header class="page-header dashboard-header">
        <div>
            <p class="dashboard-eyebrow">{{ __('Operational overview') }}</p>
            <h1>{{ __('Dashboard') }}</h1>
            <p>{{ __('Monitor service health, downtime, and compensation activity.') }}</p>
        </div>
        <div class="dashboard-header-actions">
            @if ($hasSubscriptions)
                <a class="button button-primary" href="{{ route('outages.create') }}">{{ __('Record outage') }}</a>
                <a class="button button-secondary" href="{{ route('subscriptions.create') }}">{{ __('Add subscription') }}</a>
            @else
                <a class="button button-primary" href="{{ route('subscriptions.create') }}">{{ __('Add your first subscription') }}</a>
            @endif
        </div>
    </header>

    <section @class([
        'dashboard-health',
        'dashboard-health-setup' => ! $hasSubscriptions,
        'dashboard-health-ok' => $hasSubscriptions && $serviceHealth['all_operational'],
        'dashboard-health-alert' => $hasSubscriptions && ! $serviceHealth['all_operational'],
    ]) aria-labelledby="service-health-heading">
        <div class="dashboard-health-icon" aria-hidden="true">
            @if (! $hasSubscriptions)
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path d="M12 8v.01M12 12v4" /></svg>
            @elseif ($serviceHealth['all_operational'])
                <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6" /></svg>
            @else
                <svg viewBox="0 0 24 24"><path d="M12 8v5m0 4h.01M10.3 3.8 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.8a2 2 0 0 0-3.4 0Z" /></svg>
            @endif
        </div>
        <div class="dashboard-health-copy">
            <p class="dashboard-eyebrow">{{ __('Service health') }}</p>
            @if (! $hasSubscriptions)
                <h2 id="service-health-heading">{{ __('No subscriptions to monitor') }}</h2>
                <p>{{ __('Add a subscription to start tracking service health.') }}</p>
            @elseif ($serviceHealth['all_operational'])
                <h2 id="service-health-heading">{{ __('All services operational') }}</h2>
                <p>{{ __('No active interruption is currently recorded.') }}</p>
            @else
                @php($activeOutage = $serviceHealth['primary_outage'])
                <h2 id="service-health-heading">{{ __('Service interruption in progress') }}</h2>
                <p>
                    {{ $activeOutage->subscription->name }} · {{ $activeOutage->subscription->provider->name }}
                    — {{ __('ongoing for :duration.', ['duration' => $activeOutage->started_at->diffForHumans(null, true)]) }}
                    @if ($serviceHealth['active_count'] > 1)
                        {{ __(':count more active', ['count' => $serviceHealth['active_count'] - 1]) }}
                    @endif
                </p>
            @endif
        </div>
        @if ($hasSubscriptions && ! $serviceHealth['all_operational'])
            <div class="dashboard-header-actions">
                <button
                    class="button button-primary"
                    type="button"
                    wire:click="restoreOutage({{ $serviceHealth['primary_outage']->id }})"
                    wire:confirm="{{ __('Mark this active outage as restored right now?') }}"
                >
                    {{ __('Mark restored now') }}
                </button>
                <a class="button button-secondary" href="{{ route('outages.show', $serviceHealth['primary_outage']) }}">{{ __('View active outage') }}</a>
            </div>
        @endif
    </section>

    <dl class="dashboard-metrics" aria-label="{{ __('Last 30 days summary') }}">
        <div class="dashboard-metric">
            <dt>
                <span class="dashboard-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3h10v18l-5-3-5 3V3Z" /></svg></span>
                {{ __('Active subscriptions') }}
            </dt>
            <dd>{{ $stats['active_subscriptions'] }}</dd>
            <dd class="dashboard-metric-detail">{{ __('Services currently tracked') }}</dd>
        </div>
        <div class="dashboard-metric">
            <dt>
                <span class="dashboard-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3v10m0 5v.01M4.2 20h15.6L12 4 4.2 20Z" /></svg></span>
                {{ __('Outages in 30 days') }}
            </dt>
            <dd>{{ $stats['outages_30d'] }}</dd>
            <dd class="dashboard-metric-detail">{{ __('Active and restored incidents') }}</dd>
        </div>
        <div class="dashboard-metric">
            <dt>
                <span class="dashboard-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg></span>
                {{ __('Downtime in 30 days') }}
            </dt>
            <dd>{{ $stats['total_outage_days_30d'] }} <small>{{ $stats['total_outage_days_30d'] === 1 ? __('day') : __('days') }}</small></dd>
            <dd class="dashboard-metric-detail">{{ __(':hours hrs completed outage duration', ['hours' => $stats['total_outage_hours_30d']]) }}</dd>
        </div>
        <div class="dashboard-metric">
            <dt>
                <span class="dashboard-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h16v11H4V7Zm3-3h10v3H7V4Zm2 9h6" /></svg></span>
                {{ __('Claim value') }}
            </dt>
            @forelse ($stats['claim_amounts'] as $currency => $amounts)
                <dd>
                    @if ($amounts['total'] === null)
                        <span aria-hidden="true">—</span><span class="sr-only">{{ __('No known total for') }} </span> <small>{{ $currency }}</small>
                    @else
                        {{ Money::format($amounts['total'], $currency) }}
                    @endif
                    <span class="dashboard-metric-detail">
                        {{ $amounts['approved'] === null ? __('No approved amount') : Money::format($amounts['approved'], $currency).' '.__('approved') }}
                        ·
                        @if ($amounts['pending'] !== null)
                            {{ Money::format($amounts['pending'], $currency) }} {{ __('pending') }}
                            @if ($amounts['pending_unknown'])
                                · {{ __('Some pending amounts are unknown') }}
                            @endif
                        @elseif ($amounts['pending_unknown'])
                            {{ __('Amount not yet set for pending claims') }}
                        @else
                            {{ __('No pending claims') }}
                        @endif
                    </span>
                </dd>
            @empty
                <dd><span aria-hidden="true">—</span> <span class="dashboard-metric-detail">{{ __('No claims recorded') }}</span></dd>
            @endforelse
        </div>
    </dl>

    <div class="dashboard-content-grid">
        <section class="dashboard-panel dashboard-panel-wide" aria-labelledby="recent-outages-heading">
            <header class="dashboard-section-heading">
                <div>
                    <p class="dashboard-eyebrow">{{ __('Activity') }}</p>
                    <h2 id="recent-outages-heading">{{ __('Recent outages') }}</h2>
                </div>
                <a href="{{ route('outages.index') }}">{{ __('View all') }}</a>
            </header>
            @if ($recentOutages->isEmpty())
                <div class="dashboard-empty-compact">
                    <strong>{{ __('No outages recorded') }}</strong>
                    <p>{{ $hasSubscriptions ? __('Your services have a clean history so far.') : __('Add a subscription to start recording outages.') }}</p>
                </div>
            @else
                <div class="dashboard-list">
                    @foreach ($recentOutages as $outage)
                        @php($classification = Outage::normalizeClassification($outage->classification))
                        <article class="dashboard-list-row" wire:key="dash-outage-{{ $outage->id }}">
                            <div class="dashboard-list-main">
                                <div class="dashboard-list-title">
                                    <strong>{{ $outage->subscription->name }}</strong>
                                    <span class="badge badge-{{ $outage->status === 'restored' ? 'success' : 'warning' }}">{{ __(ucfirst($outage->status)) }}</span>
                                </div>
                                <p>{{ $outage->subscription->provider->name }} · {{ $outage->started_at->format('M j, Y · H:i') }}</p>
                                <span>{{ isset(Outage::CLASSIFICATIONS[$classification]) ? __(Outage::CLASSIFICATIONS[$classification]) : (filled($outage->classification) ? $outage->classification : __('Cause not classified')) }} · {{ $outage->restored_at ? $outage->started_at->diffForHumans($outage->restored_at, true) : $outage->started_at->diffForHumans(null, true).' '.__('ongoing') }}</span>
                            </div>
                            <a class="button button-quiet" href="{{ route('outages.show', $outage) }}">{{ __('Details') }}</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="dashboard-panel" aria-labelledby="claims-attention-heading">
            <header class="dashboard-section-heading">
                <div>
                    <p class="dashboard-eyebrow">{{ __('Follow-up') }}</p>
                    <h2 id="claims-attention-heading">{{ __('Claims requiring attention') }}</h2>
                </div>
                <a href="{{ route('claims.index') }}">{{ __('View all') }}</a>
            </header>
            @if ($pendingClaims->isEmpty())
                <div class="dashboard-empty-compact">
                    <strong>{{ __('Nothing waiting') }}</strong>
                    <p>{{ __('Claims will appear here after eligible outages are grouped.') }}</p>
                    @if ($hasSubscriptions)
                        <a class="button button-secondary" href="{{ route('claims.create') }}">{{ __('New claim') }}</a>
                    @endif
                </div>
            @else
                <div class="dashboard-list">
                    @foreach ($pendingClaims->take(4) as $claim)
                        <article class="dashboard-list-row dashboard-claim-row" wire:key="dash-claim-{{ $claim->id }}">
                            <div class="dashboard-list-main">
                                <div class="dashboard-list-title">
                                    <strong>{{ $claim->subscription->name }}</strong>
                                    <span class="badge badge-{{ $claim->status === 'draft' ? 'muted' : 'warning' }}">{{ __(\App\Models\Claim::STATUSES[$claim->status] ?? ucfirst(str_replace('_', ' ', $claim->status))) }}</span>
                                </div>
                                <p>{{ $claim->period_start?->format('M j') }} – {{ $claim->period_end?->format('M j, Y') }}</p>
                                <span>{{ $claim->requested_minor === null ? __('Amount not yet set') : Money::format($claim->requested_minor, $claim->subscription->currency).' '.__('requested') }}</span>
                            </div>
                            <a class="button button-quiet" href="{{ route('claims.show', $claim) }}">{{ __('Open claim') }}</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="dashboard-panel dashboard-services" aria-labelledby="services-heading">
        <header class="dashboard-section-heading">
            <div>
                <p class="dashboard-eyebrow">{{ __('Services') }}</p>
                <h2 id="services-heading">{{ __('Your subscriptions') }}</h2>
            </div>
            @if ($hasSubscriptions)
                <a href="{{ route('subscriptions.index') }}">{{ __('Manage') }}</a>
            @endif
        </header>
        @if ($subscriptions->isEmpty())
            <div class="dashboard-empty-compact">
                <strong>{{ $hasSubscriptions ? __('No active subscriptions') : __('No subscriptions yet') }}</strong>
            </div>
        @else
            <div class="dashboard-service-grid">
                @foreach ($subscriptions as $subscription)
                    <article class="dashboard-service" wire:key="dash-sub-{{ $subscription->id }}">
                        <span class="dashboard-service-status" aria-hidden="true"></span>
                        <div>
                            <strong>{{ $subscription->name }}</strong>
                            <p>{{ $subscription->provider->name }}</p>
                        </div>
                        <div class="dashboard-service-price">
                            <strong>{{ Money::format($subscription->monthly_price_minor, $subscription->currency) }}</strong>
                            <span>{{ __('per month') }}</span>
                        </div>
                        <a class="button button-quiet" href="{{ route('subscriptions.edit', $subscription) }}">{{ __('Manage') }}</a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</section>
