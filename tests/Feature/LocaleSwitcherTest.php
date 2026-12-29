<?php

use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('detects French from browser Accept-Language header for guests on login and register', function () {
    $this->withHeader('Accept-Language', 'fr-ML,fr;q=0.9,en;q=0.8')
        ->get(route('login'))
        ->assertOk()
        ->assertSee('Se connecter')
        ->assertSee('Mot de passe oublié ?');

    $this->withHeader('Accept-Language', 'en-US,en;q=0.9')
        ->get(route('login'))
        ->assertOk()
        ->assertSee('Log in')
        ->assertSee('Forgot password?');
});

it('switches locale for guests via POST /locale and carries it into new registrations', function () {
    $this->from(route('login'))
        ->post(route('locale.switch'), ['locale' => 'fr'])
        ->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Se connecter')
        ->assertSee('Créer un compte');

    Livewire::test(Register::class)
        ->set('name', 'Moussa Diarra')
        ->set('email', 'moussa@example.com')
        ->set('password', 'secret-pass-123')
        ->set('password_confirmation', 'secret-pass-123')
        ->call('register')
        ->assertHasNoErrors();

    $user = User::where('email', 'moussa@example.com')->firstOrFail();

    expect($user->locale)->toBe('fr');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Tableau de bord')
        ->assertSee('Coupures sur 30 jours')
        ->assertSee('Accueil')
        ->assertSee('Réclamations');
});

it('persists locale changes for authenticated users via the quick switcher', function () {
    $user = User::factory()->create(['locale' => 'en']);
    $this->actingAs($user);

    $this->from(route('home'))
        ->post(route('locale.switch'), ['locale' => 'fr'])
        ->assertRedirect(route('home'));

    expect($user->refresh()->locale)->toBe('fr');

    $this->get(route('account.settings'))
        ->assertOk()
        ->assertSee('Paramètres du compte')
        ->assertSee('Profil et foyer');

    $this->from(route('account.settings'))
        ->post(route('locale.switch'), ['locale' => 'en'])
        ->assertRedirect(route('account.settings'));

    expect($user->refresh()->locale)->toBe('en');
});
