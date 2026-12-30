<?php

use App\Livewire\Outages\OutageForm;
use App\Livewire\Outages\Show;
use App\Models\Claim;
use App\Models\ClaimItem;
use App\Models\Contact;
use App\Models\Evidence;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function outageSubscription(): Subscription
{
    $household = Household::create(['user_id' => auth()->id(), 'name' => 'Home', 'time_zone' => 'UTC']);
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

function otherHouseholdSubscription(): Subscription
{
    $household = Household::create([
        'user_id' => User::factory()->create()->id,
        'name' => 'Other home',
        'time_zone' => 'UTC',
    ]);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'OtherNet',
        'country_code' => 'ML',
        'policy' => [],
    ]);

    return Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Other fibre',
        'account_reference' => 'OTHER-123',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);
}

it('accepts native datetime-local values and records provider report time', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-07-03T07:24')
        ->set('reportedAt', '2026-07-03T08:00')
        ->set('restoredAt', '2026-07-10T07:24')
        ->set('classification', 'provider_network')
        ->call('save')
        ->assertHasNoErrors();

    expect(Outage::query()->first())
        ->started_at->format('Y-m-d H:i')->toBe('2026-07-03 07:24')
        ->reported_at->format('Y-m-d H:i')->toBe('2026-07-03 08:00')
        ->classification->toBe('provider_network');
});

it('rejects report time before start', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-07-03T08:00')
        ->set('reportedAt', '2026-07-03T07:00')
        ->call('save')
        ->assertHasErrors(['reportedAt']);
});

it('rejects restoration after start but before report', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-07-03T07:00')
        ->set('reportedAt', '2026-07-03T08:00')
        ->set('restoredAt', '2026-07-03T07:30')
        ->call('save')
        ->assertHasNoErrors(['reportedAt'])
        ->assertHasErrors(['restoredAt']);
});

it('mounts browser datetime values and maps a legacy blank classification to unknown', function () {
    $outage = Outage::create([
        'subscription_id' => outageSubscription()->id,
        'started_at' => '2026-07-03 07:24',
        'reported_at' => '2026-07-03 08:00',
        'restored_at' => '2026-07-10 07:24',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => '',
    ]);

    Livewire::test(OutageForm::class, ['outage' => $outage])
        ->assertSet('startedAt', '2026-07-03T07:24')
        ->assertSet('reportedAt', '2026-07-03T08:00')
        ->assertSet('restoredAt', '2026-07-10T07:24')
        ->assertSet('classification', 'unknown');
});

it('defaults a new outage classification to unknown', function () {
    outageSubscription();

    Livewire::test(OutageForm::class)
        ->assertSet('classification', 'unknown');
});

it('rejects unsupported classifications on new outages', function (string $classification) {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-07-03T08:00')
        ->set('classification', $classification)
        ->call('save')
        ->assertHasErrors(['classification']);
})->with(['network', ' Network ', 'Provider_Network', 'Splice failure']);

it('preserves the stored historical cause when editing outage notes', function (string $classification) {
    $outage = outageSubscription()->outages()->create([
        'started_at' => '2026-07-03 08:00',
        'status' => 'open',
        'source' => 'manual',
        'classification' => $classification,
    ]);

    Livewire::test(OutageForm::class, ['outage' => $outage])
        ->assertSet('classification', $classification)
        ->set('notes', 'Updated outage notes.')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('outages.show', $outage));

    expect($outage->fresh())
        ->classification->toBe($classification)
        ->notes->toBe('Updated outage notes.');
})->with(['Splice failure', ' Splice failure ', '0']);

it('displays the stored historical cause in the edit selector', function () {
    $outage = outageSubscription()->outages()->create([
        'started_at' => '2026-07-03 08:00',
        'status' => 'open',
        'source' => 'manual',
        'classification' => 'Splice failure',
    ]);

    Livewire::test(OutageForm::class, ['outage' => $outage])
        ->assertSeeHtml('<option value="Splice failure">');
});

it('normalizes a known legacy outage cause on edit', function (string $stored, string $expected) {
    $outage = outageSubscription()->outages()->create([
        'started_at' => '2026-07-03 08:00',
        'status' => 'open',
        'source' => 'manual',
        'classification' => $stored,
    ]);

    Livewire::test(OutageForm::class, ['outage' => $outage])
        ->assertSet('classification', $expected)
        ->set('notes', 'Updated outage notes.')
        ->call('save')
        ->assertHasNoErrors();

    expect($outage->fresh()->classification)->toBe($expected);
})->with([
    'legacy alias' => ['network', 'provider_network'],
    'legacy alias with uppercase' => ['Network', 'provider_network'],
    'legacy alias with spaces' => [' network ', 'provider_network'],
    'stable cause with uppercase and spaces' => [' Customer_Equipment ', 'customer_equipment'],
]);

it('rejects a different historical cause on edit and accepts a stable cause', function () {
    $outage = outageSubscription()->outages()->create([
        'started_at' => '2026-07-03 08:00',
        'status' => 'open',
        'source' => 'manual',
        'classification' => 'Splice failure',
    ]);

    $form = Livewire::test(OutageForm::class, ['outage' => $outage])
        ->set('classification', 'Fibre cut')
        ->call('save')
        ->assertHasErrors(['classification']);

    expect($outage->fresh()->classification)->toBe('Splice failure');

    $form->set('classification', 'other')
        ->call('save')
        ->assertHasNoErrors();

    expect($outage->fresh()->classification)->toBe('other');
});

it('accepts report and restoration timestamps equal to their boundaries', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-07-03T08:00')
        ->set('reportedAt', '2026-07-03T08:00')
        ->set('restoredAt', '2026-07-03T08:00')
        ->call('save')
        ->assertHasNoErrors();
});

it('only describes clean outage inputs with elements that exist', function () {
    outageSubscription();

    $document = new DOMDocument;
    $document->loadHTML(Livewire::test(OutageForm::class)->html(), LIBXML_NOERROR);

    foreach ([
        'started-at' => 'started-at-hint',
        'reported-at' => 'reported-at-hint',
        'restored-at' => '',
        'classification' => '',
    ] as $inputId => $expectedDescriptionIds) {
        $input = $document->getElementById($inputId);

        expect($input)->not->toBeNull()
            ->and($input->getAttribute('aria-describedby'))->toBe($expectedDescriptionIds);

        $descriptionIds = preg_split('/\s+/', trim($input->getAttribute('aria-describedby')), flags: PREG_SPLIT_NO_EMPTY);

        foreach ($descriptionIds as $descriptionId) {
            expect($document->getElementById($descriptionId))->not->toBeNull();
        }
    }
});

it('associates outage inputs with hints and validation errors', function () {
    $subscription = outageSubscription();

    $component = Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', 'invalid')
        ->set('reportedAt', 'invalid')
        ->set('restoredAt', 'invalid')
        ->set('classification', 'invalid')
        ->call('save')
        ->assertHasErrors(['startedAt', 'reportedAt', 'restoredAt', 'classification']);

    $document = new DOMDocument;
    $document->loadHTML($component->html(), LIBXML_NOERROR);

    foreach ([
        'started-at' => 'started-at-hint started-at-error',
        'reported-at' => 'reported-at-hint reported-at-error',
        'restored-at' => 'restored-at-error',
        'classification' => 'classification-error',
    ] as $inputId => $descriptionIds) {
        $input = $document->getElementById($inputId);

        expect($input)->not->toBeNull()
            ->and($input->getAttribute('aria-describedby'))->toBe($descriptionIds)
            ->and($input->getAttribute('aria-invalid'))->toBe('true');

        foreach (explode(' ', $descriptionIds) as $descriptionId) {
            expect($document->getElementById($descriptionId))->not->toBeNull();
        }
    }
});

it('records a manual outage and its restoration', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-01-10T08:00')
        ->set('restoredAt', '2026-01-12T08:00')
        ->set('classification', 'provider_network')
        ->set('notes', 'Router showed a red light.')
        ->call('save')
        ->assertHasNoErrors();

    expect(Outage::query()->first())
        ->status->toBe('restored')
        ->source->toBe('manual')
        ->classification->toBe('provider_network')
        ->restored_at->format('Y-m-d H:i')->toBe('2026-01-12 08:00');
});

it('rejects a restoration before the outage began', function () {
    $subscription = outageSubscription();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $subscription->id)
        ->set('startedAt', '2026-01-12T08:00')
        ->set('restoredAt', '2026-01-10T08:00')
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
        ->set('restoredAt', '2026-01-10T12:00')
        ->call('restore')
        ->assertHasNoErrors();

    expect($outage->fresh())
        ->status->toBe('restored')
        ->restored_at->format('Y-m-d H:i')->toBe('2026-01-10 12:00');
});

it('rejects restoration before the recorded report from the detail page', function () {
    $outage = outageSubscription()->outages()->create([
        'started_at' => '2026-01-10 08:00',
        'reported_at' => '2026-01-10 10:00',
        'status' => 'open',
        'source' => 'manual',
    ]);

    Livewire::test(Show::class, ['outage' => $outage])
        ->set('restoredAt', '2026-01-10T09:00')
        ->call('restore')
        ->assertHasErrors(['restoredAt'])
        ->assertSee('Restoration must be at or after the provider report.');

    expect($outage->fresh()->restored_at)->toBeNull();
});

it('shows the provider report in the outage summary and chronological timeline', function () {
    $outage = outageSubscription()->outages()->create([
        'started_at' => '2026-01-10 08:00',
        'reported_at' => '2026-01-10 10:00',
        'restored_at' => '2026-01-10 12:00',
        'status' => 'restored',
        'source' => 'manual',
    ]);
    $outage->contacts()->create([
        'occurred_at' => '2026-01-10 09:00',
        'channel' => 'telephone',
        'contacted' => true,
    ]);

    $this->get(route('outages.show', $outage))
        ->assertOk()
        ->assertSeeInOrder([
            'Outage summary',
            'First reported to provider',
            '2026-01-10 10:00',
            'Audit timeline',
            'Outage started',
            'Customer-service contact',
            '2026-01-10 10:00',
            'First reported to provider',
            'Service restored',
        ]);
});

it('adds customer-service contacts and ticket numbers to an outage timeline', function () {
    $outage = Outage::create([
        'subscription_id' => outageSubscription()->id,
        'started_at' => '2026-01-10 08:00',
        'status' => 'open',
        'source' => 'manual',
    ]);

    Livewire::test(Show::class, ['outage' => $outage])
        ->set('contactOccurredAt', '2026-01-10T09:00')
        ->set('contactChannel', 'telephone')
        ->set('ticketReference', 'TICKET-42')
        ->set('contactSummary', 'Provider confirmed a local outage.')
        ->call('addContact')
        ->assertHasNoErrors()
        ->assertDontSee('First reported to provider');

    expect(Contact::query()->first())
        ->ticket_reference->toBe('TICKET-42')
        ->contacted->toBeTrue();
});

it('stores uploaded evidence metadata and renders the audit events chronologically', function () {
    Storage::fake('evidence');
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
        ->set('evidenceCapturedAt', '2026-01-10T10:00')
        ->set('evidenceNote', 'Status light was red.')
        ->call('addEvidence')
        ->assertHasNoErrors()
        ->assertSeeInOrder(['Outage started', 'Customer-service contact', 'Evidence: router.png']);

    $evidence = Evidence::query()->first();

    expect($evidence)
        ->original_name->toBe('router.png')
        ->mime_type->toBe('image/png')
        ->note->toBe('Status light was red.');
    Storage::disk('evidence')->assertExists($evidence->stored_name);
});

it('does not expose another household outage in its index or show route', function () {
    outageSubscription();
    $outage = Outage::create([
        'subscription_id' => otherHouseholdSubscription()->id,
        'started_at' => '2026-01-10 08:00',
        'status' => 'open',
        'source' => 'manual',
    ]);

    $this->get(route('outages.index'))
        ->assertOk()
        ->assertDontSee('Other fibre');

    $this->get(route('outages.show', $outage))->assertNotFound();
});

it('does not allow a second household outage to be edited or mutated', function () {
    outageSubscription();
    $outage = Outage::create([
        'subscription_id' => otherHouseholdSubscription()->id,
        'started_at' => '2026-01-10 08:00',
        'status' => 'open',
        'source' => 'manual',
    ]);

    $this->get(route('outages.edit', $outage))->assertNotFound();

    Livewire::test(OutageForm::class)
        ->set('subscriptionId', $outage->subscription_id)
        ->set('startedAt', '2026-01-11 08:00')
        ->call('save')
        ->assertHasErrors(['subscriptionId']);

    expect(fn () => Livewire::test(Show::class, ['outage' => $outage]))
        ->toThrow(ModelNotFoundException::class);

    expect($outage->fresh())
        ->subscription_id->toBe($outage->subscription_id)
        ->status->toBe('open')
        ->restored_at->toBeNull();
});

it('stores evidence outside public storage routes', function () {
    expect(config('filesystems.disks.evidence'))
        ->toMatchArray([
            'driver' => 'local',
            'root' => storage_path('app/evidence'),
            'serve' => false,
        ])
        ->and(Route::has('storage.local'))->toBeFalse();
});

it('preserves monitor source when editing a monitor outage and blocks reassigning subscription on a claimed outage', function () {
    $subscription = outageSubscription();
    $secondSubscription = Subscription::create([
        'household_id' => $subscription->household_id,
        'provider_id' => $subscription->provider_id,
        'name' => 'Office fibre',
        'account_reference' => 'ACC-456',
        'monthly_price_minor' => 20000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);

    $outage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-03 08:00:00',
        'restored_at' => '2026-07-04 08:00:00',
        'status' => 'restored',
        'source' => 'monitor',
        'classification' => 'provider_network',
    ]);

    Livewire::test(OutageForm::class, ['outage' => $outage])
        ->set('notes', 'Confirmed by ISP status page.')
        ->call('save')
        ->assertHasNoErrors();

    expect($outage->fresh())
        ->source->toBe('monitor')
        ->notes->toBe('Confirmed by ISP status page.');

    $claim = Claim::create([
        'subscription_id' => $subscription->id,
        'period_start' => '2026-07-01 00:00:00',
        'period_end' => '2026-07-31 00:00:00',
        'status' => 'draft',
        'requested_minor' => 500,
    ]);
    ClaimItem::create([
        'claim_id' => $claim->id,
        'outage_id' => $outage->id,
        'eligible_minutes' => 1440,
        'requested_minor' => 500,
    ]);

    Livewire::test(OutageForm::class, ['outage' => $outage])
        ->set('subscriptionId', (string) $secondSubscription->id)
        ->call('save')
        ->assertHasErrors('subscriptionId');

    expect($outage->fresh()->subscription_id)->toBe($subscription->id);

    $claim->update(['status' => 'submitted']);

    Livewire::test(OutageForm::class, ['outage' => $outage])
        ->set('startedAt', '2026-07-03T09:00')
        ->call('save')
        ->assertHasErrors('startedAt');

    expect($outage->fresh()->started_at->format('Y-m-d H:i'))->toBe('2026-07-03 08:00');
});
