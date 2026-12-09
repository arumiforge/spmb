import { z } from 'zod';

/**
 * Client copy of the simple wave rules (Modules\Pendaftaran\Services\WaveRules and the Gelombang
 * controller): number 1–9, both times filled in, closing after opening, re-registration end after its
 * start, and the quota the chosen quota mode needs. Overlaps and numbers already used are checked by the
 * server, which shows its messages on the same fields.
 */
export const QUOTA_MODES = ['none', 'close', 'online_limit'] as const;

export type QuotaMode = (typeof QUOTA_MODES)[number];

export interface WaveFormValues {
    academic_year_id: string;
    number: string;
    name: string;
    opens_at: string;
    closes_at: string;
    announcement_at: string;
    reregistration_starts_at: string;
    reregistration_ends_at: string;
    test_schedule_pending: boolean;
    quota: string;
    quota_mode: string;
    online_quota: string;
    description: string;
    is_active: boolean;
    [translation: string]: string | boolean;
}

/** Language keys (Pendaftaran.*) per field for the rules the values break; empty when they pass. */
export function waveProblems(values: WaveFormValues): Partial<Record<keyof WaveFormValues, string>> {
    const problems: Partial<Record<keyof WaveFormValues, string>> = {};
    const number = values.number.trim();

    if (!/^[1-9]$/.test(number)) {
        problems.number = 'waveRules.number';
    }
    if (values.opens_at === '') {
        problems.opens_at = 'waveRules.time';
    }
    if (values.closes_at === '') {
        problems.closes_at = 'waveRules.time';
    } else if (values.opens_at !== '' && values.closes_at <= values.opens_at) {
        // datetime-local values ("2027-01-10T08:00") sort as text.
        problems.closes_at = 'waveRules.closesAfterOpens';
    }
    if (
        values.reregistration_starts_at !== '' &&
        values.reregistration_ends_at !== '' &&
        values.reregistration_ends_at < values.reregistration_starts_at
    ) {
        problems.reregistration_ends_at = 'waveRules.reregistrationOrder';
    }
    if (!(QUOTA_MODES as readonly string[]).includes(values.quota_mode)) {
        problems.quota_mode = 'waveRules.quotaMode';
    }

    for (const field of ['quota', 'online_quota'] as const) {
        const value = values[field].trim();
        if (value !== '' && !/^[1-9]\d{0,4}$/.test(value)) {
            problems[field] = 'waves.quotaNumber';
        }
    }
    if (values.quota_mode === 'close' && values.quota.trim() === '') {
        problems.quota ??= 'waves.quotaNeeded';
    }
    if (values.quota_mode === 'online_limit' && values.online_quota.trim() === '') {
        problems.online_quota ??= 'waves.onlineQuotaNeeded';
    }

    return problems;
}

/** zod schema with the messages of the page's language file (t = useT()). */
export function waveSchema(t: (key: string) => string) {
    return z
        .object({ number: z.string(), opens_at: z.string(), closes_at: z.string() })
        .catchall(z.union([z.string(), z.boolean()]))
        .superRefine((values, ctx) => {
            for (const [field, key] of Object.entries(waveProblems(values as WaveFormValues))) {
                ctx.addIssue({ code: 'custom', path: [field], message: t(`Pendaftaran.${key}`) });
            }
        });
}
