import { describe, expect, it } from 'vitest';

import { textOr } from './text';

describe('textOr', () => {
    const t = (key: string) => (key === 'SitusPublik.home.slidesLabel' ? 'Foto sekolah' : key);

    it('uses the language file when the key is there', () => {
        expect(textOr(t, 'SitusPublik.home.slidesLabel', 'Cadangan')).toBe('Foto sekolah');
    });

    it('falls back to the literal, with its placeholders filled, for a missing key', () => {
        expect(textOr(t, 'SitusPublik.home.slideShow', 'Tampilkan foto {0}', [2])).toBe('Tampilkan foto 2');
    });
});
