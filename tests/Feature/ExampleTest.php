<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the public landing page to guests and redirects authenticated users to the dashboard', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('ReclamNet');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/')
        ->assertRedirect(route('home'));

    $this->actingAs($user)
        ->get(route('home'))
        ->assertOk();
});
