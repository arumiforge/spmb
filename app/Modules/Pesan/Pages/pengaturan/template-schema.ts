import { z } from 'zod';

import { unknownPlaceholders } from './placeholders';
import type { TemplateValues } from './types';

type Translate = (key: string, replacements?: Array<string | number>) => string;

/** Value of the "chosen when sending" choice (a radio item cannot carry ''); sent to the server as ''. */
export const MANUAL = 'manual';

/** Words that point at D-126 data; the message then also says why they cannot be sent. */
const PRIVATE_HINTS = [
    'penghasilan',
    'gaji',
    'pendapatan',
    'pekerjaan',
    'nik',
    'nisn',
    'kk',
    'wawancara',
    'tagihan',
    'bayar',
];

/** The server's message for unknown placeholders (TemplateService::unknownMessage). */
export function unknownMessage(unknown: string[], t: Translate): string {
    const codes = unknown.map((key) => `{${key}}`).join(', ');
    const message = t('PesanPengaturan.templates.unknownCodes', [codes]);

    return unknown.some((key) => PRIVATE_HINTS.some((hint) => key.includes(hint)))
        ? `${message} ${t('PesanPengaturan.templates.privateCodes')}`
        : message;
}

/** Same checks as TemplateService::check(); the server checks again. */
export function templateSchema(t: Translate, limits: { name: number; body: number }, allowed: string[]) {
    return z.object({
        name: z
            .string()
            .trim()
            .min(1, t('PesanPengaturan.templates.nameRequired'))
            .max(limits.name, t('PesanPengaturan.templates.nameTooLong', [limits.name])),
        body: z
            .string()
            .trim()
            .min(1, t('PesanPengaturan.templates.bodyRequired'))
            .max(limits.body, t('PesanPengaturan.templates.bodyTooLong', [limits.body]))
            .superRefine((value, ctx) => {
                const unknown = unknownPlaceholders(value, allowed);
                if (unknown.length > 0) {
                    ctx.addIssue({ code: 'custom', message: unknownMessage(unknown, t) });
                }
            }),
        event: z.string(),
        is_active: z.boolean(),
    });
}

export type TemplateInput = z.input<ReturnType<typeof templateSchema>>;

export function templateValues(values: TemplateValues): TemplateInput {
    return { ...values, event: values.event === '' ? MANUAL : values.event };
}
