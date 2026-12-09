import { isPhase, type Phase } from './steps';

/**
 * Browser draft of the typed values (never files, statement ticks or the honeypot), so a closed tab or a
 * dropped connection does not lose the form. Every storage call is wrapped: private windows and blocked site
 * data throw or return nothing, and the page must work without it.
 */
export const DRAFT_KEY = 'spmb-daftar-draft';
export const DRAFT_VERSION = 1;
export const DRAFT_MAX_AGE = 7 * 24 * 60 * 60 * 1000;

export interface Draft {
    version: 1;
    savedAt: number;
    step: Phase;
    classId: string;
    values: Record<string, string>;
}

/** Keys that never go into the draft. */
const SKIPPED = new Set(['website', 'statements']);

/** localStorage, or null when the browser refuses it (or on the server). */
export function draftStorage(): Storage | null {
    try {
        return typeof window === 'undefined' ? null : window.localStorage;
    } catch {
        return null;
    }
}

/** Only string values of known shape; files, ticks and the honeypot stay out. */
export function draftValues(values: Record<string, unknown>): Record<string, string> {
    const out: Record<string, string> = {};
    for (const [key, value] of Object.entries(values)) {
        if (!SKIPPED.has(key) && typeof value === 'string') {
            out[key] = value;
        }
    }

    return out;
}

/** True when the draft holds something worth keeping (a class or any typed value besides the defaults). */
export function hasContent(values: Record<string, string>, defaults: Record<string, string> = {}): boolean {
    return Object.entries(values).some(([key, value]) => value.trim() !== '' && value !== (defaults[key] ?? ''));
}

export function saveDraft(
    storage: Storage | null,
    draft: Omit<Draft, 'version' | 'savedAt'>,
    now: number = Date.now(),
): boolean {
    if (!storage) {
        return false;
    }
    try {
        const full: Draft = { version: DRAFT_VERSION, savedAt: now, ...draft, values: draftValues(draft.values) };
        storage.setItem(DRAFT_KEY, JSON.stringify(full));

        return true;
    } catch {
        return false;
    }
}

export function clearDraft(storage: Storage | null): void {
    try {
        storage?.removeItem(DRAFT_KEY);
    } catch {
        // Storage blocked: nothing to clear.
    }
}

/**
 * The saved draft, or null when there is none, it is broken, older than 7 days, of another version, or its
 * class no longer exists (`classIds`: the ids of the classes on the page, as strings).
 */
export function loadDraft(storage: Storage | null, classIds: string[], now: number = Date.now()): Draft | null {
    let raw: string | null;
    try {
        raw = storage?.getItem(DRAFT_KEY) ?? null;
    } catch {
        return null;
    }
    if (!raw) {
        return null;
    }

    let data: unknown;
    try {
        data = JSON.parse(raw);
    } catch {
        return null;
    }
    if (!data || typeof data !== 'object') {
        return null;
    }
    const draft = data as Partial<Draft>;
    if (draft.version !== DRAFT_VERSION || typeof draft.savedAt !== 'number' || now - draft.savedAt > DRAFT_MAX_AGE) {
        return null;
    }
    if (draft.savedAt > now + 60_000) {
        return null;
    }
    const classId = typeof draft.classId === 'string' ? draft.classId : '';
    if (classId !== '' && !classIds.includes(classId)) {
        return null;
    }
    const values = draft.values && typeof draft.values === 'object' ? draftValues(draft.values) : {};

    return {
        version: DRAFT_VERSION,
        savedAt: draft.savedAt,
        step: isPhase(draft.step) ? draft.step : 'class',
        classId,
        values: { ...values, class_type_id: classId },
    };
}
