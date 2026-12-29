@use(App\Models\Claim)
@use(App\Support\Money)

<section class="page">
    <header class="page-header">
        <div>
            <h1>Claims &amp; reclamations</h1>
            <p>Group outage periods, calculate bill deductions, and export PDF reclamation dossiers with evidence.</p>
        </div>
        @if ($hasSubscriptions)
            <a class="button button-primary" href="{{ route('claims.create') }}">New claim</a>
        @else
            <a class="button button-primary" href="{{ route('subscriptions.create') }}">Add subscription</a>
        @endif
    </header>

    @if ($hasAnyClaims)
        <section class="card filter-bar" aria-label="Filter claims">
            <div class="filter-grid">
                <div class="field">
                    <label for="claim-filter-subscription">Subscription</label>
                    <select id="claim-filter-subscription" wire:model.live="subscriptionId">
                        <option value="">All subscriptions</option>
                        @foreach ($subscriptions as $subscription)
                            <option value="{{ $subscription->id }}">{{ $subscription->provider->name }} — {{ $subscription->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="claim-filter-status">Status</label>
                    <select id="claim-filter-status" wire:model.live="status">
                        <option value="">All statuses</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($hasActiveFilters)
                    <div class="filter-reset">
                        <button class="button button-quiet" type="button" wire:click="resetFilters">Reset filters</button>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <div class="card-grid">
        @forelse ($claims as $claim)
            @php($statusLabel = Claim::STATUSES[$claim->status] ?? ucfirst(str_replace('_', ' ', $claim->status)))
            @php($badgeVariant = match ($claim->status) {
                'approved', 'applied' => 'badge-success',
                'submitted', 'under_review', 'partially_approved' => 'badge-warning',
                default => 'badge-muted',
            })
            <article class="card">
                <div class="section-header">
                    <h2>{{ $claim->subscription->name }}</h2>
                    <span class="badge {{ $badgeVariant }}">{{ $statusLabel }}</span>
                </div>
                <dl class="metadata-list">
                    <dt>Provider</dt>
                    <dd>{{ $claim->subscription->provider->name }}</dd>
                    <dt>Period</dt>
                    <dd>{{ $claim->period_start->format('Y-m-d') }} to {{ $claim->period_end->format('Y-m-d') }}</dd>
                    <dt>Outages</dt>
                    <dd>{{ $claim->items_count }}</dd>
                    <dt>Requested</dt>
                    <dd>{{ $claim->requested_minor === null ? 'Not set' : Money::format($claim->requested_minor, $claim->subscription->currency) }}</dd>
                    @if ($claim->approved_minor !== null)
                        <dt>Approved</dt>
                        <dd>{{ Money::format($claim->approved_minor, $claim->subscription->currency) }}</dd>
                    @endif
                </dl>
                <div class="card-actions">
                    <a class="button button-primary" href="{{ route('claims.show', $claim) }}">Open dossier</a>
                    <a class="button button-secondary" href="{{ route('claims.pdf', $claim) }}">Export PDF</a>
                    <a class="button button-secondary" href="{{ route('claims.package', $claim) }}">Download ZIP</a>
                </div>
            </article>
        @empty
            <div class="empty-state">
                @if ($hasActiveFilters)
                    <h2>No claims match your filters.</h2>
                    <p>Reset filters to view all recorded claims.</p>
                    <button class="button button-secondary" type="button" wire:click="resetFilters">Reset filters</button>
                @else
                    <h2>No claims created yet.</h2>
                    <p>Group your recorded outages for a billing month or 30-day period to calculate your fee deduction and export a PDF dossier.</p>
                    @if ($hasSubscriptions)
                        <a class="button button-primary" href="{{ route('claims.create') }}">Create your first claim</a>
                    @else
                        <a class="button button-primary" href="{{ route('subscriptions.create') }}">Add subscription</a>
                    @endif
                @endif
            </div>
        @endforelse
    </div>

    @if ($claims->hasPages())
        <nav class="pagination-bar" aria-label="Claims pagination">
            <span class="field-hint">Page {{ $claims->currentPage() }} of {{ $claims->lastPage() }} ({{ $claims->total() }} total)</span>
            <div class="dashboard-header-actions">
                <button class="button button-secondary" type="button" wire:click="previousPage" @disabled($claims->onFirstPage())>Previous</button>
                <button class="button button-secondary" type="button" wire:click="nextPage" @disabled(! $claims->hasMorePages())>Next</button>
            </div>
        </nav>
    @endif
</section>
