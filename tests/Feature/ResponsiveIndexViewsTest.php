<?php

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
