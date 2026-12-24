<section class="page settings-page">
    <header class="page-header settings-hero">
        <div class="settings-identity">
            <span class="account-avatar account-avatar-lg" aria-hidden="true">{{ $user->initials() }}</span>
            <div>
                <p class="dashboard-eyebrow">Account settings</p>
                <h1>{{ $user->name }}</h1>
                <p>{{ $user->email }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="button button-secondary" type="submit">Log out</button>
        </form>
    </header>

    <div class="settings-tabs" role="tablist" aria-label="Account sections">
        <button
            class="settings-tab"
            type="button"
            role="tab"
            id="tab-profile"
            aria-selected="{{ $activeTab === 'profile' ? 'true' : 'false' }}"
            wire:click="setTab('profile')"
        >
            Profile &amp; household
        </button>
        <button
            class="settings-tab"
            type="button"
            role="tab"
            id="tab-appearance"
            aria-selected="{{ $activeTab === 'appearance' ? 'true' : 'false' }}"
            wire:click="setTab('appearance')"
        >
            Appearance
        </button>
        <button
            class="settings-tab"
            type="button"
            role="tab"
            id="tab-security"
            aria-selected="{{ $activeTab === 'security' ? 'true' : 'false' }}"
            wire:click="setTab('security')"
        >
            Security &amp; sessions
        </button>
    </div>

    @if ($activeTab === 'profile')
        <div class="settings-stack" role="tabpanel" aria-labelledby="tab-profile">
            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>Personal profile</h2>
                        <p class="field-hint">Your name and email identify your account and appear on exported reclamation dossiers.</p>
                    </div>
                </div>

                @if ($profileStatus !== '')
                    <p class="status-banner" role="status">{{ $profileStatus }}</p>
                @endif

                <form wire:submit="updateProfile">
                    <div class="form-grid">
                        <div class="field">
                            <label for="account-name">Full name</label>
                            <input id="account-name" wire:model="name" type="text" autocomplete="name" required>
                            @error('name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="account-email">Email address</label>
                            <input id="account-email" wire:model="email" type="email" autocomplete="username" required>
                            @error('email') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="updateProfile">
                                <span wire:loading.remove wire:target="updateProfile">Save profile</span>
                                <span wire:loading wire:target="updateProfile">Saving…</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>Household &amp; reclamation details</h2>
                        <p class="field-hint">Used as subscriber contact details on formal PDF reclamation dossiers.</p>
                    </div>
                </div>

                @if ($householdStatus !== '')
                    <p class="status-banner" role="status">{{ $householdStatus }}</p>
                @endif

                <form wire:submit="updateHousehold">
                    <div class="form-grid">
                        <div class="field">
                            <label for="household-name">Household name</label>
                            <input id="household-name" wire:model="householdName" type="text" required>
                            @error('householdName') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="household-timezone">Default time zone</label>
                            <select id="household-timezone" wire:model="householdTimeZone">
                                @foreach ($timeZones as $tz)
                                    <option value="{{ $tz }}">{{ $tz }}</option>
                                @endforeach
                            </select>
                            @error('householdTimeZone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="household-phone">Subscriber phone <span class="optional">optional</span></label>
                            <input id="household-phone" wire:model="householdPhone" type="tel" autocomplete="tel" placeholder="+223 70 00 00 00">
                            @error('householdPhone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <label for="household-address">Service address <span class="optional">optional</span></label>
                            <textarea id="household-address" wire:model="householdAddress" placeholder="Neighborhood, street, or residence details for your ISP billing dossier."></textarea>
                            @error('householdAddress') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="updateHousehold">
                                <span wire:loading.remove wire:target="updateHousehold">Save household details</span>
                                <span wire:loading wire:target="updateHousehold">Saving…</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>
    @elseif ($activeTab === 'appearance')
        <div class="settings-stack" role="tabpanel" aria-labelledby="tab-appearance">
            @if ($appearanceStatus !== '')
                <p class="status-banner" role="status">{{ $appearanceStatus }}</p>
            @endif

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>Theme</h2>
                        <p class="field-hint">Choose how Connection record looks across your devices. Changes apply immediately.</p>
                    </div>
                </div>

                <div class="choice-card-grid" role="radiogroup" aria-label="Theme preference">
                    @foreach ([
                        'system' => ['System', 'Follows your device light or dark appearance automatically.', 'preview-system'],
                        'light' => ['Light', 'Bright daylight surface with high-contrast slate text.', 'preview-light'],
                        'dark' => ['Dark', 'Low-glare deep navy workspace with crisp teal accents.', 'preview-dark'],
                    ] as $value => [$label, $description, $previewClass])
                        <button
                            type="button"
                            role="radio"
                            aria-checked="{{ $themePreference === $value ? 'true' : 'false' }}"
                            class="choice-card {{ $themePreference === $value ? 'choice-card-active' : '' }}"
                            wire:click="setThemePreference('{{ $value }}')"
                        >
                            <span class="theme-preview {{ $previewClass }}" aria-hidden="true">
                                <span class="theme-preview-sidebar"></span>
                                <span class="theme-preview-body">
                                    <span class="theme-preview-bar"></span>
                                    <span class="theme-preview-tile"></span>
                                </span>
                            </span>
                            <span class="choice-card-title">
                                <strong>{{ $label }}</strong>
                                @if ($themePreference === $value)
                                    <span class="badge">Active</span>
                                @endif
                            </span>
                            <span class="choice-card-desc">{{ $description }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>Interface density</h2>
                        <p class="field-hint">Adjust card spacing and list rhythm to match your screen size.</p>
                    </div>
                </div>

                <div class="choice-card-grid choice-card-grid-two" role="radiogroup" aria-label="Interface density">
                    @foreach ([
                        'comfortable' => ['Comfortable', 'Balanced spacing for desktop and mobile readability.'],
                        'compact' => ['Compact', 'Tighter padding to fit more outages, claims, and metrics on screen.'],
                    ] as $value => [$label, $description])
                        <button
                            type="button"
                            role="radio"
                            aria-checked="{{ $uiDensity === $value ? 'true' : 'false' }}"
                            class="choice-card {{ $uiDensity === $value ? 'choice-card-active' : '' }}"
                            wire:click="setUiDensity('{{ $value }}')"
                        >
                            <span class="choice-card-title">
                                <strong>{{ $label }}</strong>
                                @if ($uiDensity === $value)
                                    <span class="badge">Active</span>
                                @endif
                            </span>
                            <span class="choice-card-desc">{{ $description }}</span>
                        </button>
                    @endforeach
                </div>
            </section>
            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>Language &amp; PDF dossier locale</h2>
                        <p class="field-hint">Choose English or French for navigation and exported PDF reclamation dossiers.</p>
                    </div>
                </div>

                <div class="choice-card-grid choice-card-grid-two" role="radiogroup" aria-label="Language preference">
                    @foreach ([
                        'en' => ['English', 'English navigation and reclamation dossiers.'],
                        'fr' => ['Français', 'Navigation en français et dossiers PDF prêts pour les opérateurs francophones (ex. Moov Africa Mali).'],
                    ] as $value => [$label, $description])
                        <button
                            type="button"
                            role="radio"
                            aria-checked="{{ $locale === $value ? 'true' : 'false' }}"
                            class="choice-card {{ $locale === $value ? 'choice-card-active' : '' }}"
                            wire:click="setLocale('{{ $value }}')"
                        >
                            <span class="choice-card-title">
                                <strong>{{ $label }}</strong>
                                @if ($locale === $value)
                                    <span class="badge">Active</span>
                                @endif
                            </span>
                            <span class="choice-card-desc">{{ $description }}</span>
                        </button>
                    @endforeach
                </div>
            </section>
        </div>
    @else
        <div class="settings-stack" role="tabpanel" aria-labelledby="tab-security">
            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>Change password</h2>
                        <p class="field-hint">Use a strong password of at least 8 characters that you do not reuse elsewhere.</p>
                    </div>
                </div>

                @if ($passwordStatus !== '')
                    <p class="status-banner" role="status">{{ $passwordStatus }}</p>
                @endif

                <form wire:submit="updatePassword">
                    <div class="form-grid">
                        <div class="field field-full">
                            <label for="current-password">Current password</label>
                            <input id="current-password" wire:model="currentPassword" type="password" autocomplete="current-password" required>
                            @error('currentPassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="new-password">New password</label>
                            <input id="new-password" wire:model="newPassword" type="password" autocomplete="new-password" required>
                            @error('newPassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="new-password-confirmation">Confirm new password</label>
                            <input id="new-password-confirmation" wire:model="newPassword_confirmation" type="password" autocomplete="new-password" required>
                        </div>
                        <div class="field field-full">
                            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="updatePassword">
                                <span wire:loading.remove wire:target="updatePassword">Update password</span>
                                <span wire:loading wire:target="updatePassword">Updating…</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>Active browser sessions</h2>
                        <p class="field-hint">Review where your account is signed in and revoke access on other devices.</p>
                    </div>
                </div>

                @if ($sessionsStatus !== '')
                    <p class="status-banner" role="status">{{ $sessionsStatus }}</p>
                @endif

                @if (! $supportsSessionList)
                    <p class="field-hint">Session tracking is only available when the database session driver is active.</p>
                @elseif ($sessions === [])
                    <p class="field-hint">No active database sessions recorded yet.</p>
                @else
                    <div class="timeline-list session-list">
                        @foreach ($sessions as $session)
                            <article class="timeline-item session-item">
                                <div>
                                    <p class="timeline-title">
                                        {{ $session['device'] }}
                                        @if ($session['is_current'])
                                            <span class="badge badge-success">This device</span>
                                        @endif
                                    </p>
                                    <p class="timeline-detail">{{ $session['ip_address'] }} · Last active {{ $session['last_active'] }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                <form wire:submit="logoutOtherSessions" class="card-section">
                    <div class="form-grid">
                        <div class="field">
                            <label for="sessions-password">Confirm current password to sign out other devices</label>
                            <input id="sessions-password" wire:model="sessionsPassword" type="password" autocomplete="current-password" required>
                            @error('sessionsPassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <button class="button button-secondary" type="submit" wire:loading.attr="disabled" wire:target="logoutOtherSessions">
                                <span wire:loading.remove wire:target="logoutOtherSessions">Sign out other sessions</span>
                                <span wire:loading wire:target="logoutOtherSessions">Signing out…</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="form-section danger-section">
                <div class="section-header">
                    <div>
                        <h2>Delete account</h2>
                        <p class="field-hint">Permanently removes your account, household, providers, subscriptions, outages, claims, and uploaded evidence files. This action cannot be undone.</p>
                    </div>
                </div>

                <form wire:submit="deleteAccount">
                    <div class="form-grid">
                        <div class="field">
                            <label for="delete-password">Current password</label>
                            <input id="delete-password" wire:model="deletePassword" type="password" autocomplete="current-password" required>
                            @error('deletePassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="delete-confirmation">Type DELETE to confirm</label>
                            <input id="delete-confirmation" wire:model="deleteConfirmation" type="text" placeholder="DELETE" required>
                            @error('deleteConfirmation') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <button class="button button-danger" type="submit" wire:loading.attr="disabled" wire:target="deleteAccount">
                                <span wire:loading.remove wire:target="deleteAccount">Permanently delete account</span>
                                <span wire:loading wire:target="deleteAccount">Deleting…</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>
    @endif
</section>
