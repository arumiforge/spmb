import { describe, expect, it } from 'vitest';

import {
    estimateSessions,
    formChanged,
    generatorFormValues,
    generatorPayload,
    generatorSchema,
    slotProblem,
    type GeneratorInputValues,
} from './generator';
import { addMinutes, isDate } from './session-schema';

const t = (key: string, values?: Record<string, string | number> | Array<string | number>) =>
    values ? `${key}:${JSON.stringify(values)}` : key;
const limits = { maxSlots: 3, maxDays: 366, maxSessions: 1000, duration: 120 };

const values = (overrides: Partial<GeneratorInputValues> = {}): GeneratorInputValues => ({
    date_from: '2027-06-07',
    date_to: '2027-06-13',
    weekdays: ['1', '2', '3', '4', '5', '6'],
    slots: [{ start: '07:30', end: '' }],
    rooms: ['1', '2'],
    wave_id: 'semua',
    label: 'Sesi {n}',
    ...overrides,
});

describe('time helpers', () => {
    it('adds minutes and stops at 23:59', () => {
        expect(addMinutes('07:30', 120)).toBe('09:30');
        expect(addMinutes('23:00', 120)).toBe('23:59');
        expect(addMinutes('jam', 120)).toBe('');
    });

    it('accepts only real dates', () => {
        expect(isDate('2027-06-12')).toBe(true);
        expect(isDate('2027-02-30')).toBe(false);
        expect(isDate('12-06-2027')).toBe(false);
    });
});

describe('slotProblem', () => {
    it('accepts slots with an empty end (start + duration)', () => {
        expect(
            slotProblem(
                [
                    { start: '07:30', end: '' },
                    { start: '10:00', end: '11:00' },
                ],
                120,
                3,
            ),
        ).toBeNull();
        expect(
            slotProblem(
                [
                    { start: '07:30', end: '' },
                    { start: '', end: '' },
                ],
                120,
                3,
            ),
        ).toBeNull();
    });

    it('names the first problem', () => {
        expect(slotProblem([{ start: '', end: '' }], 120, 3)?.key).toBe('TesJadwal.genNoSlot');
        expect(slotProblem([{ start: '7', end: '' }], 120, 3)?.key).toBe('TesJadwal.genSlotInvalid');
        expect(slotProblem([{ start: '10:00', end: '09:00' }], 120, 3)).toEqual({
            key: 'TesJadwal.genSlotEndBeforeStart',
            values: ['10:00'],
        });
        expect(
            slotProblem(
                [
                    { start: '10:00', end: '' },
                    { start: '07:30', end: '' },
                ],
                120,
                3,
            ),
        ).toBeNull();
        expect(
            slotProblem(
                [
                    { start: '07:30', end: '' },
                    { start: '09:00', end: '10:00' },
                ],
                120,
                3,
            ),
        ).toEqual({
            key: 'TesJadwal.genSlotsOverlap',
            values: ['07:30–09:30', '09:00–10:00'],
        });
        const four = ['07', '08', '09', '10'].map((hour) => ({ start: `${hour}:00`, end: `${hour}:30` }));
        expect(slotProblem(four, 120, 3)).toEqual({ key: 'TesJadwal.genTooManySlots', values: [3] });
    });
});

describe('generatorSchema', () => {
    const schema = generatorSchema(t, limits);
    const issues = (input: GeneratorInputValues) => {
        const result = schema.safeParse(input);

        return result.success
            ? {}
            : Object.fromEntries(result.error.issues.map((issue) => [issue.path.join('.'), issue.message]));
    };

    it('accepts a normal choice', () => {
        expect(issues(values())).toEqual({});
    });

    it('checks dates, weekdays, slots and rooms', () => {
        expect(issues(values({ date_to: '2027-06-01' }))).toEqual({ date_to: 'TesJadwal.genToBeforeFrom' });
        expect(issues(values({ date_to: '2028-06-30' }))).toEqual({ date_to: 'TesJadwal.genRangeTooLong:[366]' });
        expect(issues(values({ weekdays: [], rooms: [] }))).toEqual({
            weekdays: 'TesJadwal.genNoWeekday',
            rooms: 'TesJadwal.genNoRoom',
        });
        expect(issues(values({ slots: [{ start: '', end: '' }] }))).toEqual({ slots: 'TesJadwal.genNoSlot' });
        expect(issues(values({ date_from: '' }))).toEqual({ date_from: 'TesJadwal.errDate' });
    });
});

describe('form values and payload', () => {
    it('turns the server values into form values and back', () => {
        const form = generatorFormValues({ ...values(), wave_id: '', slots: [] });
        expect(form.wave_id).toBe('semua');
        expect(form.slots).toEqual([{ start: '', end: '' }]);

        expect(
            generatorPayload(
                values({
                    wave_id: '3',
                    slots: [
                        { start: '07:30', end: '' },
                        { start: '', end: '' },
                    ],
                    label: ' Sesi {n} ',
                }),
            ),
        ).toEqual({
            date_from: '2027-06-07',
            date_to: '2027-06-13',
            weekdays: ['1', '2', '3', '4', '5', '6'],
            slots: [{ start: '07:30', end: '' }],
            rooms: ['1', '2'],
            wave_id: '3',
            label: 'Sesi {n}',
        });
        expect(generatorPayload(values()).wave_id).toBe('');
    });

    it('notices a change since the preview but not a different order', () => {
        expect(formChanged(values({ weekdays: ['6', '1', '2', '3', '4', '5'] }), values())).toBe(false);
        expect(
            formChanged(
                values({
                    slots: [
                        { start: '07:30', end: '' },
                        { start: '', end: '' },
                    ],
                }),
                values(),
            ),
        ).toBe(false);
        expect(formChanged(values({ rooms: ['1'] }), values())).toBe(true);
        expect(formChanged(values({ label: 'Tes {n}' }), values())).toBe(true);
    });

    it('estimates the sessions before holidays and taken times', () => {
        // Mon 7 … Sun 13 June: six weekdays × 1 slot × 2 rooms.
        expect(estimateSessions(values(), 366)).toBe(12);
        expect(estimateSessions(values({ weekdays: ['7'] }), 366)).toBe(2);
        expect(
            estimateSessions(
                values({
                    slots: [
                        { start: '07:30', end: '' },
                        { start: '10:00', end: '' },
                    ],
                }),
                366,
            ),
        ).toBe(24);
        expect(estimateSessions(values({ date_to: '' }), 366)).toBeNull();
    });
});
