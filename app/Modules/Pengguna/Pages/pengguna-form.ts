import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

import type { Account, InterviewLevel } from './types';

/** Same pattern as App\Auth\Username::PATTERN. */
export const USERNAME_PATTERN = /^[a-z0-9._-]{3,32}$/;

export const INTERVIEW_LEVELS: readonly InterviewLevel[] = ['none', 'view', 'edit'];

/**
 * Client checks of the account form; the server checks again (SaveUserRequest) with the same messages.
 * A new account always gets a username; an older account may keep only an email.
 */
export function penggunaSchema(t: TFunction, creating: boolean) {
    const text = (key: string) => t(`Pengguna.validation.${key}`);

    return z
        .object({
            name: z.string().trim().min(1, text('nameRequired')).max(100, text('nameTooLong')),
            username: z
                .string()
                .trim()
                .refine((value) => value === '' || USERNAME_PATTERN.test(value), text('usernameFormat')),
            email: z
                .string()
                .trim()
                .max(255, text('emailFormat'))
                .refine((value) => value === '' || z.email().safeParse(value).success, text('emailFormat')),
            roles: z.array(z.string()).min(1, text('rolesRequired')),
            interview: z.enum(INTERVIEW_LEVELS as [InterviewLevel, ...InterviewLevel[]], text('interviewChoice')),
        })
        .superRefine((values, context) => {
            if (values.username !== '') {
                return;
            }
            if (creating) {
                context.addIssue({ code: 'custom', path: ['username'], message: text('usernameRequired') });
            } else if (values.email === '') {
                context.addIssue({ code: 'custom', path: ['username'], message: text('usernameOrEmail') });
            }
        });
}

export type PenggunaFormInput = z.input<ReturnType<typeof penggunaSchema>>;

export function penggunaDefaults(account: Account | null): PenggunaFormInput {
    return {
        name: account?.name ?? '',
        username: account?.username ?? '',
        email: account?.email ?? '',
        roles: account?.roles ?? [],
        interview: account?.interview ?? 'none',
    };
}

/** What the server receives: empty email and username become null; roles and interview only when they may change. */
export function penggunaPayload(
    values: PenggunaFormInput,
    { sendRoles, sendInterview }: { sendRoles: boolean; sendInterview: boolean },
): Record<string, unknown> {
    const payload: Record<string, unknown> = {
        name: values.name.trim(),
        username: values.username.trim() === '' ? null : values.username.trim(),
        email: values.email.trim() === '' ? null : values.email.trim(),
    };

    if (sendRoles) {
        payload.roles = values.roles;
    }
    if (sendInterview) {
        payload.interview = values.interview;
    }

    return payload;
}
