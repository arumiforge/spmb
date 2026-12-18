import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

/** Client checks of the subscription actions; the server checks again with the same messages. */
const DATE = /^\d{4}-\d{2}-\d{2}$/;

function reason(t: TFunction) {
    return z
        .string()
        .trim()
        .min(1, t('BillingLangganan.validation.reasonRequired'))
        .max(500, t('BillingLangganan.validation.reasonTooLong'));
}

function date(t: TFunction) {
    return z
        .string()
        .min(1, t('BillingLangganan.validation.dateRequired'))
        .regex(DATE, t('BillingLangganan.validation.dateFormat'));
}

export function reasonSchema(t: TFunction) {
    return z.object({ reason: reason(t) });
}

export function startSchema(t: TFunction) {
    return z
        .object({
            plan_id: z.string().min(1, t('BillingLangganan.validation.planRequired')),
            status: z.enum(['trial', 'active'], { error: t('BillingLangganan.validation.statusUnknown') }),
            starts_on: date(t),
            ends_on: date(t),
            reason: reason(t),
        })
        .refine((values) => values.ends_on >= values.starts_on, {
            path: ['ends_on'],
            message: t('BillingLangganan.validation.endsBeforeStart'),
        });
}

/** The new last day must come after the current one (`endsOn`). */
export function extendSchema(t: TFunction, endsOn: string) {
    return z.object({
        to: date(t).refine((value) => value > endsOn, t('BillingLangganan.validation.toNotLater')),
        reason: reason(t),
    });
}

/** The new plan must differ from the current one. */
export function planSchema(t: TFunction, currentPlanId: string | null) {
    return z.object({
        plan_id: z
            .string()
            .min(1, t('BillingLangganan.validation.planRequired'))
            .refine((value) => value !== currentPlanId, t('BillingLangganan.validation.planSame')),
        reason: reason(t),
    });
}

/** `date` plus `months` months, as Y-m-d (a starting suggestion for the end date). */
export function addMonths(date: string, months: number): string {
    const [year, month, day] = date.split('-').map(Number);
    const result = new Date(Date.UTC(year ?? 1970, (month ?? 1) - 1 + months, day ?? 1));
    result.setUTCDate(result.getUTCDate() - 1);

    return result.toISOString().slice(0, 10);
}
