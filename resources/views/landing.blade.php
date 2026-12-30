<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>ReclamNet — {{ __('Internet outage proof & bill-credit dossiers') }}</title>
        <meta name="description" content="{{ __('Log internet outages, keep support tickets and evidence, calculate your bill credit, and export a ready-to-send PDF and ZIP reclamation dossier. 100% open source (AGPL-3.0).') }}">
        <script>
            (() => {
                try {
                    const stored = localStorage.getItem('theme');
                    const theme = stored === 'dark' || stored === 'light'
                        ? stored
                        : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                    document.documentElement.dataset.theme = theme;
                } catch {
                    document.documentElement.dataset.theme = 'light';
                }
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <div class="landing-shell">
            <header class="landing-header">
                <div class="landing-container landing-header-inner">
                    <a class="brand" href="{{ route('landing') }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="none">
                            <path d="M5 8.5a10 10 0 0 1 14 0M8 12a5.7 5.7 0 0 1 8 0M11 15.5a1.4 1.4 0 0 1 2 0" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <circle cx="12" cy="19" r="1.5" fill="currentColor" />
                        </svg>
                        <span>ReclamNet</span>
                    </a>

                    <nav class="landing-nav" aria-label="{{ __('Page sections') }}">
                        <a href="#calculator">{{ __('Credit calculator') }}</a>
                        <a href="#how-it-works">{{ __('How it works') }}</a>
                        <a href="#self-host">{{ __('Self-host') }}</a>
                    </nav>

                    <div class="landing-header-actions">
                        <x-locale-switcher />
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
                        <a class="button button-quiet" href="{{ route('login') }}">{{ __('Log in') }}</a>
                        <a class="button button-primary" href="{{ route('register') }}">{{ __('Start free') }}</a>
                    </div>
                </div>
            </header>

            <main>
                <section class="landing-hero">
                    <div class="landing-container landing-hero-grid">
                        <div class="landing-hero-copy">
                            <p class="landing-pill">
                                <span class="landing-pill-dot" aria-hidden="true"></span>
                                {{ __('100% Open Source · GNU AGPL-3.0 · Same features everywhere') }}
                            </p>
                            <h1>{{ __('Stop paying for days without internet.') }}</h1>
                            <p class="landing-lead">
                                {{ __('Log internet outages, keep support tickets and evidence, calculate your bill credit, and export a ready-to-send PDF and ZIP reclamation dossier.') }}
                            </p>
                            <div class="landing-cta-row">
                                <a class="button button-primary" href="{{ route('register') }}">{{ __('Create free account') }}</a>
                                <a class="button button-secondary" href="#self-host">{{ __('Self-host with Docker') }}</a>
                                <a class="button button-quiet" href="{{ route('sample.dossier') }}" target="_blank" rel="noopener noreferrer">{{ __('Preview sample PDF') }}</a>
                            </div>
                            <ul class="landing-trust-list">
                                <li>{{ __('Works with any ISP & currency') }}</li>
                                <li>{{ __('French & English PDF dossiers') }}</li>
                                <li>{{ __('Zero paywalled features') }}</li>
                            </ul>
                        </div>

                        <aside class="landing-preview-card card" aria-label="{{ __('Sample reclamation dossier preview') }}">
                            <div class="landing-preview-head">
                                <div>
                                    <p class="dashboard-eyebrow">{{ __('Reclamation dossier') }} #42</p>
                                    <h2>Fibre 100 Mbps</h2>
                                    <p class="muted">{{ __('30-day billing period · 30,000 XOF / mo') }}</p>
                                </div>
                                <span class="badge badge-success">{{ __('PDF + ZIP ready') }}</span>
                            </div>

                            <div class="landing-preview-kpis">
                                <div class="landing-preview-kpi">
                                    <span>{{ __('Recorded outages') }}</span>
                                    <strong>2</strong>
                                </div>
                                <div class="landing-preview-kpi">
                                    <span>{{ __('Recorded downtime') }}</span>
                                    <strong>4 {{ __('full days') }}</strong>
                                </div>
                                <div class="landing-preview-kpi landing-preview-kpi-accent">
                                    <span>{{ __('Calculated deduction') }}</span>
                                    <strong>{{ __('4,000 XOF') }}</strong>
                                </div>
                            </div>

                            <ul class="landing-preview-list">
                                <li>
                                    <div>
                                        <strong>{{ __('04 Jul → 06 Jul') }}</strong>
                                        <span>{{ __('Provider or network issue') }} · INC-2026-0704</span>
                                    </div>
                                    <span class="badge badge-success">{{ __('+2,000 XOF') }}</span>
                                </li>
                                <li>
                                    <div>
                                        <strong>{{ __('18 Jul → 20 Jul') }}</strong>
                                        <span>{{ __('Provider or network issue') }} · INC-2026-0718</span>
                                    </div>
                                    <span class="badge badge-success">{{ __('+2,000 XOF') }}</span>
                                </li>
                            </ul>

                            <div class="landing-preview-foot">
                                <span>{{ __('2 evidence files · 2 provider contacts') }}</span>
                                <a href="{{ route('sample.dossier') }}" target="_blank" rel="noopener noreferrer">{{ __('Open sample A4 PDF') }} →</a>
                            </div>
                        </aside>
                    </div>
                </section>

                <section id="calculator" class="landing-section">
                    <div class="landing-container">
                        <div class="landing-section-head">
                            <p class="dashboard-eyebrow">{{ __('Instant estimate') }}</p>
                            <h2>{{ __('See what your outages are worth') }}</h2>
                            <p>{{ __('Test a monthly subscription price and downtime below before you create an account.') }}</p>
                        </div>

                        <div
                            class="landing-calc card"
                            data-credit-calculator
                            data-label-billable-days="{{ __('billable full days') }}"
                            data-label-billable-day="{{ __('billable full day') }}"
                            data-label-exact-days="{{ __('billable days (exact)') }}"
                            data-label-period="{{ __('of a 30-day billing month') }}"
                        >
                            <div class="landing-calc-inputs">
                                <div class="field">
                                    <label for="calc-price">{{ __('Monthly subscription fee') }}</label>
                                    <input id="calc-price" type="number" min="0" step="100" value="30000" data-calc-price>
                                </div>
                                <div class="field">
                                    <label for="calc-currency">{{ __('Currency') }}</label>
                                    <select id="calc-currency" data-calc-currency>
                                        <option value="XOF" selected>XOF (CFA)</option>
                                        <option value="XAF">XAF (CFA)</option>
                                        <option value="EUR">EUR (€)</option>
                                        <option value="USD">USD ($)</option>
                                        <option value="CAD">CAD ($)</option>
                                        <option value="GBP">GBP (£)</option>
                                        <option value="MAD">MAD</option>
                                        <option value="TND">TND</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="calc-duration">{{ __('Outage duration') }}</label>
                                    <input id="calc-duration" type="number" min="0" step="1" value="4" data-calc-duration>
                                </div>
                                <div class="field">
                                    <label for="calc-unit">{{ __('Duration unit') }}</label>
                                    <select id="calc-unit" data-calc-unit>
                                        <option value="days" selected>{{ __('Days') }}</option>
                                        <option value="hours">{{ __('Hours') }}</option>
                                    </select>
                                </div>
                                <div class="field field-full">
                                    <label for="calc-mode">{{ __('Rounding rule') }}</label>
                                    <select id="calc-mode" data-calc-mode>
                                        <option value="day_floor" selected>{{ __('Full days only (floor — common ISP rule)') }}</option>
                                        <option value="exact">{{ __('Exact pro-rata (by hour)') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div class="landing-calc-output" aria-live="polite">
                                <p class="dashboard-eyebrow">{{ __('Estimated bill deduction') }}</p>
                                <p class="landing-calc-amount" data-calc-result>4,000 XOF</p>
                                <p class="landing-calc-detail" data-calc-detail>4 {{ __('billable full days') }} · 13.3% {{ __('of a 30-day billing month') }}</p>
                                <a class="button button-primary" href="{{ route('register') }}">{{ __('Build a real dossier') }}</a>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="how-it-works" class="landing-section">
                    <div class="landing-container">
                        <div class="landing-section-head">
                            <p class="dashboard-eyebrow">{{ __('How it works') }}</p>
                            <h2>{{ __('Three steps from outage to bill credit') }}</h2>
                        </div>

                        <ol class="landing-steps">
                            <li class="card landing-step-card">
                                <span class="dashboard-step-number">1</span>
                                <h3>{{ __('Set your ISP rules once') }}</h3>
                                <p>{{ __('Add any internet provider, currency, monthly price, and policy rule (per full day or per hour, floor/ceil/exact, or carry-forward).') }}</p>
                            </li>
                            <li class="card landing-step-card">
                                <span class="dashboard-step-number">2</span>
                                <h3>{{ __('Track outages & private proof') }}</h3>
                                <p>{{ __('Log outages manually or run automatic 5-minute uptime checks. Attach router photos, SMS confirmations, and support ticket numbers.') }}</p>
                            </li>
                            <li class="card landing-step-card">
                                <span class="dashboard-step-number">3</span>
                                <h3>{{ __('Export your PDF & ZIP dossier') }}</h3>
                                <p>{{ __('Download a formal A4 reclamation letter in French or English, or a complete ZIP package containing the dossier and every original evidence file.') }}</p>
                            </li>
                        </ol>
                    </div>
                </section>

                <section id="self-host" class="landing-section">
                    <div class="landing-container">
                        <div class="landing-section-head">
                            <p class="dashboard-eyebrow">{{ __('100% Open Source') }}</p>
                            <h2>{{ __('Exact same features everywhere. Zero paywalls.') }}</h2>
                            <p>{{ __('ReclamNet is released under GNU AGPL-3.0. Every feature is free to self-host forever, with no locked enterprise tier.') }}</p>
                        </div>

                        <div class="landing-parity-grid">
                            <article class="card landing-parity-card">
                                <div class="landing-parity-head">
                                    <h3>{{ __('Use online') }}</h3>
                                    <span class="badge badge-success">{{ __('Free') }}</span>
                                </div>
                                <p>{{ __('Start in 30 seconds from your phone or computer with zero server maintenance.') }}</p>
                                <ul class="landing-check-list">
                                    <li>{{ __('Private household-isolated workspace') }}</li>
                                    <li>{{ __('Unlimited outage logs, tickets, and PDF/ZIP exports') }}</li>
                                    <li>{{ __('English and French interface and dossiers') }}</li>
                                    <li>{{ __('One-click permanent account and file deletion') }}</li>
                                </ul>
                                <a class="button button-primary" href="{{ route('register') }}">{{ __('Create free account') }}</a>
                            </article>

                            <article class="card landing-parity-card">
                                <div class="landing-parity-head">
                                    <h3>{{ __('Self-host with Docker') }}</h3>
                                    <span class="badge">AGPL-3.0</span>
                                </div>
                                <p>{{ __('Run ReclamNet on your own VPS, home server, Raspberry Pi, or Coolify instance.') }}</p>
                                <ul class="landing-check-list">
                                    <li>{{ __('Lightweight FrankenPHP + SQLite container') }}</li>
                                    <li>{{ __('Built-in 5-minute uptime monitor scheduler') }}</li>
                                    <li>{{ __('Full control of database and evidence volumes') }}</li>
                                    <li>{{ __('100% identical features to the hosted app') }}</li>
                                </ul>
                                <div class="landing-code-wrap">
                                    <pre class="landing-code"><code data-docker-snippet>git clone https://github.com/mkantem/reclamnet.git
cd reclamnet
APP_KEY="base64:$(openssl rand -base64 32)" docker compose up -d</code></pre>
                                    <button
                                        type="button"
                                        class="button button-secondary landing-copy-btn"
                                        data-copy-snippet
                                        data-copied-label="{{ __('Copied') }}"
                                    >{{ __('Copy command') }}</button>
                                </div>
                                <a class="button button-secondary" href="https://github.com/mkantem/reclamnet" target="_blank" rel="noopener noreferrer">{{ __('View source on GitHub') }}</a>
                            </article>
                        </div>
                    </div>
                </section>
            </main>

            <footer class="landing-footer">
                <div class="landing-container landing-footer-inner">
                    <div>
                        <strong>ReclamNet</strong>
                        <p>{{ __('Private evidence storage · No ads or tracking · Licensed under GNU AGPL-3.0.') }}</p>
                    </div>
                    <div class="landing-footer-links">
                        <a href="{{ route('sample.dossier') }}" target="_blank" rel="noopener noreferrer">{{ __('Sample PDF') }}</a>
                        <a href="https://github.com/mkantem/reclamnet" target="_blank" rel="noopener noreferrer">GitHub</a>
                        <a href="{{ route('legal.privacy') }}">{{ __('Privacy') }}</a>
                        <a href="{{ route('legal.terms') }}">{{ __('Terms') }}</a>
                        <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                        <a href="{{ route('register') }}">{{ __('Create account') }}</a>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
