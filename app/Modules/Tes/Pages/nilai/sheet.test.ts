import { describe, expect, it } from 'vitest';

import { codeFrom } from './code';
import { changes, isEditable, lostErrors, nextCell, nextNote, normalise } from './sheet';
import { akademik, baca, cell, sheetRow } from './test-fixtures';

const components = [akademik, baca];
const budi = sheetRow({ cells: { 1: cell('87,5'), 2: cell('A') }, note: 'Baik' });
const citra = sheetRow({ id: 12, name: 'Citra' });
const absent = sheetRow({ id: 13, attendance: 'absent', canEnter: false });
const approved = sheetRow({ id: 14, cells: { 1: cell('90', 'approved'), 2: cell() }, noteLocked: true });

describe('score sheet', () => {
    it('reads a typed number as the server does and leaves the rest alone', () => {
        expect(normalise(akademik, ' 87.50 ')).toBe('87,5');
        expect(normalise(akademik, '080')).toBe('80');
        expect(normalise(akademik, 'delapan')).toBe('delapan');
        expect(normalise(baca, ' A ')).toBe('A');
    });

    it('sends only the boxes that changed', () => {
        const edits = {
            '11.values.1': '87.50',
            '11.values.2': 'B',
            '11.note': 'Baik ',
            '12.values.1': ' 70 ',
            '12.note': 'Terlambat',
        };

        expect(changes([budi, citra], components, edits)).toEqual({
            payload: { 11: { values: { 2: 'B' } }, 12: { values: { 1: '70' }, note: 'Terlambat' } },
            count: 3,
        });
    });

    it('sends an emptied box and note, so the server clears them', () => {
        expect(changes([budi], components, { '11.values.1': '', '11.note': '' })).toEqual({
            payload: { 11: { values: { 1: '' }, note: '' } },
            count: 2,
        });
    });

    it('never sends a shut row, an approved value or its note', () => {
        const edits = { '13.values.1': '5', '13.note': 'x', '14.values.1': '5', '14.note': 'x', '14.values.2': 'B' };

        expect(changes([absent, approved], components, edits)).toEqual({
            payload: { 14: { values: { 2: 'B' } } },
            count: 1,
        });
        expect(isEditable(approved, approved.cells[1])).toBe(false);
    });

    it('goes down the column past boxes that are shut, then to the next column', () => {
        const rows = [budi, absent, approved, citra];

        expect(nextCell(rows, components, { row: 0, column: 0 })).toBe('12.values.1');
        expect(nextCell(rows, components, { row: 3, column: 0 })).toBe('11.values.2');
        expect(nextCell(rows, components, { row: 3, column: 1 })).toBeNull();
        expect(nextNote(rows, 0)).toBe('12.note');
        expect(nextNote(rows, 3)).toBeNull();
    });

    it('finds messages about applicants who left the sheet, each once', () => {
        const errors = {
            'rows.99.values.1': 'Hilang',
            'rows.99.note': 'Hilang',
            'rows.11.note': 'Panjang',
            rows: 'Semua',
        };

        expect(lostErrors(errors, [budi])).toEqual(['Hilang']);
    });

    it('makes a code from a name', () => {
        expect(codeFrom("Baca Al-Qur'an & Tulis", 30)).toBe('baca-al-quran-tulis');
        expect(codeFrom('Baca tulis', 5)).toBe('baca');
    });
});
