import { z } from 'zod';

import type { Translate } from '../components/translations';
import type { AiLimitKey, AiProps, FormValues } from '../types';

export const LIMIT_KEYS: AiLimitKey[] = ['dailyVisitorLimit', 'dailySiteLimit', 'perMinuteLimit', 'maxLength'];

const whole = (min: number, max: number, message: string) =>
    z
        .string()
        .trim()
        .refine((value) => /^\d+$/.test(value) && Number(value) >= min && Number(value) <= max, message);

/** "Jawaban AI" (KoneksiAi::update()): switch, the four limits and the extra instruction. */
export function aiSettingsSchema(t: Translate, limits: AiProps['limits']) {
    return z.object({
        aiEnabled: z.boolean(),
        dailyVisitorLimit: whole(
            limits.dailyVisitorLimit.min,
            limits.dailyVisitorLimit.max,
            t('Asisten.numberBetween', [limits.dailyVisitorLimit.min, limits.dailyVisitorLimit.max]),
        ),
        dailySiteLimit: whole(
            limits.dailySiteLimit.min,
            limits.dailySiteLimit.max,
            t('Asisten.numberBetween', [limits.dailySiteLimit.min, limits.dailySiteLimit.max]),
        ),
        perMinuteLimit: whole(
            limits.perMinuteLimit.min,
            limits.perMinuteLimit.max,
            t('Asisten.numberBetween', [limits.perMinuteLimit.min, limits.perMinuteLimit.max]),
        ),
        maxLength: whole(
            limits.maxLength.min,
            limits.maxLength.max,
            t('Asisten.numberBetween', [limits.maxLength.min, limits.maxLength.max]),
        ),
        extraInstructions: z
            .string()
            .trim()
            .max(2000, t('Asisten.instructionsTooLong', ['2.000'])),
    });
}

export type AiSettingsInput = z.input<ReturnType<typeof aiSettingsSchema>>;

export function aiSettingsValues(values: FormValues): AiSettingsInput {
    const text = (key: string) => (typeof values[key] === 'string' ? (values[key] as string) : '');

    return {
        aiEnabled: values.aiEnabled === true,
        dailyVisitorLimit: text('dailyVisitorLimit'),
        dailySiteLimit: text('dailySiteLimit'),
        perMinuteLimit: text('perMinuteLimit'),
        maxLength: text('maxLength'),
        extraInstructions: text('extraInstructions'),
    };
}

/**
 * One connection (KoneksiAi::posted()): an https base address, a model name without spaces, the API key
 * (required for a new connection, empty keeps the saved one) and the three numbers.
 */
export function providerSchema(t: Translate, isNew: boolean) {
    return z.object({
        name: z
            .string()
            .trim()
            .min(1, t('Asisten.nameRequired'))
            .max(80, t('Asisten.nameTooLong', [80])),
        base_url: z
            .string()
            .trim()
            .max(255, t('Asisten.baseUrlHttps'))
            .refine((value) => {
                try {
                    const url = new URL(value);
                    return url.protocol === 'https:' && url.hostname !== '';
                } catch {
                    return false;
                }
            }, t('Asisten.baseUrlHttps')),
        model: z
            .string()
            .trim()
            .min(1, t('Asisten.modelRequired'))
            .max(120, t('Asisten.modelRequired'))
            .refine((value) => !/\s/.test(value), t('Asisten.modelNoSpaces')),
        api_key: isNew ? z.string().trim().min(1, t('Asisten.apiKeyRequired')).max(500) : z.string().trim().max(500),
        timeout_seconds: whole(3, 120, t('Asisten.numberBetween', [3, 120])),
        max_tokens: whole(50, 4000, t('Asisten.numberBetween', [50, 4000])),
        temperature: z
            .string()
            .trim()
            .refine((value) => {
                const number = Number(value.replace(',', '.'));
                return /^\d+([.,]\d+)?$/.test(value) && number >= 0 && number <= 2;
            }, t('Asisten.temperatureInvalid')),
        is_active: z.boolean(),
    });
}

export type ProviderInput = z.input<ReturnType<typeof providerSchema>>;

export function providerValues(values: FormValues): ProviderInput {
    const text = (key: string) => (typeof values[key] === 'string' ? (values[key] as string) : '');

    return {
        name: text('name'),
        base_url: text('base_url'),
        model: text('model'),
        api_key: '',
        timeout_seconds: text('timeout_seconds'),
        max_tokens: text('max_tokens'),
        temperature: text('temperature'),
        is_active: values.is_active === true,
    };
}
