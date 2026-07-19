<?php

use App\Models\Household;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows lightweight dashboard actions', function () {
    $this->get(route('home'))
        ->assertSee('Add provider')
        ->assertSee('Add subscription')
        ->assertSee('Record outage');
});

it('uses the shared card grid on provider index', function () {
    $this->get(route('providers.index'))
        ->assertOk()
        ->assertSee('class="card-grid"', false);
});

it('shows the principal provider empty state and creation link', function () {
    $this->get(route('providers.index'))
        ->assertOk()
        ->assertSee('Add a provider before recording a fibre subscription.')
        ->assertSee('href="'.route('providers.create').'"', false);
});

it('shows the principal subscription empty state and creation link', function () {
    $this->get(route('subscriptions.index'))
        ->assertOk()
        ->assertSee('Add a subscription to start tracking your fibre service.')
        ->assertSee('href="'.route('subscriptions.create').'"', false);
});

it('shows the principal outage empty state and creation link', function () {
    Household::create(['name' => 'Home', 'time_zone' => 'UTC']);

    $this->get(route('outages.index'))
        ->assertOk()
        ->assertSee('Record an outage when a fibre service is interrupted.')
        ->assertSee('href="'.route('outages.create').'"', false);
});
