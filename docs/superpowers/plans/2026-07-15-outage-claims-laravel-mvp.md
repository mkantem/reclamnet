# Provider-Agnostic Outage Claims MVP — Laravel Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use `superpowers:subagent-driven-development` (recommended) or `superpowers:executing-plans` to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Deliver a self-hosted household application that records internet outages and evidence, applies configurable provider compensation policies, tracks claims, and prints an office-ready report.

**Architecture:** Build a Laravel monolith using Livewire for reactive forms and workflow screens. SQLite is the sole MVP database; provider policy is a validated JSON column interpreted by a small PHP service, so provider names never appear in business logic. The first deployment is a single household with no login, although all primary records carry a household key for later multi-user support.

**Tech Stack:** PHP 8.4, Laravel 12, Livewire 3, SQLite, Tailwind CSS, Pest, Laravel Dusk, Laravel Scheduler.

## Global Constraints

- Use integer minor units for every monetary value; the Moov FCFA example uses whole integers.
- Persist UTC timestamps and render them using each subscription’s IANA timezone.
- Store uploads under `storage/app/private/evidence`; never expose the directory publicly.
- Provider-specific facts and policies are database configuration, never PHP conditionals.
- Implement predefined policy fields only; do not build an expression language or general-purpose rules engine.
- Monitoring is opt-in and creates reviewable candidate outages only; it never closes an outage or submits a claim.

---

## Domain Contract

Create Eloquent models and migrations for `Household`, `Provider`, `Subscription`, `Outage`, `Contact`, `Evidence`, `Claim`, `ClaimItem`, and `MonitorCheck`.

| Model | Key fields |
| --- | --- |
| `Household` | `name`, `time_zone` |
| `Provider` | `household_id`, `name`, `country_code`, `website`, `contacts` JSON, `office` JSON, `complaint_channels` JSON, `ticket_pattern`, response/restoration targets, claim instructions, required evidence JSON, `policy` JSON |
| `Subscription` | `household_id`, `provider_id`, `name`, `account_reference`, `monthly_price_minor`, `currency`, `billing_cycle`, `billing_anchor_day`, `time_zone`, `active`, `monitor_url`, `monitor_enabled` |
| `Outage` | `subscription_id`, `started_at`, `restored_at`, `status`, `source`, `classification`, `notes` |
| `Contact` | `outage_id`, `occurred_at`, `channel`, `contacted`, `ticket_reference`, `summary` |
| `Evidence` | `outage_id`, `original_name`, `stored_name`, `mime_type`, `size_bytes`, `captured_at`, `note` |
| `Claim` | `subscription_id`, period bounds, status, request/submission dates, provider reference, requested/approved/applied minor amounts, notes |
| `ClaimItem` | `claim_id`, `outage_id`, eligible/requested and approved minutes/minor amounts |
| `MonitorCheck` | `subscription_id`, `checked_at`, `ok`, `status_code`, `latency_ms`, `error` |

Cast `Provider::$policy` to `array`, then validate it through `App\Domain\Policies\ProviderPolicy::fromArray()`:

```php
final readonly class ProviderPolicy
{
    public function __construct(
        public string $eligibilityStart, // outage_start|first_report
        public bool $requireCustomerServiceReport,
        public int $minimumOutageMinutes,
        public int $deductibleMinutesPerIncident,
        public string $creditUnit, // hour|day
        public string $rounding, // floor|ceil|exact
        public string $creditMethod, // proportional_monthly|fixed_per_unit
        public ?int $fixedCreditMinor,
        public ?int $maximumCreditPerPeriodMinor,
        public string $accumulation, // billing_period|carry_forward
        public int $compensationThresholdMinutes,
        public array $excludedClassifications,
    ) {}
}
```

## Sequenced Tasks

### Task 1: Bootstrap Laravel, Livewire, and test tools

**Files:**
- Create: Laravel application files, `.env.example`, `tests/Feature/HealthPageTest.php`
- Modify: `routes/web.php`, `resources/views/welcome.blade.php`

- [ ] **Step 1: Scaffold and configure the application**

```bash
composer create-project laravel/laravel .bootstrap-laravel
# Copy the generated Laravel application files into this existing Git repository,
# excluding .bootstrap-laravel/.git and preserving the existing .git/ and docs/.
composer require livewire/livewire
composer require --dev pestphp/pest pestphp/pest-plugin-laravel laravel/dusk
php artisan pest:install
php artisan dusk:install
```

Set `DB_CONNECTION=sqlite`, `DB_DATABASE=/absolute/path/to/database/database.sqlite`, `FILESYSTEM_DISK=local`, and `APP_TIMEZONE=UTC` in `.env.example`. Create the database file with `New-Item database/database.sqlite -ItemType File`.

- [ ] **Step 2: Write and run the failing health-page test**

```php
it('shows the application home page', function () {
    $this->get('/')->assertOk()->assertSee('Connection record');
});
```

Run: `php artisan test --filter=HealthPageTest`

Expected: failure until the page contains the heading.

- [ ] **Step 3: Implement and verify the health page**

Render `Connection record` and an empty “No subscriptions yet” state at `/`.

Run: `php artisan test --filter=HealthPageTest; npm install; npm run build`

Expected: test and Vite production build pass.

- [ ] **Step 4: Commit**

```bash
git add .
git commit -m "chore: scaffold Laravel outage claims application"
```

### Task 2: Create the persistent domain model and policy validation

**Files:**
- Create: migrations under `database/migrations/`, `app/Models/*.php`, `app/Domain/Policies/ProviderPolicy.php`, `tests/Unit/ProviderPolicyTest.php`

**Interfaces:**
- Produces: `ProviderPolicy::fromArray(array $data): ProviderPolicy` and `ProviderPolicy::toArray(): array`.

- [ ] **Step 1: Write the failing policy test**

```php
it('rejects a fixed-unit policy without a fixed amount', function () {
    ProviderPolicy::fromArray([
        'eligibility_start' => 'outage_start', 'require_customer_service_report' => false,
        'minimum_outage_minutes' => 0, 'deductible_minutes_per_incident' => 0,
        'credit_unit' => 'hour', 'rounding' => 'floor', 'credit_method' => 'fixed_per_unit',
        'fixed_credit_minor' => null, 'maximum_credit_per_period_minor' => null,
        'accumulation' => 'carry_forward', 'compensation_threshold_minutes' => 0,
        'excluded_classifications' => [],
    ]);
})->throws(InvalidArgumentException::class, 'fixed_credit_minor');
```

- [ ] **Step 2: Implement migrations, models, and policy validation**

Add foreign keys and indexes for all ownership relationships; index outages by subscription/start, contacts by outage/time, claims by subscription/period, and monitor checks by subscription/time. Enforce allowed enum values and non-negative integers in `ProviderPolicy`; require fixed credit only for `fixed_per_unit`.

- [ ] **Step 3: Migrate and verify**

Run: `php artisan migrate:fresh; php artisan test --filter=ProviderPolicyTest`

Expected: schema migrates and policy test passes.

- [ ] **Step 4: Commit**

```bash
git add app/Models app/Domain/Policies database/migrations tests/Unit/ProviderPolicyTest.php
git commit -m "feat: add outage claims domain schema"
```

### Task 3: Implement the provider-agnostic compensation service

**Files:**
- Create: `app/Domain/Compensation/CompensationService.php`, `app/Domain/Compensation/CompensationResult.php`, `tests/Unit/CompensationServiceTest.php`

**Interfaces:**

```php
public function calculate(Outage $outage, ?Contact $firstContact, Subscription $subscription, CarbonImmutable $periodStart, CarbonImmutable $periodEnd): CompensationResult;
public function unclaimedEligibleMinutes(Collection $results, ProviderPolicy $policy): int;
```

- [ ] **Step 1: Write failing calculation tests**

```php
it('calculates a proportional credit for a reported two-day outage', function () {
    $result = app(CompensationService::class)->calculate($twoDayOutage, $call, $subscription, $start, $end);
    expect($result->eligible)->toBeTrue()
        ->and($result->eligibleMinutes)->toBe(2880)
        ->and($result->potentialCreditMinor)->toBe(1000);
});

it('rejects a report-required outage without a contact', function () {
    expect($result->reason)->toBe('customer_service_report_required');
});
```

- [ ] **Step 2: Implement explicit calculation semantics**

Use the first service contact when policy eligibility begins at first report; reject missing required reports and excluded classifications. Subtract deductible minutes, enforce minimum duration, convert minutes to hourly/daily units using policy rounding, then calculate proportional monthly or fixed-unit credit. Floor monetary values and apply the per-period cap. Carry-forward balances are zero until their policy threshold is reached; billing-period balances reset after the period.

- [ ] **Step 3: Verify edge cases**

Run: `php artisan test --filter=CompensationServiceTest`

Expected: test cases cover deductible, threshold, cap, exclusion, report-start, hourly/daily units, and each rounding mode.

- [ ] **Step 4: Commit**

```bash
git add app/Domain/Compensation tests/Unit/CompensationServiceTest.php
git commit -m "feat: calculate configurable compensation"
```

### Task 4: Build provider and subscription configuration screens

**Files:**
- Create: `app/Livewire/Providers/Index.php`, `app/Livewire/Providers/ProviderForm.php`, `app/Livewire/Subscriptions/Index.php`, `app/Livewire/Subscriptions/SubscriptionForm.php`
- Create: matching `resources/views/livewire/**` templates and `tests/Feature/ProviderManagementTest.php`
- Modify: `routes/web.php`, base navigation layout

- [ ] **Step 1: Write the failing form-flow test**

```php
Livewire::test(ProviderForm::class)
    ->set('name', 'TestNet')
    ->set('countryCode', 'ML')
    ->set('policy', validPolicy())
    ->call('save')
    ->assertHasNoErrors();

expect(Provider::where('name', 'TestNet')->exists())->toBeTrue();
```

- [ ] **Step 2: Implement forms and browser routes**

Provide all requested provider metadata: telephone/email/office/contact channels, ticket format, response/restoration target, claim instructions, evidence requirements, policy notes, and policy fields. Subscription form selects a provider and records plan price, billing cycle, anchor day, time zone, and monitoring choice. Validate before persistence; display field-level errors.

- [ ] **Step 3: Verify and commit**

Run: `php artisan test --filter=ProviderManagementTest`

```bash
git add app/Livewire/Providers app/Livewire/Subscriptions resources/views/livewire routes/web.php tests/Feature/ProviderManagementTest.php
git commit -m "feat: configure providers and subscriptions"
```

### Task 5: Build outage, contact, and private-evidence workflows

**Files:**
- Create: `app/Livewire/Outages/Index.php`, `app/Livewire/Outages/OutageForm.php`, `app/Livewire/Outages/Show.php`, `app/Services/EvidenceStorage.php`
- Create: matching templates, `tests/Feature/OutageDocumentationTest.php`, `tests/Unit/EvidenceStorageTest.php`

- [ ] **Step 1: Write failing workflow tests**

```php
Livewire::test(OutageForm::class)
    ->set('subscriptionId', $subscription->id)->set('startedAt', '2026-01-10 08:00')
    ->set('restoredAt', '2026-01-12 08:00')->call('save')->assertHasNoErrors();

it('rejects an executable evidence upload', function () {
    Storage::fake('local');
    expect(fn () => app(EvidenceStorage::class)->store(UploadedFile::fake()->create('proof.exe', 10, 'application/x-msdownload')))
        ->toThrow(ValidationException::class);
});
```

- [ ] **Step 2: Implement the workflow**

Permit creation/restoration of manual outages, customer-service contacts and ticket numbers, follow-ups, classifications, and notes. Permit PNG, JPEG, WebP, PDF, or text files up to 10 MB, store them on the private local disk using generated filenames, and record metadata. Reject restoration earlier than outage start. Show a chronological audit timeline on the outage page.

- [ ] **Step 3: Verify and commit**

Run: `php artisan test --filter=OutageDocumentationTest; php artisan test --filter=EvidenceStorageTest`

```bash
git add app/Livewire/Outages app/Services/EvidenceStorage.php resources/views/livewire tests
git commit -m "feat: record outage contacts and evidence"
```

### Task 6: Calculate balances and manage claim lifecycle

**Files:**
- Create: `app/Domain/Claims/ClaimService.php`, `app/Livewire/Claims/Index.php`, `app/Livewire/Claims/ClaimForm.php`, `app/Livewire/Claims/Show.php`
- Create: templates, `tests/Feature/ClaimLifecycleTest.php`, `tests/Unit/ClaimServiceTest.php`

**Interfaces:**

```php
public function balanceFor(Subscription $subscription, CarbonImmutable $at): ClaimableBalance;
public function create(Subscription $subscription, array $outageIds, ?string $notes): Claim;
public function recordDecision(Claim $claim, int $approvedMinor, int $appliedMinor, ?string $providerReference): Claim;
```

- [ ] **Step 1: Write failing threshold and partial-approval tests**

```php
it('reaches a 43,200 minute carry-forward threshold', function () {
    seedEligibleMinutes($subscription, 43200);
    expect(app(ClaimService::class)->balanceFor($subscription, now())->eligibleMinutes)->toBe(43200);
});

it('leaves a residual balance after partial approval', function () {
    $claim = createAndPartiallyApproveClaim(1000, 500);
    expect(app(ClaimService::class)->balanceFor($claim->subscription, now())->potentialCreditMinor)->toBe(500);
});
```

- [ ] **Step 2: Implement claim allocation and states**

For `billing_period`, calculate within the current cycle; for `carry_forward`, use all eligible unapproved time. Create immutable `ClaimItem` snapshots for each selected outage. Draft and pending claims reserve no balance; approved portions do. Support `draft`, `requested`, `pending`, `partially_approved`, `approved`, `rejected`, and `applied`; infer partial approval where approved value is positive but below requested value.

- [ ] **Step 3: Verify and commit**

Run: `php artisan test --filter=ClaimServiceTest; php artisan test --filter=ClaimLifecycleTest`

```bash
git add app/Domain/Claims app/Livewire/Claims resources/views/livewire tests
git commit -m "feat: manage compensation claims and balances"
```

### Task 7: Create a printable evidence report

**Files:**
- Create: `app/Services/ClaimReportBuilder.php`, `app/Http/Controllers/ClaimPrintController.php`, `resources/views/claims/print.blade.php`, `tests/Feature/ClaimPrintTest.php`
- Modify: claim detail screen and `routes/web.php`

- [ ] **Step 1: Write the failing print-route test**

```php
$this->get(route('claims.print', $claim))
    ->assertOk()
    ->assertSee('1213')
    ->assertSee('Outage evidence timeline')
    ->assertSee('router-status.png');
```

- [ ] **Step 2: Implement the report and print CSS**

Build a report only from persisted values: provider contacts/office, account reference, claim decision, duration calculation, outages, contacts/tickets, evidence metadata, policy notes, and signature line. Add `@media print` styles that hide navigation and retain table headers. Include a browser Print button; do not add PDF generation in the MVP.

- [ ] **Step 3: Verify and commit**

Run: `php artisan test --filter=ClaimPrintTest`

```bash
git add app/Services/ClaimReportBuilder.php app/Http/Controllers/ClaimPrintController.php resources/views/claims routes/web.php tests/Feature/ClaimPrintTest.php
git commit -m "feat: print evidence-based claim reports"
```

### Task 8: Add scheduled candidate-outage monitoring

**Files:**
- Create: `app/Services/SubscriptionMonitor.php`, `app/Console/Commands/CheckSubscriptions.php`, `tests/Unit/SubscriptionMonitorTest.php`
- Modify: `routes/console.php`, `README.md`

- [ ] **Step 1: Write failing monitor tests**

```php
it('opens one candidate outage after three failed checks', function () {
    fakeFailedChecks($subscription, 3);
    app(CheckSubscriptions::class)->handle();
    expect(Outage::where('subscription_id', $subscription->id)->where('source', 'monitor')->where('status', 'open')->count())->toBe(1);
});
```

- [ ] **Step 2: Implement conservative monitoring**

Use Laravel HTTP client `HEAD` requests with a 10-second timeout against enabled HTTPS monitor URLs; persist every result. After three consecutive failures create one open `monitor` outage marked as a candidate. Never restore it automatically. Schedule `subscriptions:check` every five minutes and document `php artisan schedule:work`/server cron operation.

- [ ] **Step 3: Verify and commit**

Run: `php artisan test --filter=SubscriptionMonitorTest; php artisan schedule:list`

```bash
git add app/Services/SubscriptionMonitor.php app/Console/Commands/CheckSubscriptions.php routes/console.php tests/Unit/SubscriptionMonitorTest.php README.md
git commit -m "feat: monitor subscriptions for candidate outages"
```

### Task 9: Add the deterministic Moov Mali and contrasting-provider demonstration seed

**Files:**
- Create: `database/seeders/DemoSeeder.php`, `tests/Feature/DemoSeederTest.php`, `docs/demo/moov-africa-mali.md`
- Modify: `database/seeders/DatabaseSeeder.php`, `README.md`

- [ ] **Step 1: Write the failing demo assertions**

```php
it('seeds Moov Mali acceptance data and an alternative policy', function () {
    $this->seed(DemoSeeder::class);
    expect(Provider::where('name', 'Moov Africa Fibre Mali')->first()->contacts['phones'])->toContain('1213')
        ->and(Outage::count())->toBeGreaterThanOrEqual(3)
        ->and(Claim::pluck('status'))->toContain('approved', 'partially_approved', 'pending');
});
```

- [ ] **Step 2: Implement idempotent data**

Seed Moov Mali with a 15,000 FCFA monthly subscription, calendar billing, a report-required daily proportional carry-forward policy, and a 43,200-minute threshold. Seed a two-day first outage, seven-day second outage, and later-month third outage with different report times; claims include approved, partially approved, and pending examples. Add dated uncompensated outages sufficient to reach exactly one full subscription month in eligible time. Seed `Sahara Wireless` with an hourly fixed 100 FCFA credit, 60-minute minimum, 30-minute deductible, floor rounding, and billing-period reset policy.

- [ ] **Step 3: Verify and commit**

Run: `php artisan migrate:fresh --seed; php artisan test --filter=DemoSeederTest`

```bash
git add database/seeders tests/Feature/DemoSeederTest.php docs/demo/moov-africa-mali.md README.md
git commit -m "feat: seed Moov Mali demonstration scenario"
```

### Task 10: Execute the end-to-end acceptance test and document self-hosting

**Files:**
- Create: `tests/Browser/MoovClaimWorkflowTest.php`, `docs/operations/self-hosting.md`
- Modify: `README.md`, `.env.example`

- [ ] **Step 1: Write the failing Dusk acceptance scenario**

```php
public function test_moov_history_produces_an_office_ready_print_report(): void
{
    $this->browse(function (Browser $browser) {
        $browser->visit('/')
            ->assertSee('Moov Africa Fibre Mali')
            ->clickLink('Claims')->assertSee('Partially approved')
            ->clickLink('Print report')->assertSee('1213')->assertSee('Outage evidence timeline');
    });
}
```

- [ ] **Step 2: Implement any accessibility/navigation gaps exposed by Dusk**

Use visible form labels, status text, and named navigation links. Write setup, migrations, `--seed`, backup (`database/database.sqlite` while stopped and `storage/app/private/evidence/`), restore, private-file permissions, scheduler, monitoring caveat, Moov walkthrough, and Sahara Wireless rule comparison documentation.

- [ ] **Step 3: Run the release verification and commit**

Run: `php artisan migrate:fresh --seed; php artisan test; npm run build; php artisan dusk`

Expected: migrations/seed, unit and feature tests, frontend build, and Moov acceptance browser test all pass.

```bash
git add tests/Browser docs/operations README.md .env.example
git commit -m "test: cover end-to-end Moov compensation workflow"
```

## Scope Deliberately Deferred

User authentication, multiple household sharing, organisations, reusable community provider templates, external provider integrations, outbound claim submission, and binary PDF export are not needed for this MVP. The household foreign key, provider policy object, private storage abstraction, and printable route preserve a straightforward upgrade path.
