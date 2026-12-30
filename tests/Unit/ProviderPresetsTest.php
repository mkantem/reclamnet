<?php

use App\Domain\Policies\ProviderPolicy;
use Tests\TestCase;

uses(TestCase::class);

it('defines valid community ISP presets that parse with ProviderPolicy', function () {
    $presets = config('provider_presets');

    expect($presets)
        ->toBeArray()
        ->not->toBeEmpty()
        ->toHaveKeys([
            'moov_africa_ml',
            'orange_ml',
            'orange_sn',
            'generic_daily',
            'generic_hourly',
        ]);

    foreach ($presets as $key => $preset) {
        expect($preset)->toBeArray("Preset [{$key}] must be an array.");
        expect($preset['label'] ?? null)
            ->toBeString("Preset [{$key}] must have a string label.")
            ->not->toBeEmpty("Preset [{$key}] label must not be empty.");
        expect($preset['policy'] ?? null)->toBeArray("Preset [{$key}] must define a policy array.");

        $policy = ProviderPolicy::fromArray($preset['policy']);

        expect($policy->toArray())->toBe($preset['policy']);
    }
});
