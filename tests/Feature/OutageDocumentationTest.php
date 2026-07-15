<?php

use App\Livewire\Outages\OutageForm;
use App\Livewire\Outages\Show;
use App\Models\Contact;
use App\Models\Evidence;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function outageSubscription(): Subscription
{
    $household = Household::create(['name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'TestNet',
        'country_code' => 'ML',
        'policy' => [],
    ]);

    return Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Home fibre',
        'account_reference' => 'ACC-123',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);
}

it('records a manual outage and its restoration', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-01-10 08:00')
        ->set('restoredAt', '2026-01-12 08:00')
        ->set('classification', 'network')
        ->set('notes', 'Router showed a red light.')
        ->call('save')
        ->assertHasNoErrors();

    expect(Outage::query()->first())
        ->status->toBe('restored')
        ->source->toBe('manual')
        ->classification->toBe('network')
        ->restored_at->format('Y-m-d H:i')->toBe('2026-01-12 08:00');
});

it('rejects a restoration before the outage began', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-01-12 08:00')
        ->set('restoredAt', '2026-01-10 08:00')
        ->call('save')
        ->assertHasErrors(['restoredAt']);
});

it('marks an open outage as manually restored', function () {
    $outage = Outage::create([
        'subscription_id' => outageSubscription()->id,
        'started_at' => '2026-01-10 08:00',
        'status' => 'open',
        'source' => 'manual',
    ]);

    Livewire::test(Show::class, ['outage' => $outage])
        ->set('restoredAt', '2026-01-10 12:00')
        ->call('restore')
        ->assertHasNoErrors();

    expect($outage->fresh())
        ->status->toBe('restored')
        ->restored_at->format('Y-m-d H:i')->toBe('2026-01-10 12:00');
});

it('adds customer-service contacts and ticket numbers to an outage timeline', function () {
    $outage = Outage::create([
        'subscription_id' => outageSubscription()->id,
        'started_at' => '2026-01-10 08:00',
        'status' => 'open',
        'source' => 'manual',
    ]);

    Livewire::test(Show::class, ['outage' => $outage])
        ->set('contactOccurredAt', '2026-01-10 09:00')
        ->set('contactChannel', 'telephone')
        ->set('ticketReference', 'TICKET-42')
        ->set('contactSummary', 'Provider confirmed a local outage.')
        ->call('addContact')
        ->assertHasNoErrors();

    expect(Contact::query()->first())
        ->ticket_reference->toBe('TICKET-42')
        ->contacted->toBeTrue();
});

it('stores uploaded evidence metadata and renders the audit events chronologically', function () {
    Storage::fake('local');
    $outage = Outage::create([
        'subscription_id' => outageSubscription()->id,
        'started_at' => '2026-01-10 08:00',
        'status' => 'open',
        'source' => 'manual',
    ]);
    Contact::create([
        'outage_id' => $outage->id,
        'occurred_at' => '2026-01-10 09:00',
        'channel' => 'telephone',
        'contacted' => true,
        'ticket_reference' => 'TICKET-42',
    ]);

    Livewire::test(Show::class, ['outage' => $outage])
        ->set('evidenceFile', UploadedFile::fake()->create('router.png', 10, 'image/png'))
        ->set('evidenceCapturedAt', '2026-01-10 10:00')
        ->set('evidenceNote', 'Status light was red.')
        ->call('addEvidence')
        ->assertHasNoErrors()
        ->assertSeeInOrder(['Outage started', 'Customer-service contact', 'Evidence: router.png']);

    $evidence = Evidence::query()->first();

    expect($evidence)
        ->original_name->toBe('router.png')
        ->mime_type->toBe('image/png')
        ->note->toBe('Status light was red.');
    Storage::disk('local')->assertExists($evidence->stored_name);
});
