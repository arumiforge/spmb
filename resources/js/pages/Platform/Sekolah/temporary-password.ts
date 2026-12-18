import type { TemporaryPasswordFlash } from './types';

/** Reads the one-time temporary password from the page flash, if it has the expected shape. */
export function temporaryPasswordFrom(flash: unknown): TemporaryPasswordFlash | null {
    if (!flash || typeof flash !== 'object' || !('temporaryPassword' in flash)) {
        return null;
    }
    const value = (flash as { temporaryPassword: unknown }).temporaryPassword;

    if (
        value &&
        typeof value === 'object' &&
        typeof (value as TemporaryPasswordFlash).name === 'string' &&
        typeof (value as TemporaryPasswordFlash).password === 'string'
    ) {
        return value as TemporaryPasswordFlash;
    }

    return null;
}
