/**
 * Main application script - Flashcards Leitner (MemoSwipe)
 * ES6 Module - Theme system (light/dark/system) & global UI behaviors
 */

export function applyThemePreference(preference) {
    const normalized = ['light', 'dark', 'system'].includes(preference) ? preference : 'system';
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    const effective = normalized === 'system' ? (prefersDark ? 'dark' : 'light') : normalized;

    document.documentElement.setAttribute('data-theme', effective);
    document.documentElement.setAttribute('data-theme-preference', normalized);
    localStorage.setItem('theme', normalized);
}

document.addEventListener('DOMContentLoaded', () => {
    const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    if (mediaQuery && typeof mediaQuery.addEventListener === 'function') {
        mediaQuery.addEventListener('change', () => {
            const pref = localStorage.getItem('theme') || 'system';
            if (pref === 'system') {
                applyThemePreference('system');
            }
        });
    }

    const themeToggleBtn = document.querySelector('[data-theme-toggle]');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'dark';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            applyThemePreference(newTheme);
        });
    }

    document.querySelectorAll('.alert-dismissible').forEach((alert) => {
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alert.hidden = true;
            });
        }
    });
});
