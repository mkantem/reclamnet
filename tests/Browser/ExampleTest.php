<?php

use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Laravel\Dusk\Browser;

test('compact interface remains usable across the responsive route matrix', function () {
    $household = Household::query()->orderBy('id')->first();
    $createdHousehold = false;

    if ($household === null) {
        $household = Household::create([
            'name' => 'Dusk viewport household',
            'time_zone' => 'UTC',
        ]);
        $createdHousehold = true;
    }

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

    $setViewport = static function (Browser $browser, int $width): void {
        (new ChromeDevToolsDriver($browser->driver))->execute('Emulation.setDeviceMetricsOverride', [
            'width' => $width,
            'height' => 900,
            'deviceScaleFactor' => 1,
            'mobile' => false,
        ]);
    };

    $routes = [
        'Home' => ['/', 'Connection record', false],
        'Providers index' => ['/providers', 'Providers', true],
        'Providers create' => ['/providers/create', 'Add provider', true],
        'Subscriptions index' => ['/subscriptions', 'Subscriptions', true],
        'Subscriptions create' => ['/subscriptions/create', 'Add subscription', true],
        'Outages index' => ['/outages', 'Outages', true],
        'Outages create' => ['/outages/create', 'Record outage', true],
        'Outage detail' => [route('outages.show', $outage, absolute: false), 'Outage: Dusk viewport fibre', true],
    ];

    try {
        $this->browse(function (Browser $browser) use ($routes, $setViewport, $longNameProvider) {
            foreach ([375, 1280] as $width) {
                $setViewport($browser, $width);

                foreach ($routes as $routeName => [$path, $heading, $usesLivewire]) {
                    $browser->visit($path)
                        ->waitUntil('document.readyState === "complete"')
                        ->waitFor('main.main-content')
                        ->waitFor('nav[aria-label="Main navigation"]')
                        ->assertSeeIn('main.main-content', $heading);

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
                        const tappableControls = [...document.querySelectorAll('button, a.button, .nav-link')]
                            .filter(visible);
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
                            navReachable: visible(nav)
                                && navRect.left >= -0.5
                                && navRect.right <= window.innerWidth + 0.5
                                && navRect.top < window.innerHeight
                                && navRect.bottom > 0
                                && nav.querySelectorAll('a').length === 4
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

                    if ($metrics['minimumControlHeight'] !== null) {
                        expect($metrics['minimumControlHeight'], "$routeName control height at {$width}px")
                            ->toBeGreaterThanOrEqual(39.5)
                            ->and($metrics['minimumControlFontSize'], "$routeName control font size at {$width}px")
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
        });
    } finally {
        $outage->delete();
        $subscription->delete();
        $longNameProvider->delete();
        $provider->delete();

        if ($createdHousehold) {
            $household->delete();
        }
    }
});
