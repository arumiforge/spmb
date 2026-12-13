import { z } from 'zod';

import { isSiteLink } from '../components/site-link';
import { translationShape, translationValues, type Translate } from '../components/translations';
import type { FormValues } from '../types';

export interface LinkLimits {
    label: number;
    url: number;
}

/** Rules of one footer link (TautanFooter::posted()): a short text and a required link of this site or a full address. */
export function linkSchema(t: Translate, limits: LinkLimits, locales: string[]) {
    return z.object({
        label: z.string().trim().min(1, t('Situs.linkLabelRequired')).max(limits.label, t('Situs.linkLabelTooLong')),
        url: z
            .string()
            .trim()
            .min(1, t('Situs.linkUrlRequired'))
            .max(limits.url, t('Situs.linkInvalid'))
            .refine(isSiteLink, t('Situs.linkInvalid')),
        active: z.boolean(),
        ...translationShape(t, { label: limits.label }, locales),
    });
}

export type LinkInput = z.input<ReturnType<typeof linkSchema>>;

export function linkValues(values: FormValues | null, locales: string[]): LinkInput {
    const text = (key: string) => (typeof values?.[key] === 'string' ? (values[key] as string) : '');

    return {
        label: text('label'),
        url: text('url'),
        active: typeof values?.active === 'boolean' ? values.active : true,
        ...translationValues(values, ['label'], locales),
    };
}
