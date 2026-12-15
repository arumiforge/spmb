import { describe, expect, it } from 'vitest';

import { cellKey, changes, checkCell, initialState, nextDown, normalise, parseScore, payloadErrors } from './sheet';
import { sheetComponents, sheetRows } from './test-fixtures';

const t = (key: string, replacements?: Record<string, string | number> | Array<string | number>) =>
    `${key}${replacements ? `:${Object.values(replacements).join('|')}` : ''}`;

const [score, grade] = sheetComponents as [(typeof sheetComponents)[0], (typeof sheetComponents)[0]];

describe('score sheet rules', () => {
    it('reads numbers with a comma or a dot and at most two decimals', () => {
        expect(parseScore('87,5')).toBe(87.5);
        expect(parseScore(' 90 ')).toBe(90);
        expect(parseScore('87.555')).toBeNull();
        expect(parseScore('delapan')).toBeNull();
    });

    it('checks a box like the server', () => {
        expect(checkCell(score, '', t)).toBeNull();
        expect(checkCell(score, '100', t)).toBeNull();
        expect(checkCell(score, '100,01', t)).toBe('TesNilai.errScore:0|100');
        expect(checkCell(score, '-1', t)).toBe('TesNilai.errScore:0|100');
        expect(checkCell(grade, 'b', t)).toBeNull();
        expect(checkCell(grade, 'E', t)).toBe('TesNilai.errGrade:A, B, C, D');
    });

    it('compares values as the server stores them', () => {
        expect(normalise(score, '80,00')).toBe('80');
        expect(normalise(grade, 'b')).toBe('B');
    });

    it('sends only changed boxes of participants who came and are not approved', () => {
        const rows = sheetRows();
        const state = initialState(rows, sheetComponents);
        state.values[cellKey(10, 1)] = '75,5';
        state.values[cellKey(11, 1)] = '60'; // absent: ignored
        state.values[cellKey(12, 1)] = '50'; // approved: ignored
        state.values[cellKey(13, 1)] = '80.00'; // same value
        state.values[cellKey(13, 2)] = '';
        state.notes['10'] = 'Pemalu';
        state.notes['12'] = 'Diubah'; // note locked: ignored

        expect(changes(rows, sheetComponents, state)).toEqual({
            payload: { '10': { '1': { score: '75,5' }, note: 'Pemalu' }, '13': { '2': { grade: '' } } },
            count: 3,
        });
        expect(changes(rows, sheetComponents, state, false)).toEqual({ payload: {}, count: 0 });
    });

    it('gives errors under the server keys', () => {
        expect(
            payloadErrors(
                { '10': { '1': { score: '101' }, '2': { grade: 'X' }, note: 'x'.repeat(6) } },
                sheetComponents,
                t,
                5,
            ),
        ).toEqual({
            'rows.10.1': 'TesNilai.errScore:0|100',
            'rows.10.2': 'TesNilai.errGrade:A, B, C, D',
            'rows.10.note': 'TesNilai.errNote:5',
        });
    });

    it('moves Enter down the column, skipping shut and approved boxes, then to the next column', () => {
        const rows = sheetRows();
        expect(nextDown(rows, sheetComponents, { row: 0, column: 0 })).toBe('13.1');
        expect(nextDown(rows, sheetComponents, { row: 3, column: 0 })).toBe('10.2');
        expect(nextDown(rows, sheetComponents, { row: 2, column: 1 })).toBe('13.2');
        expect(nextDown(rows, sheetComponents, { row: 3, column: 1 })).toBeNull();
    });
});
