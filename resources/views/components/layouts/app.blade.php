<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Connection record</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body>
        <div class="app-shell">
            <aside class="sidebar">
                <a class="brand" href="{{ route('home') }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="none">
                        <path d="M5 8.5a10 10 0 0 1 14 0M8 12a5.7 5.7 0 0 1 8 0M11 15.5a1.4 1.4 0 0 1 2 0" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        <circle cx="12" cy="19" r="1.5" fill="currentColor" />
                    </svg>
                    <span>Connection record</span>
                </a>

                <nav aria-label="Main navigation">
                    <ul class="nav-list">
                        <li>
                            <a class="nav-link" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="m3 9 7-6 7 6v8h-5v-5H8v5H3V9Z" /></svg>
                                <span>Home</span>
                            </a>
                        </li>
                        <li>
                            <a class="nav-link" href="{{ route('providers.index') }}" @if (request()->routeIs('providers.*')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="M4 4h12v4H4V4Zm0 8h5v4H4v-4Zm8 0h4v4h-4v-4Z" /></svg>
                                <span>Providers</span>
                            </a>
                        </li>
                        <li>
                            <a class="nav-link" href="{{ route('subscriptions.index') }}" @if (request()->routeIs('subscriptions.*')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="M5 2h10v16l-5-3-5 3V2Zm3 4v2h4V6H8Z" /></svg>
                                <span>Subscriptions</span>
                            </a>
                        </li>
                        <li>
                            <a class="nav-link" href="{{ route('outages.index') }}" @if (request()->routeIs('outages.*')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="M9 2h2v9H9V2Zm1 16a2 2 0 1 1 0-4 2 2 0 0 1 0 4Z" /></svg>
                                <span>Outages</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            </aside>

            <main class="main-content">
                {{ $slot }}
            </main>
        </div>

        @livewireScripts
    </body>
</html>
