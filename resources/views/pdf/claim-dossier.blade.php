@use(App\Models\Claim)
@use(App\Models\Outage)
@use(App\Support\Duration)
@use(App\Support\Money)
@php($lang = $locale ?? app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $lang }}">
    <head>
        <meta charset="utf-8">
        <title>{{ __('reclamation.doc_title', ['id' => $claim->id]) }}</title>
        <style>
            @page {
                margin: 18mm 16mm;
            }

            body {
                font-family: 'DejaVu Sans', sans-serif;
                color: #1e293b;
                font-size: 10px;
                line-height: 1.45;
                margin: 0;
            }

            h1 {
                margin: 0 0 4px;
                font-size: 17px;
                color: #0f172a;
            }

            h2 {
                margin: 18px 0 8px;
                padding-bottom: 4px;
                border-bottom: 1.5px solid #0f766e;
                font-size: 12px;
                color: #0f172a;
            }

            p {
                margin: 0 0 6px;
            }

            .header {
                border-bottom: 2px solid #0f172a;
                padding-bottom: 10px;
                margin-bottom: 12px;
            }

            .eyebrow {
                font-size: 8.5px;
                font-weight: bold;
                letter-spacing: 0.8px;
                text-transform: uppercase;
                color: #0f766e;
                margin-bottom: 3px;
            }

            .muted {
                color: #475569;
            }

            .meta-table,
            .data-table,
            .kpi-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 6px;
            }

            .meta-table td {
                padding: 4px 6px;
                border: 1px solid #cbd5e1;
                vertical-align: top;
            }

            .meta-label {
                width: 22%;
                background: #f8fafc;
                font-weight: bold;
                color: #334155;
            }

            .kpi-table td {
                width: 25%;
                padding: 8px;
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                vertical-align: top;
            }

            .kpi-title {
                font-size: 8.5px;
                text-transform: uppercase;
                color: #475569;
                font-weight: bold;
            }

            .kpi-value {
                font-size: 14px;
                font-weight: bold;
                color: #0f172a;
                margin-top: 3px;
            }

            .banner {
                margin-top: 10px;
                padding: 8px 10px;
                border: 1px solid #16a34a;
                border-left: 4px solid #16a34a;
                background: #f0fdf4;
                color: #14532d;
            }

            .data-table th,
            .data-table td {
                padding: 5px 6px;
                border: 1px solid #cbd5e1;
                text-align: left;
                vertical-align: top;
            }

            .data-table th {
                background: #f1f5f9;
                color: #0f172a;
                font-weight: bold;
                font-size: 9px;
            }

            .data-table tfoot td {
                background: #f8fafc;
                color: #0f172a;
                font-weight: bold;
            }

            .num {
                text-align: right;
                white-space: nowrap;
            }

            .badge {
                display: inline-block;
                padding: 1px 5px;
                border-radius: 3px;
                font-size: 8.5px;
                font-weight: bold;
            }

            .badge-ok {
                background: #dcfce7;
                color: #14532d;
            }

            .badge-warn {
                background: #fef3c7;
                color: #713f12;
            }

            .evidence-figure {
                margin: 10px 0;
                padding: 8px;
                border: 1px solid #cbd5e1;
                page-break-inside: avoid;
            }

            .evidence-figure img {
                max-width: 100%;
                max-height: 240px;
                display: block;
                margin-top: 6px;
                border: 1px solid #e2e8f0;
            }

            .notice-box {
                margin-top: 14px;
                padding: 10px;
                border: 1px solid #cbd5e1;
                background: #f8fafc;
                page-break-inside: avoid;
            }

            .signature-table {
                width: 100%;
                margin-top: 16px;
                border-collapse: collapse;
            }

            .signature-table td {
                width: 50%;
                padding-top: 22px;
                border-bottom: 1px solid #94a3b8;
                font-size: 9px;
                color: #475569;
            }
        </style>
    </head>
    <body>
        @php($subscription = $claim->subscription)
        @php($provider = $subscription->provider)
        @php($currency = $subscription->currency)
        @php($statusLabel = __('reclamation.statuses.'.$claim->status) !== 'reclamation.statuses.'.$claim->status ? __('reclamation.statuses.'.$claim->status) : (Claim::STATUSES[$claim->status] ?? ucfirst(str_replace('_', ' ', $claim->status))))
        @php($unitLabel = __('reclamation.units.'.$summary['credit_unit']))
        @php($roundingLabel = __('reclamation.roundings.'.$summary['rounding']))
        @php($fullDaysText = $summary['full_recorded_days'] === 1 ? __('reclamation.full_day_singular', ['count' => 1]) : __('reclamation.full_day_plural', ['count' => $summary['full_recorded_days']]))
        @php($recordedFormatted = Duration::formatDays($summary['total_recorded_minutes'], $lang))
        @php($eligibleFormatted = Duration::formatDays($summary['total_eligible_minutes'], $lang))
        @php($billableFormatted = Duration::formatUnits($summary['billable_units'], $summary['credit_unit'], $lang))
        @php($requestedFormatted = $claim->requested_minor === null ? Money::format($summary['calculated_deduction_minor'], $currency) : Money::format($claim->requested_minor, $currency))

        <div class="header">
            <div class="eyebrow">{{ __('reclamation.eyebrow') }}</div>
            <h1>{{ __('reclamation.heading', ['id' => $claim->id]) }}</h1>
            <p class="muted">
                {{ __('reclamation.generated_on', ['date' => $generatedAt->format('Y-m-d H:i'), 'tz' => $subscription->time_zone]) }}
                · {{ __('reclamation.status') }}: <strong>{{ $statusLabel }}</strong>
                @if ($claim->provider_reference)
                    · {{ __('reclamation.provider_reference') }}: <strong>{{ $claim->provider_reference }}</strong>
                @endif
            </p>
        </div>

        <table class="meta-table">
            <tr>
                <td class="meta-label">{{ __('reclamation.subscriber_household') }}</td>
                <td>
                    {{ $subscription->household?->user?->name ?? $subscription->household?->name ?? __('reclamation.subscriber_fallback') }}
                    @if ($subscription->household?->user?->email)
                        ({{ $subscription->household->user->email }})
                    @endif
                </td>
                <td class="meta-label">{{ __('reclamation.provider') }}</td>
                <td>{{ $provider->name }} ({{ $provider->country_code }})</td>
            </tr>
            <tr>
                <td class="meta-label">{{ __('reclamation.subscription') }}</td>
                <td>{{ $subscription->name }}</td>
                <td class="meta-label">{{ __('reclamation.account_reference') }}</td>
                <td>{{ $subscription->account_reference }}</td>
            </tr>
            <tr>
                <td class="meta-label">{{ __('reclamation.monthly_fee') }}</td>
                <td>{{ Money::format($subscription->monthly_price_minor, $currency) }} ({{ $subscription->billing_cycle }})</td>
                <td class="meta-label">{{ __('reclamation.claimed_period') }}</td>
                <td>{{ __('reclamation.period_range', ['start' => $claim->period_start->format('Y-m-d H:i'), 'end' => $claim->period_end->format('Y-m-d H:i'), 'days' => $summary['period_days']]) }}</td>
            </tr>
            @if ($subscription->household?->phone || $subscription->household?->address)
                <tr>
                    <td class="meta-label">{{ __('reclamation.subscriber_contact') }}</td>
                    <td colspan="3">
                        {{ implode(' · ', array_filter([$subscription->household?->phone, $subscription->household?->address])) }}
                    </td>
                </tr>
            @endif
            @php($providerContacts = array_filter([$provider->contacts['telephone'] ?? null, $provider->contacts['email'] ?? null, $provider->website ?? null]))
            @if ($providerContacts !== [])
                <tr>
                    <td class="meta-label">{{ __('reclamation.provider_contact') }}</td>
                    <td colspan="3">
                        {{ implode(' · ', $providerContacts) }}
                    </td>
                </tr>
            @endif
        </table>

        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-title">{{ __('reclamation.kpi_outages') }}</div>
                    <div class="kpi-value">{{ $summary['outage_count'] }}</div>
                    <div class="muted">{{ __('reclamation.kpi_outages_detail', ['restored' => $summary['restored_outage_count'], 'open' => $summary['open_outage_count']]) }}</div>
                </td>
                <td>
                    <div class="kpi-title">{{ __('reclamation.kpi_downtime') }}</div>
                    <div class="kpi-value">{{ $fullDaysText }}</div>
                    <div class="muted">{{ __('reclamation.coverage_of_period', ['formatted' => $recordedFormatted, 'percent' => $summary['coverage_percent']]) }}</div>
                </td>
                <td>
                    <div class="kpi-title">{{ __('reclamation.kpi_deduction') }}</div>
                    <div class="kpi-value">{{ $requestedFormatted }}</div>
                    <div class="muted">
                        {{ __('reclamation.policy_calc_line', [
                            'unit' => $unitLabel,
                            'rounding' => $roundingLabel,
                            'billable' => $billableFormatted,
                            'amount' => Money::format($summary['calculated_deduction_minor'], $currency),
                        ]) }}
                    </div>
                </td>
                <td>
                    <div class="kpi-title">{{ __('reclamation.kpi_records') }}</div>
                    <div class="kpi-value">{{ __('reclamation.files_count', ['count' => $summary['evidence_count']]) }}</div>
                    <div class="muted">{{ __('reclamation.contacts_count', ['count' => $summary['contact_count']]) }}</div>
                </td>
            </tr>
        </table>

        @if ($summary['meets_full_month_threshold'])
            <div class="banner">
                <strong>{{ __('reclamation.full_month_title') }}</strong>
                {{ __('reclamation.full_month_body', [
                    'formatted' => $recordedFormatted,
                    'full_days' => $fullDaysText,
                    'percent' => $summary['coverage_percent'],
                    'amount' => Money::format($subscription->monthly_price_minor, $currency),
                ]) }}
            </div>
        @endif

        <h2>{{ __('reclamation.section_outages', ['count' => $summary['outage_count']]) }}</h2>

        @if ($summary['outages'] === [])
            <p class="muted">{{ __('reclamation.no_outages') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('reclamation.col_started') }}</th>
                        <th>{{ __('reclamation.col_reported') }}</th>
                        <th>{{ __('reclamation.col_restored') }}</th>
                        <th class="num">{{ __('reclamation.col_recorded') }}</th>
                        <th class="num">{{ __('reclamation.col_eligible') }}</th>
                        <th>{{ __('reclamation.col_cause_status') }}</th>
                        <th class="num">{{ __('reclamation.col_credit') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summary['outages'] as $index => $entry)
                        @php($outage = $entry['outage'])
                        @php($classification = Outage::normalizeClassification($outage->classification))
                        @php($causeKey = $classification ? 'reclamation.classifications.'.$classification : null)
                        @php($causeText = $causeKey && __($causeKey) !== $causeKey ? __($causeKey) : ($outage->classification ?: __('reclamation.not_classified')))
                        @php($reasonCode = $entry['result']->reason)
                        @php($reasonKey = $reasonCode ? 'reclamation.ineligible_reasons.'.$reasonCode : null)
                        @php($reasonText = $reasonKey && __($reasonKey) !== $reasonKey ? __($reasonKey) : ($entry['ineligible_label'] ?? __('reclamation.ineligible')))
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $outage->started_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $outage->reported_at ? $outage->reported_at->format('Y-m-d H:i') : '—' }}</td>
                            <td>{{ $outage->restored_at ? $outage->restored_at->format('Y-m-d H:i') : __('reclamation.ongoing') }}</td>
                            <td class="num">{{ Duration::formatDays($entry['recorded_minutes'], $lang) }}</td>
                            <td class="num">{{ Duration::formatDays($entry['result']->eligibleMinutes, $lang) }}</td>
                            <td>
                                <strong>{{ $causeText }}</strong><br>
                                <span class="badge {{ $entry['result']->eligible ? 'badge-ok' : 'badge-warn' }}">
                                    {{ $entry['result']->eligible ? __('reclamation.eligible') : $reasonText }}
                                </span>
                                @if ($outage->notes)
                                    <br><span class="muted">{{ $outage->notes }}</span>
                                @endif
                            </td>
                            <td class="num">{{ Money::format($entry['result']->potentialCreditMinor, $currency) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">{{ __('reclamation.cumulative_total', ['unit' => $unitLabel, 'rounding' => $roundingLabel]) }}</td>
                        <td class="num">{{ $recordedFormatted }}</td>
                        <td class="num">{{ $eligibleFormatted }}</td>
                        <td>{{ __('reclamation.billable_label', ['billable' => $billableFormatted]) }}</td>
                        <td class="num">{{ Money::format($summary['calculated_deduction_minor'], $currency) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif

        <h2>{{ __('reclamation.section_contacts', ['count' => count($contacts)]) }}</h2>

        @if ($contacts === [])
            <p class="muted">{{ __('reclamation.no_contacts') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('reclamation.col_outage') }}</th>
                        <th>{{ __('reclamation.col_datetime') }}</th>
                        <th>{{ __('reclamation.col_channel') }}</th>
                        <th>{{ __('reclamation.col_ticket') }}</th>
                        <th>{{ __('reclamation.col_summary') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($contacts as $contact)
                        <tr>
                            <td>#{{ $contact['outage_number'] }}</td>
                            <td>{{ $contact['occurred_at']->format('Y-m-d H:i') }}</td>
                            <td>{{ $contact['channel'] }}</td>
                            <td>{{ $contact['ticket_reference'] ?: '—' }}</td>
                            <td>{{ $contact['summary'] ?: ($contact['contacted'] ? __('reclamation.contacted_default') : __('reclamation.attempt_default')) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h2>{{ __('reclamation.section_evidence', ['count' => count($evidenceEntries)]) }}</h2>

        @if ($evidenceEntries === [])
            <p class="muted">{{ __('reclamation.no_evidence') }}</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('reclamation.col_outage') }}</th>
                        <th>{{ __('reclamation.col_filename') }}</th>
                        <th>{{ __('reclamation.col_type') }}</th>
                        <th>{{ __('reclamation.col_captured') }}</th>
                        <th class="num">{{ __('reclamation.col_size') }}</th>
                        <th>{{ __('reclamation.col_note') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($evidenceEntries as $i => $item)
                        @php($ev = $item['evidence'])
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>#{{ $item['outage_number'] }}</td>
                            <td>{{ $ev->original_name }}</td>
                            <td>{{ $ev->mime_type }}</td>
                            <td>{{ ($ev->captured_at ?? $ev->created_at)->format('Y-m-d H:i') }}</td>
                            <td class="num">{{ number_format($ev->size_bytes) }} B</td>
                            <td>{{ $ev->note ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @foreach ($evidenceEntries as $i => $item)
                @if ($item['data_uri'] !== null)
                    @php($ev = $item['evidence'])
                    <div class="evidence-figure">
                        <strong>{{ __('reclamation.evidence_figure_title', ['number' => $i + 1, 'name' => $ev->original_name]) }}</strong>
                        <span class="muted">
                            {{ __('reclamation.evidence_figure_meta', ['outage' => $item['outage_number'], 'date' => ($ev->captured_at ?? $ev->created_at)->format('Y-m-d H:i')]) }}
                        </span>
                        @if ($ev->note)
                            <p class="muted">{{ $ev->note }}</p>
                        @endif
                        <img src="{{ $item['data_uri'] }}" alt="{{ $ev->original_name }}">
                    </div>
                @endif
            @endforeach
        @endif

        <div class="notice-box">
            <strong>{{ __('reclamation.notice_title') }}</strong>
            <p style="margin-top: 4px;">
                {{ __('reclamation.notice_body', [
                    'count' => $summary['outage_count'],
                    'formatted' => $recordedFormatted,
                    'full_days' => $fullDaysText,
                    'billable' => $billableFormatted,
                    'start' => $claim->period_start->format('Y-m-d H:i'),
                    'end' => $claim->period_end->format('Y-m-d H:i'),
                    'account' => $subscription->account_reference,
                    'provider' => $provider->name,
                    'amount' => $requestedFormatted,
                ]) }}
            </p>
            @if ($claim->notes)
                <p><strong>{{ __('reclamation.subscriber_notes') }}</strong> {{ $claim->notes }}</p>
            @endif
            @if ($claim->approved_minor !== null || $claim->applied_minor !== null)
                <p>
                    @if ($claim->approved_minor !== null)
                        <strong>{{ __('reclamation.approved_deduction') }}</strong> {{ Money::format($claim->approved_minor, $currency) }}
                    @endif
                    @if ($claim->applied_minor !== null)
                        · <strong>{{ __('reclamation.applied_to_bill') }}</strong> {{ Money::format($claim->applied_minor, $currency) }}
                    @endif
                </p>
            @endif

            <table class="signature-table">
                <tr>
                    <td>{{ __('reclamation.sig_subscriber') }}</td>
                    <td>{{ __('reclamation.sig_provider') }}</td>
                </tr>
            </table>
        </div>
    </body>
</html>
