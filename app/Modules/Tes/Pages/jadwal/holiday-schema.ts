import { z } from 'zod';

import { daysInRange } from './calendar';
import type { Translate } from './room-schema';
import { isDate } from './session-schema';

/**
 * Rules of the holiday form (Tes/Kalender): one date, or a range with an end date, and a name. The server checks
 * the same in Modules\Tes\Controllers\Kalender::addHoliday() and also refuses days that have sessions.
 */
export function holidaySchema(t: Translate, limits: { rangeMax: number; noteMax: number }) {
    return z
        .object({
            date: z.string().refine(isDate, t('TesJadwal.errDate')),
            date_to: z.string().refine((value) => value === '' || isDate(value), t('TesJadwal.errDate')),
            note: z.string().trim().min(1, t('TesJadwal.holidayNoteRequired')).max(limits.noteMax),
        })
        .superRefine((values, ctx) => {
            if (values.date_to === '' || !isDate(values.date) || !isDate(values.date_to)) {
                return;
            }
            const days = daysInRange(values.date, values.date_to);
            if (days === 0) {
                ctx.addIssue({ code: 'custom', path: ['date_to'], message: t('TesJadwal.genToBeforeFrom') });
            } else if (days > limits.rangeMax) {
                ctx.addIssue({
                    code: 'custom',
                    path: ['date_to'],
                    message: t('TesJadwal.holidayRangeTooLong', [limits.rangeMax]),
                });
            }
        });
}

export type HolidayInput = z.input<ReturnType<typeof holidaySchema>>;
