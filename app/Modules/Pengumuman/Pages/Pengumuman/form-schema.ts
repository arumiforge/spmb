import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

import type { FormulirProps, LocaleCode } from './types';

/** Value of the wave select for "Semua gelombang" (a select item cannot be empty); sent as ''. */
export const EVERY_WAVE = 'semua';

/**
 * Client copy of the checks of Announcements::create()/update(): Indonesian title and body required, limits per
 * language, a complete publish time when given. The server checks again and answers on the same fields.
 */
export function announcementSchema(t: TFunction, locales: LocaleCode[], limits: FormulirProps['limits']) {
    const text = (locale: LocaleCode, max: number, required: string) => {
        const field = z.string().refine((value) => [...value.trim()].length <= max, {
            message: t('Pengumuman.form.tooLong', { max }),
        });

        return locale === 'id' ? field.refine((value) => value.trim() !== '', { message: t(required) }) : field;
    };
    const texts = (max: number, required: string) =>
        z.object({
            id: text('id', max, required),
            en: locales.includes('en') ? text('en', max, required).optional() : z.undefined().optional(),
            ar: locales.includes('ar') ? text('ar', max, required).optional() : z.undefined().optional(),
        });

    return z.object({
        kind: z.enum(['general', 'result']),
        wave_id: z.string(),
        publish_at: z.string().refine((value) => value === '' || /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(value), {
            message: t('Pengumuman.form.publishAtInvalid'),
        }),
        title: texts(limits.title, 'Pengumuman.form.titleRequired'),
        body: texts(limits.body, 'Pengumuman.form.bodyRequired'),
    });
}

export type AnnouncementFormValues = z.input<ReturnType<typeof announcementSchema>>;

/** The values as the server reads them: "Semua gelombang" becomes an empty wave. */
export function toPost<T extends { wave_id: string }>(values: T): T {
    return { ...values, wave_id: values.wave_id === EVERY_WAVE ? '' : values.wave_id };
}
