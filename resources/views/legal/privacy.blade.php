<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Privacy Policy') }} — ReclamNet</title>
        <meta name="description" content="{{ __('How ReclamNet stores, isolates, exports, and deletes your household outage records and evidence files.') }}">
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
                                <h1>Politique de confidentialité</h1>
                                <p class="legal-lead">
                                    ReclamNet collecte uniquement les informations que vous saisissez pour documenter vos coupures internet et préparer vos dossiers de réclamation.
                                </p>
                            </header>

                            <section class="legal-section">
                                <h2>1. Données enregistrées par ReclamNet</h2>
                                <p>Lorsque vous utilisez ReclamNet, l’application conserve uniquement les données nécessaires à votre espace foyer :</p>
                                <ul>
                                    <li><strong>Compte utilisateur :</strong> votre nom, votre adresse e-mail, votre mot de passe haché et vos préférences d’interface (langue, thème, densité).</li>
                                    <li><strong>Coordonnées du foyer (facultatives) :</strong> nom du foyer, numéro de téléphone, adresse du service et fuseau horaire affichés sur vos dossiers PDF exportés.</li>
                                    <li><strong>Dossiers de suivi :</strong> fournisseurs internet, politiques d’indemnisation, abonnements, coupures enregistrées, échanges avec le service client et réclamations.</li>
                                    <li><strong>Fichiers de preuve :</strong> photos du routeur, captures d’écran, SMS ou accusés PDF que vous téléversez sur vos coupures.</li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>2. Stockage privé et isolement</h2>
                                <ul>
                                    <li><strong>Accès strictement cloisonné :</strong> chaque compte dispose d’un espace foyer isolé. Aucun autre utilisateur ne peut consulter vos coupures, vos réclamations ou vos fichiers.</li>
                                    <li><strong>Disque non public :</strong> les fichiers de preuve sont stockés en dehors du répertoire web public et servis uniquement via des routes authentifiées vérifiant la propriété du foyer.</li>
                                    <li><strong>Zéro publicité, zéro pistage :</strong> ReclamNet n’intègre aucun outil publicitaire, aucune régie analytique tierce et aucun traceur comportemental. Seuls les cookies techniques essentiels (session, protection CSRF) et le choix local de thème sont utilisés.</li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>3. Export et suppression des données</h2>
                                <p>Vous gardez le contrôle total de vos données à tout moment :</p>
                                <ul>
                                    <li><strong>Export libre :</strong> téléchargez vos dossiers de réclamation au format PDF A4 ou en archive ZIP complète contenant tous vos fichiers de preuve originaux quand vous le souhaitez.</li>
                                    <li><strong>Suppression définitive en un clic :</strong> vous pouvez supprimer individuellement vos preuves, coupures ou réclamations, ou effacer définitivement votre compte, votre foyer et l’ensemble des fichiers téléversés depuis
                                        @auth
                                            <a href="{{ route('account.settings') }}">les paramètres du compte (/account)</a>.
                                        @else
                                            les paramètres du compte (<code>/account</code>).
                                        @endauth
                                    </li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>4. Instances auto-hébergées et hébergées</h2>
                                <p>
                                    ReclamNet est un logiciel libre (GNU AGPL-3.0) pouvant être utilisé en ligne ou déployé sur votre propre serveur.
                                </p>
                                <ul>
                                    <li><strong>Instance auto-hébergée :</strong> l’opérateur de votre serveur contrôle entièrement l’hébergement, les sauvegardes, les journaux techniques et la durée de conservation des données.</li>
                                    <li><strong>Instance hébergée :</strong> vos données sont conservées uniquement tant que votre compte reste actif et sont effacées dès sa suppression, sous réserve de la rotation habituelle des sauvegardes de sécurité.</li>
                                </ul>
                            </section>
                        @else
                            <header class="legal-header">
                                <p class="dashboard-eyebrow">Legal</p>
                                <h1>Privacy Policy</h1>
                                <p class="legal-lead">
                                    ReclamNet stores only the information you enter to document internet outages and build bill-credit reclamation dossiers.
                                </p>
                            </header>

                            <section class="legal-section">
                                <h2>1. What data ReclamNet stores</h2>
                                <p>When you use ReclamNet, the application stores only the records needed for your household workspace:</p>
                                <ul>
                                    <li><strong>Account information:</strong> your name, email address, hashed password, and interface preferences (language, theme, and density).</li>
                                    <li><strong>Optional household details:</strong> household name, subscriber phone number, service address, and default time zone used on exported PDF dossiers.</li>
                                    <li><strong>Service and claim records:</strong> ISP profiles and compensation rules, subscriptions, recorded outages, customer-service follow-up notes, and claims.</li>
                                    <li><strong>Uploaded evidence files:</strong> router photos, screenshots, SMS confirmations, or PDF receipts you attach to outages.</li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>2. Private storage &amp; isolation</h2>
                                <ul>
                                    <li><strong>Household-scoped isolation:</strong> every account operates inside its own private household workspace. Other users cannot view or access your records or files.</li>
                                    <li><strong>Non-public evidence disk:</strong> uploaded evidence files are stored on a private disk outside the public web root and served only through authenticated, ownership-checked routes.</li>
                                    <li><strong>Zero ads or third-party tracking:</strong> ReclamNet contains no ads, no third-party analytics, and no tracking scripts. Only essential session/CSRF cookies and local theme preferences are used.</li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>3. Data export &amp; deletion</h2>
                                <p>You remain in full control of your records at all times:</p>
                                <ul>
                                    <li><strong>Export anytime:</strong> download any reclamation dossier as an A4 PDF or a complete ZIP archive containing your original evidence files whenever you need them.</li>
                                    <li><strong>One-click permanent deletion:</strong> remove individual evidence files, outages, or claims at any time, or permanently delete your entire account, household records, and all uploaded evidence files from
                                        @auth
                                            <a href="{{ route('account.settings') }}">Account settings (/account)</a>.
                                        @else
                                            Account settings (<code>/account</code>).
                                        @endauth
                                    </li>
                                </ul>
                            </section>

                            <section class="legal-section">
                                <h2>4. Self-hosted vs hosted instances</h2>
                                <p>
                                    ReclamNet is open-source software (GNU AGPL-3.0) that can be used online or deployed on your own infrastructure.
                                </p>
                                <ul>
                                    <li><strong>Self-hosted instances:</strong> your server operator has full control over hosting, backups, server logs, and data retention policies.</li>
                                    <li><strong>Hosted instances:</strong> your data is retained only while your account remains active and is permanently deleted upon account removal, subject to standard encrypted backup rotation.</li>
                                </ul>
                            </section>
                        @endif

                        <footer class="legal-footer-nav">
                            <a href="{{ route('legal.terms') }}">{{ __('Terms of Service') }}</a>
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
                        <a href="{{ route('legal.privacy') }}" aria-current="page">{{ __('Privacy') }}</a>
                        <a href="{{ route('legal.terms') }}">{{ __('Terms') }}</a>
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
