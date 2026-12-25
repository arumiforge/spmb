import { describe, expect, it } from 'vitest';

import { foundFrom } from './found';

describe('foundFrom', () => {
    it('reads the list from the flash and ignores anything else', () => {
        const found = { more: true, rows: [{ id: 1, number: 'A-1', name: 'Budi Contoh', note: '', url: '/x' }] };

        expect(foundFrom({ found })).toEqual(found);
        expect(foundFrom({ found: { more: false, rows: [] } })).toBeNull();
        expect(foundFrom({})).toBeNull();
        expect(foundFrom(undefined)).toBeNull();
    });
});
