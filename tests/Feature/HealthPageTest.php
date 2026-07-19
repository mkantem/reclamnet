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

it('gives checkbox and radio labels a compact accessible target', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toMatch(
        "/label:has\\(> input\\[type='checkbox'\\]\\),\\s*label:has\\(> input\\[type='radio'\\]\\)\\s*\\{[^}]*min-height: 2\\.5rem;/s",
    );
});
