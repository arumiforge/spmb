import { z } from 'zod';

import type { SchoolRow, Translate } from './types';

/** Select value for "Belum diketahui" (Radix Select items cannot have an empty value); sent as ''. */
export const OWNERSHIP_UNKNOWN = '-';

/**
 * Rules of the school form (Referensi/Sekolah). The server checks the same in SchoolModel: a name, a level
 * from the list, an NPSN of 8 digits (or none), negeri/swasta, and the lengths of the place fields.
 */
export function schoolSchema(t: Translate, levels: string[]) {
    const place = z.string().trim().max(60);

    return z.object({
        name: z.string().trim().min(1).max(150),
        level: z.string().refine((value) => levels.includes(value), t('Referensi.rowBadLevel', [levels.join(', ')])),
        ownership: z.enum([OWNERSHIP_UNKNOWN, 'negeri', 'swasta']),
        npsn: z
            .string()
            .transform((value) => value.replace(/\s+/g, ''))
            .refine((value) => value === '' || /^\d{8}$/.test(value), t('Referensi.npsnFormat')),
        province: place,
        regency: place,
        district: place,
        village: place,
        address: z.string().trim().max(255),
    });
}

export type SchoolInput = z.input<ReturnType<typeof schoolSchema>>;
export type SchoolOutput = z.output<ReturnType<typeof schoolSchema>>;

/** Form values of a school, or of a new one in the school's own province. */
export function schoolValues(school: SchoolRow | null, province: string): SchoolInput {
    return {
        name: school?.name ?? '',
        level: school?.level ?? 'SD',
        ownership:
            school?.ownership === 'negeri' || school?.ownership === 'swasta' ? school.ownership : OWNERSHIP_UNKNOWN,
        npsn: school?.npsn ?? '',
        province: school ? school.province : province,
        regency: school?.regency ?? '',
        district: school?.district ?? '',
        village: school?.village ?? '',
        address: school?.address ?? '',
    };
}

/** What is posted: "Belum diketahui" becomes an empty ownership. */
export function schoolPost(values: SchoolOutput): Record<string, string> {
    return { ...values, ownership: values.ownership === OWNERSHIP_UNKNOWN ? '' : values.ownership };
}

export function ownershipOptions(t: Translate) {
    return [
        { value: OWNERSHIP_UNKNOWN, label: t('Referensi.ownershipUnknown') },
        { value: 'negeri', label: t('Referensi.ownership.negeri') },
        { value: 'swasta', label: t('Referensi.ownership.swasta') },
    ];
}
