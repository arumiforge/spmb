import { z } from 'zod';

import { stepFields, type Phase } from './steps';
import type { DaftarFields } from './types';

/** `t` from useT(), passed in so this module stays pure. */
export type Translate = (
    key: string,
    replacements?: Record<string, string | number> | Array<string | number>,
) => string;

export type FormValues = Record<string, string>;

/** Text lengths of the columns (docs/data-dictionary.md). */
const MAX_LENGTH: Record<string, number> = {
    full_name: 100,
    birth_place: 60,
    address: 255,
    province: 60,
    regency: 60,
    district: 60,
    village: 60,
    achievements: 2000,
    father_name: 100,
    mother_name: 100,
    guardian_name: 100,
    guardian_relation: 30,
    contact_email: 100,
    origin_school_name: 150,
};

const DIGITS: Record<string, number> = {
    nik: 16,
    kk_number: 16,
    father_nik: 16,
    mother_nik: 16,
    guardian_nik: 16,
    nisn: 10,
    postal_code: 5,
};

const PHONES = new Set(['phone', 'father_phone', 'mother_phone', 'guardian_phone', 'contact_phone', 'alt_phone']);
const SMALL_COUNTS = new Set(['child_order', 'siblings_count']);
const SHORT_NUMBERS = new Set(['rt', 'rw']);

/** Choices and their allowed values; an empty required choice says "Pilih …". */
export const CHOICES: Record<string, readonly string[]> = {
    gender: ['L', 'P'],
    religion: ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'],
    contact_phone_owner: ['father', 'mother', 'guardian', 'other'],
};

/** Region names are picked from a list when the region list is loaded. */
const PICKED = new Set(['province', 'regency', 'district', 'village']);

export const PARENT_NAMES = ['father_name', 'mother_name', 'guardian_name'] as const;

const FULL_NAME = /^[\p{L}\p{M} .,'-]+$/u;
const PHONE = /^(\+62|62|0)8[0-9]{7,12}$/;
const EMAIL = z.email();

/** Removes spaces, dots, dashes and brackets, as the server does before checking a phone number. */
export function cleanPhone(value: string): string {
    return value.replace(/[\s.\-()]/g, '');
}

function validDate(value: string, today: Date): boolean {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
    if (!match) {
        return false;
    }
    const [year, month, day] = [Number(match[1]), Number(match[2]), Number(match[3])];
    const date = new Date(Date.UTC(year, month - 1, day));
    if (date.getUTCFullYear() !== year || date.getUTCMonth() !== month - 1 || date.getUTCDate() !== day) {
        return false;
    }

    return year >= 1900 && date.getTime() <= today.getTime();
}

export interface CheckContext {
    t: Translate;
    /** True when the region names are picked from the region list (regionChildren set). */
    regionPicker?: boolean;
    /** Today, for the birth date (tests pass a fixed date). */
    today?: Date;
}

/** Message for one field value, or null when it is fine. Empty optional values are always fine. */
export function checkField(
    key: string,
    raw: string | undefined,
    required: boolean,
    context: CheckContext,
): string | null {
    const { t } = context;
    const label = t(`Daftar.fields.${key}`);
    const value = (raw ?? '').trim();

    if (value === '') {
        if (!required) {
            return null;
        }
        if (key === 'origin_school_name') {
            return t('Daftar.errors.school');
        }
        if (key in CHOICES || (context.regionPicker && PICKED.has(key))) {
            return t('Daftar.errors.choose', [label]);
        }

        return t('Daftar.errors.required', [label]);
    }

    if (key in CHOICES && !(CHOICES[key] as readonly string[]).includes(value)) {
        return t('Daftar.errors.choose', [label]);
    }
    if (key === 'full_name' && !FULL_NAME.test(value)) {
        return t('Daftar.errors.fullName', [label]);
    }
    if (key === 'birth_date' && !validDate(value, context.today ?? new Date())) {
        return t('Daftar.errors.birthDate');
    }
    if (key in DIGITS && !new RegExp(`^\\d{${DIGITS[key]}}$`).test(value)) {
        return t('Daftar.errors.digits', [label, DIGITS[key] as number]);
    }
    if (PHONES.has(key) && !PHONE.test(cleanPhone(value))) {
        return t('Daftar.errors.phone', [label]);
    }
    if (key === 'contact_email' && !EMAIL.safeParse(value).success) {
        return t('Daftar.errors.email');
    }
    if (SHORT_NUMBERS.has(key)) {
        if (!/^\d+$/.test(value)) {
            return t('Daftar.errors.number', [label]);
        }
        if (value.length > 3) {
            return t('Daftar.errors.maxLength', [label, 3]);
        }
    }
    if (SMALL_COUNTS.has(key) && (!/^\d{1,2}$/.test(value) || Number(value) > 20)) {
        return t('Daftar.errors.range', [label, '0', '20']);
    }
    if (key === 'graduation_year' && !/^\d{4}$/.test(value)) {
        return t('Daftar.errors.graduationYear');
    }
    const max = MAX_LENGTH[key];
    if (max !== undefined && value.length > max) {
        return t('Daftar.errors.maxLength', [label, max]);
    }

    return null;
}

const isGuardianField = (key: string) => key.startsWith('guardian_');

export interface StepContext extends CheckContext {
    fields: DaftarFields;
}

/**
 * zod schema of one phase: only the fields shown on that phase, with the rules of their mode (required or
 * optional). Guardian fields count only with has_guardian '1', where guardian_name is required (D-107); at
 * least one parent or guardian name is needed when those fields are shown.
 */
export function stepSchema(phase: Phase, context: StepContext) {
    const { fields, t } = context;

    return z.looseObject({}).superRefine((input, ctx) => {
        const values = input as FormValues;
        const problems: Record<string, string> = {};
        const add = (key: string, message: string) => {
            if (!(key in problems)) {
                problems[key] = message;
                ctx.addIssue({ code: 'custom', path: [key], message });
            }
        };

        if (phase === 'class') {
            if (!values.class_type_id) {
                add('class_type_id', t('Daftar.class.required'));
            }
            if (values.method !== 'mandiri' && values.method !== 'dibantu') {
                add('method', t('Daftar.method.required'));
            }

            return;
        }

        const guardian = values.has_guardian === '1';

        for (const key of stepFields(fields, phase)) {
            if (isGuardianField(key) && !guardian) {
                continue;
            }
            const required = fields[key] === 'required' || (key === 'guardian_name' && guardian);
            const message = checkField(key, values[key], required, context);
            if (message !== null) {
                add(
                    key,
                    key === 'guardian_name' && guardian && !values[key]?.trim()
                        ? t('Daftar.errors.guardianName')
                        : message,
                );
            }
        }

        if (phase === 'ortu') {
            const shown = PARENT_NAMES.filter((key) => key in fields && (key !== 'guardian_name' || guardian));
            if (shown.length > 0 && shown.every((key) => !values[key]?.trim())) {
                add(shown[0] as string, t('Daftar.errors.parentName'));
            }
        }
    });
}

/** Problems of one phase as field → message (empty object: the phase is fine). */
export function validateStep(phase: Phase, values: FormValues, context: StepContext): Record<string, string> {
    const result = stepSchema(phase, context).safeParse(values);
    const problems: Record<string, string> = {};

    if (!result.success) {
        for (const issue of result.error.issues) {
            const key = String(issue.path[0] ?? '');
            if (key !== '' && !(key in problems)) {
                problems[key] = issue.message;
            }
        }
    }

    return problems;
}
