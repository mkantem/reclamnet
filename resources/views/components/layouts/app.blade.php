<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-user-theme="{{ auth()->user()?->theme_preference ?? 'system' }}"
    data-density="{{ auth()->user()?->ui_density ?? 'comfortable' }}"
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>ReclamNet</title>
        <script>
            (() => {
                try {
                    const stored = localStorage.getItem('theme');
                    const userPref = document.documentElement.dataset.userTheme;
                    const theme = stored === 'dark' || stored === 'light'
                        ? stored
                        : (userPref === 'dark' || userPref === 'light'
                            ? userPref
                            : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));
                    document.documentElement.dataset.theme = theme;
                } catch {
                    document.documentElement.dataset.theme = 'light';
                }
            })();
        </script>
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
                    <span>ReclamNet</span>
                </a>

                <nav aria-label="Main navigation">
                    <ul class="nav-list">
                        <li>
                            <a class="nav-link" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="m3 9 7-6 7 6v8h-5v-5H8v5H3V9Z" /></svg>
                                <span>{{ __('ui.nav.home') }}</span>
                            </a>
                        </li>
                        <li>
                            <a class="nav-link" href="{{ route('providers.index') }}" @if (request()->routeIs('providers.*')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="M4 4h12v4H4V4Zm0 8h5v4H4v-4Zm8 0h4v4h-4v-4Z" /></svg>
                                <span>{{ __('ui.nav.providers') }}</span>
                            </a>
                        </li>
                        <li>
                            <a class="nav-link" href="{{ route('subscriptions.index') }}" @if (request()->routeIs('subscriptions.*')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="M5 2h10v16l-5-3-5 3V2Zm3 4v2h4V6H8Z" /></svg>
                                <span>{{ __('ui.nav.subscriptions') }}</span>
                            </a>
                        </li>
                        <li>
                            <a class="nav-link" href="{{ route('outages.index') }}" @if (request()->routeIs('outages.*')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="M9 2h2v9H9V2Zm1 16a2 2 0 1 1 0-4 2 2 0 0 1 0 4Z" /></svg>
                                <span>{{ __('ui.nav.outages') }}</span>
                            </a>
                        </li>
                        <li>
                            <a class="nav-link" href="{{ route('claims.index') }}" @if (request()->routeIs('claims.*')) aria-current="page" @endif>
                                <svg aria-hidden="true" viewBox="0 0 20 20"><path d="M4 3h8l4 4v10H4V3Zm7 1.5V8h3.5L11 4.5ZM7 11h6v1.5H7V11Zm0 3h4v1.5H7V14Z" /></svg>
                                <span>{{ __('ui.nav.claims') }}</span>
                            </a>
                        </li>
                    </ul>
                </nav>

                @auth
                    <div class="sidebar-account">
                        <a
                            class="sidebar-profile-link"
                            href="{{ route('account.settings') }}"
                            @if (request()->routeIs('account.*')) aria-current="page" @endif
                        >
                            <span class="account-avatar" aria-hidden="true">{{ auth()->user()->initials() }}</span>
                            <span class="sidebar-user-meta">
                                <span class="sidebar-user" title="{{ auth()->user()->email }}">{{ auth()->user()->name }}</span>
                                <span class="sidebar-user-sub">{{ __('ui.nav.account_settings') }}</span>
                            </span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="button button-quiet sidebar-logout" type="submit">{{ __('ui.nav.log_out') }}</button>
                        </form>
                        <x-locale-switcher />
                    </div>
                @endauth

                <button
                    class="theme-toggle"
                    type="button"
                    role="switch"
                    aria-checked="false"
                    aria-label="{{ __('ui.nav.dark_mode') }}"
                    data-theme-toggle
                >
                    <span class="theme-toggle-label">{{ __('ui.nav.dark_mode') }}</span>
                    <span class="theme-toggle-icons" aria-hidden="true">
                        <svg class="theme-icon-sun" viewBox="0 0 20 20" fill="none">
                            <circle cx="10" cy="10" r="3.5" stroke="currentColor" stroke-width="1.75" />
                            <path d="M10 2.5v2M10 15.5v2M4.7 4.7l1.4 1.4M13.9 13.9l1.4 1.4M2.5 10h2M15.5 10h2M4.7 15.3l1.4-1.4M13.9 6.1l1.4-1.4" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                        </svg>
                        <span class="theme-switch-track">
                            <span class="theme-switch-thumb"></span>
                        </span>
                        <svg class="theme-icon-moon" viewBox="0 0 20 20" fill="none">
                            <path d="M15.8 12.6A6.5 6.5 0 0 1 7.4 4.2a6.5 6.5 0 1 0 8.4 8.4Z" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" />
                        </svg>
                    </span>
                </button>

                <div class="sidebar-legal-links">
                    <a href="{{ route('legal.privacy') }}">{{ __('Privacy') }}</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('legal.terms') }}">{{ __('Terms') }}</a>
                </div>
            </aside>

            <main class="main-content">
                @if (session('status'))
                    <p class="status-banner" role="status">{{ __(session('status')) }}</p>
                @endif

                {{ $slot }}
            </main>
        </div>

        @livewireScripts
    </body>
</html>
