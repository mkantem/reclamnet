<?php

use App\Livewire\Claims\Show as ClaimShow;
use App\Livewire\Outages\Show as OutageShow;
use App\Livewire\Providers\ProviderForm;
use App\Livewire\Subscriptions\SubscriptionForm;
use App\Models\Claim;
use App\Models\ClaimItem;
use App\Models\Contact;
use App\Models\Evidence;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function deleteTestStack(): array
{
    $user = User::factory()->create();
    test()->actingAs($user);

    $household = Household::create(['user_id' => $user->id, 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov',
        'country_code' => 'ML',
        'policy' => [
            'eligibility_start' => 'outage_start',
            'require_customer_service_report' => false,
            'minimum_outage_minutes' => 0,
            'deductible_minutes_per_incident' => 0,
            'credit_unit' => 'day',
            'rounding' => 'floor',
            'credit_method' => 'proportional_monthly',
            'fixed_credit_minor' => null,
            'maximum_credit_per_period_minor' => null,
            'accumulation' => 'billing_period',
            'compensation_threshold_minutes' => 0,
            'excluded_classifications' => [],
        ],
    ]);
    $subscription = Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Fibre',
        'account_reference' => 'ACC-DEL',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);
    $outage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'restored_at' => '2026-07-03 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
    ]);

    return [$user, $household, $provider, $subscription, $outage];
}

it('deletes contacts, evidence files from disk, and unlinked outages', function () {
    Storage::fake('evidence');
    Storage::disk('evidence')->put('outage-evidence/remove-me.txt', 'hello');
    Storage::disk('evidence')->put('outage-evidence/cascade-me.txt', 'cascade');

    [, , , , $outage] = deleteTestStack();

    $contact = Contact::create([
        'outage_id' => $outage->id,
        'occurred_at' => '2026-07-01 01:00:00',
        'channel' => 'telephone',
        'contacted' => true,
    ]);
    $evidence1 = Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => 'remove-me.txt',
        'stored_name' => 'outage-evidence/remove-me.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 5,
    ]);
    Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => 'cascade-me.txt',
        'stored_name' => 'outage-evidence/cascade-me.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 7,
    ]);

    Livewire::test(OutageShow::class, ['outage' => $outage])
        ->call('deleteContact', $contact->id)
        ->call('deleteEvidence', $evidence1->id)
        ->call('deleteOutage')
        ->assertHasNoErrors()
        ->assertRedirect(route('outages.index'));

    expect(Contact::whereKey($contact->id)->exists())->toBeFalse()
        ->and(Evidence::whereKey($evidence1->id)->exists())->toBeFalse()
        ->and(Outage::whereKey($outage->id)->exists())->toBeFalse()
        ->and(Storage::disk('evidence')->exists('outage-evidence/remove-me.txt'))->toBeFalse()
        ->and(Storage::disk('evidence')->exists('outage-evidence/cascade-me.txt'))->toBeFalse();
});

it('blocks deleting outages linked to submitted claims and blocks deleting non-draft claims', function () {
    [, , , $subscription, $outage] = deleteTestStack();

    $claim = Claim::create([
        'subscription_id' => $subscription->id,
        'period_start' => '2026-07-01 00:00:00',
        'period_end' => '2026-07-31 00:00:00',
        'status' => 'submitted',
        'requested_minor' => 1000,
    ]);
    ClaimItem::create([
        'claim_id' => $claim->id,
        'outage_id' => $outage->id,
        'eligible_minutes' => 2880,
        'requested_minor' => 1000,
    ]);

    Livewire::test(OutageShow::class, ['outage' => $outage])
        ->call('deleteOutage')
        ->assertHasErrors('outageDelete');

    Livewire::test(ClaimShow::class, ['claim' => $claim])
        ->call('deleteClaim')
        ->assertHasErrors('claimDelete');

    expect(Outage::whereKey($outage->id)->exists())->toBeTrue()
        ->and(Claim::whereKey($claim->id)->exists())->toBeTrue();

    $claim->update(['status' => 'draft']);

    Livewire::test(ClaimShow::class, ['claim' => $claim])
        ->call('deleteClaim')
        ->assertHasNoErrors()
        ->assertRedirect(route('claims.index'));

    expect(Claim::whereKey($claim->id)->exists())->toBeFalse();
});

it('enforces safe deletion guards on subscriptions and providers', function () {
    [, , $provider, $subscription] = deleteTestStack();

    $claim = Claim::create([
        'subscription_id' => $subscription->id,
        'period_start' => '2026-07-01 00:00:00',
        'period_end' => '2026-07-31 00:00:00',
        'status' => 'draft',
        'requested_minor' => 1000,
    ]);

    Livewire::test(SubscriptionForm::class, ['subscription' => $subscription])
        ->call('deleteSubscription')
        ->assertHasErrors('subscriptionDelete');

    Livewire::test(ProviderForm::class, ['provider' => $provider])
        ->call('deleteProvider')
        ->assertHasErrors('providerDelete');

    $claim->delete();

    Livewire::test(SubscriptionForm::class, ['subscription' => $subscription])
        ->call('deleteSubscription')
        ->assertHasNoErrors()
        ->assertRedirect(route('subscriptions.index'));

    Livewire::test(ProviderForm::class, ['provider' => $provider])
        ->call('deleteProvider')
        ->assertHasNoErrors()
        ->assertRedirect(route('providers.index'));

    expect(Subscription::whereKey($subscription->id)->exists())->toBeFalse()
        ->and(Provider::whereKey($provider->id)->exists())->toBeFalse();
});

it('rejects reverting a submitted claim to draft and rejects applied amount exceeding approved amount', function () {
    [, , , $subscription] = deleteTestStack();

    $claim = Claim::create([
        'subscription_id' => $subscription->id,
        'period_start' => '2026-07-01 00:00:00',
        'period_end' => '2026-07-31 00:00:00',
        'status' => 'submitted',
        'requested_minor' => 5000,
    ]);

    Livewire::test(ClaimShow::class, ['claim' => $claim])
        ->set('status', 'draft')
        ->call('updateStatus')
        ->assertHasErrors('status');

    expect($claim->fresh()->status)->toBe('submitted');

    Livewire::test(ClaimShow::class, ['claim' => $claim])
        ->set('status', 'approved')
        ->set('approvedMinor', '4000')
        ->set('appliedMinor', '5000')
        ->call('updateStatus')
        ->assertHasErrors('appliedMinor');

    expect($claim->fresh())
        ->status->toBe('submitted')
        ->approved_minor->toBeNull()
        ->applied_minor->toBeNull();
});
