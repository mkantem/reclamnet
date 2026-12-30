<section class="page settings-page">
    <header class="page-header settings-hero">
        <div class="settings-identity">
            <span class="account-avatar account-avatar-lg" aria-hidden="true">{{ $user->initials() }}</span>
            <div>
                <p class="dashboard-eyebrow">{{ __('Account settings') }}</p>
                <h1>{{ $user->name }}</h1>
                <p>{{ $user->email }}</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="button button-secondary" type="submit">{{ __('Log out') }}</button>
        </form>
    </header>

    <div class="settings-tabs" role="tablist" aria-label="{{ __('Account sections') }}">
        <button
            class="settings-tab"
            type="button"
            role="tab"
            id="tab-profile"
            aria-selected="{{ $activeTab === 'profile' ? 'true' : 'false' }}"
            wire:click="setTab('profile')"
        >
            {{ __('Profile & household') }}
        </button>
        <button
            class="settings-tab"
            type="button"
            role="tab"
            id="tab-appearance"
            aria-selected="{{ $activeTab === 'appearance' ? 'true' : 'false' }}"
            wire:click="setTab('appearance')"
        >
            {{ __('Appearance') }}
        </button>
        <button
            class="settings-tab"
            type="button"
            role="tab"
            id="tab-security"
            aria-selected="{{ $activeTab === 'security' ? 'true' : 'false' }}"
            wire:click="setTab('security')"
        >
            {{ __('Security & sessions') }}
        </button>
    </div>

    @if ($activeTab === 'profile')
        <div class="settings-stack" role="tabpanel" aria-labelledby="tab-profile">
            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>{{ __('Personal profile') }}</h2>
                        <p class="field-hint">{{ __('Your name and email identify your account and appear on exported reclamation dossiers.') }}</p>
                    </div>
                </div>

                @if ($profileStatus !== '')
                    <p class="status-banner" role="status">{{ __($profileStatus) }}</p>
                @endif

                <form wire:submit="updateProfile">
                    <div class="form-grid">
                        <div class="field">
                            <label for="account-name">{{ __('Full name') }}</label>
                            <input id="account-name" wire:model="name" type="text" autocomplete="name" required>
                            @error('name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="account-email">{{ __('Email address') }}</label>
                            <input id="account-email" wire:model="email" type="email" autocomplete="username" required>
                            @error('email') <p class="field-error">{{ $message }}</p> @enderror
                            <div class="card-actions">
                                @if ($user->hasVerifiedEmail())
                                    <span class="badge badge-success">{{ __('Verified') }}</span>
                                @else
                                    <span class="badge badge-warning">{{ __('Email not verified') }}</span>
                                    <button
                                        class="button button-secondary"
                                        type="button"
                                        wire:click="resendVerificationEmail"
                                        wire:loading.attr="disabled"
                                        wire:target="resendVerificationEmail"
                                    >
                                        <span wire:loading.remove wire:target="resendVerificationEmail">{{ __('Resend verification email') }}</span>
                                        <span wire:loading wire:target="resendVerificationEmail">{{ __('Sending…') }}</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="field field-full">
                            <label for="profile-current-password">{{ __('Current password (required to change email)') }}</label>
                            <input id="profile-current-password" wire:model="profileCurrentPassword" type="password" autocomplete="current-password">
                            @error('profileCurrentPassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="updateProfile">
                                <span wire:loading.remove wire:target="updateProfile">{{ __('Save profile') }}</span>
                                <span wire:loading wire:target="updateProfile">{{ __('Saving…') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>{{ __('Household & reclamation details') }}</h2>
                        <p class="field-hint">{{ __('Used as subscriber contact details on formal PDF reclamation dossiers.') }}</p>
                    </div>
                </div>

                @if ($householdStatus !== '')
                    <p class="status-banner" role="status">{{ __($householdStatus) }}</p>
                @endif

                <form wire:submit="updateHousehold">
                    <div class="form-grid">
                        <div class="field">
                            <label for="household-name">{{ __('Household name') }}</label>
                            <input id="household-name" wire:model="householdName" type="text" required>
                            @error('householdName') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="household-timezone">{{ __('Default time zone') }}</label>
                            <select id="household-timezone" wire:model="householdTimeZone">
                                @foreach ($timeZones as $tz)
                                    <option value="{{ $tz }}">{{ $tz }}</option>
                                @endforeach
                            </select>
                            @error('householdTimeZone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="household-phone">{{ __('Subscriber phone') }} <span class="optional">{{ __('optional') }}</span></label>
                            <input id="household-phone" wire:model="householdPhone" type="tel" autocomplete="tel" placeholder="+223 70 00 00 00">
                            @error('householdPhone') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <label for="household-address">{{ __('Service address') }} <span class="optional">{{ __('optional') }}</span></label>
                            <textarea id="household-address" wire:model="householdAddress" placeholder="{{ __('Neighborhood, street, or residence details for your ISP billing dossier.') }}"></textarea>
                            @error('householdAddress') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="updateHousehold">
                                <span wire:loading.remove wire:target="updateHousehold">{{ __('Save household details') }}</span>
                                <span wire:loading wire:target="updateHousehold">{{ __('Saving…') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>{{ __('Evidence storage') }}</h2>
                    </div>
                </div>
                <div class="storage-meter">
                    <div class="storage-meter-header">
                        <span class="storage-meter-label">{{ __('Evidence storage usage') }}</span>
                        <span class="storage-meter-value">
                            @if ($storageLimitLabel !== null)
                                {{ __(':used / :limit', ['used' => $storageUsedLabel, 'limit' => $storageLimitLabel]) }}
                            @else
                                {{ __('Used: :used', ['used' => $storageUsedLabel]) }}
                            @endif
                        </span>
                    </div>
                    @if ($storageUsage['percent'] !== null)
                        <div class="storage-meter-bar" role="progressbar" aria-label="{{ __('Evidence storage usage') }}" aria-valuenow="{{ $storageUsage['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="storage-meter-fill {{ $storageUsage['percent'] >= 90 ? 'storage-meter-fill-warning' : '' }}" style="width: {{ min(100, $storageUsage['percent']) }}%"></div>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    @elseif ($activeTab === 'appearance')
        <div class="settings-stack" role="tabpanel" aria-labelledby="tab-appearance">
            @if ($appearanceStatus !== '')
                <p class="status-banner" role="status">{{ __($appearanceStatus) }}</p>
            @endif

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>{{ __('Theme') }}</h2>
                        <p class="field-hint">{{ __('Choose how ReclamNet looks across your devices. Changes apply immediately.') }}</p>
                    </div>
                </div>

                <div class="choice-card-grid" role="radiogroup" aria-label="{{ __('Theme preference') }}">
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
                                <strong>{{ __($label) }}</strong>
                                @if ($themePreference === $value)
                                    <span class="badge">{{ __('Active') }}</span>
                                @endif
                            </span>
                            <span class="choice-card-desc">{{ __($description) }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>{{ __('Interface density') }}</h2>
                        <p class="field-hint">{{ __('Adjust card spacing and list rhythm to match your screen size.') }}</p>
                    </div>
                </div>

                <div class="choice-card-grid choice-card-grid-two" role="radiogroup" aria-label="{{ __('Interface density') }}">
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
                                <strong>{{ __($label) }}</strong>
                                @if ($uiDensity === $value)
                                    <span class="badge">{{ __('Active') }}</span>
                                @endif
                            </span>
                            <span class="choice-card-desc">{{ __($description) }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>{{ __('Language & PDF dossier locale') }}</h2>
                        <p class="field-hint">{{ __('Choose English or French for navigation and exported PDF reclamation dossiers.') }}</p>
                    </div>
                </div>

                <div class="choice-card-grid choice-card-grid-two" role="radiogroup" aria-label="{{ __('Language preference') }}">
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
                                <span class="locale-card-heading">
                                    @if ($value === 'fr')
                                        <svg class="locale-flag locale-flag-md" aria-hidden="true" viewBox="0 0 21 15" fill="none">
                                            <rect width="7" height="15" fill="#0055A4" />
                                            <rect x="7" width="7" height="15" fill="#FFFFFF" />
                                            <rect x="14" width="7" height="15" fill="#EF4135" />
                                        </svg>
                                    @else
                                        <svg class="locale-flag locale-flag-md" aria-hidden="true" viewBox="0 0 21 15" fill="none">
                                            <rect width="21" height="15" fill="#012169" />
                                            <path d="M0 0L21 15M21 0L0 15" stroke="#FFFFFF" stroke-width="3" />
                                            <path d="M0 0L21 15M21 0L0 15" stroke="#C8102E" stroke-width="1.4" />
                                            <path d="M10.5 0V15M0 7.5H21" stroke="#FFFFFF" stroke-width="5" />
                                            <path d="M10.5 0V15M0 7.5H21" stroke="#C8102E" stroke-width="2.8" />
                                        </svg>
                                    @endif
                                    <strong>{{ $label }}</strong>
                                </span>
                                @if ($locale === $value)
                                    <span class="badge">{{ __('Active') }}</span>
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
                        <h2>{{ __('Change password') }}</h2>
                        <p class="field-hint">{{ __('Use a strong password of at least 8 characters that you do not reuse elsewhere.') }}</p>
                    </div>
                </div>

                @if ($passwordStatus !== '')
                    <p class="status-banner" role="status">{{ __($passwordStatus) }}</p>
                @endif

                <form wire:submit="updatePassword">
                    <div class="form-grid">
                        <div class="field field-full">
                            <label for="current-password">{{ __('Current password') }}</label>
                            <input id="current-password" wire:model="currentPassword" type="password" autocomplete="current-password" required>
                            @error('currentPassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="new-password">{{ __('New password') }}</label>
                            <input id="new-password" wire:model="newPassword" type="password" autocomplete="new-password" required>
                            @error('newPassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="new-password-confirmation">{{ __('Confirm new password') }}</label>
                            <input id="new-password-confirmation" wire:model="newPassword_confirmation" type="password" autocomplete="new-password" required>
                        </div>
                        <div class="field field-full">
                            <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="updatePassword">
                                <span wire:loading.remove wire:target="updatePassword">{{ __('Update password') }}</span>
                                <span wire:loading wire:target="updatePassword">{{ __('Updating…') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="form-section">
                <div class="section-header">
                    <div>
                        <h2>{{ __('Active browser sessions') }}</h2>
                        <p class="field-hint">{{ __('Review where your account is signed in and revoke access on other devices.') }}</p>
                    </div>
                </div>

                @if ($sessionsStatus !== '')
                    <p class="status-banner" role="status">{{ __($sessionsStatus) }}</p>
                @endif

                @if (! $supportsSessionList)
                    <p class="field-hint">{{ __('Session tracking is only available when the database session driver is active.') }}</p>
                @elseif ($sessions === [])
                    <p class="field-hint">{{ __('No active database sessions recorded yet.') }}</p>
                @else
                    <div class="timeline-list session-list">
                        @foreach ($sessions as $session)
                            <article class="timeline-item session-item" wire:key="session-{{ $session['id'] }}">
                                <div>
                                    <p class="timeline-title">
                                        {{ $session['device'] }}
                                        @if ($session['is_current'])
                                            <span class="badge badge-success">{{ __('This device') }}</span>
                                        @endif
                                    </p>
                                    <p class="timeline-detail">{{ $session['ip_address'] }} · {{ __('Last active') }} {{ $session['last_active'] }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                <form wire:submit="logoutOtherSessions" class="card-section">
                    <div class="form-grid">
                        <div class="field">
                            <label for="sessions-password">{{ __('Confirm current password to sign out other devices') }}</label>
                            <input id="sessions-password" wire:model="sessionsPassword" type="password" autocomplete="current-password" required>
                            @error('sessionsPassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <button class="button button-secondary" type="submit" wire:loading.attr="disabled" wire:target="logoutOtherSessions">
                                <span wire:loading.remove wire:target="logoutOtherSessions">{{ __('Sign out other sessions') }}</span>
                                <span wire:loading wire:target="logoutOtherSessions">{{ __('Signing out…') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <section class="form-section danger-section">
                <div class="section-header">
                    <div>
                        <h2>{{ __('Delete account') }}</h2>
                        <p class="field-hint">{{ __('Permanently removes your account, household, providers, subscriptions, outages, claims, and uploaded evidence files. This action cannot be undone.') }}</p>
                    </div>
                </div>

                <form wire:submit="deleteAccount">
                    <div class="form-grid">
                        <div class="field">
                            <label for="delete-password">{{ __('Current password') }}</label>
                            <input id="delete-password" wire:model="deletePassword" type="password" autocomplete="current-password" required>
                            @error('deletePassword') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="delete-confirmation">{{ __('Type DELETE to confirm') }}</label>
                            <input id="delete-confirmation" wire:model="deleteConfirmation" type="text" placeholder="DELETE" required>
                            @error('deleteConfirmation') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field field-full">
                            <button class="button button-danger" type="submit" wire:loading.attr="disabled" wire:target="deleteAccount">
                                <span wire:loading.remove wire:target="deleteAccount">{{ __('Permanently delete account') }}</span>
                                <span wire:loading wire:target="deleteAccount">{{ __('Deleting…') }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </section>
        </div>
    @endif
</section>
