# Outage Reporting Time and Classification Design

## Goal

Make outage timing unambiguous, preserve the real service-interruption start, optionally record when the provider was first notified, fix browser date validation, and replace fragile free-text classifications with stable values suitable for compensation rules.

## Data Model

Add nullable `reported_at` to `outages`.

- `started_at`: when the subscriber first observed that service was unavailable.
- `reported_at`: when the subscriber first reported the incident to the provider.
- `restored_at`: when service became available again.

Existing outages remain valid with `reported_at = null`. Customer-service contacts remain separate follow-up records; `reported_at` does not generate or replace a contact record.

## Outage Form

The outage form uses these labels and hints:

1. **Actual outage start** — “When the connection stopped working.”
2. **First reported to provider — optional** — “Some providers count eligible downtime from this time.”
3. **Service restored — optional**.
4. **Likely cause** — a select using stable values.
5. **Notes**.

The likely-cause values are:

| Stored value | User-facing label |
| --- | --- |
| `provider_network` | Provider or network issue |
| `customer_equipment` | Customer equipment |
| `planned_maintenance` | Planned maintenance |
| `non_payment` | Non-payment suspension |
| `unknown` | Unknown |
| `other` | Other |

New outages default to `unknown`. Existing blank classifications remain valid and render as Unknown when edited.

## Date Input Contract

HTML `datetime-local` controls exchange values in `Y-m-d\TH:i` format even when the browser displays a localized value such as `03/07/2026 07:24`. Livewire properties and validation use the HTML format. Eloquent continues storing database datetimes normally.

When mounting an existing outage, each non-null timestamp is formatted as `Y-m-d\TH:i`. The form must not validate against the visually localized browser representation.

## Validation

- `startedAt` is required and must match `Y-m-d\TH:i`.
- `reportedAt` is optional, must match `Y-m-d\TH:i`, and must be at or after `startedAt`.
- `restoredAt` is optional, must match `Y-m-d\TH:i`, and must be at or after `startedAt`.
- When both optional values exist, `restoredAt` must also be at or after `reportedAt`.
- Classification must be one of the six stable values.

Validation errors retain the current accessible inline error treatment. User-facing validation copy should name the labels rather than internal property names where Laravel supports attribute aliases.

## Compensation Semantics

`CompensationService` determines the first report timestamp in this order:

1. `outage.reported_at`, when present;
2. the supplied first customer-service contact timestamp, for backward compatibility;
3. no report timestamp.

Policies configured with `eligibility_start = first_report` or `require_customer_service_report = true` treat either source as a valid report. If both exist, the explicit `reported_at` value is authoritative because it represents the subscriber’s recorded initial report.

The actual outage duration always remains `started_at` to `restored_at`, regardless of the compensation eligibility start.

## Existing Records and Policy Configuration

No data backfill is required. Existing provider policies that exclude `customer_equipment`, `non_payment`, or `planned_maintenance` immediately benefit from stable select values. `provider_network`, `unknown`, and `other` can also be included in policy exclusions without code changes.

## Testing

- Prove native `datetime-local` values containing `T` save without errors.
- Prove mounted timestamps render using `Y-m-d\TH:i`.
- Prove report-before-start and restore-before-report are rejected.
- Prove a new outage defaults to `unknown` classification.
- Prove unsupported classification values are rejected.
- Prove compensation uses `reported_at` ahead of a later supplied contact.
- Prove existing contact-only compensation remains valid.
- Run the full PHP suite, Vite production build, focused Pint, and Dusk against the outage form.

## Scope Boundaries

Do not add report channel or ticket fields to the initial outage form. Those remain part of customer-service follow-up records. Do not change billing-period, credit, claim, or monitoring behavior.
