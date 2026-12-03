const STORAGE_KEY = 'stp-theme';

function storedTheme() {
    try {
        return window.localStorage.getItem(STORAGE_KEY);
    } catch (error) {
        return null;
    }
}

export function currentTheme() {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

export function syncThemeToggles() {
    const dark = currentTheme() === 'dark';
    const label = dark ? 'Switch to light mode' : 'Switch to dark mode';

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', dark ? 'true' : 'false');
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
    });
}

export function applyTheme(theme, persist = false) {
    const dark = theme === 'dark';
    const root = document.documentElement;

    root.classList.toggle('dark', dark);
    root.setAttribute('data-theme', dark ? 'dark' : 'light');
    root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    root.style.colorScheme = dark ? 'dark' : 'light';

    if (persist) {
        try {
            window.localStorage.setItem(STORAGE_KEY, theme);
        } catch (error) {
            /* Ignore storage failures; the theme still applies for this page. */
        }
    }

    syncThemeToggles();
}

export function toggleTheme() {
    applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
}

export function initTheme() {
    syncThemeToggles();

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target.closest('[data-theme-toggle]') : null;

        if (!target) {
            return;
        }

        event.preventDefault();
        toggleTheme();
    });

    // Keep tabs in sync when the preference changes in another tab.
    window.addEventListener('storage', (event) => {
        if (event.key === STORAGE_KEY && event.newValue) {
            applyTheme(event.newValue);
        }
    });

    // Follow the OS only until the visitor makes an explicit choice.
    if (window.matchMedia) {
        const media = window.matchMedia('(prefers-color-scheme: dark)');

        if (media.addEventListener) {
            media.addEventListener('change', (event) => {
                if (storedTheme()) {
                    return;
                }

                applyTheme(event.matches ? 'dark' : 'light');
            });
        }
    }
}

window.STPTheme = { apply: applyTheme, current: currentTheme, toggle: toggleTheme };
