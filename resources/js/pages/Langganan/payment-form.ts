import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

const AMOUNT = /^\d{1,12}(\.\d{1,2})?$/;
const DATE = /^\d{4}-\d{2}-\d{2}$/;

/** Client checks of "Kirim bukti bayar"; the server checks again (and reads the real file type) with the same text. */
export function paymentSchema(t: TFunction, today: string, methods: string[], maxKb: number) {
    const v = (key: string) => t(`BillingSekolah.validation.${key}`);

    return z.object({
        amount: z
            .string()
            .trim()
            .regex(AMOUNT, v('amount'))
            .refine((value) => Number(value) > 0, v('amount')),
        paid_on: z
            .string()
            .regex(DATE, v('paidOn'))
            .refine((value) => value <= today, v('paidOnFuture')),
        method: z.string().refine((value) => methods.includes(value), v('method')),
        reference: z.string().trim().max(100, v('reference')),
        note: z.string().trim().max(500, v('note')),
        proof: z
            .array(z.custom<File>((value) => value instanceof File))
            .min(1, v('proof'))
            .max(1, v('proof'))
            .refine(
                (files) => files.every((file) => file.size <= maxKb * 1024),
                v('proofSize').replace(':size', sizeLabel(maxKb)),
            ),
    });
}

export type PaymentFormInput = z.input<ReturnType<typeof paymentSchema>>;
export type PaymentFormOutput = z.output<ReturnType<typeof paymentSchema>>;

/** 5120 → "5 MB", 500 → "500 KB". */
export function sizeLabel(kilobytes: number): string {
    return kilobytes >= 1024 && kilobytes % 1024 === 0 ? `${kilobytes / 1024} MB` : `${kilobytes} KB`;
}
