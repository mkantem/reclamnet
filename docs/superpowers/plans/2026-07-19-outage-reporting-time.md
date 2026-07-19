# Outage Reporting Time Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Fix native datetime-local validation, distinguish actual outage start from optional provider-report time, and replace free-text classification with stable policy-compatible values.

**Architecture:** Add nullable `reported_at` to outages and expose it directly in the existing Livewire outage form. Keep customer-service contacts separate, while the compensation service prefers the explicit report timestamp and falls back to the earliest supplied contact for older records. Keep classification options as a small domain constant on `Outage` so forms, tests, and future reports use the same stable codes.

**Tech Stack:** Laravel 12, Livewire 3, Eloquent, SQLite, Pest, Laravel Dusk.

## Global Constraints

- Existing outages with `reported_at = null` remain valid.
- HTML datetime-local properties use `Y-m-d\TH:i`; database storage remains normal Eloquent datetime storage.
- `started_at` always represents the real interruption start and is never replaced by `reported_at`.
- `reported_at` is optional and authoritative for first-report compensation when present.
- Existing contact-only compensation remains supported.
- Classification is one of `provider_network`, `customer_equipment`, `planned_maintenance`, `non_payment`, `unknown`, or `other`.
- New outages default to `unknown`; existing blank classification renders as Unknown when edited.
- Do not add report channel or ticket fields to the initial outage form.

---

### Task 1: Persist report time and fix the outage form

**Files:**
- Create: `database/migrations/2026_07_19_020000_add_reported_at_to_outages_table.php`
- Modify: `app/Models/Outage.php`
- Modify: `app/Livewire/Outages/OutageForm.php`
- Modify: `resources/views/livewire/outages/outage-form.blade.php`
- Modify: `tests/Feature/OutageDocumentationTest.php`

**Interfaces:**
- Produces: nullable `Outage::$reported_at` datetime cast.
- Produces: `Outage::CLASSIFICATIONS`, mapping stable stored values to user-facing labels.
- Produces: Livewire property `public string $reportedAt = ''` and render data `classificationOptions`.

- [ ] **Step 1: Write failing browser-format and classification tests**

```php
it('accepts native datetime-local values and records provider report time', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-07-03T07:24')
        ->set('reportedAt', '2026-07-03T08:00')
        ->set('restoredAt', '2026-07-10T07:24')
        ->set('classification', 'provider_network')
        ->call('save')
        ->assertHasNoErrors();

    expect(Outage::query()->first())
        ->started_at->format('Y-m-d H:i')->toBe('2026-07-03 07:24')
        ->reported_at->format('Y-m-d H:i')->toBe('2026-07-03 08:00')
        ->classification->toBe('provider_network');
});

it('rejects report time before start and restoration before report', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-07-03T08:00')
        ->set('reportedAt', '2026-07-03T07:00')
        ->set('restoredAt', '2026-07-03T07:30')
        ->call('save')
        ->assertHasErrors(['reportedAt', 'restoredAt']);
});
```

- [ ] **Step 2: Run the tests and verify RED**

Run: `php artisan test --filter='native datetime-local|report time before start'`

Expected: FAIL because `reportedAt`, `reported_at`, and native `T` validation support do not exist.

- [ ] **Step 3: Add the migration and model contract**

```php
Schema::table('outages', function (Blueprint $table): void {
    $table->timestamp('reported_at')->nullable()->after('started_at');
});
```

Add `reported_at` to fillable/casts and define:

```php
public const CLASSIFICATIONS = [
    'provider_network' => 'Provider or network issue',
    'customer_equipment' => 'Customer equipment',
    'planned_maintenance' => 'Planned maintenance',
    'non_payment' => 'Non-payment suspension',
    'unknown' => 'Unknown',
    'other' => 'Other',
];
```

- [ ] **Step 4: Implement Livewire input semantics**

Default `$classification` to `unknown`. Mount all timestamps with `format('Y-m-d\TH:i')`, map blank stored classifications to `unknown`, fill `reported_at`, and validate datetime-local values using `date_format:Y-m-d\TH:i`. Require report time after/equal start and restoration after/equal start; when a report exists, also require restoration after/equal report. Validate classification with `Rule::in(array_keys(Outage::CLASSIFICATIONS))`. Provide attribute labels `actual outage start`, `first reported to provider`, and `service restored`.

- [ ] **Step 5: Update the accessible form**

Replace the free-text Classification field with a `Likely cause` select. Render `Actual outage start`, optional `First reported to provider`, and optional `Service restored` datetime-local inputs, each with the exact hints from the design. Preserve all existing Livewire actions, error blocks, CSS classes, and submit behavior.

- [ ] **Step 6: Verify Task 1 and commit**

Run: `php artisan migrate; php artisan test tests/Feature/OutageDocumentationTest.php; vendor\bin\pint --test app/Models/Outage.php app/Livewire/Outages/OutageForm.php tests/Feature/OutageDocumentationTest.php; npm run build`

Expected: migration succeeds, focused tests pass, Pint passes, and Vite builds.

```bash
git add database/migrations/2026_07_19_020000_add_reported_at_to_outages_table.php app/Models/Outage.php app/Livewire/Outages/OutageForm.php resources/views/livewire/outages/outage-form.blade.php tests/Feature/OutageDocumentationTest.php
git commit -m "feat: record provider report time on outages"
```

### Task 2: Use explicit report time in compensation calculations

**Files:**
- Modify: `app/Domain/Compensation/CompensationService.php`
- Modify: `tests/Unit/CompensationServiceTest.php`
- Modify: `tests/Browser/ExampleTest.php`

**Interfaces:**
- Consumes: `Outage::$reported_at` from Task 1.
- Preserves: `calculate(Outage $outage, ?Contact $firstContact, Subscription $subscription, CarbonImmutable $periodStart, CarbonImmutable $periodEnd): CompensationResult`.

- [ ] **Step 1: Write failing compensation precedence tests**

```php
it('prefers explicit report time over a later supplied contact', function () {
    [$periodStart, $periodEnd] = julyPeriod();
    $incident = outage('2026-07-05 00:00:00 UTC', '2026-07-06 08:00:00 UTC');
    $incident->reported_at = CarbonImmutable::parse('2026-07-05 09:00:00 UTC');
    $subscription = subscriptionWithPolicy(compensationPolicy([
        'eligibility_start' => 'first_report',
    ]));

    $result = app(CompensationService::class)->calculate(
        $incident,
        contact('2026-07-05 12:00:00 UTC'),
        $subscription,
        $periodStart,
        $periodEnd,
    );

    expect($result->eligibleMinutes)->toBe(1380);
});

it('continues to use a contact when explicit report time is absent', function () {
    [$periodStart, $periodEnd] = julyPeriod();
    $incident = outage('2026-07-05 00:00:00 UTC', '2026-07-05 03:00:00 UTC');
    $subscription = subscriptionWithPolicy(compensationPolicy([
        'eligibility_start' => 'first_report',
    ]));

    $result = app(CompensationService::class)->calculate(
        $incident,
        contact('2026-07-05 01:00:00 UTC'),
        $subscription,
        $periodStart,
        $periodEnd,
    );

    expect($result->eligible)->toBeTrue()
        ->and($result->eligibleMinutes)->toBe(120);
});
```

- [ ] **Step 2: Run the tests and verify RED**

Run: `php artisan test --filter='prefers explicit report time|continues to use a contact'`

Expected: the precedence test fails because calculation currently reads only the supplied contact.

- [ ] **Step 3: Implement report timestamp precedence**

Resolve `$firstReportAt` from `$outage->reported_at` first and `$firstContact?->occurred_at` second. Use that value for report-required eligibility and `first_report` effective-start calculations. Keep actual outage minutes based only on outage start/restoration and preserve every existing calculation rule.

- [ ] **Step 4: Extend the Dusk form matrix**

On the outage-create route, assert the three datetime-local controls are visible and use at least 16px text. Enter native values containing `T`, select `provider_network`, submit, and assert the saved outage detail loads without date-format errors. Clean up the created outage in the existing `finally` block.

- [ ] **Step 5: Run full release verification and commit**

Run: `php artisan test; npm run build; vendor\bin\pint --test app/Domain/Compensation/CompensationService.php tests/Unit/CompensationServiceTest.php tests/Browser/ExampleTest.php; php artisan dusk --filter='compact interface'`

Expected: full PHP suite, Vite build, Pint, and Dusk pass.

```bash
git add app/Domain/Compensation/CompensationService.php tests/Unit/CompensationServiceTest.php tests/Browser/ExampleTest.php
git commit -m "feat: calculate eligibility from outage report time"
```
