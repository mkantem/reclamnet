<?php

use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Laravel\Dusk\Browser;

test('compact interface remains usable across the responsive route matrix', function () {
    $user = User::factory()->create([
        'email' => 'dusk-viewport@example.com',
        'password' => 'password123',
    ]);
    $household = Household::create([
        'user_id' => $user->id,
        'name' => 'Dusk viewport household',
        'time_zone' => 'UTC',
    ]);

    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Dusk viewport provider',
        'country_code' => 'ML',
        'policy' => [],
    ]);
    $longNameProvider = Provider::create([
        'household_id' => $household->id,
        'name' => str_repeat('W', 255),
        'country_code' => 'ML',
        'policy' => [],
    ]);
    $subscription = Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Dusk viewport fibre',
        'account_reference' => 'DUSK-VIEWPORT-001',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
        'monitor_enabled' => false,
    ]);
    $outage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-19 08:00:00',
        'status' => 'open',
        'source' => 'manual',
        'classification' => 'Dusk viewport fixture',
        'notes' => 'Deterministic responsive smoke fixture.',
    ]);
    $createdOutageId = null;
    $submittedOutageNotes = 'Dusk datetime-local form submission.';

    $setViewport = static function (Browser $browser, int $width): void {
        (new ChromeDevToolsDriver($browser->driver))->execute('Emulation.setDeviceMetricsOverride', [
            'width' => $width,
            'height' => 900,
            'deviceScaleFactor' => 1,
            'mobile' => false,
        ]);
    };

    $routes = [
        'Home' => ['/', 'Dashboard', true],
        'Providers index' => ['/providers', 'Providers', true],
        'Providers create' => ['/providers/create', 'Add provider', true],
        'Subscriptions index' => ['/subscriptions', 'Subscriptions', true],
        'Subscriptions create' => ['/subscriptions/create', 'Add subscription', true],
        'Outages index' => ['/outages', 'Outages', true],
        'Outages create' => ['/outages/create', 'Record outage', true],
        'Outage detail' => [route('outages.show', $outage, absolute: false), 'Outage: Dusk viewport fibre', true],
        'Claims index' => ['/claims', 'Claims & reclamations', true],
        'Claims create' => ['/claims/create', 'New reclamation claim', true],
    ];

    try {
        $this->browse(function (Browser $browser) use ($user, $routes, $setViewport, $longNameProvider, $subscription, $submittedOutageNotes, &$createdOutageId) {
            $browser->loginAs($user);

            foreach ([320, 375, 768, 1024, 1280] as $width) {
                $setViewport($browser, $width);

                foreach ($routes as $routeName => [$path, $heading, $usesLivewire]) {
                    $browser->visit($path)
                        ->waitUntil('document.readyState === "complete"')
                        ->waitFor('main.main-content')
                        ->waitFor('nav[aria-label="Main navigation"]')
                        ->assertSeeIn('main.main-content', $heading);

                    if ($routeName === 'Home') {
                        $browser->assertSeeIn('main.main-content', 'Service interruption in progress');
                        expect($browser->script('return document.querySelectorAll("aside.sidebar").length;')[0])
                            ->toBe(1);
                    }

                    if ($usesLivewire) {
                        $browser->waitUntil('window.Livewire !== undefined');
                    }

                    $metrics = $browser->script(<<<'JS'
                        const visible = (element) => {
                            const style = getComputedStyle(element);
                            const rect = element.getBoundingClientRect();

                            return style.display !== 'none'
                                && style.visibility !== 'hidden'
                                && rect.width > 0
                                && rect.height > 0;
                        };
                        const main = document.querySelector('main.main-content');
                        const nav = document.querySelector('nav[aria-label="Main navigation"]');
                        const navRect = nav.getBoundingClientRect();
                        const tappableControls = [...document.querySelectorAll('button, a.button, .nav-link, .dashboard-page a[href]')]
                            .filter(visible);
                        const dashboardPanels = [...document.querySelectorAll('.dashboard-content-grid > section')];
                        const panelsStacked = dashboardPanels.length === 2
                            && dashboardPanels[1].getBoundingClientRect().top >= dashboardPanels[0].getBoundingClientRect().bottom;
                        const formControls = [...document.querySelectorAll('input:not([type="checkbox"]):not([type="radio"]), select, textarea')]
                            .filter(visible);
                        const choiceLabels = [...document.querySelectorAll('input[type="checkbox"], input[type="radio"]')]
                            .filter(visible)
                            .map((control) => control.closest('label'))
                            .filter(Boolean);

                        return {
                            viewportWidth: window.innerWidth,
                            documentWidth: document.documentElement.scrollWidth,
                            bodyWidth: document.body.scrollWidth,
                            mainPresent: visible(main) && main.textContent.trim().length > 0,
                            panelsStacked,
                            navReachable: visible(nav)
                                && navRect.left >= -0.5
                                && navRect.right <= window.innerWidth + 0.5
                                && navRect.top < window.innerHeight
                                && navRect.bottom > 0
                                && nav.querySelectorAll('a').length === 5
                                && nav.querySelectorAll('a[aria-current="page"]').length === 1,
                            minimumTapHeight: Math.min(
                                ...tappableControls.map((control) => control.getBoundingClientRect().height),
                                ...choiceLabels.map((label) => label.getBoundingClientRect().height),
                            ),
                            minimumControlHeight: formControls.length === 0
                                ? null
                                : Math.min(...formControls.map((control) => control.getBoundingClientRect().height)),
                            minimumControlFontSize: formControls.length === 0
                                ? null
                                : Math.min(...formControls.map((control) => parseFloat(getComputedStyle(control).fontSize))),
                        };
                    JS)[0];

                    expect($metrics['viewportWidth'], "$routeName viewport width")->toBe($width)
                        ->and($metrics['documentWidth'], "$routeName document width at {$width}px")->toBeLessThanOrEqual($width)
                        ->and($metrics['bodyWidth'], "$routeName body width at {$width}px")->toBeLessThanOrEqual($width)
                        ->and($metrics['mainPresent'], "$routeName main content at {$width}px")->toBeTrue()
                        ->and($metrics['navReachable'], "$routeName navigation at {$width}px")->toBeTrue()
                        ->and($metrics['minimumTapHeight'], "$routeName tap height at {$width}px")->toBeGreaterThanOrEqual(39.5);

                    if ($routeName === 'Home') {
                        expect($metrics['panelsStacked'], "Dashboard panels stacked at {$width}px")->toBe($width < 1120);
                    }

                    if ($metrics['minimumControlHeight'] !== null) {
                        expect($metrics['minimumControlHeight'], "$routeName control height at {$width}px")
                            ->toBeGreaterThanOrEqual(39.5)
                            ->and($metrics['minimumControlFontSize'], "$routeName control font size at {$width}px")
                            ->toBeGreaterThanOrEqual(16);
                    }

                    if ($routeName === 'Outages create') {
                        $browser->assertVisible('#started-at')
                            ->assertVisible('#reported-at')
                            ->assertVisible('#restored-at');

                        $datetimeMetrics = $browser->script(<<<'JS'
                            const controls = [...document.querySelectorAll('input[type="datetime-local"]')];

                            return {
                                count: controls.length,
                                minimumFontSize: Math.min(
                                    ...controls.map((control) => parseFloat(getComputedStyle(control).fontSize)),
                                ),
                            };
                        JS)[0];

                        expect($datetimeMetrics['count'], "Outages create datetime controls at {$width}px")->toBe(3)
                            ->and($datetimeMetrics['minimumFontSize'], "Outages create datetime font size at {$width}px")
                            ->toBeGreaterThanOrEqual(16);
                    }
                }
            }

            $setViewport($browser, 320);
            $browser->visit('/providers')
                ->waitUntil('document.readyState === "complete"')
                ->waitFor('main.main-content')
                ->assertSee($longNameProvider->name);

            $longTokenMetrics = $browser->script(<<<'JS'
                const heading = [...document.querySelectorAll('.card h2')]
                    .find((element) => element.textContent.trim().length === 255
                        && /^W+$/.test(element.textContent.trim()));
                const card = heading.closest('.card');
                const cardRect = card.getBoundingClientRect();
                const headingRect = heading.getBoundingClientRect();

                return {
                    viewportWidth: window.innerWidth,
                    documentWidth: document.documentElement.scrollWidth,
                    bodyWidth: document.body.scrollWidth,
                    cardRight: cardRect.right,
                    headingRight: headingRect.right,
                };
            JS)[0];

            expect($longTokenMetrics['viewportWidth'])->toBe(320)
                ->and($longTokenMetrics['documentWidth'])->toBeLessThanOrEqual(320)
                ->and($longTokenMetrics['bodyWidth'])->toBeLessThanOrEqual(320)
                ->and($longTokenMetrics['cardRight'])->toBeLessThanOrEqual(320.5)
                ->and($longTokenMetrics['headingRight'])->toBeLessThanOrEqual(320.5);

            $setViewport($browser, 375);
            $browser->visit('/outages/create')
                ->waitUntil('document.readyState === "complete"')
                ->waitUntil('window.Livewire !== undefined')
                ->select('select[wire\\:model="subscriptionId"]', (string) $subscription->id)
                ->select('#classification', 'provider_network')
                ->type('textarea[wire\\:model="notes"]', $submittedOutageNotes);

            $browser->script(<<<'JS'
                for (const [selector, value] of Object.entries({
                    '#started-at': '2026-07-19T09:15',
                    '#reported-at': '2026-07-19T09:30',
                    '#restored-at': '2026-07-19T11:45',
                })) {
                    const control = document.querySelector(selector);
                    control.value = value;
                    control.dispatchEvent(new Event('input', { bubbles: true }));
                    control.dispatchEvent(new Event('change', { bubbles: true }));
                }
            JS);

            $browser->assertInputValue('#started-at', '2026-07-19T09:15')
                ->assertInputValue('#reported-at', '2026-07-19T09:30')
                ->assertInputValue('#restored-at', '2026-07-19T11:45')
                ->press('Save outage')
                ->waitUntil('window.location.pathname !== "/outages/create"')
                ->waitFor('main.main-content')
                ->assertSeeIn('main.main-content', 'Outage: Dusk viewport fibre')
                ->assertSeeIn('main.main-content', '2026-07-19 09:15')
                ->assertDontSee('does not match the format');

            $savedPath = $browser->script('return window.location.pathname;')[0];
            expect($savedPath)->toMatch('#^/outages/\\d+$#');
            $createdOutageId = (int) basename($savedPath);

            $setViewport($browser, 1280);
            $browser->visit('/')
                ->waitUntil('document.readyState === "complete"')
                ->waitFor('[data-theme-toggle]');

            $browser->script('localStorage.removeItem("theme"); document.documentElement.dataset.theme = "light";');
            $browser->refresh()
                ->waitUntil('document.readyState === "complete"')
                ->waitFor('[data-theme-toggle]');

            $browser->click('[data-theme-toggle]');

            expect($browser->script('return [document.documentElement.dataset.theme, localStorage.getItem("theme"), document.querySelector("[data-theme-toggle]").getAttribute("aria-checked")];')[0])
                ->toBe(['dark', 'dark', 'true']);

            $browser->visit('/providers')
                ->waitUntil('document.readyState === "complete"')
                ->waitFor('[data-theme-toggle]');

            expect($browser->script('return [document.documentElement.dataset.theme, document.querySelector("[data-theme-toggle]").getAttribute("aria-checked")];')[0])
                ->toBe(['dark', 'true']);

            $browser->click('[data-theme-toggle]');

            expect($browser->script('return [document.documentElement.dataset.theme, localStorage.getItem("theme"), document.querySelector("[data-theme-toggle]").getAttribute("aria-checked")];')[0])
                ->toBe(['light', 'light', 'false']);
        });

        $submittedOutage = Outage::query()->findOrFail($createdOutageId);
        expect($submittedOutage->classification)->toBe('provider_network')
            ->and($submittedOutage->started_at->format('Y-m-d\\TH:i'))->toBe('2026-07-19T09:15')
            ->and($submittedOutage->reported_at?->format('Y-m-d\\TH:i'))->toBe('2026-07-19T09:30')
            ->and($submittedOutage->restored_at?->format('Y-m-d\\TH:i'))->toBe('2026-07-19T11:45');
    } finally {
        Outage::query()
            ->where('subscription_id', $subscription->id)
            ->where('notes', $submittedOutageNotes)
            ->delete();
        $outage->delete();
        $subscription->delete();
        $longNameProvider->delete();
        $provider->delete();
        $household->delete();
        $user->delete();
    }
});
