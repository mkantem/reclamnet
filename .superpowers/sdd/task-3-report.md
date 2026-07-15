# Task 3 Report: Provider-Agnostic Compensation Service

## Scope delivered

- Added `CompensationResult`, an immutable result value containing eligibility, reason, outage and eligible minutes, billable units, and integer-minor-unit potential credit.
- Added `CompensationService::calculate()` and `unclaimedEligibleMinutes()` with no writes or provider-name conditionals.
- Added focused Pest coverage for proportional and fixed credits, report requirements, exclusions, deductible/minimum ordering, first-report starts, hourly/daily units, all rounding modes, caps, and thresholds.

## Semantics

- Only restored outages are eligible. The service clips an outage to the supplied billing period; a first report becomes the start only when configured.
- Deductibles apply before the minimum duration check. Fixed-unit calculations and proportional monthly credits floor to integer minor units; the configured cap is then applied.
- `unclaimedEligibleMinutes()` totals only eligible results and returns zero below the configured threshold. Its caller supplies billing-period-scoped results for reset policies or historical results for carry-forward policies; this pure service performs no persistence or period selection.

## TDD evidence

- **RED:** `php artisan test --filter=CompensationServiceTest` failed with `BindingResolutionException: Target class [App\\Domain\\Compensation\\CompensationService] does not exist.` before production classes were added.
- **GREEN:** the same focused command passed with 11 tests and 24 assertions after the minimal service and result implementation.

## Verification

- `vendor/bin/pint --dirty` completed successfully.
- `php artisan test` passed: 36 tests and 51 assertions.
- `git diff --check` completed successfully.

## Deliberate boundary

Claim allocation, selection of unclaimed outages, persistence, and billing-period query boundaries remain for Task 6.

## Review fixes

- Deductibles are now applied once to the full effective incident interval before the remaining eligible minutes are clipped to a billing period. A Jun 30 23:00–Jul 1 02:00 outage with a 60-minute deductible therefore contributes 120 eligible minutes to July.
- `totalPotentialCreditForPeriod()` totals eligible incident results selected for one billing period and caps the aggregate in integer minor units. Individual calculation results remain uncapped so the period-level cap is accurate.
- Both collection helpers document that callers supply results already scoped to the relevant billing or carry-forward window; Task 6 owns database selection.

## Review TDD evidence

- **RED:** `php artisan test --filter=CompensationServiceTest` failed as expected: the period-boundary deductible regression returned 60 rather than 120 minutes, and `totalPotentialCreditForPeriod()` did not exist.
- **GREEN:** after the minimal service changes, the same focused command passed with 12 tests and 25 assertions.

## Review verification

- `vendor/bin/pint --dirty` completed successfully.
- `php artisan test` passed: 37 tests and 52 assertions.
- `git diff --check` completed successfully.
