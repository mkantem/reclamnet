<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ __('Outages') }}</h1>
            <p>{{ __('Review service interruptions and their current status.') }}</p>
        </div>
        <a class="button button-primary" href="{{ route('outages.create') }}">{{ __('Record outage') }}</a>
    </header>

    @if ($hasAnyOutages)
        <section class="card filter-bar" aria-label="{{ __('Filter outages') }}">
            <div class="filter-grid">
                <div class="field">
                    <label for="outage-filter-subscription">{{ __('Subscription') }}</label>
                    <select id="outage-filter-subscription" wire:model.live="subscriptionId">
                        <option value="">{{ __('All subscriptions') }}</option>
                        @foreach ($subscriptions as $subscription)
                            <option value="{{ $subscription->id }}">{{ $subscription->provider->name }} — {{ $subscription->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="outage-filter-status">{{ __('Status') }}</label>
                    <select id="outage-filter-status" wire:model.live="status">
                        <option value="">{{ __('All statuses') }}</option>
                        <option value="open">{{ __('Open / ongoing') }}</option>
                        <option value="restored">{{ __('Restored') }}</option>
                    </select>
                </div>
                <div class="field">
                    <label for="outage-filter-search">{{ __('Search') }}</label>
                    <input id="outage-filter-search" wire:model.live.debounce.250ms="search" type="search" placeholder="{{ __('Notes, cause, or provider…') }}">
                </div>
                @if ($hasActiveFilters)
                    <div class="filter-reset">
                        <button class="button button-quiet" type="button" wire:click="resetFilters">{{ __('Reset filters') }}</button>
                    </div>
                @endif
            </div>
        </section>
    @endif

    <div class="card-grid">
        @forelse ($outages as $outage)
            <article class="card" wire:key="outage-{{ $outage->id }}">
                <h2>{{ $outage->subscription->provider->name }} — {{ $outage->subscription->name }}</h2>
                <dl class="metadata-list">
                    <dt>{{ __('Started') }}</dt>
                    <dd>{{ $outage->started_at->format('Y-m-d H:i') }}</dd>
                    @if ($outage->restored_at)
                        <dt>{{ __('Restored') }}</dt>
                        <dd>{{ $outage->restored_at->format('Y-m-d H:i') }}</dd>
                    @endif
                    <dt>{{ __('Status') }}</dt>
                    <dd>
                        <span class="badge {{ $outage->restored_at ? 'badge-success' : 'badge-warning' }}">
                            {{ __(ucfirst($outage->status)) }}
                        </span>
                    </dd>
                </dl>
                <div class="card-actions">
                    <a class="button button-primary" href="{{ route('outages.show', $outage) }}">{{ __('View outage') }}</a>
                    @if (! $outage->restored_at)
                        <button
                            class="button button-secondary"
                            type="button"
                            wire:click="restoreOutage({{ $outage->id }})"
                            wire:confirm="{{ __('Mark this outage as restored right now?') }}"
                        >
                            {{ __('Mark restored now') }}
                        </button>
                    @endif
                    <a class="button button-secondary" href="{{ route('outages.edit', $outage) }}">{{ __('Edit outage') }}</a>
                </div>
            </article>
        @empty
            <div class="empty-state">
                @if ($hasActiveFilters)
                    <h2>{{ __('No outages match your filters.') }}</h2>
                    <p>{{ __('Try clearing your filter criteria to see all recorded interruptions.') }}</p>
                    <button class="button button-secondary" type="button" wire:click="resetFilters">{{ __('Reset filters') }}</button>
                @else
                    <h2>{{ __('No outages recorded yet.') }}</h2>
                    <p>{{ __('Record an outage when a fibre service is interrupted.') }}</p>
                    <a class="button button-primary" href="{{ route('outages.create') }}">{{ __('Record outage') }}</a>
                @endif
            </div>
        @endforelse
    </div>

    @if ($outages->hasPages())
        <nav class="pagination-bar" aria-label="{{ __('Outages pagination') }}">
            <span class="field-hint">{{ __('Page :current of :last (:total total)', ['current' => $outages->currentPage(), 'last' => $outages->lastPage(), 'total' => $outages->total()]) }}</span>
            <div class="dashboard-header-actions">
                <button class="button button-secondary" type="button" wire:click="previousPage" @disabled($outages->onFirstPage())>{{ __('Previous') }}</button>
                <button class="button button-secondary" type="button" wire:click="nextPage" @disabled(! $outages->hasMorePages())>{{ __('Next') }}</button>
            </div>
        </nav>
    @endif
</section>
