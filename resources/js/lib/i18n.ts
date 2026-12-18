import { usePage } from '@inertiajs/react';

import type { SharedProps, Translations } from '@/types';

export type Replacements = Record<string, string | number> | Array<string | number>;

/**
 * `t(key)` plus `t.has(key)` and `t.or(key, fallback)`: the fallback (plain Indonesian) shows while a language
 * group is still missing a line, instead of the bare key.
 */
export interface TFunction {
    (key: string, replacements?: Replacements): string;
    has: (key: string) => boolean;
    or: (key: string, fallback: string, replacements?: Replacements) => string;
}

function lookup(t: Translations, key: string): string | undefined {
    let node: string | Translations | undefined = t;

    for (const part of key.split('.')) {
        if (node === undefined || typeof node === 'string') {
            return undefined;
        }
        node = node[part];
    }

    return typeof node === 'string' ? node : undefined;
}

/** Whether the translations hold a text (not a group) under the dotted key. */
export function hasTranslation(t: Translations, key: string): boolean {
    return lookup(t, key) !== undefined;
}

/**
 * Looks up a dotted key ("App.dashboard", "Pendaftaran.form.nama") in the translations and fills
 * {name} or {0} placeholders. Missing keys return the key itself, so a gap is visible but never fatal.
 */
export function translate(t: Translations, key: string, replacements: Replacements = {}): string {
    const text = lookup(t, key);

    if (text === undefined) {
        return key;
    }

    const values: Record<string, string | number> = Array.isArray(replacements)
        ? Object.fromEntries(replacements.map((value, index) => [String(index), value]))
        : replacements;

    return text.replace(/\{(\w+)\}/g, (match, name: string) => (name in values ? String(values[name]) : match));
}

/** Binds `translate` and `hasTranslation` to one set of translations. */
export function makeT(t: Translations): TFunction {
    const fn = (key: string, replacements?: Replacements) => translate(t, key, replacements);

    return Object.assign(fn, {
        has: (key: string) => hasTranslation(t, key),
        or: (key: string, fallback: string, replacements?: Replacements) =>
            hasTranslation(t, key) ? translate(t, key, replacements) : translate({ _: fallback }, '_', replacements),
    });
}

/** `const t = useT(); t('App.dashboard')`, reading the `t` shared prop of the current page. */
export function useT(): TFunction {
    const { t } = usePage<SharedProps>().props;

    return makeT(t ?? {});
}
