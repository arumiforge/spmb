import { describe, expect, it } from 'vitest';

import { formatNumber, formatProblem, insertToken, isValidFormat, maxSequence, RANDOM_ALPHABET } from './number-format';

// Mirrors tests/database/PendaftaranNumberTest.php (RegistrationNumber::format, maxSequence, isValidFormat).
describe('formatNumber', () => {
    it('fills the tokens like the server', () => {
        expect(formatNumber('PMB-{YEAR}-{0000}', '2027/2028', 1)).toBe('PMB-2027-0001');
        expect(formatNumber('SPMB/{YY}/{000}', '2027/2028', 12)).toBe('SPMB/27/012');
        expect(formatNumber('A{000}', '2027/2028', 12345)).toBe('A12345');
        expect(formatNumber('{YY}{G}{K}{NNN}', '2027/2028', 1, 1, 1)).toBe('2711001');
        expect(formatNumber('{YY}{G}{K}{NNN}', '2028/2029', 45, 3, 2)).toBe('2832045');
        expect(formatNumber('{YY}-{G}-{NNNN}', '2028/2029', 7, 2)).toBe('28-2-0007');
    });

    it('uses the given random characters', () => {
        const fixed = (n: number) => 'ABCDE'.slice(0, n);

        expect(formatNumber('PMB-{YEAR}-{0000}-{ACAK:3}', '2027/2028', 12, 1, 1, fixed)).toBe('PMB-2027-0012-ABC');
        expect(formatNumber('PMB-{YEAR}-{0000}-{ACAK}', '2027/2028', 12, 1, 1, fixed)).toBe('PMB-2027-0012-ABCD');
    });

    it('shows a stable random part in the preview, from the readable alphabet', () => {
        const preview = formatNumber('{ACAK:5}{NNN}', '2027/2028', 1);

        expect(preview).toBe(formatNumber('{ACAK:5}{NNN}', '2027/2028', 1));
        expect([...preview.slice(0, 5)].every((c) => RANDOM_ALPHABET.includes(c))).toBe(true);
    });
});

describe('maxSequence', () => {
    it('follows the token length', () => {
        expect(maxSequence('{YY}{G}{K}{NNN}')).toBe(999);
        expect(maxSequence('PMB-{YEAR}-{0000}')).toBe(9999);
        expect(maxSequence('PMB')).toBe(0);
    });
});

describe('isValidFormat / formatProblem', () => {
    it('accepts the formats the server accepts', () => {
        for (const format of ['PMB-{YEAR}-{0000}', '{YY}{G}{K}{NNN}', '{0000}', 'PMB-{YEAR}-{0000}-{ACAK:5}']) {
            expect(isValidFormat(format), format).toBe(true);
        }
    });

    it('refuses what the server refuses, with the reason', () => {
        expect(formatProblem('')).toBe('empty');
        expect(formatProblem('PMB-{YEAR}')).toBe('sequence');
        expect(formatProblem('PMB {0000}')).toBe('chars');
        expect(formatProblem('{0000}{NN}')).toBe('sequence');
        expect(formatProblem('{G}{G}{NNN}')).toBe('wave');
        expect(formatProblem('{K}{NNN}{K}')).toBe('class');
        expect(formatProblem('<b>{0000}')).toBe('chars');
        expect(formatProblem('{MONTH}-{0000}')).toBe('chars');
        expect(formatProblem('A'.repeat(27) + '{0000}')).toBe('length');
        expect(formatProblem('PMB-{YEAR}-{0000}-{ACAK:6}')).toBe('chars');
        expect(formatProblem('{ACAK:2}-{0000}-{ACAK:2}')).toBe('random');
        expect(formatProblem('{NNNNNNNNNN}')).toBe('digits');
    });
});

describe('insertToken', () => {
    it('puts the token at the cursor or over the selection', () => {
        expect(insertToken('PMB-', '{YEAR}', 4)).toEqual({ value: 'PMB-{YEAR}', cursor: 10 });
        expect(insertToken('AB', '{G}', 1)).toEqual({ value: 'A{G}B', cursor: 4 });
        expect(insertToken('A-XX-B', '{K}', 2, 4)).toEqual({ value: 'A-{K}-B', cursor: 5 });
        expect(insertToken('A', '{K}', 99)).toEqual({ value: 'A{K}', cursor: 4 });
    });
});
