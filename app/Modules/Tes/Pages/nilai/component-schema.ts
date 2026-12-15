import { z } from 'zod';

import type { Translate } from './sheet';
import type { ComponentKind, ComponentLimits, ComponentRow } from './types';

const DECIMAL = /^-?\d{1,6}(?:[.,]\d{1,2})?$/;
const CODE = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;

/** "87,5" → 87.5; null when not a number with at most two decimals. */
const decimal = (value: string): number | null =>
    DECIMAL.test(value.trim()) ? Number(value.trim().replace(',', '.')) : null;

/** "A, B\nC" → ['A', 'B', 'C'] (the server splits the same way). */
export function splitOptions(value: string): string[] {
    return value
        .split(/[,\n]/)
        .map((part) => part.trim())
        .filter((part) => part !== '');
}

/**
 * Rules of the component form (Pengaturan → Komponen Nilai), the same as TestComponentModel::validateComponent():
 * a name, a code of a-z, 0-9 and hyphens not used by another component of the year, and per kind either a
 * range (min < max) with an optional weight above 0, or 2…10 short, different letter options.
 */
export function componentSchema(t: Translate, limits: ComponentLimits, otherCodes: string[]) {
    const taken = new Set(otherCodes.map((code) => code.toLowerCase()));
    const numberError = t('TesNilai.errNumber', [limits.valueMin, limits.valueMax]);
    const inRange = (value: string) => {
        const number = decimal(value);
        return number !== null && number >= limits.valueMin && number <= limits.valueMax;
    };

    return z
        .object({
            name: z
                .string()
                .trim()
                .min(1, t('TesNilai.errName', [limits.nameMax]))
                .max(limits.nameMax, t('TesNilai.errName', [limits.nameMax])),
            code: z
                .string()
                .trim()
                .toLowerCase()
                .refine(
                    (value) => value.length <= limits.codeMax && CODE.test(value),
                    t('TesNilai.errCode', [limits.codeMax]),
                )
                .refine((value) => !taken.has(value), t('TesNilai.errCodeTaken')),
            kind: z.enum(['score', 'grade'], { message: t('TesNilai.errKind') }),
            min_score: z.string().trim(),
            max_score: z.string().trim(),
            weight: z.string().trim(),
            grade_options: z.string(),
            is_active: z.boolean(),
        })
        .superRefine((values, ctx) => {
            if (values.kind === 'score') {
                const minOk = inRange(values.min_score);
                const maxOk = inRange(values.max_score);
                if (!minOk) ctx.addIssue({ code: 'custom', path: ['min_score'], message: numberError });
                if (!maxOk) ctx.addIssue({ code: 'custom', path: ['max_score'], message: numberError });
                if (minOk && maxOk && decimal(values.min_score)! >= decimal(values.max_score)!) {
                    ctx.addIssue({ code: 'custom', path: ['max_score'], message: t('TesNilai.errMinMax') });
                }
                if (values.weight !== '') {
                    const weight = decimal(values.weight);
                    if (weight === null || weight <= 0 || weight > limits.weightMax) {
                        ctx.addIssue({
                            code: 'custom',
                            path: ['weight'],
                            message: t('TesNilai.errWeight', [limits.weightMax]),
                        });
                    }
                }
                return;
            }

            const options = splitOptions(values.grade_options);
            let message: string | null = null;
            if (options.length < limits.optionsMin || options.length > limits.optionsMax) {
                message = t('TesNilai.errOptionsCount', [limits.optionsMin, limits.optionsMax]);
            } else if (options.some((option) => option.length > limits.optionLength)) {
                message = t('TesNilai.errOptionLength', [limits.optionLength]);
            } else if (new Set(options.map((option) => option.toLowerCase())).size !== options.length) {
                message = t('TesNilai.errOptionsUnique');
            }
            if (message) ctx.addIssue({ code: 'custom', path: ['grade_options'], message });
        });
}

export type ComponentInput = z.input<ReturnType<typeof componentSchema>>;

/** Form values of a component, or of a new one (a score from 0 to 100). */
export function componentValues(row: ComponentRow | null): ComponentInput {
    if (row) {
        return {
            name: row.name,
            code: row.code,
            kind: row.kind as ComponentKind,
            min_score: row.min,
            max_score: row.max,
            weight: row.weight,
            grade_options: row.options.join(', '),
            is_active: row.active,
        };
    }

    return {
        name: '',
        code: '',
        kind: 'score',
        min_score: '0',
        max_score: '100',
        weight: '',
        grade_options: 'A, B, C',
        is_active: true,
    };
}

/** A code from a name: "Baca Al-Qur'an" → "baca-al-quran". */
export function codeFromName(name: string, max: number): string {
    return name
        .normalize('NFKD')
        .replace(/[̀-ͯ']/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, max)
        .replace(/-+$/, '');
}
