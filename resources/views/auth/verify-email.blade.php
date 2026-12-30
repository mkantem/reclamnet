<x-layouts.guest :title="__('Verify email').' — ReclamNet'">
    <section class="auth-card card">
        <header class="auth-header">
            <p class="dashboard-eyebrow">{{ __('Email verification') }}</p>
            <h1>{{ __('Verify your email address') }}</h1>
            <p>{{ __('We sent a verification link to :email. Click the link in that email to finish activating your account.', ['email' => auth()->user()->email]) }}</p>
        </header>

        @if (session('status'))
            <p class="status-banner" role="status">{{ __(session('status')) }}</p>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="auth-form">
            @csrf
            <button class="button button-primary auth-submit" type="submit">
                {{ __('Resend verification email') }}
            </button>
        </form>

        <div class="auth-footer auth-row-between">
            <a class="auth-inline-link" href="{{ route('account.settings') }}">{{ __('Update email in account settings') }}</a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="button button-quiet button-sm" type="submit">{{ __('Log out') }}</button>
            </form>
        </div>
    </section>
</x-layouts.guest>
