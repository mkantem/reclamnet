<?php

use App\Models\Household;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('shows lightweight dashboard actions', function () {
    $this->get(route('home'))
        ->assertSee('Add your first provider')
        ->assertSee('Three steps to a complete record');
});

it('keeps the dashboard responsive without a UI framework', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toMatch('/\.dashboard-metrics\s*\{[^}]*grid-template-columns:\s*minmax\(0, 1fr\);/s')
        ->toContain('@media (min-width: 30rem)')
        ->toContain('grid-template-columns: repeat(4, minmax(0, 1fr));')
        ->toMatch('/\.dashboard-content-grid\s*\{[^}]*min-width:\s*0;/s');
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
    Household::create(['user_id' => auth()->id(), 'name' => 'Home', 'time_zone' => 'UTC']);

    $this->get(route('outages.index'))
        ->assertOk()
        ->assertSee('Record an outage when a fibre service is interrupted.')
        ->assertSee('href="'.route('outages.create').'"', false);
});
