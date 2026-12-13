import { z } from 'zod';

import { isSiteLink } from '../components/site-link';
import { translationShape, translationValues, type Translate } from '../components/translations';
import type { ChoiceLimits, FormValues } from '../types';

/** "Tampilan asisten" (Pengaturan::update()): switch, greeting with translations and an optional new picture. */
export function generalSchema(t: Translate, limits: ChoiceLimits, locales: string[]) {
    return z.object({
        enabled: z.boolean(),
        greeting: z
            .string()
            .trim()
            .max(limits.greeting, t('Asisten.greetingTooLong', [limits.greeting])),
        avatar: z.array(z.instanceof(File)),
        ...translationShape(t, { greeting: limits.greeting }, locales),
    });
}

export type GeneralInput = z.input<ReturnType<typeof generalSchema>>;
export type GeneralOutput = z.output<ReturnType<typeof generalSchema>>;

export function generalValues(values: FormValues, locales: string[]): GeneralInput {
    return {
        enabled: values.enabled === true,
        greeting: typeof values.greeting === 'string' ? values.greeting : '',
        avatar: [],
        ...translationValues(values, ['greeting'], locales),
    };
}

/** What the form sends (multipart, booleans as 1/0): the picture as one file when one is picked. */
export function generalPayload(values: GeneralOutput): Record<string, unknown> {
    const { avatar, ...rest } = values;

    return avatar[0] ? { ...rest, avatar: avatar[0] } : rest;
}

/**
 * One quick choice (Pengaturan::postedChoice()): a short label, what happens on a press, the page for "Buka
 * halaman" and the answer for "Tampilkan jawaban".
 */
export function choiceSchema(t: Translate, limits: ChoiceLimits, locales: string[]) {
    return z
        .object({
            label: z
                .string()
                .trim()
                .min(1, t('Asisten.labelRequired'))
                .max(limits.label, t('Asisten.labelTooLong', [limits.label])),
            kind: z.enum(['link', 'answer', 'whatsapp'], { message: t('Asisten.kindRequired') }),
            url: z.string().trim().max(limits.url, t('Asisten.urlInvalid')),
            answer: z.string().trim(),
            ...translationShape(t, { label: limits.label, answer: limits.answer }, locales),
        })
        .superRefine((values, ctx) => {
            if (values.kind === 'link') {
                if (values.url === '') {
                    ctx.addIssue({ code: 'custom', path: ['url'], message: t('Asisten.urlRequired') });
                } else if (!isSiteLink(values.url)) {
                    ctx.addIssue({ code: 'custom', path: ['url'], message: t('Asisten.urlInvalid') });
                }
            }
            if (values.kind === 'answer') {
                if (values.answer === '') {
                    ctx.addIssue({ code: 'custom', path: ['answer'], message: t('Asisten.answerRequired') });
                } else if (values.answer.length > limits.answer) {
                    ctx.addIssue({
                        code: 'custom',
                        path: ['answer'],
                        message: t('Asisten.answerTooLong', [new Intl.NumberFormat('id-ID').format(limits.answer)]),
                    });
                }
            }
        });
}

export type ChoiceInput = z.input<ReturnType<typeof choiceSchema>>;

export function choiceValues(values: FormValues | null, locales: string[]): ChoiceInput {
    const text = (key: string) => (typeof values?.[key] === 'string' ? (values[key] as string) : '');
    const kind = text('kind');

    return {
        label: text('label'),
        kind: kind === 'answer' || kind === 'whatsapp' ? kind : 'link',
        url: text('url'),
        answer: text('answer'),
        ...translationValues(values, ['label', 'answer'], locales),
    };
}
