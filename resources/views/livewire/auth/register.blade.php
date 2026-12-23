<section class="auth-card card">
    <header class="auth-header">
        <p class="dashboard-eyebrow">New account</p>
        <h1>Create account</h1>
        <p>Set up your private household record for fibre outages and compensation claims.</p>
    </header>

    <form wire:submit="register" class="auth-form">
        <div class="field">
            <label for="register-name">Full name</label>
            <input id="register-name" wire:model="name" type="text" autocomplete="name" required autofocus>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="register-email">Email</label>
            <input id="register-email" wire:model="email" type="email" autocomplete="username" required>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="register-password">Password</label>
            <input id="register-password" wire:model="password" type="password" autocomplete="new-password" required>
            <p class="field-hint">Use at least 8 characters.</p>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="register-password-confirmation">Confirm password</label>
            <input id="register-password-confirmation" wire:model="password_confirmation" type="password" autocomplete="new-password" required>
        </div>

        <button class="button button-primary auth-submit" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove>Create account</span>
            <span wire:loading>Creating account…</span>
        </button>
    </form>

    <p class="auth-footer">
        Already have an account? <a href="{{ route('login') }}">Log in</a>
    </p>
</section>
