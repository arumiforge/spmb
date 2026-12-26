import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

import type { AiConnectionRow, AiProviderOption } from './types';

/** Client checks of the connection form; the server checks again, including the address rules. */
export function connectionSchema(t: TFunction, providers: AiProviderOption[], current: AiConnectionRow | null) {
    const range = (min: number, max: number, message: string) =>
        z
            .string()
            .trim()
            .regex(/^\d+$/, message)
            .refine((value) => Number(value) >= min && Number(value) <= max, message);

    return z
        .object({
            name: z.string().trim().min(1, t('PlatformAi.validation.name')).max(80, t('PlatformAi.validation.name')),
            provider: z.string().min(1, t('PlatformAi.validation.provider')),
            base_url: z.string().trim(),
            model: z
                .string()
                .trim()
                .regex(/^\S{1,120}$/, t('PlatformAi.validation.model')),
            api_key: z
                .string()
                .trim()
                .regex(/^(\S{8,500})?$/, t('PlatformAi.validation.keyFormat')),
            timeout_seconds: range(5, 30, t('PlatformAi.validation.timeout')),
            max_tokens: range(50, 4000, t('PlatformAi.validation.maxTokens')),
            temperature: z
                .string()
                .trim()
                .refine((value) => value === '' || isTemperature(value), t('PlatformAi.validation.temperature')),
            is_active: z.boolean(),
        })
        .superRefine((values, context) => {
            if (needsBaseUrl(providers, values.provider) && !/^https:\/\/\S+$/i.test(values.base_url)) {
                context.addIssue({
                    code: 'custom',
                    path: ['base_url'],
                    message: t(
                        `PlatformAi.validation.${values.base_url === '' ? 'addressRequired' : 'addressRefused'}`,
                    ),
                });
            }
            if (values.api_key === '' && needsKey(providers, current, values)) {
                context.addIssue({
                    code: 'custom',
                    path: ['api_key'],
                    message: t(`PlatformAi.validation.${current ? 'keyNeeded' : 'keyRequired'}`),
                });
            }
        });
}

export type ConnectionValues = z.input<ReturnType<typeof connectionSchema>>;

export function connectionDefaults(current: AiConnectionRow | null): ConnectionValues {
    return {
        name: current?.name ?? '',
        provider: current?.provider ?? '',
        base_url: current?.baseUrl ?? '',
        model: current?.model ?? '',
        // Write-only: the server only says that a key is saved.
        api_key: '',
        timeout_seconds: String(current?.timeoutSeconds ?? 15),
        max_tokens: String(current?.maxTokens ?? 500),
        temperature: current?.temperature == null ? '' : String(current.temperature).replace('.', ','),
        is_active: current?.active ?? true,
    };
}

/** What is sent: an empty key is left out (the saved one stays), a decimal comma becomes a point. */
export function connectionPayload(values: ConnectionValues, providers: AiProviderOption[]): Record<string, unknown> {
    const { api_key: key, ...rest } = values;

    return {
        ...rest,
        base_url: needsBaseUrl(providers, values.provider) ? values.base_url : null,
        timeout_seconds: Number(values.timeout_seconds),
        max_tokens: Number(values.max_tokens),
        temperature: values.temperature === '' ? null : Number(values.temperature.replace(',', '.')),
        ...(key === '' ? {} : { api_key: key }),
    };
}

export function needsBaseUrl(providers: AiProviderOption[], provider: string): boolean {
    return providers.find((option) => option.value === provider)?.needsBaseUrl ?? false;
}

/** A saved key belongs to one service at one address: a change of either asks for a key again. */
export function needsKey(
    providers: AiProviderOption[],
    current: AiConnectionRow | null,
    values: Pick<ConnectionValues, 'provider' | 'base_url'>,
): boolean {
    if (!current?.keyStored || values.provider !== current.provider) {
        return true;
    }

    return needsBaseUrl(providers, values.provider) && trimmed(values.base_url) !== trimmed(current.baseUrl ?? '');
}

function trimmed(address: string): string {
    return address.trim().replace(/\/+$/, '');
}

function isTemperature(value: string): boolean {
    return /^\d(?:[.,]\d{1,2})?$/.test(value) && Number(value.replace(',', '.')) <= 2;
}
