import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

/** Same pattern as AddDomainRequest::HOST_PATTERN (lower-case labels, at least one dot), at most 253 characters. */
const HOST = /^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/;

/**
 * What the admin typed, made into a bare host the way the server does it: no scheme, path, port or trailing dot.
 */
export function normalizeHost(value: string): string {
    let host = value.trim().toLowerCase();
    host = host.replace(/^[a-z][a-z0-9+.-]*:\/\//, '');
    host = host.split(/[/?#]/)[0] ?? '';
    host = host.replace(/:\d+$/, '').replace(/\.$/, '');

    return host;
}

/** Client check of the add form; the server checks again (AddDomainRequest) with the same messages. */
export function domainSchema(t: TFunction) {
    const text = (key: string) => t(`PlatformDomain.validation.${key}`);

    return z.object({
        host: z
            .string()
            .trim()
            .min(1, text('hostRequired'))
            .refine((value) => value === '' || HOST.test(normalizeHost(value)), text('hostFormat')),
    });
}

export type DomainFormInput = z.input<ReturnType<typeof domainSchema>>;

export function domainPayload(values: DomainFormInput): Record<string, unknown> {
    return { host: normalizeHost(values.host) };
}
