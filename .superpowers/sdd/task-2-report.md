# Task 2 implementation report

## Approach

Create the policy test first and verify that it fails because `ProviderPolicy` does not exist. Then add the nine Eloquent models and their SQLite migrations, using foreign keys for every parent relationship and the specified composite indexes. Implement the smallest immutable `ProviderPolicy` value object that validates the predefined fields, converts between snake-case persistence data and camel-case properties, and requires a non-negative fixed credit only for fixed-per-unit policies. Finally, recreate the SQLite schema and run the focused policy test.

## Changes

- Added one SQLite migration that creates `households`, `providers`, `subscriptions`, `outages`, `contacts`, `evidence`, `claims`, `claim_items`, and `monitor_checks`.
- Added ownership foreign keys with cascading deletes, Eloquent relationships, casts for JSON/booleans/dates/integer minor units, and the required composite query indexes.
- Added the immutable `ProviderPolicy` value object with snake-case array serialization, allowed-value checks, non-negative integer checks, and fixed-credit rules.
- Added policy unit tests for the required fixed-credit failure, valid array round-trip, unsupported enum values, and negative numeric values.

## TDD evidence

- RED: `php artisan test --filter=ProviderPolicyTest` failed with `Class "App\Domain\Policies\ProviderPolicy" not found` (12 failures), before the policy class existed.
- GREEN: `php artisan migrate:fresh; php artisan test --filter=ProviderPolicyTest` completed successfully (12 passed, 13 assertions) after the migration, models, and policy were added.

## Verification

- `php artisan migrate:fresh; php artisan test --filter=ProviderPolicyTest; git diff --check` — passed; the SQLite schema was recreated and the focused suite passed.
- `php artisan test` — passed (15 tests, 17 assertions).
- `vendor/bin/pint --test app\Models app\Domain tests\Unit\ProviderPolicyTest.php database\migrations\2026_07_15_040000_create_outage_claims_domain_tables.php` — passed.
- `git diff --check` — passed without whitespace errors.

## Self-review

- All nine domain records from the contract have an Eloquent model, migration table, and relevant ownership relationship.
- The requested indexes are present for outage, contact, claim, and monitor-check time queries; foreign keys provide indexes for the remaining ownership lookups.
- `Provider::$policy` is cast to `array` and `policyDefinition()` passes it to `ProviderPolicy::fromArray()`.
- The implementation remains limited to schema, models, policy validation, and policy tests; forms and later workflows are untouched.

## Concerns

- A full-repository `vendor/bin/pint --test` reports pre-existing formatting in `tests/Pest.php`, which this task did not modify. The formatter check for every Task 2 PHP file passes.
- `php artisan migrate:fresh` updates the tracked local `database/database.sqlite` working file. It is intentionally excluded from this task's commit, as required by the task commit scope.
