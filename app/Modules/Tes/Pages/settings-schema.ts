import { z } from 'zod';

/**
 * Test settings (Tes/Pengaturan). Same rules as Modules\Tes\Controllers\Pengaturan::update().
 */
export type Translate = (key: string, replacements?: Array<string | number>) => string;

export interface TesLimits {
    instructions: number;
    durationMin: number;
    durationMax: number;
}

export function testSettingsSchema(t: Translate, limits: TesLimits) {
    return z.object({
        scheduleVisible: z.boolean(),
        instructions: z
            .string()
            .trim()
            .max(limits.instructions, t('TesJadwal.instructionsTooLong', [limits.instructions])),
        eligibleStatuses: z.array(z.string()).min(1, t('TesJadwal.eligibleNone')),
        requireCompleteDocuments: z.boolean(),
        defaultDurationMinutes: z
            .string()
            .trim()
            .refine(
                (value) =>
                    /^\d+$/.test(value) && Number(value) >= limits.durationMin && Number(value) <= limits.durationMax,
                t('TesJadwal.defaultDurationError', [limits.durationMin, limits.durationMax]),
            ),
    });
}
