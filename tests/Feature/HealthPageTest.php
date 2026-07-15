<?php

it('shows the application home page', function () {
    $this->get('/')->assertOk()->assertSee('Connection record');
});
