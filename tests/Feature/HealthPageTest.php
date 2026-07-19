<?php

it('shows the application home page', function () {
    $this->get('/')->assertOk()->assertSee('Connection record');
});

it('renders accessible responsive navigation', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Connection record')
        ->assertSee('aria-current="page"', false)
        ->assertSee('class="app-shell"', false);
});
