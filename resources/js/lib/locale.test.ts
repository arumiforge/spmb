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
});
