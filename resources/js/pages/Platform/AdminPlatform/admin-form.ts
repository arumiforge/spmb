import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

import type { AdminAccount } from './types';

/** Client checks of the admin form; the server checks again (SaveAdminRequest) with the same messages. */
export function adminSchema(t: TFunction) {
    const text = (key: string) => t(`AdminPlatform.validation.${key}`);

    return z.object({
        name: z.string().trim().min(1, text('nameRequired')).max(100, text('nameTooLong')),
        email: z
            .string()
            .trim()
            .min(1, text('emailRequired'))
            .max(254, text('emailFormat'))
            .refine((value) => value === '' || z.email().safeParse(value).success, text('emailFormat')),
    });
}

export type AdminFormInput = z.input<ReturnType<typeof adminSchema>>;

export function adminDefaults(account: AdminAccount | null): AdminFormInput {
    return { name: account?.name ?? '', email: account?.email ?? '' };
}

/** What the server receives: trimmed name, trimmed lower-case email. */
export function adminPayload(values: AdminFormInput): Record<string, unknown> {
    return { name: values.name.trim(), email: values.email.trim().toLowerCase() };
}
