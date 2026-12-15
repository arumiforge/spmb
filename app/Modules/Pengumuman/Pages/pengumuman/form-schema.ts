import { z } from 'zod';

type Translate = (key: string, replacements?: Array<string | number>) => string;

/** Value of the wave select for "Semua gelombang" (a select item cannot have an empty value); sent as ''. */
export const EVERY_WAVE = 'semua';

/**
 * Client copy of the checks of PengumumanForm::posted(): kind, title and body required with their limits, the
 * translations within the same limits, the publish time a real date and time when given. The server checks again
 * (wave of the year, date) and shows its messages on the same fields.
 */
export function announcementSchema(t: Translate, limits: { title: number; body: number }) {
    const bodyMax = limits.body.toLocaleString('id-ID');
    const optionalText = (max: number, message: string) => z.string().trim().max(max, message).optional();

    return z.object({
        academic_year_id: z.string(),
        kind: z.enum(['general', 'result'], { message: t('Pengumuman.kindInvalid') }),
        wave_id: z.string(),
        title: z
            .string()
            .trim()
            .min(1, t('Pengumuman.titleRequired'))
            .max(limits.title, t('Pengumuman.titleTooLong', [limits.title])),
        body: z
            .string()
            .trim()
            .min(1, t('Pengumuman.bodyRequired'))
            .max(limits.body, t('Pengumuman.bodyTooLong', [bodyMax])),
        publish_at: z
            .string()
            .refine((value) => value === '' || /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/.test(value), {
                message: t('Pengumuman.publishAtInvalid'),
            }),
        title_en: optionalText(limits.title, t('Pengumuman.titleTooLong', [limits.title])),
        title_ar: optionalText(limits.title, t('Pengumuman.titleTooLong', [limits.title])),
        body_en: optionalText(limits.body, t('Pengumuman.bodyTooLong', [bodyMax])),
        body_ar: optionalText(limits.body, t('Pengumuman.bodyTooLong', [bodyMax])),
    });
}

/** The values as the server reads them: "Semua gelombang" becomes an empty wave. */
export function toPost<T extends { wave_id: string }>(values: T): T {
    return { ...values, wave_id: values.wave_id === EVERY_WAVE ? '' : values.wave_id };
}
