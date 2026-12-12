import { describe, expect, it } from 'vitest';

import { filterRoster, isWaiting, statusGroup } from './roster';
import { rosterRow } from './test-fixtures';

const rows = [
    rosterRow(1, 'Budi Santoso'),
    rosterRow(2, 'Citra Lestari', { status: 'present', attendedAt: '07.42' }),
    rosterRow(3, 'Dewi Anggraini', { status: 'rescheduled' }),
    rosterRow(4, 'Eko Prasetyo', { status: 'finished' }),
    rosterRow(12, 'Fajar Nugroho', { status: 'absent', seat: null }),
];
const names = (list: typeof rows) => list.map((row) => row.name);

describe('filterRoster', () => {
    it('finds names in any letter case and numbers without dashes or spaces', () => {
        expect(names(filterRoster(rows, '  citra ', 'all'))).toEqual(['Citra Lestari']);
        expect(names(filterRoster(rows, 'pmb 2027 0003', 'all'))).toEqual(['Dewi Anggraini']);
        expect(names(filterRoster(rows, '20270004', 'all'))).toEqual(['Eko Prasetyo']);
        expect(names(filterRoster(rows, '', 'all'))).toHaveLength(5);
    });

    it('matches short numbers against the seat and the end of the registration number', () => {
        expect(names(filterRoster(rows, '2', 'all'))).toEqual(['Citra Lestari', 'Fajar Nugroho']);
        expect(names(filterRoster(rows, '12', 'all'))).toEqual(['Fajar Nugroho']);
        expect(names(filterRoster(rows, '4', 'all'))).toEqual(['Eko Prasetyo']);
    });

    it('filters by status group; "Belum datang" covers rescheduled seats', () => {
        expect(names(filterRoster(rows, '', 'pending'))).toEqual(['Budi Santoso', 'Dewi Anggraini']);
        expect(names(filterRoster(rows, '', 'present'))).toEqual(['Citra Lestari']);
        expect(names(filterRoster(rows, '', 'absent'))).toEqual(['Fajar Nugroho']);
        expect(names(filterRoster(rows, '', 'finished'))).toEqual(['Eko Prasetyo']);
        expect(names(filterRoster(rows, 'budi', 'present'))).toEqual([]);
    });

    it('groups statuses', () => {
        expect(statusGroup('rescheduled')).toBe('pending');
        expect(isWaiting('rescheduled')).toBe(true);
        expect(isWaiting('absent')).toBe(false);
        expect(isWaiting(null)).toBe(false);
    });
});
