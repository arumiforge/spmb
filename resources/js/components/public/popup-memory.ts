import type { HomePopupData } from './types';

const KEY = 'spmb-popup';

function today(): string {
    const d = new Date();

    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function readSeen(): { v?: number; d?: string } | null {
    try {
        return JSON.parse(window.localStorage.getItem(KEY) ?? 'null') as { v?: number; d?: string } | null;
    } catch {
        return null;
    }
}

/**
 * Whether the visitor should see this version of the popup (same rules and storage as resources/js/popup.js):
 * once = until the school saves a new version, daily = once a day, always = every visit.
 */
export function shouldShowPopup(version: number, frequency: HomePopupData['frequency']): boolean {
    if (frequency === 'always') {
        return true;
    }

    const seen = readSeen();

    if (!seen || seen.v !== version) {
        return true;
    }

    return frequency === 'daily' && seen.d !== today();
}

export function rememberPopup(version: number): void {
    try {
        window.localStorage.setItem(KEY, JSON.stringify({ v: version, d: today() }));
    } catch {
        // Private mode or blocked storage: the popup shows again next time.
    }
}
