import type { Found } from './types';

/** Flash `found`, or null. */
export function foundFrom(flash: unknown): Found | null {
    const found = (flash as { found?: Found } | null | undefined)?.found;

    return found && Array.isArray(found.rows) && found.rows.length > 0 ? found : null;
}
