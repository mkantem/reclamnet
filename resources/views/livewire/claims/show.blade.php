@use(App\Models\Claim)
@use(App\Models\Outage)
@use(App\Support\Duration)
@use(App\Support\Money)

<section class="page">
    <header class="page-header">
        <div>
            <p class="dashboard-eyebrow">Reclamation dossier #{{ $claim->id }}</p>
            <h1>{{ $claim->subscription->name }}</h1>
            <p>
                {{ $claim->subscription->provider->name }} · Account {{ $claim->subscription->account_reference }}
                · {{ $claim->period_start->format('Y-m-d H:i') }} to {{ $claim->period_end->format('Y-m-d H:i') }}
            </p>
        </div>
        @php($altLocale = app()->getLocale() === 'fr' ? 'en' : 'fr')
        <div class="dashboard-header-actions">
            <a class="button button-primary" href="{{ route('claims.pdf', $claim) }}">Export PDF</a>
            <a class="button button-secondary" href="{{ route('claims.pdf', ['claim' => $claim, 'lang' => $altLocale]) }}">PDF ({{ strtoupper($altLocale) }})</a>
            <a class="button button-secondary" href="{{ route('claims.package', $claim) }}">Download ZIP</a>
            @if ($claim->status === 'draft')
                <button class="button button-secondary" type="button" wire:click="recalculate">Refresh from outages</button>
                <button
                    class="button button-danger"
                    type="button"
                    wire:click="deleteClaim"
                    wire:confirm="Delete this draft claim?"
                >
                    Delete draft
                </button>
            @endif
            <a class="button button-quiet" href="{{ route('claims.index') }}">All claims</a>
        </div>
    </header>

    @error('claimDelete') <p class="field-error">{{ $message }}</p> @enderror

    @if ($flashMessage !== '')
        <p class="status-banner" role="status">{{ $flashMessage }}</p>
    @endif

    @if ($summary['meets_full_month_threshold'])
        <section class="dashboard-health dashboard-health-ok card-section" aria-label="Full-month deduction eligibility">
            <div class="dashboard-health-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6" /></svg>
            </div>
            <div class="dashboard-health-copy">
                <p class="dashboard-eyebrow">Full-month threshold reached</p>
                <h2>30 days or full billing period reached ({{ $summary['full_recorded_days'] }} full days recorded)</h2>
                <p>Export the PDF dossier with all outage periods and evidence to request a full monthly fee deduction ({{ Money::format($claim->subscription->monthly_price_minor, $claim->subscription->currency) }}).</p>
            </div>
            <a class="button button-primary" href="{{ route('claims.pdf', $claim) }}">Download PDF</a>
        </section>
    @endif

    <dl class="dashboard-metrics card-section" aria-label="Reclamation summary">
        <div class="dashboard-metric">
            <dt>Recorded outages</dt>
            <dd>{{ $summary['outage_count'] }}</dd>
            <dd class="dashboard-metric-detail">{{ $summary['restored_outage_count'] }} restored · {{ $summary['open_outage_count'] }} ongoing</dd>
        </div>
        <div class="dashboard-metric">
            <dt>Recorded downtime</dt>
            <dd>{{ $summary['full_recorded_days'] }} <small>{{ $summary['full_recorded_days'] === 1 ? 'full day' : 'full days' }}</small></dd>
            <dd class="dashboard-metric-detail">{{ Duration::formatDays($summary['total_recorded_minutes']) }} · {{ $summary['coverage_percent'] }}% of period</dd>
        </div>
        <div class="dashboard-metric">
            <dt>Requested deduction</dt>
            <dd>{{ $claim->requested_minor === null ? '—' : Money::format($claim->requested_minor, $claim->subscription->currency) }}</dd>
            <dd class="dashboard-metric-detail">Policy calc: {{ Money::format($summary['calculated_deduction_minor'], $claim->subscription->currency) }} ({{ Duration::formatUnits($summary['billable_units'], $summary['credit_unit']) }} · {{ ucfirst($summary['credit_unit']) }} {{ ucfirst($summary['rounding']) }})</dd>
        </div>
        <div class="dashboard-metric">
            <dt>Evidence &amp; contacts</dt>
            <dd>{{ $summary['evidence_count'] }}</dd>
            <dd class="dashboard-metric-detail">{{ $summary['contact_count'] }} customer-service records</dd>
        </div>
    </dl>

    <section class="form-section card-section">
        <h2>Status &amp; billing outcome</h2>
        <form wire:submit="updateStatus">
            <div class="form-grid">
                <div class="field">
                    <label for="claim-status">Status</label>
                    <select id="claim-status" wire:model="status">
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="claim-provider-ref">Provider ticket / reference <span class="optional">optional</span></label>
                    <input id="claim-provider-ref" wire:model="providerReference" type="text">
                    @error('providerReference') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="claim-requested">Requested deduction (minor units)</label>
                    <input id="claim-requested" wire:model="requestedMinor" type="number" min="0" step="1">
                    @error('requestedMinor') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="claim-approved">Approved deduction (minor units) <span class="optional">optional</span></label>
                    <input id="claim-approved" wire:model="approvedMinor" type="number" min="0" step="1">
                    @error('approvedMinor') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="claim-applied">Applied to bill (minor units) <span class="optional">optional</span></label>
                    <input id="claim-applied" wire:model="appliedMinor" type="number" min="0" step="1">
                    @error('appliedMinor') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field field-full">
                    <label for="claim-outcome-notes">Notes <span class="optional">optional</span></label>
                    <textarea id="claim-outcome-notes" wire:model="notes"></textarea>
                    @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field field-full">
                    <button class="button button-primary" type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove>Save claim status</span>
                        <span wire:loading>Saving…</span>
                    </button>
                </div>
            </div>
        </form>
    </section>

    <section class="card card-section">
        <div class="section-header">
            <h2>Outage periods in this reclamation ({{ $summary['outage_count'] }})</h2>
        </div>

        @if ($summary['outages'] === [])
            <div class="dashboard-empty-compact">
                <strong>No outages overlap this period.</strong>
                <p>Record an outage for this subscription and refresh the draft claim.</p>
            </div>
        @else
            <div class="timeline-list">
                @foreach ($summary['outages'] as $index => $entry)
                    @php($outage = $entry['outage'])
                    @php($classification = Outage::normalizeClassification($outage->classification))
                    <article class="timeline-item">
                        <div class="timeline-meta">
                            <strong>#{{ $index + 1 }}</strong>
                            <span class="badge {{ $entry['result']->eligible ? 'badge-success' : 'badge-warning' }}">
                                {{ $entry['result']->eligible ? 'Eligible' : ($entry['ineligible_label'] ?? 'Ineligible') }}
                            </span>
                            <span>Start: {{ $outage->started_at->format('Y-m-d H:i') }}</span>
                            @if ($outage->reported_at)
                                <span>Reported: {{ $outage->reported_at->format('Y-m-d H:i') }}</span>
                            @endif
                            <span>Restored: {{ $outage->restored_at ? $outage->restored_at->format('Y-m-d H:i') : 'Ongoing' }}</span>
                        </div>
                        <p class="timeline-title">
                            {{ Outage::CLASSIFICATIONS[$classification] ?? ($outage->classification ?: 'Cause not classified') }}
                            · {{ Duration::formatDays($entry['recorded_minutes']) }} recorded
                            · {{ Duration::formatDays($entry['result']->eligibleMinutes) }} eligible
                        </p>
                        @if ($outage->notes)
                            <p class="timeline-detail">{{ $outage->notes }}</p>
                        @endif
                        <div class="card-actions">
                            <a class="button button-quiet" href="{{ route('outages.show', $outage) }}">Open outage</a>
                            @foreach ($outage->evidence as $evidence)
                                <a class="button button-secondary" href="{{ route('evidence.show', $evidence) }}">
                                    Evidence: {{ $evidence->original_name }}
                                </a>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</section>
