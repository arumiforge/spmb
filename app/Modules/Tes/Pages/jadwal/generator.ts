import { z } from 'zod';

import { daysInRange } from './calendar';
import type { Translate } from './room-schema';
import { addMinutes, ALL_WAVES, isDate, TIME } from './session-schema';
import type { GeneratorLimits, GeneratorValues } from './types';

/**
 * Logic of the session generator form (Tes/SesiBuatBanyak). The server repeats every check in
 * SessionGenerator::normalise() and also skips holidays and times already taken.
 */

export type Slot = { start: string; end: string };

/** Slot rows that are filled in (both times empty = an unused row). */
export function filledSlots(slots: Slot[]): Slot[] {
    return slots.filter((slot) => slot.start.trim() !== '' || slot.end.trim() !== '');
}

/**
 * The first problem of the time slots as a language key with its values, or null when they are fine: at least
 * one and at most `maxSlots`, valid times, end after start (empty end = start + duration), no overlap.
 */
export function slotProblem(
    slots: Slot[],
    duration: number,
    maxSlots: number,
): { key: string; values?: Array<string | number> } | null {
    const filled = filledSlots(slots);
    if (filled.length === 0) {
        return { key: 'TesJadwal.genNoSlot' };
    }
    const resolved: Slot[] = [];
    for (const slot of filled) {
        const start = slot.start.trim();
        const end = slot.end.trim() === '' ? addMinutes(start, duration) : slot.end.trim();
        if (!TIME.test(start)) {
            return { key: 'TesJadwal.genSlotInvalid' };
        }
        if (!TIME.test(end) || end <= start) {
            return { key: 'TesJadwal.genSlotEndBeforeStart', values: [start] };
        }
        resolved.push({ start, end });
    }
    if (resolved.length > maxSlots) {
        return { key: 'TesJadwal.genTooManySlots', values: [maxSlots] };
    }
    resolved.sort((a, b) => a.start.localeCompare(b.start));
    for (let i = 1; i < resolved.length; i++) {
        const before = resolved[i - 1]!;
        const slot = resolved[i]!;
        if (slot.start < before.end) {
            return {
                key: 'TesJadwal.genSlotsOverlap',
                values: [`${before.start}–${before.end}`, `${slot.start}–${slot.end}`],
            };
        }
    }

    return null;
}

export function generatorSchema(t: Translate, limits: GeneratorLimits) {
    return z
        .object({
            date_from: z.string().refine(isDate, t('TesJadwal.errDate')),
            date_to: z.string().refine(isDate, t('TesJadwal.errDate')),
            weekdays: z.array(z.string()).min(1, t('TesJadwal.genNoWeekday')),
            slots: z.array(z.object({ start: z.string(), end: z.string() })),
            rooms: z.array(z.string()).min(1, t('TesJadwal.genNoRoom')),
            wave_id: z.string(),
            label: z.string().trim().max(60),
        })
        .superRefine((values, ctx) => {
            if (isDate(values.date_from) && isDate(values.date_to)) {
                const days = daysInRange(values.date_from, values.date_to);
                if (days === 0) {
                    ctx.addIssue({ code: 'custom', path: ['date_to'], message: t('TesJadwal.genToBeforeFrom') });
                } else if (days > limits.maxDays) {
                    ctx.addIssue({
                        code: 'custom',
                        path: ['date_to'],
                        message: t('TesJadwal.genRangeTooLong', [limits.maxDays]),
                    });
                }
            }
            const problem = slotProblem(values.slots, limits.duration, limits.maxSlots);
            if (problem) {
                ctx.addIssue({ code: 'custom', path: ['slots'], message: t(problem.key, problem.values) });
            }
        });
}

export type GeneratorInputValues = z.input<ReturnType<typeof generatorSchema>>;

/** Server values → form values ("every wave" as the select's stand-in, at least one slot row). */
export function generatorFormValues(values: GeneratorValues): GeneratorInputValues {
    return {
        ...values,
        wave_id: values.wave_id === '' ? ALL_WAVES : values.wave_id,
        slots: values.slots.length > 0 ? values.slots : [{ start: '', end: '' }],
    };
}

/** What "Lihat pratinjau" sends. */
export function generatorPayload(values: GeneratorInputValues): Record<string, unknown> {
    return {
        date_from: values.date_from,
        date_to: values.date_to,
        weekdays: values.weekdays,
        slots: filledSlots(values.slots),
        rooms: values.rooms,
        wave_id: values.wave_id === ALL_WAVES ? '' : values.wave_id,
        label: values.label.trim(),
    };
}

/** True when the form no longer matches the values the preview was made from. */
export function formChanged(current: GeneratorInputValues, previewed: GeneratorInputValues): boolean {
    const key = (values: GeneratorInputValues) =>
        JSON.stringify({
            ...generatorPayload(values),
            weekdays: [...values.weekdays].sort(),
            rooms: [...values.rooms].sort(),
        });

    return key(current) !== key(previewed);
}

/**
 * Sessions the choice gives before holidays and taken times are skipped: chosen weekdays in the range × slots ×
 * rooms. Null while the dates are not filled in correctly.
 */
export function estimateSessions(values: GeneratorInputValues, maxDays: number): number | null {
    const days = isDate(values.date_from) && isDate(values.date_to) ? daysInRange(values.date_from, values.date_to) : 0;
    if (days === 0 || days > maxDays) {
        return null;
    }
    const chosen = new Set(values.weekdays.map(Number));
    let testDays = 0;
    const start = Date.parse(`${values.date_from}T00:00:00Z`);
    for (let i = 0; i < days; i++) {
        const weekday = new Date(start + i * 86_400_000).getUTCDay() || 7; // ISO: Monday 1 … Sunday 7
        if (chosen.has(weekday)) {
            testDays++;
        }
    }

    return testDays * filledSlots(values.slots).length * values.rooms.length;
}
