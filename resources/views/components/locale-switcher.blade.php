@php($currentLocale = app()->getLocale())
<form method="POST" action="{{ route('locale.switch') }}" class="locale-switcher" aria-label="{{ __('Language') }}">
    @csrf
    <button
        class="locale-option {{ $currentLocale === 'fr' ? 'locale-option-active' : '' }}"
        type="submit"
        name="locale"
        value="fr"
        aria-pressed="{{ $currentLocale === 'fr' ? 'true' : 'false' }}"
    >
        <svg class="locale-flag" aria-hidden="true" viewBox="0 0 21 15" fill="none">
            <rect width="7" height="15" fill="#0055A4" />
            <rect x="7" width="7" height="15" fill="#FFFFFF" />
            <rect x="14" width="7" height="15" fill="#EF4135" />
        </svg>
        <span>FR</span>
    </button>
    <button
        class="locale-option {{ $currentLocale === 'en' ? 'locale-option-active' : '' }}"
        type="submit"
        name="locale"
        value="en"
        aria-pressed="{{ $currentLocale === 'en' ? 'true' : 'false' }}"
    >
        <svg class="locale-flag" aria-hidden="true" viewBox="0 0 21 15" fill="none">
            <rect width="21" height="15" fill="#012169" />
            <path d="M0 0L21 15M21 0L0 15" stroke="#FFFFFF" stroke-width="3" />
            <path d="M0 0L21 15M21 0L0 15" stroke="#C8102E" stroke-width="1.4" />
            <path d="M10.5 0V15M0 7.5H21" stroke="#FFFFFF" stroke-width="5" />
            <path d="M10.5 0V15M0 7.5H21" stroke="#C8102E" stroke-width="2.8" />
        </svg>
        <span>EN</span>
    </button>
</form>
