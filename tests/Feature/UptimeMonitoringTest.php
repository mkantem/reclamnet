<?php

use App\Domain\Monitoring\UptimeMonitorService;
use App\Livewire\Subscriptions\SubscriptionForm;
use App\Models\Household;
use App\Models\MonitorCheck;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use App\Support\MonitorUrlValidator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('blocks loopback, private, metadata, and invalid monitor URLs while allowing public URLs', function (string $url, bool $expected) {
    $resolver = static fn (string $host): array => match ($host) {
        'public.example.com' => ['93.184.216.34'],
        'rebind.example.com' => ['93.184.216.34', '10.0.0.5'],
        default => [],
    };

    expect(MonitorUrlValidator::isSafePublicUrl($url, $resolver))->toBe($expected);
})->with([
    'public https domain' => ['https://public.example.com/health', true],
    'public ip' => ['https://1.1.1.1/health', true],
    'localhost' => ['http://localhost:8000', false],
    'loopback ipv4' => ['http://127.0.0.1/admin', false],
    'loopback ipv6' => ['http://[::1]/', false],
    'private 10/8' => ['http://10.0.0.1/', false],
    'private 192.168' => ['http://192.168.1.1/', false],
    'cloud metadata' => ['http://169.254.169.254/latest/meta-data/', false],
    'dns rebinding private ip' => ['https://rebind.example.com/', false],
    'file scheme' => ['file:///etc/passwd', false],
    'embedded credentials' => ['https://user:pass@public.example.com/', false],
]);

it('rejects saving a private monitor URL in SubscriptionForm', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $household = Household::create(['user_id' => $user->id, 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov',
        'country_code' => 'ML',
        'policy' => [],
    ]);

    Livewire::test(SubscriptionForm::class)
        ->set('providerId', (string) $provider->id)
        ->set('name', 'Fibre')
        ->set('accountReference', 'ACC-1')
        ->set('monthlyPriceMinor', '15000')
        ->set('currency', 'XOF')
        ->set('monitorEnabled', true)
        ->set('monitorUrl', 'http://127.0.0.1:8000/up')
        ->call('save')
        ->assertHasErrors('monitorUrl');
});

it('opens an automated outage after two consecutive failures and auto-restores when recovered', function () {
    $user = User::factory()->create();
    $household = Household::create(['user_id' => $user->id, 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov',
        'country_code' => 'ML',
        'policy' => [],
    ]);
    $subscription = Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Fibre',
        'account_reference' => 'ACC-MON',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
        'monitor_enabled' => true,
        'monitor_url' => 'https://1.1.1.1/status',
    ]);

    Http::fake([
        'https://1.1.1.1/status' => Http::sequence()
            ->push('Down', 503)
            ->push('Still down', 503)
            ->push('OK', 200),
    ]);

    $service = app(UptimeMonitorService::class);

    // 1st failure: records failed check, does not open outage yet
    $service->checkSubscription($subscription, CarbonImmutable::parse('2026-07-10 10:00:00 UTC'));
    expect(MonitorCheck::count())->toBe(1)
        ->and(Outage::count())->toBe(0);

    // 2nd consecutive failure: opens monitor outage starting at first failure
    $service->checkSubscription($subscription, CarbonImmutable::parse('2026-07-10 10:05:00 UTC'));
    $outage = Outage::sole();
    expect($outage->source)->toBe('monitor')
        ->and($outage->status)->toBe('open')
        ->and($outage->started_at->format('Y-m-d H:i'))->toBe('2026-07-10 10:00');

    // Recovery check: auto-restores monitor outage
    $service->checkSubscription($subscription, CarbonImmutable::parse('2026-07-10 10:30:00 UTC'));
    expect($outage->refresh()->status)->toBe('restored')
        ->and($outage->restored_at->format('Y-m-d H:i'))->toBe('2026-07-10 10:30');
});

it('runs monitor:check artisan command without calling unsafe URLs', function () {
    $user = User::factory()->create();
    $household = Household::create(['user_id' => $user->id, 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov',
        'country_code' => 'ML',
        'policy' => [],
    ]);
    Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Unsafe Fibre',
        'account_reference' => 'ACC-SSRF',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
        'active' => true,
        'monitor_enabled' => true,
        'monitor_url' => 'http://169.254.169.254/latest/meta-data/',
    ]);

    Http::fake();

    $this->artisan('monitor:check')->assertSuccessful();

    Http::assertNothingSent();
    expect(MonitorCheck::sole()->error)->toContain('Blocked unsafe');
});
