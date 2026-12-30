@use(App\Models\Outage)
@use(App\Support\Duration)
@use(App\Support\Money)

<section class="page">
    <header class="page-header">
        <div>
            <h1>{{ __('New reclamation claim') }}</h1>
            <p>{{ __('Select a subscription and period to gather all recorded outages, calculate your bill deduction, and prepare a PDF dossier.') }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('claims.index') }}">{{ __('Back to claims') }}</a>
    </header>

    @if ($subscriptions->isEmpty())
        <div class="empty-state">
            <h2>{{ __('No subscriptions available.') }}</h2>
            <p>{{ __('Add a fibre subscription and record outages before creating a claim.') }}</p>
            <a class="button button-primary" href="{{ route('subscriptions.create') }}">{{ __('Add subscription') }}</a>
        </div>
    @else
        <form wire:submit="save">
            <fieldset class="form-section">
                <legend>{{ __('Claim period') }}</legend>

                <div class="preset-actions">
                    <button class="button button-secondary" type="button" wire:click="applyPreset('last_30_days')">{{ __('Last 30 days') }}</button>
                    <button class="button button-secondary" type="button" wire:click="applyPreset('current_month')">{{ __('Current billing month') }}</button>
                    <button class="button button-secondary" type="button" wire:click="applyPreset('previous_month')">{{ __('Previous billing month') }}</button>
                </div>

                <div class="form-grid">
                    <div class="field field-full">
                        <label for="claim-subscription">{{ __('Subscription') }}</label>
                        <select id="claim-subscription" wire:model.live="subscriptionId">
                            <option value="">{{ __('Select a subscription') }}</option>
                            @foreach ($subscriptions as $subscription)
                                <option value="{{ $subscription->id }}">
                                    {{ $subscription->provider->name }} — {{ $subscription->name }} ({{ Money::format($subscription->monthly_price_minor, $subscription->currency) }}/{{ __('mo') }})
                                </option>
                            @endforeach
                        </select>
                        @error('subscriptionId') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="claim-period-start">{{ __('Period start') }}</label>
                        <input id="claim-period-start" wire:model.live="periodStart" type="datetime-local">
                        @error('periodStart') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="claim-period-end">{{ __('Period end') }}</label>
                        <input id="claim-period-end" wire:model.live="periodEnd" type="datetime-local">
                        @error('periodEnd') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="claim-requested-minor">{{ __('Requested deduction (minor units)') }} <span class="optional">{{ __('optional') }}</span></label>
                        <input id="claim-requested-minor" wire:model.live="requestedMinor" type="number" min="0" step="1">
                        <p class="field-hint">
                            {{ __('Auto-filled from the provider policy. Leave blank to use the calculated amount.') }}
                            @if ($preview !== null)
                                {{ __('Monthly bill:') }} {{ Money::format($preview['subscription']->monthly_price_minor, $preview['subscription']->currency) }}.
                            @endif
                        </p>
                        @error('requestedMinor') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field field-full">
                        <label for="claim-notes">{{ __('Reclamation notes') }} <span class="optional">{{ __('optional') }}</span></label>
                        <textarea id="claim-notes" wire:model="notes" placeholder="{{ __('Summarize the impact or any additional context for the provider billing service.') }}"></textarea>
                        @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            @if ($overlappingClaims->isNotEmpty())
                <section class="card card-section warning-section" role="alert">
                    <h2>{{ __('Overlapping claim detected') }}</h2>
                    <p class="field-hint">
                        {{ __('This period overlaps :count existing non-rejected claim(s) for this subscription:', ['count' => $overlappingClaims->count()]) }}
                    </p>
                    <div class="timeline-list card-section">
                        @foreach ($overlappingClaims as $existingClaim)
                            <article class="timeline-item session-item" wire:key="overlap-claim-{{ $existingClaim->id }}">
                                <div>
                                    <p class="timeline-title">
                                        {{ __('Claim') }} #{{ $existingClaim->id }} · {{ __(\App\Models\Claim::STATUSES[$existingClaim->status] ?? ucfirst(str_replace('_', ' ', $existingClaim->status))) }}
                                    </p>
                                    <p class="timeline-detail">
                                        {{ $existingClaim->period_start->format('Y-m-d H:i') }} {{ __('to') }} {{ $existingClaim->period_end->format('Y-m-d H:i') }}
                                    </p>
                                </div>
                                <a class="button button-secondary" href="{{ route('claims.show', $existingClaim) }}">{{ __('Open existing') }}</a>
                            </article>
                        @endforeach
                    </div>
                    <div class="field card-section">
                        <label>
                            <input wire:model="allowOverlap" type="checkbox">
                            {{ __('Create this claim anyway despite the overlapping period') }}
                        </label>
                        @error('allowOverlap') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </section>
            @endif

            @if ($preview !== null)
                <section class="card card-section" aria-labelledby="claim-preview-heading">
                    <div class="section-header">
                        <h2 id="claim-preview-heading">{{ __('Period preview (:days days)', ['days' => $preview['period_days']]) }}</h2>
                        @if ($preview['meets_full_month_threshold'])
                            <span class="badge badge-success">{{ __('30-day / full-month threshold reached') }}</span>
                        @elseif ($preview['outage_count'] > 0)
                            <span class="badge badge-warning">{{ __(':percent% of period disrupted', ['percent' => $preview['coverage_percent']]) }}</span>
                        @else
                            <span class="badge badge-muted">{{ __('No outages in range') }}</span>
                        @endif
                    </div>

                    <dl class="dashboard-metrics">
                        <div class="dashboard-metric">
                            <dt>{{ __('Recorded outages') }}</dt>
                            <dd>{{ $preview['outage_count'] }}</dd>
                            <dd class="dashboard-metric-detail">{{ __(':restored restored · :open ongoing', ['restored' => $preview['restored_outage_count'], 'open' => $preview['open_outage_count']]) }}</dd>
                        </div>
                        <div class="dashboard-metric">
                            <dt>{{ __('Recorded downtime') }}</dt>
                            <dd>{{ $preview['full_recorded_days'] }} <small>{{ $preview['full_recorded_days'] === 1 ? __('full day') : __('full days') }}</small></dd>
                            <dd class="dashboard-metric-detail">{{ Duration::formatDays($preview['total_recorded_minutes']) }} · {{ __(':percent% of period', ['percent' => $preview['coverage_percent']]) }}</dd>
                        </div>
                        <div class="dashboard-metric">
                            <dt>{{ __('Calculated deduction') }}</dt>
                            <dd>{{ Money::format($preview['calculated_deduction_minor'], $preview['subscription']->currency) }}</dd>
                            <dd class="dashboard-metric-detail">{{ Duration::formatUnits($preview['billable_units'], $preview['credit_unit']) }} {{ __('billable') }} · {{ __(ucfirst($preview['credit_unit'])) }} ({{ __(ucfirst($preview['rounding'])) }})</dd>
                        </div>
                        <div class="dashboard-metric">
                            <dt>{{ __('Supporting proof') }}</dt>
                            <dd>{{ $preview['evidence_count'] }}</dd>
                            <dd class="dashboard-metric-detail">{{ __(':count provider contacts', ['count' => $preview['contact_count']]) }}</dd>
                        </div>
                    </dl>

                    @if ($preview['outages'] !== [])
                        <div class="timeline-list card-section">
                            @foreach ($preview['outages'] as $entry)
                                @php($outage = $entry['outage'])
                                @php($classification = Outage::normalizeClassification($outage->classification))
                                <article class="timeline-item" wire:key="preview-outage-{{ $entry['outage']->id }}">
                                    <div class="timeline-meta">
                                        <span class="badge {{ $entry['result']->eligible ? 'badge-success' : 'badge-warning' }}">
                                            {{ $entry['result']->eligible ? __('Eligible') : __($entry['ineligible_label'] ?? 'Ineligible') }}
                                        </span>
                                        @if ($entry['carried_forward'])
                                            <span class="badge badge-muted">{{ __('Carried forward') }}</span>
                                        @endif
                                        <span>{{ $outage->started_at->format('Y-m-d H:i') }} → {{ $outage->restored_at ? $outage->restored_at->format('Y-m-d H:i') : __('Ongoing') }}</span>
                                        <span>{{ Duration::formatDays($entry['recorded_minutes']) }} {{ __('recorded') }}</span>
                                    </div>
                                    <p class="timeline-title">
                                        {{ isset(Outage::CLASSIFICATIONS[$classification]) ? __(Outage::CLASSIFICATIONS[$classification]) : ($outage->classification ?: __('Cause not classified')) }}
                                        — {{ Duration::formatDays($entry['result']->eligibleMinutes) }} {{ __('eligible') }}
                                    </p>
                                    <p class="timeline-detail">
                                        {{ __(':contacts contacts · :files evidence files', ['contacts' => $entry['contact_count'], 'files' => $entry['evidence_count']]) }}
                                        @if ($outage->notes) · {{ $outage->notes }} @endif
                                    </p>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif

            <div class="card-actions">
                <button class="button button-primary" type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove>{{ __('Create reclamation claim') }}</span>
                    <span wire:loading>{{ __('Creating…') }}</span>
                </button>
            </div>
        </form>
    @endif
</section>
