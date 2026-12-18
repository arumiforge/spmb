import { describe, expect, it } from 'vitest';

import { formatDate, formatNumber, syncDocumentLanguage } from './locale';

describe('locale helpers', () => {
    it('sets lang and dir on <html>', () => {
        syncDocumentLanguage({ locale: 'ar', dir: 'rtl' });
        expect(document.documentElement).toHaveAttribute('lang', 'ar');
        expect(document.documentElement).toHaveAttribute('dir', 'rtl');

        syncDocumentLanguage({ locale: 'id' });
        expect(document.documentElement).toHaveAttribute('dir', 'ltr');
    });

    it('writes Western digits in Arabic', () => {
        expect(formatNumber(1250, 'ar')).toMatch(/1.?250/);
        expect(formatNumber(1250, 'ar')).not.toMatch(/[\u0660-\u0669]/);
        expect(formatDate('2027-01-05T00:00:00Z', 'ar', { year: 'numeric' })).toContain('2027');
    });

    it('writes small whole numbers exactly as Intl does', () => {
        for (const locale of ['id', 'en', 'ar']) {
            for (const value of [0, 7, 120, 999]) {
                expect(formatNumber(value, locale)).toBe(new Intl.NumberFormat(`${locale}-u-nu-latn`).format(value));
            }
        }
        expect(formatNumber(1250, 'id')).toBe('1.250');
    });

    it('keeps formatters apart per locale and options', () => {
        expect(formatNumber(1.25, 'id', { maximumFractionDigits: 1 })).toBe('1,3');
        expect(formatNumber(1.25, 'id', { maximumFractionDigits: 2 })).toBe('1,25');
        expect(formatNumber(1.25, 'en', { maximumFractionDigits: 2 })).toBe('1.25');
        expect(formatDate('2027-01-05T00:00:00Z', 'id', { year: 'numeric', timeZone: 'UTC' })).toBe('2027');
        expect(formatDate('2027-01-05T00:00:00Z', 'id', { month: 'long', timeZone: 'UTC' })).toBe('Januari');
    });
});
