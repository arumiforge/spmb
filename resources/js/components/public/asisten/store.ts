import { ask, hasToken, type AskParams, type AsistenAnswer, type AsistenUrls } from './api';

/**
 * Conversation of the "Tanya Asisten" widget (D-110), kept outside React so it survives Inertia page visits
 * (every page renders its own PublicLayout, so the widget mounts again) and an answer that arrives while the
 * next page loads is not lost. Kept entries go to sessionStorage under the widget's storageKey in the same
 * format as resources/js/asisten.js ({k: 'anda' | 'asisten' | 'catatan', t, d, p}), so a conversation moves
 * freely between the PHP pages and the React pages of the same language.
 *
 * Nothing here touches window or sessionStorage until load() runs in an effect (SSR, D-142).
 */

export type Entry =
    { k: 'anda'; t: string } | { k: 'catatan'; t: string } | { k: 'asisten'; d: AsistenAnswer; p?: AskParams | null };

export interface Item {
    id: number;
    entry: Entry;
    /** Kept in sessionStorage (errors and the "started again" note are not). */
    keep: boolean;
    /** Its retry or "ask the assistant" button was used. */
    used?: boolean;
}

export interface AsistenState {
    key: string | null;
    items: Item[];
    busy: boolean;
    open: boolean;
}

export const MAX_STORED = 40;

const INITIAL: AsistenState = { key: null, items: [], busy: false, open: false };

let state: AsistenState = INITIAL;
let nextId = 1;
const listeners = new Set<() => void>();

function set(next: Partial<AsistenState>): void {
    state = { ...state, ...next };
    listeners.forEach((listener) => listener());
}

function item(entry: Entry, keep: boolean): Item {
    return { id: nextId++, entry, keep };
}

function isEntry(value: unknown): value is Entry {
    if (typeof value !== 'object' || value === null) {
        return false;
    }

    const entry = value as Record<string, unknown>;

    if (entry.k === 'anda' || entry.k === 'catatan') {
        return typeof entry.t === 'string';
    }

    return entry.k === 'asisten' && typeof entry.d === 'object' && entry.d !== null;
}

/** Kept conversation of one storage key; broken or blocked storage gives an empty one. */
export function readStored(key: string): Entry[] {
    try {
        const value: unknown = JSON.parse(window.sessionStorage.getItem(key) || '[]');

        return Array.isArray(value) ? value.filter(isEntry) : [];
    } catch {
        return [];
    }
}

function writeStored(key: string, items: Item[]): void {
    try {
        const kept = items.filter((one) => one.keep).map((one) => one.entry);
        window.sessionStorage.setItem(key, JSON.stringify(kept.slice(-MAX_STORED)));
    } catch {
        // Private mode or blocked storage: the conversation is simply not kept.
    }
}

function clearStored(key: string): void {
    try {
        window.sessionStorage.removeItem(key);
    } catch {
        // Nothing to clear.
    }
}

/** Same rule as TextNormaliser::maskPersonalData(): numbers of 8+ digits and e-mail addresses never leave the box. */
export function mask(text: string): string {
    return text.replace(/[^\s@]+@[^\s@]+\.[^\s@]+/g, '[email]').replace(/\+?\d(?:[\s.-]?\d){7,}/g, '[####]');
}

export interface SendOptions extends AsistenUrls {
    storageKey: string;
    /** Message shown when the request fails (Asisten.errNetworkVisitor). */
    networkMessage: string;
}

export const asistenStore = {
    subscribe(listener: () => void): () => void {
        listeners.add(listener);

        return () => listeners.delete(listener);
    },

    getSnapshot(): AsistenState {
        return state;
    },

    getServerSnapshot(): AsistenState {
        return INITIAL;
    },

    /** Reads the kept conversation of this key once (in an effect); later mounts reuse what is in memory. */
    load(key: string): void {
        if (state.key === key) {
            return;
        }

        set({ key, items: readStored(key).map((entry) => item(entry, true)), busy: false });
    },

    add(entry: Entry, keep = true): void {
        const items = [...state.items, item(entry, keep)];
        set({ items });

        if (keep && state.key) {
            writeStored(state.key, items);
        }
    },

    markUsed(id: number): void {
        set({ items: state.items.map((one) => (one.id === id ? { ...one, used: true } : one)) });
    },

    setOpen(open: boolean): void {
        set({ open });
    },

    /** "Start again": forgets the kept conversation, shows a note, and tells the server when a session exists. */
    restart(options: SendOptions, note: string): void {
        clearStored(options.storageKey);
        set({ items: [item({ k: 'catatan', t: note }, false)] });

        if (hasToken()) {
            ask(options, { ulang: '1' }).catch(() => {});
        }
    },

    /**
     * Sends a question or a quick choice: echoes the visitor's words (unless retrying), one request at a time,
     * then adds the answer. A network failure adds an error with "Coba lagi" that is not kept.
     */
    async send(
        options: SendOptions,
        params: AskParams,
        { echo = true, label = null }: { echo?: boolean; label?: string | null } = {},
    ): Promise<void> {
        if (state.busy) {
            return;
        }

        if (echo) {
            this.add({ k: 'anda', t: label || params.pertanyaan || '' });
        }

        set({ busy: true });

        try {
            const data = await ask(options, params);

            if (data.type === 'link' && data.url) {
                window.location.href = data.url;

                return;
            }

            delete data.csrf;
            this.add({ k: 'asisten', d: data, p: params });
        } catch {
            this.add(
                { k: 'asisten', d: { type: 'error', message: options.networkMessage, retry: true }, p: params },
                false,
            );
        } finally {
            set({ busy: false });
        }
    },
};

/** Back to the first state (tests). */
export function resetAsistenStore(): void {
    state = INITIAL;
    listeners.forEach((listener) => listener());
}
