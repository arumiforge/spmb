import { cn } from '@/lib/utils';

import { REGION_LEVELS, type RegionLevel } from './steps';
import type { DaftarFields } from './types';

/** Native select styled like the kit's Input (works well on phones and with screen readers). */
export const selectClass = cn(
    'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none md:text-sm dark:bg-input/30',
    'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
    'disabled:cursor-not-allowed disabled:opacity-50',
    'aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40',
);

/** The region levels the picker shows: from the province down to the deepest level the form asks. */
export function shownLevels(fields: DaftarFields): RegionLevel[] {
    let deepest = -1;
    REGION_LEVELS.forEach((level, index) => {
        if (level in fields) {
            deepest = index;
        }
    });

    return REGION_LEVELS.slice(0, deepest + 1);
}
