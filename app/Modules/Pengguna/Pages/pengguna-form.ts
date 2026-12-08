import { z } from 'zod';

/** A role of AuthGroups as the controller sends it; `locked` roles need pengguna.kelola-admin. */
export interface RoleOption {
    key: string;
    title: string;
    description: string;
    locked: boolean;
}

/** Interview access (D-126, D-130). Radix choices cannot be empty, so "none" stands for ''. */
export const INTERVIEW_LEVELS = ['none', 'view', 'edit'] as const;
export type InterviewLevel = (typeof INTERVIEW_LEVELS)[number];

export interface PenggunaText {
    usernameFormat: string;
    rolesRequired: string;
}

/**
 * Client checks of the add/edit form: the same rules as Pengguna::rules(); the server also checks that
 * the username and email are not taken. At least one role must stay ticked, counting the locked roles the
 * user already has (the server keeps those).
 */
export function penggunaSchema(text: PenggunaText, roles: readonly RoleOption[], ownAccount: boolean) {
    return z
        .object({
            full_name: z.string().trim().min(1).max(100),
            username: z
                .string()
                .trim()
                .min(1)
                .min(3)
                .max(30)
                .regex(/^[a-zA-Z0-9.]+$/, text.usernameFormat),
            email: z.string().trim().min(1).pipe(z.email().max(254)),
            roles: z.array(z.string()),
            wawancara: z.enum(INTERVIEW_LEVELS),
        })
        .refine((values) => ownAccount || keptRoles(values.roles, roles).length > 0, {
            path: ['roles'],
            message: text.rolesRequired,
        });
}

/** Roles the account will have after saving: ticked roles that may be given, plus locked ones it holds. */
export function keptRoles(ticked: readonly string[], roles: readonly RoleOption[]): string[] {
    return roles.filter((role) => ticked.includes(role.key)).map((role) => role.key);
}

/** Roles the person saving may tick or untick. */
export function canToggle(role: RoleOption, ownAccount: boolean): boolean {
    return !role.locked && !ownAccount;
}

export function toInterviewLevel(value: string): InterviewLevel {
    return value === 'view' || value === 'edit' ? value : 'none';
}

/**
 * Form values → the fields Pengguna::create()/update() read. Only roles that may be given are sent (locked
 * ones are kept by the server); on the own account neither roles nor the interview access are sent.
 */
export function penggunaPayload(
    values: { full_name: string; username: string; email: string; roles: string[]; wawancara: InterviewLevel },
    roles: readonly RoleOption[],
    ownAccount: boolean,
): Record<string, unknown> {
    const payload: Record<string, unknown> = {
        full_name: values.full_name.trim(),
        username: values.username.trim().toLowerCase(),
        email: values.email.trim().toLowerCase(),
    };

    if (!ownAccount) {
        payload.roles = roles.filter((role) => !role.locked && values.roles.includes(role.key)).map((role) => role.key);
        payload.wawancara = values.wawancara === 'none' ? '' : values.wawancara;
    }

    return payload;
}

/** "Siti Aminah" → "SA", "budi" → "B". */
export function initials(name: string): string {
    const words = name.trim().split(/\s+/).filter(Boolean);

    return words
        .slice(0, 2)
        .map((word) => word[0]!.toUpperCase())
        .join('');
}
