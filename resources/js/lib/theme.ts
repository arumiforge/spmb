/**
 * Light/dark theme per browser (D-078, D-142). The root Blade view (resources/views/app.blade.php) applies the saved
 * choice before paint; this module reads and changes it afterwards. Light is the default.
 */
export type Theme = 'light' | 'dark';

export const THEME_KEY = 'spmb-theme';

export function getTheme(): Theme {
    if (typeof document !== 'undefined' && document.documentElement.classList.contains('dark')) {
        return 'dark';
    }

    try {
        return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light';
    } catch {
        return 'light';
    }
}

export function setTheme(theme: Theme): void {
    document.documentElement.classList.toggle('dark', theme === 'dark');

    try {
        localStorage.setItem(THEME_KEY, theme);
    } catch {
        // Private mode or blocked storage: the choice lasts until the next full page load.
    }
}

/** Forces the light theme on pages that never show dark (sign-in), without changing the saved choice. */
export function forceLight(): () => void {
    const root = document.documentElement;
    const wasDark = root.classList.contains('dark');
    root.classList.remove('dark');

    return () => root.classList.toggle('dark', wasDark);
}
