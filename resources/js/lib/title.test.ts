import { describe, expect, it } from 'vitest';

import { pageTitle } from '@/lib/title';

describe('pageTitle', () => {
    const props = { school: { name: 'Sekolah Contoh' } };

    it('adds the school name to a page title', () => {
        expect(pageTitle('Jadwal', props)).toBe('Jadwal · Sekolah Contoh');
    });

    it('shows the school alone without a page title', () => {
        expect(pageTitle('', props)).toBe('Sekolah Contoh');
        expect(pageTitle('', undefined)).toBe('SPMB');
    });

    it('keeps a title that already names the school', () => {
        expect(pageTitle('Pendaftaran Sekolah Contoh 2027', props)).toBe('Pendaftaran Sekolah Contoh 2027');
        expect(pageTitle('Pendaftaran sekolah contoh', props)).toBe('Pendaftaran sekolah contoh');
    });
});
