<?php

use App\Domain\Claims\ClaimGenerationService;
use App\Models\Contact;
use App\Models\Evidence;
use App\Models\Household;
use App\Models\Outage;
use App\Models\Provider;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('exports a valid PDF reclamation dossier including outage periods, contacts, and embedded evidence', function () {
    Storage::fake('evidence');

    // 1x1 valid PNG and JPEG binaries
    $png = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        true,
    );
    $jpeg = base64_decode(
        '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=',
        true,
    );
    Storage::disk('evidence')->put('outage-evidence/router-led.png', $png);
    Storage::disk('evidence')->put('outage-evidence/speedtest.jpg', $jpeg);
    Storage::disk('evidence')->put('outage-evidence/ticket-log.txt', 'Ticket #MOOV-442 confirmed.');

    $user = User::factory()->create(['name' => 'Mahamadou Kante', 'email' => 'mk@example.com']);
    $this->actingAs($user);

    $household = Household::create(['user_id' => $user->id, 'name' => 'Bamako Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'Moov Africa',
        'country_code' => 'ML',
        'contacts' => ['telephone' => '+223 20 00 00 00'],
        'policy' => [
            'eligibility_start' => 'outage_start',
            'require_customer_service_report' => false,
            'minimum_outage_minutes' => 0,
            'deductible_minutes_per_incident' => 0,
            'credit_unit' => 'hour',
            'rounding' => 'exact',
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
        'name' => 'Home Fibre',
        'account_reference' => 'MOOV-FIBRE-42',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);
    $outage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'reported_at' => '2026-07-01 01:00:00',
        'restored_at' => '2026-07-31 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
        'classification' => 'provider_network',
        'notes' => 'Full month fibre cut on street cabinet.',
    ]);
    Contact::create([
        'outage_id' => $outage->id,
        'occurred_at' => '2026-07-01 01:00:00',
        'channel' => 'telephone',
        'contacted' => true,
        'ticket_reference' => 'MOOV-442',
        'summary' => 'Escalated to regional fibre crew.',
    ]);
    $pngEvidence = Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => 'router-led.png',
        'stored_name' => 'outage-evidence/router-led.png',
        'mime_type' => 'image/png',
        'size_bytes' => strlen($png),
        'captured_at' => '2026-07-01 00:30:00',
        'note' => 'Red LOS LED on ONT.',
    ]);
    Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => 'speedtest.jpg',
        'stored_name' => 'outage-evidence/speedtest.jpg',
        'mime_type' => 'image/jpeg',
        'size_bytes' => strlen($jpeg),
        'captured_at' => '2026-07-01 00:45:00',
        'note' => 'Zero throughput screenshot.',
    ]);
    Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => 'ticket-log.txt',
        'stored_name' => 'outage-evidence/ticket-log.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 27,
        'captured_at' => '2026-07-01 01:05:00',
        'note' => 'SMS transcript.',
    ]);

    $claim = app(ClaimGenerationService::class)->createClaim(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
        15000,
        'Please deduct the full monthly fee.',
    );

    $pdfResponse = $this->get(route('claims.pdf', $claim));

    $pdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF-')
        ->and(strlen($pdfResponse->getContent()))->toBeGreaterThan(2000);

    $evidenceResponse = $this->get(route('evidence.show', $pngEvidence));

    $evidenceResponse->assertOk()
        ->assertHeader('x-content-type-options', 'nosniff')
        ->assertDownload('router-led.png');

    $frenchPdfResponse = $this->get(route('claims.pdf', ['claim' => $claim, 'lang' => 'fr']));

    $frenchPdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', 'attachment; filename="dossier-reclamation-moov-fibre-42-2026-07-01.pdf"');

    expect($frenchPdfResponse->getContent())->toStartWith('%PDF-');

    $zipResponse = $this->get(route('claims.package', ['claim' => $claim, 'lang' => 'fr']));

    $zipResponse->assertOk()
        ->assertHeader('content-type', 'application/zip')
        ->assertHeader('x-content-type-options', 'nosniff');

    $zipPath = $zipResponse->getFile()->getPathname();
    $zipBytes = file_get_contents($zipPath);
    @unlink($zipPath);

    expect(substr($zipBytes, 0, 4))->toBe("PK\x03\x04")
        ->and($zipBytes)->toContain('00-dossier-reclamation.pdf')
        ->and($zipBytes)->toContain('README.txt')
        ->and($zipBytes)->toContain('evidence/01-router-led.png')
        ->and($zipBytes)->toContain('evidence/02-speedtest.jpg')
        ->and($zipBytes)->toContain('evidence/03-ticket-log.txt');

    $otherUser = User::factory()->create();
    $this->actingAs($otherUser)
        ->get(route('claims.package', $claim))
        ->assertNotFound();
});

it('sanitizes evidence download filenames and enforces an allowed Content-Type', function () {
    Storage::fake('evidence');
    Storage::disk('evidence')->put('outage-evidence/unsafe.bin', '<script>alert(1)</script>');

    $user = User::factory()->create();
    $this->actingAs($user);

    $household = Household::create(['user_id' => $user->id, 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'ISP',
        'country_code' => 'ML',
        'policy' => [],
    ]);
    $subscription = Subscription::create([
        'household_id' => $household->id,
        'provider_id' => $provider->id,
        'name' => 'Fibre',
        'account_reference' => 'ACC-1',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);
    $outage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'restored_at' => '2026-07-02 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
    ]);
    $evidence = Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => "../../bad\"file\r\nname.html",
        'stored_name' => 'outage-evidence/unsafe.bin',
        'mime_type' => 'text/html',
        'size_bytes' => 25,
    ]);

    $this->get(route('evidence.show', $evidence))
        ->assertOk()
        ->assertHeader('content-type', 'application/octet-stream')
        ->assertHeader('x-content-type-options', 'nosniff')
        ->assertDownload('badfilename.html');
});

it('sanitizes consecutive dots in evidence filenames when building a claim ZIP package', function () {
    Storage::fake('evidence');

    $png = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        true,
    );
    Storage::disk('evidence')->put('outage-evidence/dots.png', $png);
    Storage::disk('evidence')->put('outage-evidence/hidden.txt', 'notes');

    $user = User::factory()->create();
    $this->actingAs($user);

    $household = Household::create(['user_id' => $user->id, 'name' => 'Home', 'time_zone' => 'UTC']);
    $provider = Provider::create([
        'household_id' => $household->id,
        'name' => 'ISP',
        'country_code' => 'ML',
        'policy' => [
            'eligibility_start' => 'outage_start',
            'require_customer_service_report' => false,
            'minimum_outage_minutes' => 0,
            'deductible_minutes_per_incident' => 0,
            'credit_unit' => 'hour',
            'rounding' => 'exact',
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
        'account_reference' => 'ACC-2',
        'monthly_price_minor' => 15000,
        'currency' => 'XOF',
        'billing_cycle' => 'monthly',
        'billing_anchor_day' => 1,
        'time_zone' => 'UTC',
    ]);
    $outage = Outage::create([
        'subscription_id' => $subscription->id,
        'started_at' => '2026-07-01 00:00:00',
        'restored_at' => '2026-07-05 00:00:00',
        'status' => 'restored',
        'source' => 'manual',
    ]);
    Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => 'router..led..v2.png',
        'stored_name' => 'outage-evidence/dots.png',
        'mime_type' => 'image/png',
        'size_bytes' => strlen($png),
    ]);
    Evidence::create([
        'outage_id' => $outage->id,
        'original_name' => '..hidden..txt',
        'stored_name' => 'outage-evidence/hidden.txt',
        'mime_type' => 'text/plain',
        'size_bytes' => 5,
    ]);

    $claim = app(ClaimGenerationService::class)->createClaim(
        $subscription,
        CarbonImmutable::parse('2026-07-01 00:00:00'),
        CarbonImmutable::parse('2026-07-31 00:00:00'),
        2000,
        null,
    );

    $zipResponse = $this->get(route('claims.package', ['claim' => $claim, 'lang' => 'en']));

    $zipResponse->assertOk()
        ->assertHeader('content-type', 'application/zip')
        ->assertHeader('x-content-type-options', 'nosniff');

    $zipPath = $zipResponse->getFile()->getPathname();
    $zipBytes = file_get_contents($zipPath);
    @unlink($zipPath);

    expect(substr($zipBytes, 0, 4))->toBe("PK\x03\x04")
        ->and($zipBytes)->toContain('evidence/01-router.led.v2.png')
        ->and($zipBytes)->toContain('evidence/02-hidden.txt')
        ->and($zipBytes)->not->toContain('router..led')
        ->and($zipBytes)->not->toContain('..hidden');
});
