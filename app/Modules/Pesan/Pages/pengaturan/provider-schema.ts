import { z } from 'zod';

import type { LayananWhatsAppProps, ProviderLimitKey, ProviderValues } from './types';

type Translate = (key: string, replacements?: Array<string | number>) => string;

/** Value of the "no provider" choice (a radio item cannot carry ''); sent to the server as ''. */
export const NONE = 'none';

export const LIMIT_KEYS: ProviderLimitKey[] = ['batchSize', 'pauseSeconds', 'maxAttempts'];

/** Same rule as WhatsAppLinks::normalise(): an Indonesian mobile number, 628 + 8 to 12 digits. */
export function normalisePhone(value: string): string | null {
    let digits = value.replace(/\D+/g, '');
    if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    } else if (digits.startsWith('8')) {
        digits = `62${digits}`;
    }

    return /^628\d{8,12}$/.test(digits) ? digits : null;
}

/** Same checks as ProviderSettings::save(); the server checks again. */
export function providerSchema(t: Translate, limits: LayananWhatsAppProps['limits'], tokenSaved: boolean) {
    const whole = (key: ProviderLimitKey) =>
        z
            .string()
            .trim()
            .refine(
                (value) =>
                    /^\d{1,4}$/.test(value) && Number(value) >= limits[key].min && Number(value) <= limits[key].max,
                t('PesanPengaturan.provider.numberBetween', [limits[key].min, limits[key].max]),
            );

    return z
        .object({
            driver: z.enum([NONE, 'fake', 'fonnte'], { message: t('PesanPengaturan.provider.driverInvalid') }),
            token: z
                .string()
                .trim()
                .max(200, t('PesanPengaturan.provider.tokenTooLong'))
                .refine((value) => !/\s/.test(value), t('PesanPengaturan.provider.tokenTooLong')),
            device: z.string().trim(),
            batchSize: whole('batchSize'),
            pauseSeconds: whole('pauseSeconds'),
            maxAttempts: whole('maxAttempts'),
        })
        .superRefine((data, ctx) => {
            if (data.driver === 'fonnte' && data.token === '' && !tokenSaved) {
                ctx.addIssue({ code: 'custom', path: ['token'], message: t('PesanPengaturan.provider.tokenRequired') });
            }
            if ((data.device !== '' || data.driver === 'fonnte') && normalisePhone(data.device) === null) {
                ctx.addIssue({
                    code: 'custom',
                    path: ['device'],
                    message: t('PesanPengaturan.provider.deviceInvalid'),
                });
            }
        });
}

export type ProviderInput = z.input<ReturnType<typeof providerSchema>>;

export function providerValues(values: ProviderValues): ProviderInput {
    return {
        driver: (values.driver === '' ? NONE : values.driver) as ProviderInput['driver'],
        token: '',
        device: values.device,
        batchSize: values.batchSize,
        pauseSeconds: values.pauseSeconds,
        maxAttempts: values.maxAttempts,
    };
}
