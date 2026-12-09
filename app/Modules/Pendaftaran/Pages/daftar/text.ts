import type { Translations } from '@/types';

import type { Translate } from './schema';

/** The text, or undefined when the language file has no such key (useT then returns the key itself). */
export function maybeText(t: Translate, key: string): string | undefined {
    const text = t(key);

    return text === key ? undefined : text;
}

/** Options of a map in the language file (`Daftar.genderOptions`), in file order. */
export function optionsOf(translations: Translations, path: string): { value: string; label: string }[] {
    let node: string | Translations | undefined = translations;
    for (const part of path.split('.')) {
        node = node && typeof node === 'object' ? node[part] : undefined;
    }
    if (!node || typeof node !== 'object') {
        return [];
    }

    return Object.entries(node)
        .filter((entry): entry is [string, string] => typeof entry[1] === 'string')
        .map(([value, label]) => ({ value, label }));
}
