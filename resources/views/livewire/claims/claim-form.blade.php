@use(App\Models\Outage)
@use(App\Support\Duration)
@use(App\Support\Money)

<section class="page">
    <header class="page-header">
        <div>
            <h1>New reclamation claim</h1>
            <p>Select a subscription and period to gather all recorded outages, calculate your bill deduction, and prepare a PDF dossier.</p>
        </div>
        <a class="button button-secondary" href="{{ route('claims.index') }}">Back to claims</a>
    </header>

    @if ($subscriptions->isEmpty())
        <div class="empty-state">
            <h2>No subscriptions available.</h2>
            <p>Add a fibre subscription and record outages before creating a claim.</p>
            <a class="button button-primary" href="{{ route('subscriptions.create') }}">Add subscription</a>
        </div>
    @else
        <form wire:submit="save">
            <fieldset class="form-section">
                <legend>Claim period</legend>

                <div class="preset-actions">
                    <button class="button button-secondary" type="button" wire:click="applyPreset('last_30_days')">Last 30 days</button>
                    <button class="button button-secondary" type="button" wire:click="applyPreset('current_month')">Current billing month</button>
                    <button class="button button-secondary" type="button" wire:click="applyPreset('previous_month')">Previous billing month</button>
                </div>

                <div class="form-grid">
                    <div class="field field-full">
                        <label for="claim-subscription">Subscription</label>
                        <select id="claim-subscription" wire:model.live="subscriptionId">
                            <option value="">Select a subscription</option>
                            @foreach ($subscriptions as $subscription)
                                <option value="{{ $subscription->id }}">
                                    {{ $subscription->provider->name }} — {{ $subscription->name }} ({{ Money::format($subscription->monthly_price_minor, $subscription->currency) }}/mo)
                                </option>
                            @endforeach
                        </select>
                        @error('subscriptionId') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="claim-period-start">Period start</label>
                        <input id="claim-period-start" wire:model.live="periodStart" type="datetime-local">
                        @error('periodStart') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="claim-period-end">Period end</label>
                        <input id="claim-period-end" wire:model.live="periodEnd" type="datetime-local">
                        @error('periodEnd') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field">
                        <label for="claim-requested-minor">Requested deduction (minor units) <span class="optional">optional</span></label>
                        <input id="claim-requested-minor" wire:model.live="requestedMinor" type="number" min="0" step="1">
                        <p class="field-hint">
                            Auto-filled from the provider policy. Leave blank to use the calculated amount.
                            @if ($preview !== null)
                                Monthly bill: {{ Money::format($preview['subscription']->monthly_price_minor, $preview['subscription']->currency) }}.
                            @endif
                        </p>
                        @error('requestedMinor') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="field field-full">
                        <label for="claim-notes">Reclamation notes <span class="optional">optional</span></label>
                        <textarea id="claim-notes" wire:model="notes" placeholder="Summarize the impact or any additional context for the provider billing service."></textarea>
                        @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            @if ($overlappingClaims->isNotEmpty())
                <section class="card card-section warning-section" role="alert">
                    <h2>Overlapping claim detected</h2>
                    <p class="field-hint">
                        This period overlaps {{ $overlappingClaims->count() }} existing non-rejected {{ Str::plural('claim', $overlappingClaims->count()) }} for this subscription:
                    </p>
                    <div class="timeline-list card-section">
                        @foreach ($overlappingClaims as $existingClaim)
                            <article class="timeline-item session-item">
                                <div>
                                    <p class="timeline-title">
                                        Claim #{{ $existingClaim->id }} · {{ ucfirst(str_replace('_', ' ', $existingClaim->status)) }}
                                    </p>
                                    <p class="timeline-detail">
                                        {{ $existingClaim->period_start->format('Y-m-d H:i') }} to {{ $existingClaim->period_end->format('Y-m-d H:i') }}
                                    </p>
                                </div>
                                <a class="button button-secondary" href="{{ route('claims.show', $existingClaim) }}">Open existing</a>
                            </article>
                        @endforeach
                    </div>
                    <div class="field card-section">
                        <label>
                            <input wire:model="allowOverlap" type="checkbox">
                            Create this claim anyway despite the overlapping period
                        </label>
                        @error('allowOverlap') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </section>
            @endif

            @if ($preview !== null)
                <section class="card card-section" aria-labelledby="claim-preview-heading">
                    <div class="section-header">
                        <h2 id="claim-preview-heading">Period preview ({{ $preview['period_days'] }} days)</h2>
                        @if ($preview['meets_full_month_threshold'])
                            <span class="badge badge-success">30-day / full-month threshold reached</span>
                        @elseif ($preview['outage_count'] > 0)
                            <span class="badge badge-warning">{{ $preview['coverage_percent'] }}% of period disrupted</span>
                        @else
                            <span class="badge badge-muted">No outages in range</span>
                        @endif
                    </div>

                    <dl class="dashboard-metrics">
                        <div class="dashboard-metric">
                            <dt>Recorded outages</dt>
                            <dd>{{ $preview['outage_count'] }}</dd>
                            <dd class="dashboard-metric-detail">{{ $preview['restored_outage_count'] }} restored · {{ $preview['open_outage_count'] }} ongoing</dd>
                        </div>
                        <div class="dashboard-metric">
                            <dt>Recorded downtime</dt>
                            <dd>{{ $preview['full_recorded_days'] }} <small>{{ $preview['full_recorded_days'] === 1 ? 'full day' : 'full days' }}</small></dd>
                            <dd class="dashboard-metric-detail">{{ Duration::formatDays($preview['total_recorded_minutes']) }} · {{ $preview['coverage_percent'] }}% of period</dd>
                        </div>
                        <div class="dashboard-metric">
                            <dt>Calculated deduction</dt>
                            <dd>{{ Money::format($preview['calculated_deduction_minor'], $preview['subscription']->currency) }}</dd>
                            <dd class="dashboard-metric-detail">{{ Duration::formatUnits($preview['billable_units'], $preview['credit_unit']) }} billable · {{ ucfirst($preview['credit_unit']) }} ({{ ucfirst($preview['rounding']) }})</dd>
                        </div>
                        <div class="dashboard-metric">
                            <dt>Supporting proof</dt>
                            <dd>{{ $preview['evidence_count'] }}</dd>
                            <dd class="dashboard-metric-detail">{{ $preview['contact_count'] }} provider contacts</dd>
                        </div>
                    </dl>

                    @if ($preview['outages'] !== [])
                        <div class="timeline-list card-section">
                            @foreach ($preview['outages'] as $entry)
                                @php($outage = $entry['outage'])
                                @php($classification = Outage::normalizeClassification($outage->classification))
                                <article class="timeline-item">
                                    <div class="timeline-meta">
                                        <span class="badge {{ $entry['result']->eligible ? 'badge-success' : 'badge-warning' }}">
                                            {{ $entry['result']->eligible ? 'Eligible' : ($entry['ineligible_label'] ?? 'Ineligible') }}
                                        </span>
                                        @if ($entry['carried_forward'])
                                            <span class="badge badge-muted">Carried forward</span>
                                        @endif
                                        <span>{{ $outage->started_at->format('Y-m-d H:i') }} → {{ $outage->restored_at ? $outage->restored_at->format('Y-m-d H:i') : 'Ongoing' }}</span>
                                        <span>{{ Duration::formatDays($entry['recorded_minutes']) }} recorded</span>
                                    </div>
                                    <p class="timeline-title">
                                        {{ Outage::CLASSIFICATIONS[$classification] ?? ($outage->classification ?: 'Cause not classified') }}
                                        — {{ Duration::formatDays($entry['result']->eligibleMinutes) }} eligible
                                    </p>
                                    <p class="timeline-detail">
                                        {{ $entry['contact_count'] }} contacts · {{ $entry['evidence_count'] }} evidence files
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
                    <span wire:loading.remove>Create reclamation claim</span>
                    <span wire:loading>Creating…</span>
                </button>
            </div>
        </form>
    @endif
</section>
