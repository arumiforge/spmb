import { z } from 'zod';

import type { Translate } from './room-schema';
import type { SessionRow } from './types';

/** Stand-in for "every wave": Radix selects cannot hold an empty value (D-145). */
export const ALL_WAVES = 'semua';

export const TIME = /^([01]\d|2[0-3]):[0-5]\d$/;

/** True for a real calendar date written as YYYY-MM-DD. */
export function isDate(value: string): boolean {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return false;
    }
    const [y = 0, m = 0, d = 0] = value.split('-').map(Number);
    const date = new Date(Date.UTC(y, m - 1, d));

    return date.getUTCFullYear() === y && date.getUTCMonth() === m - 1 && date.getUTCDate() === d;
}

/** "07:30" + 120 → "09:30", never past 23:59 (SessionGenerator::addMinutes). */
export function addMinutes(time: string, minutes: number): string {
    if (!TIME.test(time)) {
        return '';
    }
    const [h = 0, m = 0] = time.split(':').map(Number);
    const total = Math.min(23 * 60 + 59, h * 60 + m + minutes);

    return `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
}

/**
 * Rules of the session form (Tes/Sesi). The server checks the same and more (holidays, overlaps, seats taken)
 * in TestSessionModel::validateSession().
 */
export function sessionSchema(t: Translate, quotaMax: number) {
    return z
        .object({
            test_date: z.string().refine(isDate, t('TesJadwal.errDate')),
            starts_at: z.string().regex(TIME, t('TesJadwal.errStart')),
            ends_at: z.string().regex(TIME, t('TesJadwal.errEnd')),
            room_id: z.string().min(1, t('TesJadwal.errRoom')),
            quota: z
                .string()
                .trim()
                .refine(
                    (value) => value === '' || (/^\d+$/.test(value) && Number(value) >= 1 && Number(value) <= quotaMax),
                    t('TesJadwal.errQuota', [quotaMax]),
                ),
            wave_id: z.string(),
            label: z.string().trim().max(60),
            notes: z.string().trim().max(255),
            is_active: z.boolean(),
        })
        .superRefine((values, ctx) => {
            if (TIME.test(values.starts_at) && TIME.test(values.ends_at) && values.ends_at <= values.starts_at) {
                ctx.addIssue({ code: 'custom', path: ['ends_at'], message: t('TesJadwal.errEndBeforeStart') });
            }
        });
}

export type SessionInput = z.input<ReturnType<typeof sessionSchema>>;
export type SessionOutput = z.output<ReturnType<typeof sessionSchema>>;

/** Form values of a session, or of a new one from the page defaults. */
export function sessionValues(
    row: SessionRow | null,
    defaults: { test_date: string; starts_at: string; ends_at: string; room_id: string },
): SessionInput {
    if (row) {
        return {
            test_date: row.date,
            starts_at: row.startsAt,
            ends_at: row.endsAt,
            room_id: String(row.room.id),
            quota: String(row.quota),
            wave_id: row.wave ? String(row.wave.id) : ALL_WAVES,
            label: row.label,
            notes: row.notes,
            is_active: row.active,
        };
    }

    return { ...defaults, quota: '', wave_id: ALL_WAVES, label: '', notes: '', is_active: true };
}

/** What the form sends: "every wave" as an empty wave, and `confirm` once staff agreed to move participants. */
export function sessionPayload(values: SessionOutput, confirm: boolean): Record<string, unknown> {
    return { ...values, wave_id: values.wave_id === ALL_WAVES ? '' : values.wave_id, confirm };
}
