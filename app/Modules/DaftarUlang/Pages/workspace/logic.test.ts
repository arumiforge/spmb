import { describe, expect, it } from 'vitest';

import { initialTab, isClosed, originalUrl, requiredProgress } from './logic';
import type { OriginalRow } from './types';

const row = (overrides: Partial<OriginalRow>): OriginalRow => ({
    typeId: 1,
    name: 'Akta',
    required: true,
    paper: false,
    berkas: { status: 'belum', received: null },
    received: null,
    returned: null,
    note: '',
    recorded: false,
    ...overrides,
});

describe('workspace logic', () => {
    it('opens the tab named by the hash, else the first', () => {
        const tabs = ['ringkasan', 'berkas-asli', 'wawancara'];
        expect(initialTab(tabs, '#berkas-asli')).toBe('berkas-asli');
        expect(initialTab(tabs, '#wawancara')).toBe('wawancara');
        expect(initialTab(tabs, '#pembayaran')).toBe('ringkasan');
        expect(initialTab(tabs, '')).toBe('ringkasan');
        expect(initialTab([], '#x')).toBe('ringkasan');
    });

    it('counts received required originals only', () => {
        const at = { at: '1 Maret 2027, 08.00 WIB', by: 'Ani' };
        expect(
            requiredProgress([
                row({ typeId: 1, received: at }),
                row({ typeId: 2 }),
                row({ typeId: 3, required: false, received: at }),
            ]),
        ).toEqual({ received: 1, required: 2 });
    });

    it('knows the closed statuses', () => {
        expect(isClosed('sudah')).toBe(true);
        expect(isClosed('batal')).toBe(true);
        expect(isClosed('mengundurkan_diri')).toBe(true);
        expect(isClosed('belum')).toBe(false);
        expect(isClosed('dalam_proses')).toBe(false);
    });

    it('builds paper original addresses', () => {
        expect(originalUrl('/admin/daftar-ulang/5/berkas', 3, 'terima')).toBe('/admin/daftar-ulang/5/berkas/3/terima');
    });
});
