import { describe, expect, it } from 'vitest';

import { chosenCounts, countRows, current, filterKey, isChosen, nothing, target, toggle, withQuery } from './logic';
import { resultRow, rowResult } from './test-fixtures';

const key = filterKey({ q: '', filters: {} });
const rows = [1, 2, 3].map((id) => resultRow({ id }));
const [one, two, three] = rows as [(typeof rows)[0], (typeof rows)[0], (typeof rows)[0]];

describe('selection of Hasil Seleksi', () => {
    it('gathers people over pages and lets them go again', () => {
        const page1 = toggle(nothing(key), [one, two], true);
        const both = toggle(page1, [three], true, [three]);
        expect(target(both)).toEqual({ ids: [1, 2, 3] });
        // Ticking somebody twice adds nobody.
        expect(target(toggle(both, [three], true))).toEqual({ ids: [1, 2, 3] });
        expect(target(toggle(both, [two], false))).toEqual({ ids: [1, 3] });
    });

    it('sends "everyone in this filter" without ids, and goes back to the page when one is cleared', () => {
        const all = { key, all: true, rows: [] };
        expect(target(all)).toEqual({ all: true });
        expect(isChosen(all, three)).toBe(true);
        expect(toggle(all, [one], true, rows)).toBe(all);
        expect(target(toggle(all, [one], false, rows))).toEqual({ ids: [2, 3] });
    });

    it('forgets the choice when the search or a filter changes, not for another order of filters', () => {
        const chosen = toggle(nothing(key), rows, true);
        expect(current(chosen, key)).toBe(chosen);
        expect(current(chosen, filterKey({ q: 'Budi', filters: {} })).rows).toEqual([]);
        expect(filterKey({ q: '', filters: { kelas: '1', status: 'draft' } })).toBe(
            filterKey({ q: '', filters: { status: 'draft', kelas: '1' } }),
        );
    });
});

describe('counts of a choice', () => {
    it('counts ticked rows as the server counts a filter', () => {
        const visible = { id: 4, title: 'Hasil', visible: true };
        const mixed = [
            resultRow({ id: 1 }),
            resultRow({ id: 2, result: rowResult({ announcement: visible }) }),
            resultRow({ id: 3, result: rowResult({ status: 'approved', attachable: true }) }),
            resultRow({ id: 4, result: rowResult({ status: 'published', announcement: visible }) }),
        ];
        const counts = { total: 4, none: 1, draft: 1, approved: 1, published: 1, attachable: 1, draftVisible: 1 };
        expect(countRows(mixed)).toEqual(counts);

        const filtered = { ...counts, total: 90 };
        expect(chosenCounts({ key, all: true, rows: [] }, filtered)).toBe(filtered);
        expect(chosenCounts(nothing(key), filtered).total).toBe(0);
    });
});

describe('withQuery', () => {
    it('keeps the filters of the list on the action', () => {
        expect(withQuery('/admin/hasil/setujui', '/admin/hasil?filter[kelas]=2&page=3#x')).toBe(
            '/admin/hasil/setujui?filter[kelas]=2&page=3',
        );
        expect(withQuery('/admin/hasil/setujui', '/admin/hasil')).toBe('/admin/hasil/setujui');
    });
});
