<section class="auth-card card">
    <header class="auth-header">
        <p class="dashboard-eyebrow">Account recovery</p>
        <h1>Set new password</h1>
        <p>Choose a new password for your Connection record account.</p>
    </header>

    <form wire:submit="resetPassword" class="auth-form">
        <div class="field">
            <label for="reset-email">Email</label>
            <input id="reset-email" wire:model="email" type="email" autocomplete="username" required>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="reset-password">New password</label>
            <input id="reset-password" wire:model="password" type="password" autocomplete="new-password" required autofocus>
            <p class="field-hint">Use at least 8 characters.</p>
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="reset-password-confirmation">Confirm new password</label>
            <input id="reset-password-confirmation" wire:model="password_confirmation" type="password" autocomplete="new-password" required>
        </div>

        <button class="button button-primary auth-submit" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove>Save new password</span>
            <span wire:loading>Saving…</span>
        </button>
    </form>
</section>
