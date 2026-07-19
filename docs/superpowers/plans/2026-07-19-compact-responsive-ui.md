# Compact Responsive UI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Apply a lightweight, clean utility design to every existing Laravel/Livewire screen with a compact desktop sidebar and mobile-responsive navigation.

**Architecture:** Keep all domain and Livewire behavior unchanged. Define a small semantic component layer in `resources/css/app.css`, apply those classes to Blade views, and use route-aware Blade markup for active navigation. Tailwind remains only the build engine; no UI library, remote font, icon package, or JavaScript menu is added.

**Tech Stack:** Laravel 12, Livewire 3, Blade, Tailwind CSS 4, Vite, Pest.

## Global Constraints

- No new PHP or npm dependency.
- Use a native system font stack and no remote assets.
- Preserve all existing Livewire actions, field bindings, validation messages, routes, and domain behavior.
- No horizontal page scrolling at 320px viewport width.
- Inputs use at least 16px font size on mobile; interactive controls are at least 40px high.
- Keyboard focus remains visible, validation does not rely on color alone, and current navigation uses `aria-current="page"`.
- Desktop uses a compact left sidebar; widths below 768px use a top header with horizontally scrollable navigation.
- Do not add dark mode, charts, animation libraries, a JavaScript menu, or new domain functionality.

---

### Task 1: Build the shared visual system and responsive application shell

**Files:**
- Modify: `resources/css/app.css`
- Modify: `resources/views/components/layouts/app.blade.php`
- Modify: `tests/Feature/HealthPageTest.php`

**Interfaces:**
- Produces semantic classes used by later tasks: `.app-shell`, `.sidebar`, `.brand`, `.nav-list`, `.nav-link`, `.main-content`, `.page`, `.page-header`, `.card`, `.card-grid`, `.button`, `.button-primary`, `.button-secondary`, `.badge`, `.empty-state`, `.form-section`, `.form-grid`, `.field`, `.field-error`, `.timeline`.

- [ ] **Step 1: Write the failing shell test**

```php
it('renders accessible responsive navigation', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Connection record')
        ->assertSee('aria-current="page"', false)
        ->assertSee('class="app-shell"', false);
});
```

- [ ] **Step 2: Run the test and verify RED**

Run: `php artisan test --filter="renders accessible responsive navigation"`

Expected: FAIL because the existing layout has no `app-shell` or `aria-current` markup.

- [ ] **Step 3: Implement the shell and semantic CSS**

Add `@vite(['resources/css/app.css', 'resources/js/app.js'])` to the layout. Render a brand block and route-aware links using `request()->routeIs(...)`; output `aria-current="page"` only for the active destination. Add CSS variables for slate text, gray surfaces, teal primary, borders, radii, and shadow. Implement the classes listed in Interfaces plus visible `:focus-visible`, `prefers-reduced-motion`, the 768px shell switch, and 320px-safe sizing. Use inline SVG marks with `aria-hidden="true"`; do not load external assets.

- [ ] **Step 4: Verify GREEN and build assets**

Run: `php artisan test --filter=HealthPageTest; npm run build`

Expected: health tests pass and Vite compiles without warnings or missing classes.

- [ ] **Step 5: Commit**

```bash
git add resources/css/app.css resources/views/components/layouts/app.blade.php tests/Feature/HealthPageTest.php
git commit -m "feat: add compact responsive application shell"
```

### Task 2: Style the dashboard and resource index pages

**Files:**
- Modify: `resources/views/welcome.blade.php`
- Modify: `resources/views/livewire/providers/index.blade.php`
- Modify: `resources/views/livewire/subscriptions/index.blade.php`
- Modify: `resources/views/livewire/outages/index.blade.php`
- Create: `tests/Feature/ResponsiveIndexViewsTest.php`

**Interfaces:**
- Consumes the Task 1 semantic CSS classes; introduces no PHP interface or data query.

- [ ] **Step 1: Write failing view-structure tests**

```php
it('shows lightweight dashboard actions', function () {
    $this->get(route('home'))
        ->assertSee('Add provider')
        ->assertSee('Add subscription')
        ->assertSee('Record outage');
});

it('uses the shared card grid on provider index', function () {
    $this->get(route('providers.index'))
        ->assertOk()
        ->assertSee('class="card-grid"', false);
});
```

- [ ] **Step 2: Run the tests and verify RED**

Run: `php artisan test tests/Feature/ResponsiveIndexViewsTest.php`

Expected: FAIL because the dashboard actions and shared card-grid markup are absent.

- [ ] **Step 3: Apply consistent dashboard, card, badge, and empty-state markup**

Home gets a short introduction and three quick-action cards, without metrics or queries. Each index gets a `.page-header`, primary create button, `.card-grid`, compact metadata, and clear edit/detail actions. Use textual status badges on outages. Empty states include one sentence and the appropriate creation link. Preserve all loops, model access, route names, and visible functional labels expected by existing tests.

- [ ] **Step 4: Verify pages and asset build**

Run: `php artisan test tests/Feature/ResponsiveIndexViewsTest.php; php artisan test --filter=ProviderManagementTest; php artisan test --filter=OutageDocumentationTest; npm run build`

Expected: all focused tests and the asset build pass.

- [ ] **Step 5: Commit**

```bash
git add resources/views/welcome.blade.php resources/views/livewire/providers/index.blade.php resources/views/livewire/subscriptions/index.blade.php resources/views/livewire/outages/index.blade.php tests/Feature/ResponsiveIndexViewsTest.php
git commit -m "feat: style dashboard and resource lists"
```

### Task 3: Style forms and the outage evidence workspace

**Files:**
- Modify: `resources/views/livewire/providers/provider-form.blade.php`
- Modify: `resources/views/livewire/subscriptions/subscription-form.blade.php`
- Modify: `resources/views/livewire/outages/outage-form.blade.php`
- Modify: `resources/views/livewire/outages/show.blade.php`
- Create: `tests/Feature/ResponsiveFormViewsTest.php`

**Interfaces:**
- Consumes Task 1 classes and existing Livewire property/action names unchanged.

- [ ] **Step 1: Write failing form-structure tests**

```php
it('groups the provider form into responsive sections', function () {
    $this->get(route('providers.create'))
        ->assertOk()
        ->assertSee('class="form-section"', false)
        ->assertSee('class="form-grid"', false);
});

it('presents the outage timeline as a workspace card', function () {
    $household = \App\Models\Household::create(['name' => 'Home', 'time_zone' => 'UTC']);
    $provider = \App\Models\Provider::create([
        'household_id' => $household->id, 'name' => 'TestNet',
        'country_code' => 'ML', 'policy' => [],
    ]);
    $subscription = \App\Models\Subscription::create([
        'household_id' => $household->id, 'provider_id' => $provider->id,
        'name' => 'Home fibre', 'monthly_price_minor' => 15000,
        'currency' => 'XOF', 'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1, 'time_zone' => 'UTC',
    ]);
    $outage = \App\Models\Outage::create([
        'subscription_id' => $subscription->id, 'started_at' => now(),
        'status' => 'open', 'source' => 'manual',
    ]);

    $this->get(route('outages.show', $outage))
        ->assertOk()
        ->assertSee('Audit timeline')
        ->assertSee('class="timeline"', false);
});
```

- [ ] **Step 2: Run the tests and verify RED**

Run: `php artisan test tests/Feature/ResponsiveFormViewsTest.php`

Expected: FAIL because the shared form and timeline classes are absent.

- [ ] **Step 3: Apply the responsive form and workspace patterns**

Wrap every label/control/error group in `.field`; use `.form-grid` for short inputs and full-width classes for textareas or complex policy controls. Group provider details and compensation rules into separate `.form-section` cards. Keep every existing `wire:model`, `wire:submit`, input type, accepted MIME type, and error directive. On outage detail, use a summary/status card and separate restoration, follow-up, evidence, and timeline cards. Add `wire:loading.attr="disabled"` only to submit buttons and concise `wire:loading` text without changing server behavior.

- [ ] **Step 4: Run full verification**

Run: `php artisan test tests/Feature/ResponsiveFormViewsTest.php; php artisan test; npm run build; vendor/bin/pint --test`

Expected: all tests pass, Vite builds, and Pint reports clean PHP/test formatting.

- [ ] **Step 5: Manual responsive smoke test**

Run: `php artisan serve`

At 375px and 1280px, inspect Home, Providers, Subscriptions, Outages, each create form, and one outage detail page. Expected: no horizontal page scroll, navigation remains reachable, controls are readable/tappable, validation errors remain visible, and no Livewire action changes behavior.

- [ ] **Step 6: Commit**

```bash
git add resources/views/livewire/providers/provider-form.blade.php resources/views/livewire/subscriptions/subscription-form.blade.php resources/views/livewire/outages/outage-form.blade.php resources/views/livewire/outages/show.blade.php tests/Feature/ResponsiveFormViewsTest.php
git commit -m "feat: style responsive forms and outage workspace"
```
