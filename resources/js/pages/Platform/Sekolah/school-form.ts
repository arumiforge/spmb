import { z } from 'zod';

import type { TFunction } from '@/lib/i18n';

/** Same rules as App\Tenancy\SchoolDatabaseManager and App\Central\Schools\Provisioning\NewSchool. */
export const SLUG_PATTERN = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
export const SLUG_MAX = 40;
export const HOST_PATTERN =
    /^(?=.{1,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/;
/** Select value for "no preset" and "no plan" (a select option cannot have an empty value). */
export const NONE = 'none';

/** The wizard steps and the fields each one checks before moving on. */
export const WIZARD_STEPS = [
    { id: 'identity', fields: ['name', 'slug', 'preset'] },
    { id: 'domains', fields: ['domain', 'extra_domains'] },
    { id: 'superAdmin', fields: ['admin_name', 'admin_email'] },
    { id: 'plan', fields: ['plan_id'] },
] as const;

export type WizardField = (typeof WIZARD_STEPS)[number]['fields'][number];

/** A slug from a school name: lower case ASCII letters and digits with single dashes, at most 40 characters. */
export function slugify(name: string): string {
    return name
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, SLUG_MAX)
        .replace(/-+$/g, '');
}

export function normalizeHost(host: string): string {
    return host.trim().toLowerCase().replace(/\.$/, '');
}

export function hostLines(value: string): string[] {
    return value
        .split(/[\s,]+/)
        .map(normalizeHost)
        .filter((host) => host !== '');
}

/** Client checks of the wizard; the server checks again (StoreSchoolRequest), also for taken slugs and hosts. */
export function schoolSchema(t: TFunction) {
    const text = (key: string, host?: string) => {
        const line = t(`PlatformSekolah.validation.${key}`);

        return host === undefined ? line : line.replace(':host', host);
    };

    return z
        .object({
            name: z.string().trim().min(1, text('nameRequired')).max(150, text('nameTooLong')),
            slug: z
                .string()
                .trim()
                .min(1, text('slugRequired'))
                .max(SLUG_MAX, text('slugFormat'))
                .regex(SLUG_PATTERN, text('slugFormat')),
            preset: z.string(),
            domain: z.string().trim().min(1, text('domainRequired')),
            extra_domains: z.string().max(2000),
            admin_name: z.string().trim().min(1, text('adminNameRequired')).max(100, text('adminNameTooLong')),
            admin_email: z
                .string()
                .trim()
                .min(1, text('adminEmailRequired'))
                .max(254, text('adminEmailFormat'))
                .refine((value) => value === '' || z.email().safeParse(value).success, text('adminEmailFormat')),
            plan_id: z.string(),
        })
        .superRefine((values, ctx) => {
            const primary = normalizeHost(values.domain);
            if (primary !== '' && !HOST_PATTERN.test(primary)) {
                ctx.addIssue({ code: 'custom', path: ['domain'], message: text('domainFormat', primary) });
            }

            const seen = new Set([primary]);
            for (const host of hostLines(values.extra_domains)) {
                if (!HOST_PATTERN.test(host)) {
                    ctx.addIssue({ code: 'custom', path: ['extra_domains'], message: text('domainFormat', host) });

                    return;
                }
                if (seen.has(host)) {
                    ctx.addIssue({ code: 'custom', path: ['extra_domains'], message: text('domainTwice', host) });

                    return;
                }
                seen.add(host);
            }
        });
}

export type SchoolFormInput = z.input<ReturnType<typeof schoolSchema>>;

export const schoolDefaults: SchoolFormInput = {
    name: '',
    slug: '',
    preset: NONE,
    domain: '',
    extra_domains: '',
    admin_name: '',
    admin_email: '',
    plan_id: NONE,
};

/** What the server receives (StoreSchoolRequest). */
export function schoolPayload(values: SchoolFormInput): Record<string, unknown> {
    return {
        name: values.name.trim(),
        slug: values.slug.trim(),
        preset: values.preset === NONE ? null : values.preset,
        domain: normalizeHost(values.domain),
        extra_domains: hostLines(values.extra_domains).join('\n'),
        admin_name: values.admin_name.trim(),
        admin_email: values.admin_email.trim().toLowerCase(),
        plan_id: values.plan_id === NONE ? null : values.plan_id,
    };
}

/** The first wizard step with an error, so the wizard can jump there after a failed save. */
export function stepWithError(errors: Partial<Record<string, unknown>>): number | null {
    const index = WIZARD_STEPS.findIndex((step) => step.fields.some((field) => errors[field] !== undefined));

    return index === -1 ? null : index;
}
