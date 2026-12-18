import { describe, expect, it } from 'vitest';

import { changeState, pageWindow, parseSort, sortParam, tableParams, tableUrl, type TableState } from './table-query';

const defaults = { defaultPerPage: 25, defaultSort: '-dibuat' };
const base: TableState = { page: 1, perPage: 25, sort: '-dibuat', q: '', filters: {} };

describe('tableParams', () => {
    it('leaves out the defaults', () => {
        expect(tableParams(base, defaults)).toEqual([]);
    });

    it('writes every non-default value', () => {
        const state = {
            page: 3,
            perPage: 50,
            sort: 'nama',
            q: ' siti ',
            filters: { status: 'aktif', kelas: 'reguler' },
        };

        expect(tableParams(state, defaults)).toEqual([
            ['q', 'siti'],
            ['filter[kelas]', 'reguler'],
            ['filter[status]', 'aktif'],
            ['sort', 'nama'],
            ['per_page', '50'],
            ['page', '3'],
        ]);
    });
});

describe('tableUrl', () => {
    it('replaces table parameters and keeps the others', () => {
        const url = tableUrl(
            '/admin/pendaftar?tab=semua&page=4&q=lama&filter%5Bstatus%5D=x#hasil',
            { ...base, q: 'budi', page: 2 },
            defaults,
        );

        expect(url).toBe('/admin/pendaftar?tab=semua&q=budi&page=2#hasil');
    });

    it('drops the query string when everything is default', () => {
        expect(tableUrl('/admin/pengguna?page=2', base, defaults)).toBe('/admin/pengguna');
    });

    it('keeps absolute addresses absolute and encodes filter keys', () => {
        expect(tableUrl('https://spmb.test/admin/x', { ...base, filters: { kelas: "tahfidz qur'an" } }, defaults)).toBe(
            'https://spmb.test/admin/x?filter%5Bkelas%5D=tahfidz+qur%27an',
        );
    });
});

describe('changeState', () => {
    it('goes back to page 1 on any change but the page', () => {
        const state = { ...base, page: 4 };

        expect(changeState(state, { page: 5 }).page).toBe(5);
        expect(changeState(state, { q: 'x' }).page).toBe(1);
        expect(changeState(state, { sort: 'nama' }).page).toBe(1);
        expect(changeState(state, { perPage: 10 }).page).toBe(1);
    });

    it('sets and removes filters', () => {
        const state = changeState(base, { filters: { status: 'aktif', kelas: 'reguler' } });

        expect(changeState(state, { filters: { status: null } }).filters).toEqual({ kelas: 'reguler' });
        expect(changeState(state, { filters: { kelas: '' } }).filters).toEqual({ status: 'aktif' });
    });
});

describe('sort helpers', () => {
    it('parse and build the sort parameter', () => {
        expect(parseSort('-nama')).toEqual({ id: 'nama', desc: true });
        expect(parseSort('nama')).toEqual({ id: 'nama', desc: false });
        expect(parseSort(null)).toBeNull();
        expect(sortParam('nama', true)).toBe('-nama');
    });
});

describe('pageWindow', () => {
    it('lists every page when there are few', () => {
        expect(pageWindow(2, 5)).toEqual([1, 2, 3, 4, 5]);
        expect(pageWindow(1, 1)).toEqual([1]);
    });

    it('shows gaps around a window of pages', () => {
        expect(pageWindow(1, 20)).toEqual([1, 2, 3, 4, 5, 'ellipsis', 20]);
        expect(pageWindow(10, 20)).toEqual([1, 'ellipsis', 8, 9, 10, 11, 12, 'ellipsis', 20]);
        expect(pageWindow(20, 20)).toEqual([1, 'ellipsis', 16, 17, 18, 19, 20]);
    });
});
