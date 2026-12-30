<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\SetUserLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $rawProxies = env('TRUSTED_PROXIES');
        $trustedProxies = null;

        if (is_string($rawProxies)) {
            $trimmed = trim($rawProxies);

            if ($trimmed === '*') {
                $trustedProxies = '*';
            } elseif ($trimmed !== '') {
                $parsed = array_values(array_filter(
                    array_map('trim', explode(',', $trimmed)),
                    fn (string $proxy): bool => $proxy !== '',
                ));
                $trustedProxies = $parsed !== [] ? $parsed : null;
            }
        }

        $middleware->trustProxies(at: $trustedProxies);
        $middleware->authenticateSessions();
        $middleware->web(append: [
            SetUserLocale::class,
            AddSecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
