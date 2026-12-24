<section class="auth-card card">
    <header class="auth-header">
        <p class="dashboard-eyebrow">Account access</p>
        <h1>Log in</h1>
        <p>Sign in to record fibre outages, keep evidence, and export reclamation dossiers.</p>
    </header>

    @if (session('status'))
        <p class="status-banner" role="status">{{ session('status') }}</p>
    @endif

    <form wire:submit="authenticate" class="auth-form">
        <div class="field">
            <label for="login-email">Email</label>
            <input id="login-email" wire:model="email" type="email" autocomplete="username" required autofocus>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="login-password">Password</label>
            <input id="login-password" wire:model="password" type="password" autocomplete="current-password" required>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field auth-row-between">
            <label>
                <input wire:model="remember" type="checkbox">
                Keep me signed in
            </label>
            <a class="auth-inline-link" href="{{ route('password.request') }}">Forgot password?</a>
        </div>

        <button class="button button-primary auth-submit" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove>Log in</span>
            <span wire:loading>Signing in…</span>
        </button>
    </form>

    <p class="auth-footer">
        Need an account? <a href="{{ route('register') }}">Create an account</a>
    </p>
</section>
