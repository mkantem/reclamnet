<section class="auth-card card">
    <header class="auth-header">
        <p class="dashboard-eyebrow">{{ __('New account') }}</p>
        <h1>{{ __('Create account') }}</h1>
        <p>{{ __('Set up your private household record for fibre outages and compensation claims.') }}</p>
    </header>

    <form wire:submit="register" class="auth-form">
        <div class="field">
            <label for="register-name">{{ __('Full name') }}</label>
            <input id="register-name" wire:model="name" type="text" autocomplete="name" required autofocus>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="register-email">{{ __('Email') }}</label>
            <input id="register-email" wire:model="email" type="email" autocomplete="username" required>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="register-password">{{ __('Password') }}</label>
            <input id="register-password" wire:model="password" type="password" autocomplete="new-password" required>
            <p class="field-hint">{{ __('Use at least 8 characters.') }}</p>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="register-password-confirmation">{{ __('Confirm password') }}</label>
            <input id="register-password-confirmation" wire:model="password_confirmation" type="password" autocomplete="new-password" required>
        </div>

        <button class="button button-primary auth-submit" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove>{{ __('Create account') }}</span>
            <span wire:loading>{{ __('Creating account…') }}</span>
        </button>

        <p class="legal-auth-note">
            {!! __('By creating an account, you agree to the :terms and :privacy.', [
                'terms' => '<a href="'.e(route('legal.terms')).'">'.e(__('Terms of Service')).'</a>',
                'privacy' => '<a href="'.e(route('legal.privacy')).'">'.e(__('Privacy Policy')).'</a>',
            ]) !!}
        </p>
    </form>

    <p class="auth-footer">
        {{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a>
    </p>
</section>
