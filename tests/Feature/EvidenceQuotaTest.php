<?php

use App\Livewire\Outages\Show;
use App\Models\Evidence;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use App\Services\CurrentHousehold;
use App\Services\EvidenceQuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function createQuotaOutage(?User $user = null): Outage
{
    $owner = $user ?? auth()->user();

    $household = Household::create([
        'user_id' => $owner->id,
        'name' => 'Quota Home',
        'time_zone' => 'UTC',
    ]);

    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'QuotaNet',
        'country_code' => 'ML',
        'policy' => [],
    ]);

    $subscription = Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Quota Fibre',
        'account_reference' => 'QUOTA-1',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);

    return Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-03 08:00',
        'status' => 'open',
        'source' => 'manual',
    ]);
}

it('rejects uploads exceeding quota without writing files or database rows', function () {
    Storage::fake('evidence');
    config(['reclamnet.evidence_storage_quota_mb' => 1]);

    $outage = createQuotaOutage();

    Livewire::test(Show::class, ['outage' => $outage])
        ->set('evidenceFile', UploadedFile::fake()->create('too-large.png', 1500, 'image/png'))
        ->call('addEvidence')
        ->assertHasErrors(['evidenceFile'])
        ->assertSee('Storage quota exceeded. You have 1 MB remaining of your 1 MB limit.');

    expect(Storage::disk('evidence')->allFiles())->toBe([])
        ->and(Evidence::query()->count())->toBe(0);
});

it('frees quota when existing evidence is deleted so a subsequent upload succeeds', function () {
    Storage::fake('evidence');
    config(['reclamnet.evidence_storage_quota_mb' => 1]);

    $outage = createQuotaOutage();

    $component = Livewire::test(Show::class, ['outage' => $outage])
        ->set('evidenceFile', UploadedFile::fake()->create('first.png', 800, 'image/png'))
        ->call('addEvidence')
        ->assertHasNoErrors();

    $first = Evidence::query()->firstOrFail();

    $component
        ->set('evidenceFile', UploadedFile::fake()->create('second.png', 500, 'image/png'))
        ->call('addEvidence')
        ->assertHasErrors(['evidenceFile']);

    expect(Evidence::query()->count())->toBe(1)
        ->and(Storage::disk('evidence')->allFiles())->toHaveCount(1);

    $component
        ->call('deleteEvidence', $first->id)
        ->assertHasNoErrors()
        ->set('evidenceFile', UploadedFile::fake()->create('second.png', 500, 'image/png'))
        ->call('addEvidence')
        ->assertHasNoErrors();

    $second = Evidence::query()->firstOrFail();

    expect(Evidence::query()->count())->toBe(1)
        ->and($second->original_name)->toBe('second.png')
        ->and(Storage::disk('evidence')->allFiles())->toHaveCount(1);
    Storage::disk('evidence')->assertMissing($first->stored_name);
    Storage::disk('evidence')->assertExists($second->stored_name);
});

it('allows uploads with no quota cap when configured quota is zero', function () {
    Storage::fake('evidence');
    config(['reclamnet.evidence_storage_quota_mb' => 0]);

    $outage = createQuotaOutage();

    Livewire::test(Show::class, ['outage' => $outage])
        ->set('evidenceFile', UploadedFile::fake()->create('big.png', 2048, 'image/png'))
        ->call('addEvidence')
        ->assertHasNoErrors()
        ->assertSee('Used: 2 MB')
        ->assertDontSeeHtml('class="storage-meter-bar"');

    $evidence = Evidence::query()->firstOrFail();

    expect(Evidence::query()->count())->toBe(1)
        ->and($evidence->original_name)->toBe('big.png');
    Storage::disk('evidence')->assertExists($evidence->stored_name);
});

it('isolates storage quota calculations per household and formats usage summaries', function () {
    config(['reclamnet.evidence_storage_quota_mb' => 2]);

    $otherUser = User::factory()->create();
    $otherOutage = createQuotaOutage($otherUser);
    Evidence::create([
        'outage_id' => $otherOutage->id,
        'original_name' => 'other.png',
        'stored_name' => 'outage-evidence/other.png',
        'mime_type' => 'image/png',
        'size_bytes' => 2 * 1024 * 1024,
        'captured_at' => now(),
    ]);

    $ownOutage = createQuotaOutage();
    $quota = app(EvidenceQuotaService::class);
    $household = app(CurrentHousehold::class);

    expect($quota->summary($household))->toBe([
        'used_bytes' => 0,
        'limit_bytes' => 2 * 1024 * 1024,
        'remaining_bytes' => 2 * 1024 * 1024,
        'percent' => 0,
    ]);

    expect($quota->formatBytes(0))->toBe('0 B')
        ->and($quota->formatBytes(512))->toBe('512 B')
        ->and($quota->formatBytes(1024))->toBe('1 KB')
        ->and($quota->formatBytes(1536))->toBe('1.5 KB')
        ->and($quota->formatBytes(50 * 1024 * 1024))->toBe('50 MB')
        ->and($quota->formatBytes(13002342))->toBe('12.4 MB')
        ->and($quota->formatBytes(1024 * 1024 * 1024))->toBe('1 GB');

    Storage::fake('evidence');

    Livewire::test(Show::class, ['outage' => $ownOutage])
        ->set('evidenceFile', UploadedFile::fake()->create('mine.png', 1024, 'image/png'))
        ->call('addEvidence')
        ->assertHasNoErrors()
        ->assertSee('1 MB / 2 MB');
});

it('cleans up the stored file if saving the evidence database record fails', function () {
    Storage::fake('evidence');
    config(['reclamnet.evidence_storage_quota_mb' => 5]);

    $outage = createQuotaOutage();

    Evidence::creating(function (): void {
        throw new RuntimeException('Simulated database insert failure.');
    });

    try {
        expect(fn () => Livewire::test(Show::class, ['outage' => $outage])
            ->set('evidenceFile', UploadedFile::fake()->create('orphan.png', 100, 'image/png'))
            ->call('addEvidence'))
            ->toThrow(RuntimeException::class, 'Simulated database insert failure.');
    } finally {
        Evidence::flushEventListeners();
    }

    expect(Storage::disk('evidence')->allFiles())->toBe([])
        ->and(Evidence::query()->count())->toBe(0);
});
