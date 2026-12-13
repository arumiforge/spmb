import { z } from 'zod';

export type Translate = (
    key: string,
    replacements?: Record<string, string | number> | Array<string | number>,
) => string;

/**
 * zod rules of the optional English/Arabic fields (D-109): "<field>_<locale>" for each translation language
 * that is switched on, at most as long as the Indonesian field. The server reads the same through
 * App\Libraries\TranslationInput.
 */
export function translationShape(t: Translate, fields: Record<string, number>, locales: string[]) {
    const shape: Record<string, z.ZodOptional<z.ZodString>> = {};
    for (const locale of locales) {
        for (const [field, max] of Object.entries(fields)) {
            shape[`${field}_${locale}`] = z
                .string()
                .trim()
                .max(max, t('App.translationTooLong', [new Intl.NumberFormat('id-ID').format(max)]))
                .optional();
        }
    }

    return shape;
}

/** The translation values of a row (empty for a new one). */
export function translationValues(
    values: Record<string, unknown> | null,
    fields: string[],
    locales: string[],
): Record<string, string> {
    const result: Record<string, string> = {};
    for (const locale of locales) {
        for (const field of fields) {
            const value = values?.[`${field}_${locale}`];
            result[`${field}_${locale}`] = typeof value === 'string' ? value : '';
        }
    }

    return result;
}
