@use(App\Models\Claim)
@use(App\Models\Outage)
@use(App\Support\Duration)
@use(App\Support\Money)
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <title>Reclamation Dossier #{{ $claim->id }}</title>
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
        @php($statusLabel = Claim::STATUSES[$claim->status] ?? ucfirst(str_replace('_', ' ', $claim->status)))

        <div class="header">
            <div class="eyebrow">Service Outage Reclamation &amp; Bill Fee Deduction Request</div>
            <h1>Outage Reclamation Dossier — Claim #{{ $claim->id }}</h1>
            <p class="muted">
                Generated on {{ $generatedAt->format('Y-m-d H:i') }} ({{ $subscription->time_zone }})
                · Status: <strong>{{ $statusLabel }}</strong>
                @if ($claim->provider_reference)
                    · Provider reference: <strong>{{ $claim->provider_reference }}</strong>
                @endif
            </p>
        </div>

        <table class="meta-table">
            <tr>
                <td class="meta-label">Subscriber / Household</td>
                <td>
                    {{ $subscription->household?->user?->name ?? $subscription->household?->name ?? 'Subscriber' }}
                    @if ($subscription->household?->user?->email)
                        ({{ $subscription->household->user->email }})
                    @endif
                </td>
                <td class="meta-label">Provider</td>
                <td>{{ $provider->name }} ({{ $provider->country_code }})</td>
            </tr>
            <tr>
                <td class="meta-label">Subscription</td>
                <td>{{ $subscription->name }}</td>
                <td class="meta-label">Account Reference</td>
                <td>{{ $subscription->account_reference }}</td>
            </tr>
            <tr>
                <td class="meta-label">Monthly Fee</td>
                <td>{{ Money::format($subscription->monthly_price_minor, $currency) }} ({{ $subscription->billing_cycle }})</td>
                <td class="meta-label">Claimed Period</td>
                <td>{{ $claim->period_start->format('Y-m-d H:i') }} to {{ $claim->period_end->format('Y-m-d H:i') }} ({{ $summary['period_days'] }} days)</td>
            </tr>
            @if ($subscription->household?->phone || $subscription->household?->address)
                <tr>
                    <td class="meta-label">Subscriber Contact</td>
                    <td colspan="3">
                        {{ implode(' · ', array_filter([$subscription->household?->phone, $subscription->household?->address])) }}
                    </td>
                </tr>
            @endif
            @if (! empty($provider->contacts))
                <tr>
                    <td class="meta-label">Provider Contact</td>
                    <td colspan="3">
                        {{ implode(' · ', array_filter([$provider->contacts['telephone'] ?? null, $provider->contacts['email'] ?? null, $provider->website ?? null])) }}
                    </td>
                </tr>
            @endif
        </table>

        <table class="kpi-table">
            <tr>
                <td>
                    <div class="kpi-title">Recorded Outages</div>
                    <div class="kpi-value">{{ $summary['outage_count'] }}</div>
                    <div class="muted">{{ $summary['restored_outage_count'] }} restored, {{ $summary['open_outage_count'] }} ongoing</div>
                </td>
                <td>
                    <div class="kpi-title">Total Recorded Downtime</div>
                    <div class="kpi-value">{{ $summary['full_recorded_days'] }} {{ $summary['full_recorded_days'] === 1 ? 'full day' : 'full days' }}</div>
                    <div class="muted">{{ Duration::formatDays($summary['total_recorded_minutes']) }} ({{ $summary['coverage_percent'] }}% of period)</div>
                </td>
                <td>
                    <div class="kpi-title">Requested Bill Deduction</div>
                    <div class="kpi-value">
                        {{ $claim->requested_minor === null ? Money::format($summary['calculated_deduction_minor'], $currency) : Money::format($claim->requested_minor, $currency) }}
                    </div>
                    <div class="muted">
                        Policy ({{ ucfirst($summary['credit_unit']) }} {{ ucfirst($summary['rounding']) }}):
                        {{ Duration::formatUnits($summary['billable_units'], $summary['credit_unit']) }} =
                        {{ Money::format($summary['calculated_deduction_minor'], $currency) }}
                    </div>
                </td>
                <td>
                    <div class="kpi-title">Supporting Records</div>
                    <div class="kpi-value">{{ $summary['evidence_count'] }} files</div>
                    <div class="muted">{{ $summary['contact_count'] }} provider contacts</div>
                </td>
            </tr>
        </table>

        @if ($summary['meets_full_month_threshold'])
            <div class="banner">
                <strong>Full-Month / 30-Day Threshold Reached:</strong>
                Recorded downtime covers {{ Duration::formatDays($summary['total_recorded_minutes']) }} ({{ $summary['full_recorded_days'] }} full days · {{ $summary['coverage_percent'] }}% of the claimed period).
                Full monthly fee deduction of <strong>{{ Money::format($subscription->monthly_price_minor, $currency) }}</strong> is eligible once outages are restored.
            </div>
        @endif

        <h2>1. Recorded Outage Periods ({{ $summary['outage_count'] }})</h2>

        @if ($summary['outages'] === [])
            <p class="muted">No outage periods were recorded inside this date range.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Started</th>
                        <th>Reported</th>
                        <th>Restored</th>
                        <th class="num">Recorded</th>
                        <th class="num">Eligible</th>
                        <th>Cause &amp; Status</th>
                        <th class="num">Calculated Credit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($summary['outages'] as $index => $entry)
                        @php($outage = $entry['outage'])
                        @php($classification = Outage::normalizeClassification($outage->classification))
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $outage->started_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $outage->reported_at ? $outage->reported_at->format('Y-m-d H:i') : '—' }}</td>
                            <td>{{ $outage->restored_at ? $outage->restored_at->format('Y-m-d H:i') : 'Ongoing' }}</td>
                            <td class="num">{{ Duration::formatDays($entry['recorded_minutes']) }}</td>
                            <td class="num">{{ Duration::formatDays($entry['result']->eligibleMinutes) }}</td>
                            <td>
                                <strong>{{ Outage::CLASSIFICATIONS[$classification] ?? ($outage->classification ?: 'Not classified') }}</strong><br>
                                <span class="badge {{ $entry['result']->eligible ? 'badge-ok' : 'badge-warn' }}">
                                    {{ $entry['result']->eligible ? 'Eligible' : ($entry['ineligible_label'] ?? 'Ineligible') }}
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
                        <td colspan="4">Cumulative Period Total ({{ ucfirst($summary['credit_unit']) }} · {{ ucfirst($summary['rounding']) }})</td>
                        <td class="num">{{ Duration::formatDays($summary['total_recorded_minutes']) }}</td>
                        <td class="num">{{ Duration::formatDays($summary['total_eligible_minutes']) }}</td>
                        <td>Billable: {{ Duration::formatUnits($summary['billable_units'], $summary['credit_unit']) }}</td>
                        <td class="num">{{ Money::format($summary['calculated_deduction_minor'], $currency) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif

        <h2>2. Customer-Service Follow-Up &amp; Ticket Log ({{ count($contacts) }})</h2>

        @if ($contacts === [])
            <p class="muted">No customer-service contacts were logged for these outages.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Outage</th>
                        <th>Date / Time</th>
                        <th>Channel</th>
                        <th>Ticket Ref.</th>
                        <th>Summary</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($contacts as $contact)
                        <tr>
                            <td>#{{ $contact['outage_number'] }}</td>
                            <td>{{ $contact['occurred_at']->format('Y-m-d H:i') }}</td>
                            <td>{{ $contact['channel'] }}</td>
                            <td>{{ $contact['ticket_reference'] ?: '—' }}</td>
                            <td>{{ $contact['summary'] ?: ($contact['contacted'] ? 'Customer service contacted.' : 'Attempt logged.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h2>3. Supporting Evidence Inventory ({{ count($evidenceEntries) }})</h2>

        @if ($evidenceEntries === [])
            <p class="muted">No evidence files were attached to the outages in this period.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Outage</th>
                        <th>File Name</th>
                        <th>Type</th>
                        <th>Captured At</th>
                        <th class="num">Size</th>
                        <th>Note</th>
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
                        <strong>Evidence #{{ $i + 1 }} — {{ $ev->original_name }}</strong>
                        <span class="muted">
                            (Outage #{{ $item['outage_number'] }} · Captured {{ ($ev->captured_at ?? $ev->created_at)->format('Y-m-d H:i') }})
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
            <strong>Formal Billing Deduction Request</strong>
            <p style="margin-top: 4px;">
                Based on the {{ $summary['outage_count'] }} recorded service interruption(s) totaling
                {{ Duration::formatDays($summary['total_recorded_minutes']) }} ({{ $summary['full_recorded_days'] }} full days;
                {{ Duration::formatUnits($summary['billable_units'], $summary['credit_unit']) }} billable under the provider policy)
                between {{ $claim->period_start->format('Y-m-d H:i') }} and {{ $claim->period_end->format('Y-m-d H:i') }}
                for account <strong>{{ $subscription->account_reference }}</strong>, I formally request the billing and recovery service of
                <strong>{{ $provider->name }}</strong> to deduct
                <strong>{{ $claim->requested_minor === null ? Money::format($summary['calculated_deduction_minor'], $currency) : Money::format($claim->requested_minor, $currency) }}</strong>
                from my bill.
            </p>
            @if ($claim->notes)
                <p><strong>Subscriber notes:</strong> {{ $claim->notes }}</p>
            @endif
            @if ($claim->approved_minor !== null || $claim->applied_minor !== null)
                <p>
                    @if ($claim->approved_minor !== null)
                        <strong>Approved deduction:</strong> {{ Money::format($claim->approved_minor, $currency) }}
                    @endif
                    @if ($claim->applied_minor !== null)
                        · <strong>Applied to bill:</strong> {{ Money::format($claim->applied_minor, $currency) }}
                    @endif
                </p>
            @endif

            <table class="signature-table">
                <tr>
                    <td>Subscriber signature &amp; date</td>
                    <td>Provider recovery service acknowledgement</td>
                </tr>
            </table>
        </div>
    </body>
</html>
