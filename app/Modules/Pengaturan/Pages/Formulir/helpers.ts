import type { CatalogueField, FieldEntry, FormDefinition, Translations } from './types';

export type Locale = keyof Translations;

/** The text in the page language, falling back to Indonesian (always present). */
export function textIn(text: Translations | undefined, locale: string): string {
    if (!text) {
        return '';
    }

    return text[locale as Locale] || text.id || '';
}

/** Label of a field: its own text, else the catalogue text for built-in fields. */
export function fieldLabel(field: FieldEntry, catalogue: Map<string, CatalogueField>, locale: string): string {
    const own = textIn(field.label, locale);

    if (own !== '') {
        return own;
    }

    return textIn(catalogue.get(field.key)?.label, locale) || field.key;
}

export function fieldHelp(field: FieldEntry, catalogue: Map<string, CatalogueField>, locale: string): string {
    return textIn(field.help, locale) || textIn(catalogue.get(field.key)?.help, locale);
}

/** A built-in field that must always be asked and is always required (one mode only). */
export function isFixed(field: FieldEntry, catalogue: Map<string, CatalogueField>): boolean {
    const entry = catalogue.get(field.key);

    return !field.custom && entry !== undefined && entry.modes.length === 1;
}

/** Every field key used anywhere in the definition. */
export function usedKeys(definition: FormDefinition): Set<string> {
    const keys = new Set<string>();

    for (const step of definition.steps) {
        for (const section of step.sections) {
            for (const field of section.fields ?? []) {
                keys.add(field.key);
            }
        }
    }

    return keys;
}

/**
 * A key for a new custom field from its Indonesian label: lowercase letters, digits and underscores, starting with a
 * letter, unique in the form and not a catalogue key (FormDefinitionValidator::KEY_PATTERN).
 */
export function customKey(label: string, taken: Set<string>): string {
    const base =
        label
            .toLowerCase()
            .normalize('NFKD')
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^[^a-z]+/, '')
            .slice(0, 32)
            .replace(/_+$/, '') || 'isian';
    let key = base;
    let number = 2;

    while (taken.has(key)) {
        key = `${base}_${number}`;
        number++;
    }

    return key;
}

/** Messages of the server check under a path prefix (`definition.steps.0.sections.1`). */
export function errorsUnder(errors: Record<string, string>, prefix: string): string[] {
    return Object.entries(errors)
        .filter(([path]) => path === prefix || path.startsWith(`${prefix}.`))
        .map(([, message]) => message);
}

/** Messages about a section itself, not about one of its fields (those show on the field row). */
export function sectionErrors(errors: Record<string, string>, prefix: string): string[] {
    return Object.entries(errors)
        .filter(
            ([path]) =>
                (path === prefix || path.startsWith(`${prefix}.`)) && !/^\.fields\.\d+/.test(path.slice(prefix.length)),
        )
        .map(([, message]) => message);
}

/** Drop empty translations so the saved text stays small. */
export function cleanTranslations(text: Translations): Translations {
    const out: Translations = {};

    for (const locale of ['id', 'en', 'ar'] as const) {
        const value = text[locale]?.trim();

        if (value) {
            out[locale] = value;
        }
    }

    return out;
}
