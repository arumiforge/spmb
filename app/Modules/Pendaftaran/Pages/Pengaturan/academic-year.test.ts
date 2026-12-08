import { describe, expect, it } from 'vitest';

import { followName, isValidYearCode } from './academic-year';

describe('isValidYearCode', () => {
    it('wants YYYY/YYYY with the second year one after the first', () => {
        expect(isValidYearCode('2027/2028')).toBe(true);
        expect(isValidYearCode(' 2028/2029 ')).toBe(true);
        expect(isValidYearCode('2027/2029')).toBe(false);
        expect(isValidYearCode('2027-2028')).toBe(false);
        expect(isValidYearCode('27/28')).toBe(false);
    });
});

describe('followName', () => {
    const template = 'Tahun Ajaran {0}';

    it('follows the code while the name is automatic or empty', () => {
        expect(followName('', '', '2028/2029', template)).toBe('Tahun Ajaran 2028/2029');
        expect(followName('Tahun Ajaran 2028/202', '2028/202', '2028/2029', template)).toBe('Tahun Ajaran 2028/2029');
    });

    it('keeps a name the user typed', () => {
        expect(followName('TA Baru', '2028/202', '2028/2029', template)).toBe('TA Baru');
    });
});
