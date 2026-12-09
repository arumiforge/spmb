import { z } from 'zod';

/**
 * Card settings (Kartu/Pengaturan). Same rules as Modules\Kartu\Controllers\Pengaturan::update().
 */
export type Translate = (key: string, replacements?: Array<string | number>) => string;

export const AVAILABILITY = ['immediately', 'verified'] as const;

export interface CardLimits {
    headerText: number;
    footerNote: number;
}

export function cardSettingsSchema(t: Translate, limits: CardLimits) {
    return z.object({
        availableWhen: z.enum(AVAILABILITY, t('Kartu.availableWhenError')),
        headerText: z
            .string()
            .trim()
            .min(1, t('Kartu.headerTextRequired'))
            .max(limits.headerText, t('Kartu.tooLong', [limits.headerText])),
        footerNote: z
            .string()
            .trim()
            .max(limits.footerNote, t('Kartu.tooLong', [limits.footerNote])),
    });
}
