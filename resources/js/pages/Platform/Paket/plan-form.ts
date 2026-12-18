import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

import type { FormProps, LimitField, LimitValue } from './types';

/** Client checks of the plan form; the server checks again (SavePlanRequest) with the same messages. */
export function planSchema(t: TFunction, fields: LimitField[]) {
    const text = (key: string) => t(`BillingPaket.validation.${key}`);

    return z
        .object({
            code: z
                .string()
                .trim()
                .min(1, text('codeRequired'))
                .max(40, text('codeFormat'))
                .refine(
                    (value) => value === '' || /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value.toLowerCase()),
                    text('codeFormat'),
                ),
            name: z.string().trim().min(1, text('nameRequired')).max(100, text('nameTooLong')),
            description: z.string().max(1000, text('descriptionTooLong')),
            price: z
                .string()
                .trim()
                .min(1, text('priceRequired'))
                .regex(/^\d{1,12}$/, text('priceFormat')),
            period: z.enum(['monthly', 'yearly', 'academic_year'], { error: text('periodUnknown') }),
            sort_order: z
                .string()
                .trim()
                .regex(/^\d{1,4}$/, text('sortOrderFormat')),
            limits: z.record(z.string(), z.union([z.string(), z.boolean(), z.array(z.string())])),
            all: z.record(z.string(), z.boolean()),
        })
        .superRefine((values, ctx) => {
            for (const field of fields) {
                const value = values.limits[field.key];
                if (field.kind === 'count' && typeof value === 'string' && value.trim() !== '') {
                    if (!/^\d{1,10}$/.test(value.trim()) || Number(value) > 2_000_000_000) {
                        ctx.addIssue({ code: 'custom', path: ['limits', field.key], message: text('limitNumber') });
                    }
                }
                if (field.kind === 'list' && !values.all[field.key] && (!Array.isArray(value) || value.length === 0)) {
                    ctx.addIssue({ code: 'custom', path: ['limits', field.key], message: text('limitListEmpty') });
                }
            }
        });
}

export type PlanFormInput = z.input<ReturnType<typeof planSchema>>;

/** "1500000.00" → "1500000". */
export function wholePrice(price: string): string {
    return price.split('.')[0] ?? '0';
}

export function planDefaults({
    plan,
    limits,
    limitFields,
}: Pick<FormProps, 'plan' | 'limits' | 'limitFields'>): PlanFormInput {
    const values: PlanFormInput['limits'] = {};
    const all: PlanFormInput['all'] = {};
    for (const field of limitFields) {
        const value = limits[field.key] ?? null;
        if (field.kind === 'count') {
            values[field.key] = typeof value === 'number' ? String(value) : '';
        } else if (field.kind === 'flag') {
            values[field.key] = value === true;
        } else {
            all[field.key] = value === null;
            values[field.key] = Array.isArray(value) ? value : [];
        }
    }

    return {
        code: plan?.code ?? '',
        name: plan?.name ?? '',
        description: plan?.description ?? '',
        price: plan ? wholePrice(plan.price) : '',
        period: plan?.period ?? 'yearly',
        sort_order: String(plan?.sortOrder ?? 0),
        limits: values,
        all,
    };
}

/** What the server receives: limits by short key, a blank count and "all" as null (no limit). */
export function planPayload(fields: LimitField[]) {
    return (values: PlanFormInput): Record<string, unknown> => {
        const limits: Record<string, LimitValue> = {};
        for (const field of fields) {
            const value = values.limits[field.key];
            if (field.kind === 'count') {
                const text = typeof value === 'string' ? value.trim() : '';
                limits[field.key] = text === '' ? null : Number(text);
            } else if (field.kind === 'flag') {
                limits[field.key] = value === true;
            } else {
                limits[field.key] = values.all[field.key] ? null : Array.isArray(value) ? value : [];
            }
        }

        return {
            code: values.code.trim().toLowerCase(),
            name: values.name.trim(),
            description: values.description.trim() === '' ? null : values.description.trim(),
            price: values.price.trim(),
            period: values.period,
            sort_order: Number(values.sort_order),
            limits,
        };
    };
}

/** "1500000.00" → "Rp1.500.000". */
export function formatPrice(price: string): string {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(
        Number(wholePrice(price)),
    );
}
