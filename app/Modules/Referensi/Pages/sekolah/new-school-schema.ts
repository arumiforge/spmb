import { z } from 'zod';

import { OWNERSHIP_UNKNOWN } from './school-schema';
import type { Translate } from './types';

/** "Atau tambahkan sebagai sekolah baru" on Referensi/Petakan: the fields SekolahLain::addAndAssign() reads. */
export function newSchoolSchema(t: Translate, levels: string[]) {
    const place = z.string().trim().max(60);

    return z.object({
        name: z.string().trim().min(1).max(150),
        level: z.string().refine((value) => levels.includes(value), t('Referensi.rowBadLevel', [levels.join(', ')])),
        ownership: z.enum([OWNERSHIP_UNKNOWN, 'negeri', 'swasta']),
        province: place,
        regency: place,
        district: place,
    });
}

export type NewSchoolInput = z.input<ReturnType<typeof newSchoolSchema>>;
