# Operational Dashboard UI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the basic home view with a compact operational dashboard that highlights service health, 30-day metrics, recent outages, subscriptions, and claims needing attention.

**Architecture:** Keep the existing `App\Livewire\Dashboard` page component as the single query and presentation-data boundary. Extend its household-scoped queries with active-outage data and render the resulting summaries through the existing Blade views and lightweight CSS system.

**Tech Stack:** Laravel 12, Livewire 3, Blade, Eloquent, custom CSS, PHPUnit/Pest-compatible Laravel feature tests, Vite.

## Global Constraints

- Scope is limited to the home dashboard.
- Preserve household scoping and existing compensation, outage, and claim behavior.
- Support viewport widths down to 320px without horizontal overflow.
- Add no webfonts, charting libraries, image assets, icon packages, or JavaScript UI frameworks.
- Use inline SVG only for small dashboard icons.

---

### Task 1: Dashboard presentation data and regression coverage

**Files:**
- Modify: `app/Livewire/Dashboard.php`
- Modify: `tests/Feature/ExampleTest.php`
- Modify: `tests/Feature/HealthPageTest.php`

**Interfaces:**
- Consumes: the first `Household` and its household-scoped subscriptions, outages, and claims.
- Produces: `$serviceHealth`, `$stats`, `$subscriptions`, `$recentOutages`, and `$pendingClaims` for the dashboard view.

- [ ] **Step 1: Write failing feature tests**

Add assertions that `/` renders the no-household onboarding state, the healthy-service state, and an active-outage state without duplicate navigation. Create only the minimum household, provider, subscription, and outage records needed by each test.

- [ ] **Step 2: Verify the focused tests fail**

Run: `php artisan test tests/Feature/ExampleTest.php tests/Feature/HealthPageTest.php`

Expected: failure because the service-health copy and active-outage summary do not exist yet.

- [ ] **Step 3: Add household-scoped service-health data**

In `Dashboard::render()`, load active outages with `subscription.provider`, order oldest first, and pass a small array containing `active_count`, `primary_outage`, and `all_operational`. Keep all existing queries household-scoped and eager-loaded.

- [ ] **Step 4: Verify the focused tests pass**

Run: `php artisan test tests/Feature/ExampleTest.php tests/Feature/HealthPageTest.php`

Expected: all focused tests pass.

### Task 2: Operational dashboard markup and styles

**Files:**
- Modify: `resources/views/livewire/dashboard.blade.php`
- Modify: `resources/views/livewire/dashboard-empty.blade.php`
- Modify: `resources/css/app.css`
- Modify: `tests/Feature/ResponsiveIndexViewsTest.php`

**Interfaces:**
- Consumes: the presentation data produced by `Dashboard::render()`.
- Produces: an accessible responsive dashboard using `dashboard-*` CSS classes.

- [ ] **Step 1: Add view assertions for the new hierarchy**

Assert that the dashboard contains the service-health heading, four metric cards, recent-outage and claims-attention headings, and the primary header actions. Keep the assertions semantic and avoid coupling them to decorative SVG markup.

- [ ] **Step 2: Verify the view tests fail**

Run: `php artisan test tests/Feature/ResponsiveIndexViewsTest.php`

Expected: failure because the operational layout has not been rendered.

- [ ] **Step 3: Implement the Blade redesign**

Render a compact header, service-health panel, four metric cards, subscription summary, recent-outage list, and claims-attention list. Include clear empty states for no subscriptions, no outages, and no pending claims. Use semantic headings, `aria-hidden="true"` on decorative SVGs, and existing route names.

- [ ] **Step 4: Add responsive CSS**

Extend `resources/css/app.css` with focused `dashboard-*` rules for the health panel, four-to-two-to-one metric grid, two-column operational grid, compact list rows, wrapping actions, status accents, and 320px overflow protection. Reuse existing tokens and controls.

- [ ] **Step 5: Verify focused UI tests and asset compilation**

Run: `php artisan test tests/Feature/ResponsiveIndexViewsTest.php`

Run: `npm run build`

Expected: tests pass and Vite completes successfully.

### Task 3: Release verification

**Files:**
- Verify only; fix the smallest relevant file if a regression is discovered.

**Interfaces:**
- Consumes: completed dashboard component, views, styles, and tests.
- Produces: release evidence for the operational dashboard.

- [ ] **Step 1: Clear compiled views and run formatting**

Run: `php artisan view:clear`

Run: `vendor/bin/pint --test app/Livewire/Dashboard.php tests/Feature/ExampleTest.php tests/Feature/HealthPageTest.php tests/Feature/ResponsiveIndexViewsTest.php`

Expected: compiled views clear and Pint reports no style errors.

- [ ] **Step 2: Run the complete test suite**

Run: `php artisan test`

Expected: all tests pass.

- [ ] **Step 3: Run the production build**

Run: `npm run build`

Expected: Vite production build completes with no errors.

- [ ] **Step 4: Inspect the final diff**

Run: `git diff --check`

Expected: no whitespace errors. Confirm that unrelated working-tree files and the local SQLite database remain untouched.
