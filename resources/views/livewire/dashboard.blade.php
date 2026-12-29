@use(App\Models\Outage)
@use(App\Support\Duration)
@use(App\Support\Money)

<section class="page dashboard-page">
    <header class="page-header dashboard-header">
        <div>
            <p class="dashboard-eyebrow">Operational overview</p>
            <h1>Dashboard</h1>
            <p>Monitor service health, downtime, and compensation activity.</p>
        </div>
        <div class="dashboard-header-actions">
            @if ($hasSubscriptions)
                <a class="button button-primary" href="{{ route('outages.create') }}">Record outage</a>
                <a class="button button-secondary" href="{{ route('subscriptions.create') }}">Add subscription</a>
            @else
                <a class="button button-primary" href="{{ route('subscriptions.create') }}">Add your first subscription</a>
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
            <p class="dashboard-eyebrow">Service health</p>
            @if (! $hasSubscriptions)
                <h2 id="service-health-heading">No subscriptions to monitor</h2>
                <p>Add a subscription to start tracking service health.</p>
            @elseif ($serviceHealth['all_operational'])
                <h2 id="service-health-heading">All services operational</h2>
                <p>No active interruption is currently recorded.</p>
            @else
                @php($activeOutage = $serviceHealth['primary_outage'])
                <h2 id="service-health-heading">Service interruption in progress</h2>
                <p>
                    {{ $activeOutage->subscription->name }} · {{ $activeOutage->subscription->provider->name }}
                    — ongoing for {{ $activeOutage->started_at->diffForHumans(null, true) }}.
                    @if ($serviceHealth['active_count'] > 1)
                        {{ $serviceHealth['active_count'] - 1 }} more active {{ Str::plural('outage', $serviceHealth['active_count'] - 1) }}.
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
                    wire:confirm="Mark this active outage as restored right now?"
                >
                    Mark restored now
                </button>
                <a class="button button-secondary" href="{{ route('outages.show', $serviceHealth['primary_outage']) }}">View active outage</a>
            </div>
        @endif
    </section>

    <dl class="dashboard-metrics" aria-label="Last 30 days summary">
        <div class="dashboard-metric">
            <dt>
                <span class="dashboard-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 3h10v18l-5-3-5 3V3Z" /></svg></span>
                Active subscriptions
            </dt>
            <dd>{{ $stats['active_subscriptions'] }}</dd>
            <dd class="dashboard-metric-detail">Services currently tracked</dd>
        </div>
        <div class="dashboard-metric">
            <dt>
                <span class="dashboard-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3v10m0 5v.01M4.2 20h15.6L12 4 4.2 20Z" /></svg></span>
                Outages in 30 days
            </dt>
            <dd>{{ $stats['outages_30d'] }}</dd>
            <dd class="dashboard-metric-detail">Active and restored incidents</dd>
        </div>
        <div class="dashboard-metric">
            <dt>
                <span class="dashboard-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></svg></span>
                Downtime in 30 days
            </dt>
            <dd>{{ $stats['total_outage_days_30d'] }} <small>{{ $stats['total_outage_days_30d'] === 1 ? 'day' : 'days' }}</small></dd>
            <dd class="dashboard-metric-detail">{{ $stats['total_outage_hours_30d'] }} hrs completed outage duration</dd>
        </div>
        <div class="dashboard-metric">
            <dt>
                <span class="dashboard-metric-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h16v11H4V7Zm3-3h10v3H7V4Zm2 9h6" /></svg></span>
                Claim value
            </dt>
            @forelse ($stats['claim_amounts'] as $currency => $amounts)
                <dd>
                    @if ($amounts['total'] === null)
                        <span aria-hidden="true">—</span><span class="sr-only">No known total for </span> <small>{{ $currency }}</small>
                    @else
                        {{ Money::format($amounts['total'], $currency) }}
                    @endif
                    <span class="dashboard-metric-detail">
                        {{ $amounts['approved'] === null ? 'No approved amount' : Money::format($amounts['approved'], $currency).' approved' }}
                        ·
                        @if ($amounts['pending'] !== null)
                            {{ Money::format($amounts['pending'], $currency) }} pending
                            @if ($amounts['pending_unknown'])
                                · Some pending amounts are unknown
                            @endif
                        @elseif ($amounts['pending_unknown'])
                            Amount not yet set for pending claims
                        @else
                            No pending claims
                        @endif
                    </span>
                </dd>
            @empty
                <dd><span aria-hidden="true">—</span> <span class="dashboard-metric-detail">No claims recorded</span></dd>
            @endforelse
        </div>
    </dl>

    <div class="dashboard-content-grid">
        <section class="dashboard-panel dashboard-panel-wide" aria-labelledby="recent-outages-heading">
            <header class="dashboard-section-heading">
                <div>
                    <p class="dashboard-eyebrow">Activity</p>
                    <h2 id="recent-outages-heading">Recent outages</h2>
                </div>
                <a href="{{ route('outages.index') }}">View all</a>
            </header>
            @if ($recentOutages->isEmpty())
                <div class="dashboard-empty-compact">
                    <strong>No outages recorded</strong>
                    <p>{{ $hasSubscriptions ? 'Your services have a clean history so far.' : 'Add a subscription to start recording outages.' }}</p>
                </div>
            @else
                <div class="dashboard-list">
                    @foreach ($recentOutages as $outage)
                        @php($classification = Outage::normalizeClassification($outage->classification))
                        <article class="dashboard-list-row">
                            <div class="dashboard-list-main">
                                <div class="dashboard-list-title">
                                    <strong>{{ $outage->subscription->name }}</strong>
                                    <span class="badge badge-{{ $outage->status === 'restored' ? 'success' : 'warning' }}">{{ ucfirst($outage->status) }}</span>
                                </div>
                                <p>{{ $outage->subscription->provider->name }} · {{ $outage->started_at->format('M j, Y · H:i') }}</p>
                                <span>{{ Outage::CLASSIFICATIONS[$classification] ?? (filled($outage->classification) ? $outage->classification : 'Cause not classified') }} · {{ $outage->restored_at ? $outage->started_at->diffForHumans($outage->restored_at, true) : $outage->started_at->diffForHumans(null, true).' ongoing' }}</span>
                            </div>
                            <a class="button button-quiet" href="{{ route('outages.show', $outage) }}">Details</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="dashboard-panel" aria-labelledby="claims-attention-heading">
            <header class="dashboard-section-heading">
                <div>
                    <p class="dashboard-eyebrow">Follow-up</p>
                    <h2 id="claims-attention-heading">Claims requiring attention</h2>
                </div>
                <a href="{{ route('claims.index') }}">View all</a>
            </header>
            @if ($pendingClaims->isEmpty())
                <div class="dashboard-empty-compact">
                    <strong>Nothing waiting</strong>
                    <p>Claims will appear here after eligible outages are grouped.</p>
                    @if ($hasSubscriptions)
                        <a class="button button-secondary" href="{{ route('claims.create') }}">New claim</a>
                    @endif
                </div>
            @else
                <div class="dashboard-list">
                    @foreach ($pendingClaims->take(4) as $claim)
                        <article class="dashboard-list-row dashboard-claim-row">
                            <div class="dashboard-list-main">
                                <div class="dashboard-list-title">
                                    <strong>{{ $claim->subscription->name }}</strong>
                                    <span class="badge badge-{{ $claim->status === 'draft' ? 'muted' : 'warning' }}">{{ ucfirst(str_replace('_', ' ', $claim->status)) }}</span>
                                </div>
                                <p>{{ $claim->period_start?->format('M j') }} – {{ $claim->period_end?->format('M j, Y') }}</p>
                                <span>{{ $claim->requested_minor === null ? 'Amount not yet set' : Money::format($claim->requested_minor, $claim->subscription->currency).' requested' }}</span>
                            </div>
                            <a class="button button-quiet" href="{{ route('claims.show', $claim) }}">Open</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="dashboard-panel dashboard-services" aria-labelledby="services-heading">
        <header class="dashboard-section-heading">
            <div>
                <p class="dashboard-eyebrow">Services</p>
                <h2 id="services-heading">Your subscriptions</h2>
            </div>
            @if ($hasSubscriptions)
                <a href="{{ route('subscriptions.index') }}">Manage</a>
            @endif
        </header>
        @if ($subscriptions->isEmpty())
            <div class="dashboard-empty-compact">
                <strong>{{ $hasSubscriptions ? 'No active subscriptions' : 'No subscriptions yet' }}</strong>
            </div>
        @else
            <div class="dashboard-service-grid">
                @foreach ($subscriptions as $subscription)
                    <article class="dashboard-service">
                        <span class="dashboard-service-status" aria-hidden="true"></span>
                        <div>
                            <strong>{{ $subscription->name }}</strong>
                            <p>{{ $subscription->provider->name }}</p>
                        </div>
                        <div class="dashboard-service-price">
                            <strong>{{ Money::format($subscription->monthly_price_minor, $subscription->currency) }}</strong>
                            <span>per month</span>
                        </div>
                        <a class="button button-quiet" href="{{ route('subscriptions.edit', $subscription) }}">Manage</a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</section>
