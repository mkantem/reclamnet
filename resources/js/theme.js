const STORAGE_KEY = 'theme';
const DARK_MEDIA_QUERY = '(prefers-color-scheme: dark)';

function getStoredTheme() {
    try {
        const value = localStorage.getItem(STORAGE_KEY);

        return value === 'dark' || value === 'light' ? value : null;
    } catch {
        return null;
    }
}

function getUserThemePreference() {
    const value = document.documentElement.dataset.userTheme;

    return value === 'dark' || value === 'light' ? value : null;
}

function setStoredTheme(theme) {
    try {
        if (theme === null) {
            localStorage.removeItem(STORAGE_KEY);
        } else {
            localStorage.setItem(STORAGE_KEY, theme);
        }
    } catch {
        // Ignore storage errors in restricted browsing contexts.
    }
}

function getSystemTheme() {
    return window.matchMedia?.(DARK_MEDIA_QUERY).matches ? 'dark' : 'light';
}

function getResolvedTheme() {
    return getStoredTheme() ?? getUserThemePreference() ?? getSystemTheme();
}

function applyTheme(theme) {
    document.documentElement.dataset.theme = theme;

    const isDark = theme === 'dark';

    for (const toggle of document.querySelectorAll('[data-theme-toggle]')) {
        toggle.setAttribute('aria-checked', isDark ? 'true' : 'false');
    }
}

function applyDensity(density) {
    if (density === 'compact' || density === 'comfortable') {
        document.documentElement.dataset.density = density;
    }
}

function toggleTheme() {
    const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';

    setStoredTheme(nextTheme);
    applyTheme(nextTheme);
}

export function initTheme() {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => applyTheme(getResolvedTheme()), { once: true });
    } else {
        applyTheme(getResolvedTheme());
    }

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target.closest('[data-theme-toggle]') : null;

        if (target) {
            toggleTheme();
        }
    });

    document.addEventListener('livewire:navigated', () => {
        applyTheme(getResolvedTheme());
    });

    window.addEventListener('appearance-updated', (event) => {
        const detail = event.detail ?? {};

        if (detail.theme === 'system') {
            document.documentElement.dataset.userTheme = 'system';
            setStoredTheme(null);
            applyTheme(getSystemTheme());
        } else if (detail.theme === 'light' || detail.theme === 'dark') {
            document.documentElement.dataset.userTheme = detail.theme;
            setStoredTheme(detail.theme);
            applyTheme(detail.theme);
        }

        if (detail.density) {
            applyDensity(detail.density);
        }
    });

    window.matchMedia?.(DARK_MEDIA_QUERY).addEventListener('change', (event) => {
        if (getStoredTheme() === null && getUserThemePreference() === null) {
            applyTheme(event.matches ? 'dark' : 'light');
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY) {
            applyTheme(getResolvedTheme());
        }
    });
}
