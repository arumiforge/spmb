import { z } from 'zod';

import { isSiteLink } from '../components/site-link';
import { translationShape, translationValues, type Translate } from '../components/translations';
import type { FormValues } from '../types';

export interface NewsLimits {
    intervalMin: number;
    intervalMax: number;
    text: number;
    url: number;
}

/** Rules of the ticker settings (BeritaSingkat::updateSettings). */
export function newsSettingsSchema(t: Translate, limits: NewsLimits) {
    const message = t('Situs.newsIntervalError', [limits.intervalMin, limits.intervalMax]);

    return z.object({
        enabled: z.boolean(),
        interval: z
            .string()
            .trim()
            .refine(
                (value) =>
                    /^\d+$/.test(value) && Number(value) >= limits.intervalMin && Number(value) <= limits.intervalMax,
                message,
            ),
    });
}

export type NewsSettingsInput = z.input<ReturnType<typeof newsSettingsSchema>>;

/**
 * Rules of one news item (BeritaSingkat::posted()): a short text, an optional link to a page of this site or a
 * full address, optional dates where the end is not before the start.
 */
export function newsSchema(t: Translate, limits: NewsLimits, locales: string[]) {
    return z
        .object({
            text: z.string().trim().min(1, t('Situs.newsTextRequired')).max(limits.text, t('Situs.newsTextTooLong')),
            url: z.string().trim().max(limits.url, t('Situs.linkInvalid')).refine(isSiteLink, t('Situs.linkInvalid')),
            starts_on: z.string(),
            ends_on: z.string(),
            is_active: z.boolean(),
            ...translationShape(t, { text: limits.text }, locales),
        })
        .superRefine((values, ctx) => {
            if (values.starts_on !== '' && values.ends_on !== '' && values.ends_on < values.starts_on) {
                ctx.addIssue({ code: 'custom', path: ['ends_on'], message: t('Situs.dateOrder') });
            }
        });
}

export type NewsInput = z.input<ReturnType<typeof newsSchema>>;

export function newsValues(values: FormValues | null, locales: string[]): NewsInput {
    const text = (key: string) => (typeof values?.[key] === 'string' ? (values[key] as string) : '');

    return {
        text: text('text'),
        url: text('url'),
        starts_on: text('starts_on'),
        ends_on: text('ends_on'),
        is_active: typeof values?.is_active === 'boolean' ? values.is_active : true,
        ...translationValues(values, ['text'], locales),
    };
}
