import { describe, expect, it } from 'vitest';

import { OTHER_ADDRESS, targetOf, toFooterLink, type FooterLinkForm } from './links';
import { movedRow, sameRows, withoutUid, withUids } from './rows';

const move = <T>(rows: T[], from: number, to: number): T[] => {
    const next = [...rows];
    next.splice(to, 0, ...next.splice(from, 1));

    return next;
};

describe('rows of an ordered list in a form', () => {
    it('finds the move that gives the new order, for every row and place', () => {
        const before = ['a', 'b', 'c', 'd', 'e'];

        for (let from = 0; from < before.length; from++) {
            for (let to = 0; to < before.length; to++) {
                const after = move(before, from, to);
                const found = movedRow(before, after);

                expect(found ? move(before, found.from, found.to) : before).toEqual(after);
                expect(found === null).toBe(from === to);
            }
        }
    });

    it('gives every row its own name and takes it off again', () => {
        const rows = withUids([{ type: 'waves' }, { type: 'waves' }]);

        expect(new Set(rows.map((row) => row.uid)).size).toBe(2);
        expect(rows.map(withoutUid)).toEqual([{ type: 'waves' }, { type: 'waves' }]);
    });

    it('compares content and order, not names', () => {
        const rows = [{ type: 'waves', title: { id: 'A', en: '' } }, { type: 'dates' }];

        expect(sameRows(withUids(rows), withUids(rows))).toBe(true);
        expect(sameRows(rows, [{ title: { en: '', id: 'A' }, type: 'waves' }, { type: 'dates' }])).toBe(true);
        expect(sameRows(rows, [...rows].reverse())).toBe(false);
        expect(sameRows(rows, [{ type: 'waves', title: { id: 'B', en: '' } }, { type: 'dates' }])).toBe(false);
    });
});

describe('footer links', () => {
    const pages = [{ key: 'jadwal', path: '/jadwal', label: 'Jadwal', open: true }];
    const link: FooterLinkForm = {
        uid: 'x',
        label: 'Jadwal',
        label_en: '',
        label_ar: '',
        url: 'https://example.org',
        active: true,
        target: OTHER_ADDRESS,
    };

    it('knows a page of the website from another address', () => {
        expect(targetOf('/jadwal', pages)).toBe('/jadwal');
        expect(targetOf('/jadwal-lama', pages)).toBe(OTHER_ADDRESS);
        expect(targetOf('', pages)).toBe(OTHER_ADDRESS);
    });

    it('sends the chosen page, or the typed address, and nothing of the form itself', () => {
        expect(toFooterLink({ ...link, target: '/jadwal' }).url).toBe('/jadwal');
        expect(toFooterLink(link)).toEqual({
            label: 'Jadwal',
            label_en: '',
            label_ar: '',
            url: 'https://example.org',
            active: true,
        });
    });
});
