@php($evidenceQuotaMb = (int) config('reclamnet.evidence_storage_quota_mb', 50))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Terms of Service') }} — ReclamNet</title>
        <meta name="description" content="{{ __('Terms of use, non-legal-advice notice, fair-use limits, and GNU AGPL-3.0 license terms for ReclamNet.') }}">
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
                    <a class="brand" href="{{ auth()->check() ? route('home') : route('landing') }}">
                        <svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="none">
                            <path d="M5 8.5a10 10 0 0 1 14 0M8 12a5.7 5.7 0 0 1 8 0M11 15.5a1.4 1.4 0 0 1 2 0" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            <circle cx="12" cy="19" r="1.5" fill="currentColor" />
                        </svg>
                        <span>ReclamNet</span>
                    </a>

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
                        @auth
                            <a class="button button-quiet" href="{{ route('home') }}">{{ __('Back to dashboard') }}</a>
                        @else
                            <a class="button button-quiet" href="{{ route('landing') }}">{{ __('Back to home') }}</a>
                        @endauth
                    </div>
                </div>
            </header>

            <main class="legal-main">
                <div class="landing-container legal-container">
                    <article class="card legal-article">
                        @if (app()->getLocale() === 'fr')
                            <header class="legal-header">
                                <p class="dashboard-eyebrow">Mentions légales</p>
                                <h1>Conditions d’utilisation</h1>
                                <p class="legal-lead">
                                    Ces conditions expliquent le rôle de ReclamNet, vos responsabilités en tant qu’utilisateur et la licence open source du logiciel.
                                </p>
                            </header>

                            <section class="legal-section">
                                <h2>1. Objet et absence de conseil juridique</h2>
                                <p>
                                    ReclamNet est un outil personnel de suivi permettant de documenter vos coupures internet, d’organiser vos pièces justificatives et d’estimer des déductions de facture selon les règles fournisseur que vous configurez.
                                </p>
                                <p>
                                    L’application ne constitue pas un conseil juridique ou réglementaire et ne garantit pas l’approbation d’une demande d’avoir ou de remboursement par votre fournisseur d’accès à internet.
                                </p>
                            </section>

                            <section class="legal-section">
                                <h2>2. Responsabilité de l’utilisateur</h2>
                                <ul>
                                    <li>Vous êtes responsable de l’exactitude des horaires de coupure, des échanges enregistrés et des fichiers de preuve téléversés dans votre espace.</li>
                                    <li>Vous devez vérifier les conditions contractuelles réelles de votre fournisseur et la réglementation applicable avant de soumettre une réclamation.</li>
                                    <li>Vous vous engagez à ne téléverser que des fichiers que vous êtes autorisé à détenir et à ne pas utiliser le service pour stocker des contenus illicites ou sans lien avec le suivi de vos services.</li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>3. Limites d’usage raisonnable sur les instances hébergées</h2>
                                <ul>
                                    @if ($evidenceQuotaMb > 0)
                                        <li><strong>Quota de stockage des preuves :</strong> cette instance applique une limite de stockage de <strong>{{ $evidenceQuotaMb }} Mo</strong> par foyer pour les fichiers de preuve téléversés.</li>
                                    @else
                                        <li><strong>Stockage des preuves :</strong> aucun quota strict de stockage de preuves n’est activé sur cette instance, sous réserve d’un usage raisonnable des ressources du serveur.</li>
                                    @endif
                                    <li><strong>Protection contre les abus :</strong> des limites de débit et des protections techniques peuvent restreindre les requêtes automatisées abusives, les tentatives de force brute ou tout usage perturbant la disponibilité du service.</li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>4. Licence open source et absence de garantie</h2>
                                <p>
                                    ReclamNet est distribué sous licence libre <strong>GNU AGPL-3.0</strong>. Les instances auto-hébergées et les instances hébergées proposent exactement les mêmes fonctionnalités, sans offre verrouillée.
                                </p>
                                <p>
                                    Le logiciel est fourni « en l’état », sans garantie d’aucune sorte, explicite ou implicite, y compris quant à sa disponibilité continue ou son adéquation à un usage particulier.
                                </p>
                            </section>
                        @else
                            <header class="legal-header">
                                <p class="dashboard-eyebrow">Legal</p>
                                <h1>Terms of Service</h1>
                                <p class="legal-lead">
                                    These terms explain what ReclamNet is built for, your responsibilities as a user, and the open-source license governing the software.
                                </p>
                            </header>

                            <section class="legal-section">
                                <h2>1. Purpose &amp; non-legal-advice notice</h2>
                                <p>
                                    ReclamNet is a personal documentation tool designed to help you log internet outages, organize supporting evidence, and estimate potential bill credits from the provider rules you configure.
                                </p>
                                <p>
                                    ReclamNet does not provide legal or regulatory advice, and generating or sending a PDF or ZIP dossier does not guarantee that your ISP will approve or apply a bill deduction.
                                </p>
                            </section>

                            <section class="legal-section">
                                <h2>2. User responsibility</h2>
                                <ul>
                                    <li>You are responsible for the accuracy of the outage timestamps, customer-service follow-ups, and evidence files you record or upload.</li>
                                    <li>You are responsible for verifying your ISP’s actual contractual terms, service-level agreements, and local consumer rules before submitting any claim.</li>
                                    <li>Only upload files you have the right to store and share, and do not use the service to host unlawful or unrelated content.</li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>3. Fair-use limits on hosted instances</h2>
                                <ul>
                                    @if ($evidenceQuotaMb > 0)
                                        <li><strong>Evidence storage quota:</strong> this instance enforces a per-household evidence storage limit of <strong>{{ $evidenceQuotaMb }} MB</strong> for uploaded files.</li>
                                    @else
                                        <li><strong>Evidence storage:</strong> no fixed evidence storage quota is enforced on this instance, subject to reasonable use of server resources.</li>
                                    @endif
                                    <li><strong>Abuse and rate limits:</strong> hosted instances apply request rate limits and anti-abuse safeguards and may throttle or suspend accounts engaged in abusive traffic or attempts to disrupt service availability.</li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>4. Open-source license &amp; warranty</h2>
                                <p>
                                    ReclamNet is released under the <strong>GNU AGPL-3.0</strong> open-source license. Self-hosted and hosted instances provide the exact same features with no paywalled tier.
                                </p>
                                <p>
                                    The software is provided “as is”, without warranty of any kind, express or implied, including any warranty of merchantability, fitness for a particular purpose, or uninterrupted availability.
                                </p>
                            </section>
                        @endif

                        <footer class="legal-footer-nav">
                            <a href="{{ route('legal.privacy') }}">{{ __('Privacy Policy') }}</a>
                            @auth
                                <a href="{{ route('home') }}">{{ __('Back to dashboard') }}</a>
                            @else
                                <a href="{{ route('landing') }}">{{ __('Back to home') }}</a>
                            @endauth
                        </footer>
                    </article>
                </div>
            </main>

            <footer class="landing-footer">
                <div class="landing-container landing-footer-inner">
                    <div>
                        <strong>ReclamNet</strong>
                        <p>{{ __('Private evidence storage · No ads or tracking · Licensed under GNU AGPL-3.0.') }}</p>
                    </div>
                    <div class="landing-footer-links">
                        <a href="{{ route('legal.privacy') }}">{{ __('Privacy') }}</a>
                        <a href="{{ route('legal.terms') }}" aria-current="page">{{ __('Terms') }}</a>
                        <a href="https://github.com/mkantem/reclamnet" target="_blank" rel="noopener noreferrer">GitHub</a>
                        @auth
                            <a href="{{ route('home') }}">{{ __('Dashboard') }}</a>
                        @else
                            <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                            <a href="{{ route('register') }}">{{ __('Create account') }}</a>
                        @endauth
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
