<?php

use App\Models\Claim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the public landing page in English and French for guests', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('ReclamNet')
        ->assertSee('Stop paying for days without internet.')
        ->assertSee('GNU AGPL-3.0');

    $this->withSession(['locale' => 'fr'])
        ->get('/')
        ->assertOk()
        ->assertSee('ReclamNet')
        ->assertSee('Ne payez plus les jours sans connexion.')
        ->assertSee('GNU AGPL-3.0');
});

it('redirects signed-in users from the landing page to the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(route('home'));

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk()
        ->assertSee('ReclamNet');
});

it('streams an inline anonymized sample PDF dossier in English and French without writing to the database', function () {
    $enResponse = $this->get(route('sample.dossier', ['lang' => 'en']));

    $enResponse
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', 'inline; filename="reclamnet-sample-dossier.pdf"')
        ->assertHeader('x-content-type-options', 'nosniff');

    expect(str_starts_with($enResponse->getContent(), '%PDF-'))->toBeTrue();

    $frResponse = $this->get(route('sample.dossier', ['lang' => 'fr']));

    $frResponse
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', 'inline; filename="reclamnet-exemple-dossier.pdf"');

    expect(str_starts_with($frResponse->getContent(), '%PDF-'))->toBeTrue();
    expect(Claim::count())->toBe(0);
});
