import { describe, expect, it } from 'vitest';

import { href, isCurrent, localized, unlocalized } from './route';

describe('route helpers', () => {
    it('accepts Wayfinder definitions and plain URLs', () => {
        expect(href('/panduan')).toBe('/panduan');
        expect(href({ url: '/demo/dasbor' })).toBe('/demo/dasbor');
    });

    it('adds and removes language prefixes of public pages', () => {
        expect(localized('/', 'en')).toBe('/en');
        expect(localized('/panduan?q=1', 'ar')).toBe('/ar/panduan?q=1');
        expect(localized('/en/panduan', 'id')).toBe('/panduan');
        expect(localized('https://sekolah.test/ar', 'en')).toBe('https://sekolah.test/en');
        expect(unlocalized('/ar')).toBe('/');
        expect(unlocalized('/english-club')).toBe('/english-club');
    });

    it('compares paths regardless of language and query', () => {
        expect(isCurrent('/panduan', '/en/panduan?x=1')).toBe(true);
        expect(isCurrent({ url: '/' }, '/ar')).toBe(true);
        expect(isCurrent('/panduan', '/')).toBe(false);
    });
});
