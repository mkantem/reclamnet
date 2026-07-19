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

it('marks exactly one resource navigation link as current', function () {
    $response = $this->get(route('providers.create'));

    $response->assertOk();

    expect($response->getContent())
        ->toMatch('/<a class="nav-link" href="[^\"]*providers"\s+aria-current="page"\s*>\s*<svg[^>]*>.*?<\/svg>\s*<span>Providers<\/span>/s')
        ->and(substr_count($response->getContent(), 'aria-current="page"'))->toBe(1);
});

it('uses accessible focus and muted colors', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    $hexVariable = function (string $name) use ($css): string {
        preg_match('/'.preg_quote($name, '/').':\s*(#[0-9a-f]{6})/i', $css, $matches);

        return $matches[1] ?? '';
    };

    $contrast = function (string $foreground, string $background): float {
        $luminance = function (string $hex): float {
            $channels = array_map(
                fn (string $channel): float => hexdec($channel) / 255,
                str_split(ltrim($hex, '#'), 2),
            );
            $channels = array_map(
                fn (float $channel): float => $channel <= 0.04045
                    ? $channel / 12.92
                    : (($channel + 0.055) / 1.055) ** 2.4,
                $channels,
            );

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };

        $lighter = max($luminance($foreground), $luminance($background));
        $darker = min($luminance($foreground), $luminance($background));

        return ($lighter + 0.05) / ($darker + 0.05);
    };

    $focus = $hexVariable('--color-focus');
    $muted = $hexVariable('--color-muted');
    $surface = $hexVariable('--color-surface');
    $background = $hexVariable('--color-background');

    expect($css)->toContain('outline: 3px solid var(--color-focus);')
        ->and($contrast($focus, $surface))->toBeGreaterThanOrEqual(3)
        ->and($contrast($focus, $background))->toBeGreaterThanOrEqual(3)
        ->and($contrast($muted, $surface))->toBeGreaterThanOrEqual(4.5)
        ->and($contrast($muted, $background))->toBeGreaterThanOrEqual(4.5);
});

it('allows long headings and action labels to wrap', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toMatch('/\.main-content\s*\{[^}]*overflow-wrap:\s*anywhere;/s')
        ->toMatch('/\.page-header\s*>\s*\*\s*\{[^}]*min-width:\s*0;/s')
        ->toMatch('/\.button\s*\{[^}]*max-width:\s*100%;/s')
        ->and(substr_count($css, 'min-width: 20rem;'))->toBe(0);
});

it('gives checkbox and radio labels a compact accessible target', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toMatch(
        "/label:has\\(> input\\[type='checkbox'\\]\\),\\s*label:has\\(> input\\[type='radio'\\]\\)\\s*\\{[^}]*min-height: 2\\.5rem;/s",
    );
});
