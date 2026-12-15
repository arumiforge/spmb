import { describe, expect, it } from 'vitest';

import { attachTiming, countRows, decideCounts, initialClass, isLocked, listQuery, scopePayload } from './logic';
import type { AnnouncementOption, ResultRow, RowResult } from './types';

const result = (status: RowResult['status'], visible: boolean | null = null): RowResult => ({
    id: 1,
    outcome: 'diterima',
    outcomeLabel: 'Diterima',
    placedClassId: 2,
    placedClass: 'Tahfidz',
    note: null,
    status,
    announcement: visible === null ? null : { id: 9, title: 'Hasil', visible },
});

const row = (id: number, value: RowResult | null): ResultRow => ({
    id,
    number: `PMB-2027-000${id}`,
    name: `Anak ${id}`,
    classTypeId: 1,
    className: 'Reguler',
    waveName: 'Gelombang 1',
    session: null,
    score: null,
    result: value,
    url: `/admin/pendaftar/${id}`,
});

const announcement = (overrides: Partial<AnnouncementOption>): AnnouncementOption => ({
    id: 9,
    title: 'Hasil',
    status: 'approved',
    publishAt: 'Senin, 1 Maret 2027 08.00',
    visible: false,
    attached: 0,
    ...overrides,
});

describe('hasil/logic', () => {
    it('locks approved and published results only', () => {
        expect(isLocked(row(1, null))).toBe(false);
        expect(isLocked(row(1, result('draft')))).toBe(false);
        expect(isLocked(row(1, result('approved')))).toBe(true);
        expect(isLocked(row(1, result('published', true)))).toBe(true);
    });

    it('counts picked rows like the server counts a filter', () => {
        const rows = [
            row(1, null),
            row(2, result('draft')),
            row(3, result('draft', true)),
            row(4, result('approved')),
            row(5, result('approved', false)),
            row(6, result('approved', true)),
            row(7, result('published', true)),
        ];

        expect(countRows(rows)).toEqual({
            total: 7,
            none: 1,
            draft: 2,
            approved: 3,
            published: 1,
            attachable: 2,
            draftOnVisible: 1,
        });
        expect(decideCounts({ kind: 'selected', rows })).toEqual({ saved: 3, locked: 4 });
    });

    it('posts the picked ids or the whole filter, with the list query to come back to', () => {
        expect(listQuery('/admin/hasil-seleksi')).toBe('');
        expect(listQuery('/admin/hasil-seleksi?filter%5Bkelas%5D=1&q=budi')).toBe('filter%5Bkelas%5D=1&q=budi');
        expect(scopePayload({ kind: 'selected', rows: [row(4, null), row(2, null)] }, '/x?page=2')).toEqual({
            registration_ids: [4, 2],
            query: 'page=2',
        });
        expect(scopePayload({ kind: 'filter', counts: countRows([]) }, '/x')).toEqual({ semua: 1, query: '' });
    });

    it("starts the class at the placed class, the chosen class, or each child's own", () => {
        expect(initialClass([row(1, result('draft'))])).toBe('2');
        expect(initialClass([row(1, null)])).toBe('1');
        expect(initialClass([row(1, null), row(2, null)])).toBe('pilihan');
        expect(initialClass([])).toBe('pilihan');
    });

    it('says when attached results show up', () => {
        expect(attachTiming(announcement({ visible: true, status: 'published' }))).toEqual({
            key: 'HasilSeleksi.attachVisible',
        });
        expect(attachTiming(announcement({}))).toEqual({
            key: 'HasilSeleksi.attachScheduled',
            value: 'Senin, 1 Maret 2027 08.00',
        });
        expect(attachTiming(announcement({ status: 'draft' }))).toEqual({
            key: 'HasilSeleksi.attachDraftAnnouncement',
        });
        expect(attachTiming(announcement({ publishAt: null }))).toEqual({
            key: 'HasilSeleksi.attachDraftAnnouncement',
        });
    });
});
