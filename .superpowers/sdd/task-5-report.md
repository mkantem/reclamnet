# Task 5 approach

1. Inspect the established Laravel/Livewire patterns, models, migrations, routes, and test conventions from Tasks 1–4.
2. Add focused feature/unit tests first for manual outage documentation, contacts/tickets, timeline ordering, validation, and private evidence storage; record each RED run below.
3. Implement the smallest matching Livewire components, Blade templates, and `EvidenceStorage` service using existing conventions.
4. Re-run focused tests after each implementation step (GREEN), then the requested full verification, inspect the diff, and commit the scoped changes.

## TDD evidence

- RED: `php artisan test --filter=OutageDocumentationTest; php artisan test --filter=EvidenceStorageTest` failed before implementation because the Livewire components and `EvidenceStorage` did not exist. The evidence-storage test was then bootstrapped with the Laravel test case and failed with `Target class [App\\Services\\EvidenceStorage] does not exist.`
- RED: `php artisan test --filter="marks an open outage as manually restored"` failed with `Public method [restore] not found` after removing the implementation as a regression check.
- GREEN: Focused feature tests passed: 5 tests / 20 assertions. Evidence storage tests passed: 2 tests / 10 assertions.
- Final verification: `php artisan test` passed with 46 tests / 86 assertions. `vendor\\bin\\pint --test` passes for the Task 5 files. The repository-wide Pint check still reports pre-existing formatting in `tests/Pest.php`, which Task 5 did not modify.

## Blocking-review remediation

- RED: Added cross-household index/show/mutation and private-storage-route regressions. `php artisan test --filter=OutageDocumentationTest` failed with the other household visible in the index, an allowed mutation, and no `evidence` disk.
- GREEN: Added `CurrentHousehold`, which resolves the oldest household for this single-household MVP and scopes outages/subscriptions through both subscription and provider ownership. Cross-household outage pages and component mounting now fail closed, and every outage mutation re-resolves the scoped outage or subscription.
- GREEN: Evidence now uses the non-served `evidence` disk at `storage/app/evidence`; `local` is also non-served, so Laravel no longer generates any `/storage/{path}` routes.
- Results: `php artisan test --filter=OutageDocumentationTest` (8 tests / 38 assertions), `php artisan test --filter=EvidenceStorageTest` (2 tests / 10 assertions), and `php artisan test` (49 tests / 104 assertions) pass. `vendor\\bin\\pint --test` passes for changed Task 5 files; `git diff --check` passes. `php artisan route:list --path=storage` reports no matching routes.
