<section class="page">
    <header class="page-header">
        <div>
            <h1>Outages</h1>
            <p>Review service interruptions and their current status.</p>
        </div>
        <a class="button button-primary" href="{{ route('outages.create') }}">Record outage</a>
    </header>

    @if ($hasAnyOutages)
        <section class="card filter-bar" aria-label="Filter outages">
            <div class="filter-grid">
                <div class="field">
                    <label for="outage-filter-subscription">Subscription</label>
                    <select id="outage-filter-subscription" wire:model.live="subscriptionId">
                        <option value="">All subscriptions</option>
                        @foreach ($subscriptions as $subscription)
                            <option value="{{ $subscription->id }}">{{ $subscription->provider->name }} — {{ $subscription->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="outage-filter-status">Status</label>
                    <select id="outage-filter-status" wire:model.live="status">
                        <option value="">All statuses</option>
                        <option value="open">Open / ongoing</option>
                        <option value="restored">Restored</option>
                    </select>
                </div>
                <div class="field">
                    <label for="outage-filter-search">Search</label>
                    <input id="outage-filter-search" wire:model.live.debounce.250ms="search" type="search" placeholder="Notes, cause, or provider…">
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
        @forelse ($outages as $outage)
            <article class="card">
                <h2>{{ $outage->subscription->provider->name }} — {{ $outage->subscription->name }}</h2>
                <dl class="metadata-list">
                    <dt>Started</dt>
                    <dd>{{ $outage->started_at->format('Y-m-d H:i') }}</dd>
                    @if ($outage->restored_at)
                        <dt>Restored</dt>
                        <dd>{{ $outage->restored_at->format('Y-m-d H:i') }}</dd>
                    @endif
                    <dt>Status</dt>
                    <dd>
                        <span class="badge {{ $outage->restored_at ? 'badge-success' : 'badge-warning' }}">
                            {{ ucfirst($outage->status) }}
                        </span>
                    </dd>
                </dl>
                <div class="card-actions">
                    <a class="button button-primary" href="{{ route('outages.show', $outage) }}">View outage</a>
                    @if (! $outage->restored_at)
                        <button
                            class="button button-secondary"
                            type="button"
                            wire:click="restoreOutage({{ $outage->id }})"
                            wire:confirm="Mark this outage as restored right now?"
                        >
                            Mark restored now
                        </button>
                    @endif
                    <a class="button button-secondary" href="{{ route('outages.edit', $outage) }}">Edit outage</a>
                </div>
            </article>
        @empty
            <div class="empty-state">
                @if ($hasActiveFilters)
                    <h2>No outages match your filters.</h2>
                    <p>Try clearing your filter criteria to see all recorded interruptions.</p>
                    <button class="button button-secondary" type="button" wire:click="resetFilters">Reset filters</button>
                @else
                    <h2>No outages recorded yet.</h2>
                    <p>Record an outage when a fibre service is interrupted.</p>
                    <a class="button button-primary" href="{{ route('outages.create') }}">Record outage</a>
                @endif
            </div>
        @endforelse
    </div>

    @if ($outages->hasPages())
        <nav class="pagination-bar" aria-label="Outages pagination">
            <span class="field-hint">Page {{ $outages->currentPage() }} of {{ $outages->lastPage() }} ({{ $outages->total() }} total)</span>
            <div class="dashboard-header-actions">
                <button class="button button-secondary" type="button" wire:click="previousPage" @disabled($outages->onFirstPage())>Previous</button>
                <button class="button button-secondary" type="button" wire:click="nextPage" @disabled(! $outages->hasMorePages())>Next</button>
            </div>
        </nav>
    @endif
</section>
