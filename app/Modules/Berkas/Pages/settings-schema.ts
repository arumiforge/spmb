import { z } from 'zod';

import type { Translate } from './document-type-schema';

/**
 * Photo settings and the "menyusul" deadline on Berkas/Pengaturan. Same limits as
 * Modules\Berkas\Controllers\Pengaturan::updateSettings().
 */
export const IMAGE_MAX_EDGE = { min: 600, max: 4000 } as const;
export const IMAGE_QUALITY = { min: 10, max: 95 } as const;

function wholeNumberBetween(message: string, { min, max }: { min: number; max: number }) {
    return z
        .string()
        .trim()
        .refine((value) => /^\d+$/.test(value) && Number(value) >= min && Number(value) <= max, message);
}

/** True for a real calendar date written as YYYY-MM-DD. */
export function isIsoDate(value: string): boolean {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
    if (!match) {
        return false;
    }
    const [year, month, day] = [Number(match[1]), Number(match[2]), Number(match[3])];
    const date = new Date(Date.UTC(year, month - 1, day));

    return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day;
}

export function berkasSettingsSchema(t: Translate) {
    return z.object({
        imageMaxEdge: wholeNumberBetween(t('Berkas.imageMaxEdgeError'), IMAGE_MAX_EDGE),
        imageQuality: wholeNumberBetween(t('Berkas.imageQualityError'), IMAGE_QUALITY),
        deadline: z
            .string()
            .trim()
            .refine((value) => value === '' || isIsoDate(value), t('Berkas.deadlineError')),
    });
}
