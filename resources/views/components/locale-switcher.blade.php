@php($currentLocale = app()->getLocale())
<form method="POST" action="{{ route('locale.switch') }}" class="locale-switcher" aria-label="{{ __('Language') }}">
    @csrf
    <button
        class="locale-option {{ $currentLocale === 'fr' ? 'locale-option-active' : '' }}"
        type="submit"
        name="locale"
        value="fr"
        aria-pressed="{{ $currentLocale === 'fr' ? 'true' : 'false' }}"
    >FR</button>
    <button
        class="locale-option {{ $currentLocale === 'en' ? 'locale-option-active' : '' }}"
        type="submit"
        name="locale"
        value="en"
        aria-pressed="{{ $currentLocale === 'en' ? 'true' : 'false' }}"
    >EN</button>
</form>
