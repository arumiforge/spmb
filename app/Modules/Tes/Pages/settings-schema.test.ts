import { describe, expect, it } from 'vitest';

import { testSettingsSchema } from './settings-schema';

const t = (key: string, replacements: Array<string | number> = []) => [key, ...replacements].join(':');
const schema = testSettingsSchema(t, { instructions: 500, durationMin: 30, durationMax: 480 });
const valid = {
    scheduleVisible: true,
    instructions: 'Datang jam 7.',
    eligibleStatuses: ['registered'],
    requireCompleteDocuments: false,
    defaultDurationMinutes: '120',
};

describe('testSettingsSchema', () => {
    it('accepts valid settings', () => {
        expect(schema.safeParse(valid).success).toBe(true);
        expect(schema.safeParse({ ...valid, defaultDurationMinutes: '30', instructions: '' }).success).toBe(true);
    });

    it('needs a status, a session length between the limits and a short message', () => {
        const result = schema.safeParse({
            ...valid,
            eligibleStatuses: [],
            defaultDurationMinutes: '20',
            instructions: 'x'.repeat(501),
        });

        expect(result.error?.issues.map((issue) => [issue.path[0], issue.message])).toEqual([
            ['instructions', 'TesJadwal.instructionsTooLong:500'],
            ['eligibleStatuses', 'TesJadwal.eligibleNone'],
            ['defaultDurationMinutes', 'TesJadwal.defaultDurationError:30:480'],
        ]);
        expect(schema.safeParse({ ...valid, defaultDurationMinutes: '90.5' }).success).toBe(false);
        expect(schema.safeParse({ ...valid, defaultDurationMinutes: '481' }).success).toBe(false);
    });
});
