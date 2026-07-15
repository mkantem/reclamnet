<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Connection record</title>
        @livewireStyles
    </head>
    <body>
        <nav aria-label="Main navigation">
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('providers.index') }}">Providers</a>
            <a href="{{ route('subscriptions.index') }}">Subscriptions</a>
            <a href="{{ route('outages.index') }}">Outages</a>
        </nav>

        <main>
            {{ $slot }}
        </main>

        @livewireScripts
    </body>
</html>
