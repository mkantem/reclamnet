@use(App\Models\Claim)
@use(App\Models\Outage)
@use(App\Support\Duration)
@use(App\Support\Money)

<section class="page">
    <header class="page-header">
        <div>
            <p class="dashboard-eyebrow">{{ __('Reclamation dossier') }} #{{ $claim->id }}</p>
            <h1>{{ $claim->subscription->name }}</h1>
            <p>
                {{ $claim->subscription->provider->name }} · {{ __('Account') }} {{ $claim->subscription->account_reference }}
                · {{ $claim->period_start->format('Y-m-d H:i') }} {{ __('to') }} {{ $claim->period_end->format('Y-m-d H:i') }}
            </p>
        </div>
        @php($altLocale = app()->getLocale() === 'fr' ? 'en' : 'fr')
        <div class="dashboard-header-actions">
            <a class="button button-primary" href="{{ route('claims.pdf', $claim) }}">{{ __('Export PDF') }}</a>
            <a class="button button-secondary" href="{{ route('claims.pdf', ['claim' => $claim, 'lang' => $altLocale]) }}">PDF ({{ strtoupper($altLocale) }})</a>
            <a class="button button-secondary" href="{{ route('claims.package', $claim) }}">{{ __('Download ZIP') }}</a>
            @if ($claim->status === 'draft')
                <button class="button button-secondary" type="button" wire:click="recalculate">{{ __('Refresh from outages') }}</button>
                <button
                    class="button button-danger"
                    type="button"
                    wire:click="deleteClaim"
                    wire:confirm="{{ __('Delete this draft claim?') }}"
                >
                    {{ __('Delete draft') }}
                </button>
            @endif
            <a class="button button-quiet" href="{{ route('claims.index') }}">{{ __('All claims') }}</a>
        </div>
    </header>

    @error('claimDelete') <p class="field-error">{{ $message }}</p> @enderror

    @if ($flashMessage !== '')
        <p class="status-banner" role="status">{{ __($flashMessage) }}</p>
    @endif

    @if ($summary['meets_full_month_threshold'])
        <section class="dashboard-health dashboard-health-ok card-section" aria-label="{{ __('Full-month deduction eligibility') }}">
            <div class="dashboard-health-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6" /></svg>
            </div>
            <div class="dashboard-health-copy">
                <p class="dashboard-eyebrow">{{ __('Full-month threshold reached') }}</p>
                <h2>{{ __('30 days or full billing period reached (:days full days recorded)', ['days' => $summary['full_recorded_days']]) }}</h2>
                <p>{{ __('Export the PDF dossier with all outage periods and evidence to request a full monthly fee deduction (:amount).', ['amount' => Money::format($claim->subscription->monthly_price_minor, $claim->subscription->currency)]) }}</p>
            </div>
            <a class="button button-primary" href="{{ route('claims.pdf', $claim) }}">{{ __('Download PDF') }}</a>
        </section>
    @endif

    <dl class="dashboard-metrics card-section" aria-label="{{ __('Reclamation summary') }}">
        <div class="dashboard-metric">
            <dt>{{ __('Recorded outages') }}</dt>
            <dd>{{ $summary['outage_count'] }}</dd>
            <dd class="dashboard-metric-detail">{{ __(':restored restored · :open ongoing', ['restored' => $summary['restored_outage_count'], 'open' => $summary['open_outage_count']]) }}</dd>
        </div>
        <div class="dashboard-metric">
            <dt>{{ __('Recorded downtime') }}</dt>
            <dd>{{ $summary['full_recorded_days'] }} <small>{{ $summary['full_recorded_days'] === 1 ? __('full day') : __('full days') }}</small></dd>
            <dd class="dashboard-metric-detail">{{ Duration::formatDays($summary['total_recorded_minutes']) }} · {{ __(':percent% of period', ['percent' => $summary['coverage_percent']]) }}</dd>
        </div>
        <div class="dashboard-metric">
            <dt>{{ __('Requested deduction') }}</dt>
            <dd>{{ $claim->requested_minor === null ? '—' : Money::format($claim->requested_minor, $claim->subscription->currency) }}</dd>
            <dd class="dashboard-metric-detail">{{ __('Policy calc:') }} {{ Money::format($summary['calculated_deduction_minor'], $claim->subscription->currency) }} ({{ Duration::formatUnits($summary['billable_units'], $summary['credit_unit']) }} · {{ __(ucfirst($summary['credit_unit'])) }} {{ __(ucfirst($summary['rounding'])) }})</dd>
        </div>
        <div class="dashboard-metric">
            <dt>{{ __('Evidence & contacts') }}</dt>
            <dd>{{ $summary['evidence_count'] }}</dd>
            <dd class="dashboard-metric-detail">{{ __(':count customer-service records', ['count' => $summary['contact_count']]) }}</dd>
        </div>
    </dl>

    <section class="form-section card-section">
        <h2>{{ __('Status & billing outcome') }}</h2>
        <form wire:submit="updateStatus">
            <div class="form-grid">
                <div class="field">
                    <label for="claim-status">{{ __('Status') }}</label>
                    <select id="claim-status" wire:model="status">
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ __($label) }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="claim-provider-ref">{{ __('Provider ticket / reference') }} <span class="optional">{{ __('optional') }}</span></label>
                    <input id="claim-provider-ref" wire:model="providerReference" type="text">
                    @error('providerReference') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="claim-requested">{{ __('Requested deduction (minor units)') }}</label>
                    <input id="claim-requested" wire:model="requestedMinor" type="number" min="0" step="1">
                    @error('requestedMinor') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="claim-approved">{{ __('Approved deduction (minor units)') }} <span class="optional">{{ __('optional') }}</span></label>
                    <input id="claim-approved" wire:model="approvedMinor" type="number" min="0" step="1">
                    @error('approvedMinor') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field">
                    <label for="claim-applied">{{ __('Applied to bill (minor units)') }} <span class="optional">{{ __('optional') }}</span></label>
                    <input id="claim-applied" wire:model="appliedMinor" type="number" min="0" step="1">
                    @error('appliedMinor') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field field-full">
                    <label for="claim-outcome-notes">{{ __('Notes') }} <span class="optional">{{ __('optional') }}</span></label>
                    <textarea id="claim-outcome-notes" wire:model="notes"></textarea>
                    @error('notes') <p class="field-error">{{ $message }}</p> @enderror
                </div>

                <div class="field field-full">
                    <button class="button button-primary" type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove>{{ __('Save claim status') }}</span>
                        <span wire:loading>{{ __('Saving…') }}</span>
                    </button>
                </div>
            </div>
        </form>
    </section>

    <section class="card card-section">
        <div class="section-header">
            <h2>{{ __('Outage periods in this reclamation (:count)', ['count' => $summary['outage_count']]) }}</h2>
        </div>

        @if ($summary['outages'] === [])
            <div class="dashboard-empty-compact">
                <strong>{{ __('No outages overlap this period.') }}</strong>
                <p>{{ __('Record an outage for this subscription and refresh the draft claim.') }}</p>
            </div>
        @else
            <div class="timeline-list">
                @foreach ($summary['outages'] as $index => $entry)
                    @php($outage = $entry['outage'])
                    @php($classification = Outage::normalizeClassification($outage->classification))
                    <article class="timeline-item" wire:key="claim-outage-{{ $entry['outage']->id }}">
                        <div class="timeline-meta">
                            <strong>#{{ $index + 1 }}</strong>
                            <span class="badge {{ $entry['result']->eligible ? 'badge-success' : 'badge-warning' }}">
                                {{ $entry['result']->eligible ? __('Eligible') : __($entry['ineligible_label'] ?? 'Ineligible') }}
                            </span>
                            @if ($entry['carried_forward'])
                                <span class="badge badge-muted">{{ __('Carried forward') }}</span>
                            @endif
                            <span>{{ __('Start:') }} {{ $outage->started_at->format('Y-m-d H:i') }}</span>
                            @if ($outage->reported_at)
                                <span>{{ __('Reported:') }} {{ $outage->reported_at->format('Y-m-d H:i') }}</span>
                            @endif
                            <span>{{ __('Restored:') }} {{ $outage->restored_at ? $outage->restored_at->format('Y-m-d H:i') : __('Ongoing') }}</span>
                        </div>
                        <p class="timeline-title">
                            {{ isset(Outage::CLASSIFICATIONS[$classification]) ? __(Outage::CLASSIFICATIONS[$classification]) : ($outage->classification ?: __('Cause not classified')) }}
                            · {{ Duration::formatDays($entry['recorded_minutes']) }} {{ __('recorded') }}
                            · {{ Duration::formatDays($entry['result']->eligibleMinutes) }} {{ __('eligible') }}
                        </p>
                        @if ($outage->notes)
                            <p class="timeline-detail">{{ $outage->notes }}</p>
                        @endif
                        <div class="card-actions">
                            <a class="button button-quiet" href="{{ route('outages.show', $outage) }}">{{ __('Open outage') }}</a>
                            @foreach ($outage->evidence as $evidence)
                                <a class="button button-secondary" href="{{ route('evidence.show', $evidence) }}" wire:key="claim-evidence-{{ $evidence->id }}">
                                    {{ __('Evidence:') }} {{ $evidence->original_name }}
                                </a>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</section>
