import { usePage } from '@inertiajs/react';

import type { SharedProps, Translations } from '@/types';

type Replacements = Record<string, string | number> | Array<string | number>;

/**
 * Looks up a dotted key ("App.dashboard", "Pendaftaran.form.nama") in the translations and fills
 * {name} or {0} placeholders. Missing keys return the key itself, so a gap is visible but never fatal.
 */
export function translate(t: Translations, key: string, replacements: Replacements = {}): string {
    let node: string | Translations | undefined = t;

    for (const part of key.split('.')) {
        if (node === undefined || typeof node === 'string') {
            node = undefined;
            break;
        }
        node = node[part];
    }

    if (typeof node !== 'string') {
        return key;
    }

    const values: Record<string, string | number> = Array.isArray(replacements)
        ? Object.fromEntries(replacements.map((value, index) => [String(index), value]))
        : replacements;

    return node.replace(/\{(\w+)\}/g, (match, name: string) => (name in values ? String(values[name]) : match));
}

/** `const t = useT(); t('App.dashboard')`, reading the `t` shared prop of the current page. */
export function useT(): (key: string, replacements?: Replacements) => string {
    const { t } = usePage<SharedProps>().props;

    return (key, replacements) => translate(t, key, replacements);
}
