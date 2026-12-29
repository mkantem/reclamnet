<section class="auth-card card">
    <header class="auth-header">
        <p class="dashboard-eyebrow">{{ __('Account recovery') }}</p>
        <h1>{{ __('Reset password') }}</h1>
        <p>{{ __('Enter your account email to receive a password reset link.') }}</p>
    </header>

    @if ($statusMessage !== '')
        <p class="status-banner" role="status">{{ __($statusMessage) }}</p>
    @endif

    <form wire:submit="sendResetLink" class="auth-form">
        <div class="field">
            <label for="forgot-email">{{ __('Email') }}</label>
            <input id="forgot-email" wire:model="email" type="email" autocomplete="username" required autofocus>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <button class="button button-primary auth-submit" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove>{{ __('Send reset link') }}</span>
            <span wire:loading>{{ __('Sending…') }}</span>
        </button>
    </form>

    <p class="auth-footer">
        {{ __('Remembered your password?') }} <a href="{{ route('login') }}">{{ __('Back to log in') }}</a>
    </p>
</section>
