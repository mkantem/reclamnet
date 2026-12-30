<?php

use App\Livewire\Outages\OutageForm;
use App\Models\Household;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('shows the application home page', function () {
    $this->get(route('home'))->assertOk()->assertSee('Set up outage tracking');
});

it('renders accessible responsive navigation', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Set up outage tracking')
        ->assertSee('aria-current="page"', false)
        ->assertSee('class="app-shell"', false);
});

it('shows a healthy operational overview for an active subscription', function () {
    $household = Household::create(['user_id' => auth()->id(), 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov Africa',
        'country_code' => 'ML',
        'policy' => [],
    ]);
    $subscription = Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Home Fibre',
        'account_reference' => 'FIBRE-1',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'calendar_month',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
    ]);

    $dollarSubscription = $subscription->replicate()->fill(['currency' => 'USD', 'monthly_price_minor' => 1999]);
    $dollarSubscription->save();

    foreach ([[$subscription, 1500], [$dollarSubscription, 1250]] as [$service, $amount]) {
        $service->claims()->create([
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'status' => 'submitted',
            'requested_minor' => $amount,
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('All services operational')
        ->assertSee('Active subscriptions')
        ->assertSee('Outages in 30 days')
        ->assertSee('Downtime in 30 days')
        ->assertSee('Claim value')
        ->assertSee('15,000 XOF')
        ->assertSee('19.99 USD')
        ->assertSee('1,500 XOF pending')
        ->assertSee('12.50 USD pending');
});

it('surfaces an active outage in the service health panel', function () {
    $household = Household::create(['user_id' => auth()->id(), 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov Africa',
        'country_code' => 'ML',
        'policy' => [],
    ]);
    $subscription = Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Home Fibre',
        'account_reference' => 'FIBRE-1',
        'monthly_price_minor' => 3000000,
        'currency' => 'XOF',
        'billing_cycle' => 'calendar_month',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
    ]);
    Livewire::test(OutageForm::class)
        ->set('subscriptionId', (string) $subscription->id)
        ->set('startedAt', now()->subHours(3)->format('Y-m-d\TH:i'))
        ->call('save')
        ->assertHasNoErrors();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Service interruption in progress')
        ->assertSee('Home Fibre')
        ->assertSee('Moov Africa')
        ->assertSee('View active outage');
});

it('prioritizes subscription setup when no service is configured', function () {
    dashboardTestProvider();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Add your first subscription')
        ->assertDontSee('All services operational')
        ->assertDontSee('Record outage');
});

it('counts new incidents and clips restored downtime to the last 30 days', function () {
    $this->travelTo(now()->startOfDay());
    $subscription = dashboardTestSubscription(dashboardTestProvider());

    foreach ([[31, 29], [32, 31], [1, null]] as [$daysSinceStart, $daysSinceRestoration]) {
        $subscription->outages()->create([
            'started_at' => now()->subDays($daysSinceStart),
            'restored_at' => $daysSinceRestoration === null ? null : now()->subDays($daysSinceRestoration),
            'status' => $daysSinceRestoration === null ? 'open' : 'restored',
            'source' => 'manual',
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Outages in 30 days', '<dd>1</dd>', 'Downtime in 30 days', '<dd>1 <small>day</small></dd>'], false);
});

it('sums pending and partially approved claims by normalized currency without rounding', function () {
    $provider = dashboardTestProvider();
    $subscription = dashboardTestSubscription($provider, 'xof');
    $otherSubscription = dashboardTestSubscription($provider, 'XOF');

    foreach ([
        [$subscription, 'pending', PHP_INT_MAX, null],
        [$otherSubscription, 'requested', 2, null],
        [$otherSubscription, 'partially_approved', 1000, 500],
        [$otherSubscription, 'rejected', 8000, null],
    ] as [$service, $status, $requested, $approved]) {
        $service->claims()->create([
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'status' => $status,
            'requested_minor' => $requested,
            'approved_minor' => $approved,
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Pending')
        ->assertSee('500 XOF approved')
        ->assertSee('9,223,372,036,854,775,809 XOF pending')
        ->assertSee('9,223,372,036,854,776,309 XOF');
});

it('distinguishes an unknown pending claim amount from a recorded zero', function () {
    $provider = dashboardTestProvider();
    $subscription = dashboardTestSubscription($provider, 'USD');

    $claim = $subscription->claims()->create([
        'period_start' => now()->startOfMonth(),
        'period_end' => now()->endOfMonth(),
        'status' => 'submitted',
        'requested_minor' => null,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Amount not yet set')
        ->assertDontSee('0.00 USD pending');

    $claim->update(['requested_minor' => 0]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('0.00 USD pending')
        ->assertDontSee('Amount not yet set');
});

it('shows only dashboard records whose subscription and provider belong to the current household', function () {
    $currentProvider = dashboardTestProvider();
    dashboardTestSubscription($currentProvider);
    $otherProvider = dashboardTestProvider('Other household provider', otherUser: true);
    $otherSubscription = dashboardTestSubscription($otherProvider);
    $otherSubscription->update(['name' => 'Other household service']);
    $mismatchedSubscription = dashboardTestSubscription($otherProvider, 'USD');
    $mismatchedSubscription->update([
        'household_id' => $currentProvider->household_id,
        'name' => 'Mismatched service',
    ]);

    foreach ([$otherSubscription, $mismatchedSubscription] as $subscription) {
        $subscription->outages()->create([
            'started_at' => now()->subHour(),
            'status' => 'open',
            'source' => 'manual',
        ]);
        $subscription->outages()->create([
            'started_at' => now()->subHours(3),
            'restored_at' => now()->subHours(2),
            'status' => 'restored',
            'source' => 'manual',
        ]);
        $subscription->claims()->create([
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'status' => 'pending',
            'requested_minor' => 17500,
        ]);
    }

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('All services operational')
        ->assertSee('No claims recorded')
        ->assertSeeInOrder(['Outages in 30 days', '<dd>0</dd>', 'Downtime in 30 days', '<dd>0 <small>days</small></dd>'], false)
        ->assertDontSee('Other household provider')
        ->assertDontSee('Other household service')
        ->assertDontSee('Mismatched service');
});

function dashboardTestProvider(string $name = 'Dashboard test provider', bool $otherUser = false): Provider
{
    $household = Household::create([
        'user_id' => $otherUser ? User::factory()->create()->id : auth()->id(),
        'name' => 'Test Household',
        'time_zone' => 'UTC',
    ]);

    return Provider::create([
        'household_id' => $household->id,
        'name' => $name,
        'country_code' => 'ML',
        'policy' => [],
    ]);
}

function dashboardTestSubscription(Provider $provider, string $currency = 'XOF'): Subscription
{
    return Subscription::create([
        'household_id' => $provider->household_id,
        'provider_id' => $provider->id,
        'name' => 'Test fibre '.$currency,
        'account_reference' => 'ACCOUNT-'.$currency,
        'monthly_price_minor' => 15000,
        'currency' => $currency,
        'billing_cycle' => 'calendar_month',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
    ]);
}

it('marks exactly one resource navigation link as current', function () {
    $response = $this->get(route('providers.create'));

    $response->assertOk();

    expect($response->getContent())
        ->toMatch('/<a class="nav-link" href="[^\"]*providers"\s+aria-current="page"\s*>\s*<svg[^>]*>.*?<\/svg>\s*<span>Providers<\/span>/s')
        ->and(substr_count($response->getContent(), 'aria-current="page"'))->toBe(1);
});

it('uses accessible focus and muted colors', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    $hexVariable = function (string $name) use ($css): string {
        preg_match('/'.preg_quote($name, '/').':\s*(#[0-9a-f]{6})/i', $css, $matches);

        return $matches[1] ?? '';
    };

    $contrast = function (string $foreground, string $background): float {
        $luminance = function (string $hex): float {
            $channels = array_map(
                fn (string $channel): float => hexdec($channel) / 255,
                str_split(ltrim($hex, '#'), 2),
            );
            $channels = array_map(
                fn (float $channel): float => $channel <= 0.04045
                    ? $channel / 12.92
                    : (($channel + 0.055) / 1.055) ** 2.4,
                $channels,
            );

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };

        $lighter = max($luminance($foreground), $luminance($background));
        $darker = min($luminance($foreground), $luminance($background));

        return ($lighter + 0.05) / ($darker + 0.05);
    };

    $focus = $hexVariable('--color-focus');
    $muted = $hexVariable('--color-muted');
    $surface = $hexVariable('--color-surface');
    $background = $hexVariable('--color-background');

    expect($css)->toContain('outline: 3px solid var(--color-focus);')
        ->and($contrast($focus, $surface))->toBeGreaterThanOrEqual(3)
        ->and($contrast($focus, $background))->toBeGreaterThanOrEqual(3)
        ->and($contrast($muted, $surface))->toBeGreaterThanOrEqual(4.5)
        ->and($contrast($muted, $background))->toBeGreaterThanOrEqual(4.5);

    preg_match("/:root\[data-theme='dark'\]\s*\{([^}]*)\}/s", $css, $darkBlock);
    $darkCss = $darkBlock[1] ?? '';

    $darkHexVariable = function (string $name) use ($darkCss): string {
        preg_match('/'.preg_quote($name, '/').':\s*(#[0-9a-f]{6})/i', $darkCss, $matches);

        return $matches[1] ?? '';
    };

    $darkFocus = $darkHexVariable('--color-focus');
    $darkMuted = $darkHexVariable('--color-muted');
    $darkSurface = $darkHexVariable('--color-surface');
    $darkBackground = $darkHexVariable('--color-background');
    $darkText = $darkHexVariable('--color-text');
    $darkPrimary = $darkHexVariable('--color-primary');
    $darkOnPrimary = $darkHexVariable('--color-on-primary');
    $darkPrimaryText = $darkHexVariable('--color-primary-text');
    $darkDanger = $darkHexVariable('--color-danger');

    expect($darkCss)->not->toBeEmpty()
        ->and($contrast($darkFocus, $darkSurface))->toBeGreaterThanOrEqual(3)
        ->and($contrast($darkFocus, $darkBackground))->toBeGreaterThanOrEqual(3)
        ->and($contrast($darkMuted, $darkSurface))->toBeGreaterThanOrEqual(4.5)
        ->and($contrast($darkMuted, $darkBackground))->toBeGreaterThanOrEqual(4.5)
        ->and($contrast($darkText, $darkSurface))->toBeGreaterThanOrEqual(4.5)
        ->and($contrast($darkText, $darkBackground))->toBeGreaterThanOrEqual(4.5)
        ->and($contrast($darkOnPrimary, $darkPrimary))->toBeGreaterThanOrEqual(4.5)
        ->and($contrast($darkPrimaryText, $darkSurface))->toBeGreaterThanOrEqual(4.5)
        ->and($contrast($darkDanger, $darkSurface))->toBeGreaterThanOrEqual(4.5);
});

it('allows long headings and action labels to wrap', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toMatch('/\.main-content\s*\{[^}]*overflow-wrap:\s*anywhere;/s')
        ->toMatch('/\.page-header\s*>\s*\*\s*\{[^}]*min-width:\s*0;/s')
        ->toMatch('/\.button\s*\{[^}]*max-width:\s*100%;/s')
        ->and(substr_count($css, 'min-width: 20rem;'))->toBe(0);
});

it('gives checkbox and radio labels a compact accessible target', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toMatch(
        "/label:has\\(> input\\[type='checkbox'\\]\\),\\s*label:has\\(> input\\[type='radio'\\]\\)\\s*\\{[^}]*min-height: 2\\.5rem;/s",
    );
});
