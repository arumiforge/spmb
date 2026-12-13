import { z } from 'zod';

import { isSiteLink } from '../components/site-link';
import { translationShape, translationValues, type Translate } from '../components/translations';
import type { FormValues, PopupProps } from '../types';

export type PopupLimits = PopupProps['limits'];

export const POPUP_TRANSLATED = ['title', 'text', 'buttonLabel'] as const;

/**
 * Rules of the popup form (Popup::update()): a title while the popup is on, a button needs both its text and
 * its link, the end date is not before the start date. Files are checked by the drop area and the server.
 */
export function popupSchema(t: Translate, limits: PopupLimits, locales: string[]) {
    return z
        .object({
            enabled: z.boolean(),
            title: z.string().trim().max(limits.title, t('Situs.popupTitleTooLong')),
            text: z.string().trim().max(limits.text, t('Situs.popupTextTooLong')),
            buttonLabel: z.string().trim().max(limits.buttonLabel, t('Situs.popupButtonLabelTooLong')),
            buttonUrl: z
                .string()
                .trim()
                .max(limits.buttonUrl, t('Situs.linkInvalid'))
                .refine(isSiteLink, t('Situs.linkInvalid')),
            startsOn: z.string(),
            endsOn: z.string(),
            frequency: z.string().min(1),
            image: z.array(z.instanceof(File)),
            remove_image: z.boolean(),
            attachment: z.array(z.instanceof(File)),
            remove_attachment: z.boolean(),
            ...translationShape(
                t,
                { title: limits.title, text: limits.text, buttonLabel: limits.buttonLabel },
                locales,
            ),
        })
        .superRefine((values, ctx) => {
            if (values.enabled && values.title === '') {
                ctx.addIssue({ code: 'custom', path: ['title'], message: t('Situs.popupTitleRequired') });
            }
            if ((values.buttonLabel === '') !== (values.buttonUrl === '')) {
                ctx.addIssue({
                    code: 'custom',
                    path: [values.buttonLabel === '' ? 'buttonLabel' : 'buttonUrl'],
                    message: t('Situs.popupButtonIncomplete'),
                });
            }
            if (values.startsOn !== '' && values.endsOn !== '' && values.endsOn < values.startsOn) {
                ctx.addIssue({ code: 'custom', path: ['endsOn'], message: t('Situs.dateOrder') });
            }
        });
}

export type PopupInput = z.input<ReturnType<typeof popupSchema>>;
export type PopupOutput = z.output<ReturnType<typeof popupSchema>>;

export function popupValues(values: FormValues, locales: string[]): PopupInput {
    const text = (key: string) => (typeof values[key] === 'string' ? (values[key] as string) : '');

    return {
        enabled: values.enabled === true,
        title: text('title'),
        text: text('text'),
        buttonLabel: text('buttonLabel'),
        buttonUrl: text('buttonUrl'),
        startsOn: text('startsOn'),
        endsOn: text('endsOn'),
        frequency: text('frequency') || 'once',
        image: [],
        remove_image: false,
        attachment: [],
        remove_attachment: false,
        ...translationValues(values, [...POPUP_TRANSLATED], locales),
    };
}

/** What the form sends (multipart, booleans as 1/0): each picked file as one file; a new file wins over "remove". */
export function popupPayload(values: PopupOutput): Record<string, unknown> {
    const { image, attachment, ...rest } = values;
    const payload: Record<string, unknown> = {
        ...rest,
        remove_image: image.length === 0 && values.remove_image,
        remove_attachment: attachment.length === 0 && values.remove_attachment,
    };

    if (image[0]) {
        payload.image = image[0];
    }
    if (attachment[0]) {
        payload.attachment = attachment[0];
    }

    return payload;
}
