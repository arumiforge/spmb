import type { AiTestFlash } from './types';

/** Reads the result of "Tes koneksi" from the page flash, if it has the expected shape. */
export function testResultFrom(flash: unknown): AiTestFlash | null {
    if (!flash || typeof flash !== 'object' || !('aiTest' in flash)) {
        return null;
    }
    const value = (flash as { aiTest: unknown }).aiTest as AiTestFlash | null;

    return value &&
        typeof value === 'object' &&
        typeof value.id === 'number' &&
        typeof value.ok === 'boolean' &&
        typeof value.message === 'string'
        ? value
        : null;
}
