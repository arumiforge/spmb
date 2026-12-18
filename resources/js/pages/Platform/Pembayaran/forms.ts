import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

const AMOUNT = /^\d{1,12}(\.\d{1,2})?$/;
const DATE = /^\d{4}-\d{2}-\d{2}$/;

/** Client checks of "Catat pembayaran"; the server checks again with the same text. */
export function recordSchema(t: TFunction, schools: string[], methods: string[]) {
    const v = (key: string) => t(`BillingPembayaran.validation.${key}`);

    return z.object({
        school: z.string().refine((value) => schools.includes(value), v('school')),
        amount: z
            .string()
            .trim()
            .regex(AMOUNT, v('amount'))
            .refine((value) => Number(value) > 0, v('amount')),
        paid_on: z.string().regex(DATE, v('paidOn')),
        method: z.string().refine((value) => methods.includes(value), v('method')),
        reference: z.string().trim().max(100, v('reference')),
        note: z.string().trim().max(500, v('note')),
        confirm: z.boolean(),
        reason: z.string().trim().max(500, v('reasonTooLong')),
    });
}

/** Confirm: the reason is optional. */
export function confirmSchema(t: TFunction) {
    return z.object({ reason: z.string().trim().max(500, t('BillingPembayaran.validation.reasonTooLong')) });
}

/** Reject: the reason is required, the school sees it. */
export function rejectSchema(t: TFunction) {
    return z.object({
        reason: z
            .string()
            .trim()
            .min(1, t('BillingPembayaran.validation.reasonRequired'))
            .max(500, t('BillingPembayaran.validation.reasonTooLong')),
    });
}

/** Today in the browser's time zone as `YYYY-MM-DD` (the server keeps the real date checks). */
export function localToday(): string {
    const now = new Date();
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}
