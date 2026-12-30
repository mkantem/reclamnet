<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the privacy policy in English and French for guests', function () {
    $this->get('/privacy')
        ->assertOk()
        ->assertSee('Privacy Policy')
        ->assertSee('1. What data ReclamNet stores')
        ->assertSee('2. Private storage & isolation')
        ->assertSee('3. Data export & deletion')
        ->assertSee('4. Self-hosted vs hosted instances')
        ->assertSee(route('landing'));

    $this->withSession(['locale' => 'fr'])
        ->get('/privacy')
        ->assertOk()
        ->assertSee('Politique de confidentialité')
        ->assertSee('1. Données enregistrées par ReclamNet')
        ->assertSee('2. Stockage privé et isolement')
        ->assertSee('3. Export et suppression des données')
        ->assertSee('4. Instances auto-hébergées et hébergées');
});

it('renders the privacy policy in English and French for signed-in users without redirecting', function () {
    $englishUser = User::factory()->create(['locale' => 'en']);

    $this->actingAs($englishUser)
        ->get('/privacy')
        ->assertOk()
        ->assertSee('Privacy Policy')
        ->assertSee('1. What data ReclamNet stores')
        ->assertSee(route('home'));

    $frenchUser = User::factory()->create(['locale' => 'fr']);

    $this->actingAs($frenchUser)
        ->get('/privacy')
        ->assertOk()
        ->assertSee('Politique de confidentialité')
        ->assertSee('1. Données enregistrées par ReclamNet')
        ->assertSee(route('home'));
});

it('renders the terms of service in English and French for guests and reflects the storage quota', function () {
    config(['reclamnet.evidence_storage_quota_mb' => 50]);

    $this->get('/terms')
        ->assertOk()
        ->assertSee('Terms of Service')
        ->assertSee('1. Purpose & non-legal-advice notice')
        ->assertSee('2. User responsibility')
        ->assertSee('3. Fair-use limits on hosted instances')
        ->assertSee('4. Open-source license & warranty')
        ->assertSee('50 MB')
        ->assertSee('GNU AGPL-3.0')
        ->assertSee(route('landing'));

    $this->withSession(['locale' => 'fr'])
        ->get('/terms')
        ->assertOk()
        ->assertSee('Conditions d’utilisation')
        ->assertSee('1. Objet et absence de conseil juridique')
        ->assertSee('2. Responsabilité de l’utilisateur')
        ->assertSee('3. Limites d’usage raisonnable sur les instances hébergées')
        ->assertSee('4. Licence open source et absence de garantie')
        ->assertSee('50 Mo')
        ->assertSee('GNU AGPL-3.0');

    config(['reclamnet.evidence_storage_quota_mb' => 0]);

    $this->get('/terms')
        ->assertOk()
        ->assertDontSee('0 MB');
});

it('renders the terms of service in English and French for signed-in users without redirecting', function () {
    $englishUser = User::factory()->create(['locale' => 'en']);

    $this->actingAs($englishUser)
        ->get('/terms')
        ->assertOk()
        ->assertSee('Terms of Service')
        ->assertSee('4. Open-source license & warranty')
        ->assertSee(route('home'));

    $frenchUser = User::factory()->create(['locale' => 'fr']);

    $this->actingAs($frenchUser)
        ->get('/terms')
        ->assertOk()
        ->assertSee('Conditions d’utilisation')
        ->assertSee('4. Licence open source et absence de garantie')
        ->assertSee(route('home'));
});
