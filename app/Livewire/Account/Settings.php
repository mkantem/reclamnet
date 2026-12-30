<?php

namespace App\Livewire\Account;

use App\Models\Evidence;
use App\Models\User;
use App\Services\CurrentHousehold;
use App\Services\EvidenceQuotaService;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Settings extends Component
{
    #[Url(as: 'tab')]
    public string $activeTab = 'profile';

    public string $name = '';

    public string $email = '';

    public string $profileCurrentPassword = '';

    public string $householdName = '';

    public string $householdTimeZone = 'UTC';

    public string $householdPhone = '';

    public string $householdAddress = '';

    public string $themePreference = 'system';

    public string $uiDensity = 'comfortable';

    public string $locale = 'en';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPassword_confirmation = '';

    public string $sessionsPassword = '';

    public string $deletePassword = '';

    public string $deleteConfirmation = '';

    public string $profileStatus = '';

    public string $householdStatus = '';

    public string $appearanceStatus = '';

    public string $passwordStatus = '';

    public string $sessionsStatus = '';

    public function mount(): void
    {
        if (! in_array($this->activeTab, ['profile', 'appearance', 'security'], true)) {
            $this->activeTab = 'profile';
        }

        $user = $this->currentUser();
        $household = app(CurrentHousehold::class)->ensureForUser($user);

        $this->name = $user->name;
        $this->email = $user->email;
        $this->householdName = $household->name;
        $this->householdTimeZone = $household->time_zone ?: 'UTC';
        $this->householdPhone = $household->phone ?? '';
        $this->householdAddress = $household->address ?? '';
        $this->themePreference = in_array($user->theme_preference, User::THEME_PREFERENCES, true)
            ? $user->theme_preference
            : 'system';
        $this->uiDensity = in_array($user->ui_density, User::UI_DENSITIES, true)
            ? $user->ui_density
            : 'comfortable';
        $this->locale = in_array($user->locale, User::LOCALES, true)
            ? $user->locale
            : 'en';
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['profile', 'appearance', 'security'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function updateProfile(): void
    {
        $this->name = trim($this->name);
        $this->email = Str::lower(trim($this->email));

        $user = $this->currentUser();
        $oldEmail = $user->email;
        $emailChanged = $this->email !== $oldEmail;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];

        if ($emailChanged) {
            $rules['profileCurrentPassword'] = ['required', 'string', 'current_password:web'];
        }

        $data = $this->validate($rules, [], [
            'profileCurrentPassword' => 'current password',
        ]);

        if ($emailChanged) {
            $throttleKey = 'verify-resend|'.$user->id;

            if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
                $seconds = RateLimiter::availableIn($throttleKey);

                throw ValidationException::withMessages([
                    'email' => __('Too many verification email requests. Try again in :seconds seconds.', ['seconds' => $seconds]),
                ]);
            }

            RateLimiter::hit($throttleKey, 60);
        }

        DB::transaction(function () use ($user, $data, $emailChanged, $oldEmail): void {
            $user->forceFill([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
            ])->save();

            if ($emailChanged) {
                DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))
                    ->where('email', $oldEmail)
                    ->delete();
            }
        });

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        $this->name = $user->name;
        $this->email = $user->email;
        $this->reset('profileCurrentPassword');
        $this->profileStatus = 'Profile details saved.';
    }

    public function resendVerificationEmail(): void
    {
        $user = $this->currentUser();

        if ($user->hasVerifiedEmail()) {
            return;
        }

        $throttleKey = 'verify-resend|'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('Too many verification email requests. Try again in :seconds seconds.', ['seconds' => $seconds]),
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $user->sendEmailVerificationNotification();

        $this->profileStatus = 'A new verification link has been sent to your email address.';
    }

    public function updateHousehold(): void
    {
        $data = $this->validate([
            'householdName' => ['required', 'string', 'max:255'],
            'householdTimeZone' => ['required', 'timezone'],
            'householdPhone' => ['nullable', 'string', 'max:50'],
            'householdAddress' => ['nullable', 'string', 'max:500'],
        ]);

        $household = app(CurrentHousehold::class)->ensureForUser($this->currentUser());
        $household->update([
            'name' => trim($data['householdName']),
            'time_zone' => $data['householdTimeZone'],
            'phone' => trim($data['householdPhone']) !== '' ? trim($data['householdPhone']) : null,
            'address' => trim($data['householdAddress']) !== '' ? trim($data['householdAddress']) : null,
        ]);

        $this->householdStatus = 'Household details saved.';
    }

    public function setThemePreference(string $preference): void
    {
        if (! in_array($preference, User::THEME_PREFERENCES, true)) {
            return;
        }

        $this->themePreference = $preference;
        $this->currentUser()->update(['theme_preference' => $preference]);
        $this->appearanceStatus = 'Appearance preference saved.';

        $this->dispatch('appearance-updated', theme: $preference, density: $this->uiDensity);
    }

    public function setUiDensity(string $density): void
    {
        if (! in_array($density, User::UI_DENSITIES, true)) {
            return;
        }

        $this->uiDensity = $density;
        $this->currentUser()->update(['ui_density' => $density]);
        $this->appearanceStatus = 'Interface density saved.';

        $this->dispatch('appearance-updated', theme: $this->themePreference, density: $density);
    }

    public function setLocale(string $locale): void
    {
        if (! in_array($locale, User::LOCALES, true)) {
            return;
        }

        $this->locale = $locale;
        $this->currentUser()->update(['locale' => $locale]);
        session()->put('locale', $locale);
        App::setLocale($locale);
        $this->appearanceStatus = $locale === 'fr'
            ? 'Langue enregistrée (Français). Les dossiers PDF et la navigation utiliseront le français.'
            : 'Language saved (English). PDF dossiers and navigation will use English.';

        $this->redirectRoute('account.settings', ['tab' => 'appearance']);
    }

    public function updatePassword(): void
    {
        $user = $this->currentUser();
        $throttleKey = 'password-change|'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'currentPassword' => __('Too many password change attempts. Try again in :seconds seconds.', ['seconds' => $seconds]),
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $data = $this->validate([
            'currentPassword' => ['required', 'string', 'current_password:web'],
            'newPassword' => ['required', 'string', 'confirmed', Password::min(8)],
        ], [], [
            'currentPassword' => 'current password',
            'newPassword' => 'new password',
        ]);

        $user->forceFill([
            'password' => $data['newPassword'],
            'remember_token' => Str::random(60),
        ])->save();

        Auth::logoutOtherDevices($data['newPassword']);
        Session::regenerate();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', Session::getId())
                ->delete();
        }

        RateLimiter::clear($throttleKey);

        $this->reset('currentPassword', 'newPassword', 'newPassword_confirmation');
        $this->passwordStatus = 'Password updated.';
    }

    public function logoutOtherSessions(): void
    {
        $user = $this->currentUser();
        $throttleKey = 'sessions-logout|'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'sessionsPassword' => __('Too many attempts. Try again in :seconds seconds.', ['seconds' => $seconds]),
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $data = $this->validate([
            'sessionsPassword' => ['required', 'string', 'current_password:web'],
        ], [], [
            'sessionsPassword' => 'current password',
        ]);

        Auth::logoutOtherDevices($data['sessionsPassword']);

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', Session::getId())
                ->delete();
        }

        RateLimiter::clear($throttleKey);

        $this->reset('sessionsPassword');
        $this->sessionsStatus = 'Signed out of all other browser sessions.';
    }

    public function deleteAccount(): void
    {
        $user = $this->currentUser();
        $throttleKey = 'account-delete|'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'deletePassword' => __('Too many account deletion attempts. Try again in :seconds seconds.', ['seconds' => $seconds]),
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $this->validate([
            'deletePassword' => ['required', 'string', 'current_password:web'],
            'deleteConfirmation' => ['required', 'in:DELETE'],
        ], [
            'deleteConfirmation.in' => 'Type DELETE in capital letters to confirm account removal.',
        ], [
            'deletePassword' => 'current password',
        ]);

        $evidencePaths = DB::transaction(function () use ($user): array {
            $paths = Evidence::query()
                ->whereHas('outage.subscription.household', fn ($query) => $query->where('user_id', $user->id))
                ->pluck('stored_name')
                ->all();

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }

            DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))
                ->where('email', $user->email)
                ->delete();

            $user->delete();

            return $paths;
        });

        RateLimiter::clear($throttleKey);
        $user->setRememberToken('');
        Auth::guard('web')->logout();

        $disk = Storage::disk('evidence');
        foreach ($evidencePaths as $path) {
            if (is_string($path) && Str::startsWith($path, 'outage-evidence/') && ! str_contains($path, '..')) {
                $disk->delete($path);
            }
        }

        Session::invalidate();
        Session::regenerateToken();

        $this->redirectRoute('login');
    }

    public function render(EvidenceQuotaService $quota, CurrentHousehold $household): View
    {
        $user = $this->currentUser();
        $storageUsage = $quota->summary($household);

        return view('livewire.account.settings', [
            'user' => $user,
            'timeZones' => $this->timeZoneOptions(),
            'sessions' => $this->activeSessions($user),
            'supportsSessionList' => config('session.driver') === 'database',
            'storageUsage' => $storageUsage,
            'storageUsedLabel' => $quota->formatBytes($storageUsage['used_bytes']),
            'storageLimitLabel' => $storageUsage['limit_bytes'] !== null
                ? $quota->formatBytes($storageUsage['limit_bytes'])
                : null,
        ])->layout('components.layouts.app');
    }

    private function currentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    /** @return list<string> */
    private function timeZoneOptions(): array
    {
        $priority = [
            'UTC',
            'Africa/Bamako',
            'Africa/Dakar',
            'Africa/Abidjan',
            'Africa/Accra',
            'Africa/Lagos',
            'Africa/Casablanca',
            'Europe/Paris',
            'Europe/London',
            'America/New_York',
        ];

        $all = DateTimeZone::listIdentifiers();

        return array_values(array_unique([...$priority, ...$all]));
    }

    /** @return list<array{id: string, device: string, ip_address: string, last_active: string, is_current: bool}> */
    private function activeSessions(User $user): array
    {
        if (config('session.driver') !== 'database') {
            return [];
        }

        $currentId = Session::getId();

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (string) $row->id,
                'device' => $this->describeAgent((string) ($row->user_agent ?? '')),
                'ip_address' => (string) ($row->ip_address ?: 'Unknown IP'),
                'last_active' => CarbonImmutable::createFromTimestamp((int) $row->last_activity)->diffForHumans(),
                'is_current' => (string) $row->id === $currentId,
            ])
            ->all();
    }

    private function describeAgent(string $agent): string
    {
        if ($agent === '') {
            return 'Unknown browser';
        }

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        $platform = match (true) {
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'Macintosh') || str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        return "{$browser} on {$platform}";
    }
}
