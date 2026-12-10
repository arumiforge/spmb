import { describe, expect, it } from 'vitest';

import {
    areaTone,
    checkLookup,
    fileProblem,
    needsReplacing,
    normaliseNumber,
    sortDocuments,
    splitFields,
} from './logic';
import { document } from './test-fixtures';

const t = (key: string, replacements?: Record<string, string | number> | Array<string | number>) =>
    `${key}:${JSON.stringify(replacements ?? [])}`;

describe('cek status logic', () => {
    it('asks for both the number and a full birth date', () => {
        expect(checkLookup({ number: ' ', birth_date: '' })).toEqual({
            number: 'CekStatus.numberNeeded',
            birth_date: 'CekStatus.birthNeeded',
        });
        expect(checkLookup({ number: 'SPMB-1', birth_date: '2014-02-3' })).toEqual({
            birth_date: 'CekStatus.birthNeeded',
        });
        expect(checkLookup({ number: 'SPMB-1', birth_date: '2014-02-03' })).toEqual({});
    });

    it('normalises the number like the server', () => {
        expect(normaliseNumber(' spmb-2027 -1-0001 ')).toBe('SPMB-2027-1-0001');
    });

    it('keeps placeholder areas neutral and colours the others', () => {
        expect(areaTone({ key: 'result', group: 'later', status: null, label: '', help: '' })).toBe('neutral');
        expect(areaTone({ key: 'registration', group: 'applicant', status: 'verified', label: '', help: '' })).toBe(
            'success',
        );
        expect(areaTone({ key: 'documents', group: 'documents', status: 'incomplete', label: '', help: '' })).toBe(
            'warning',
        );
    });

    it('marks only rejected or to-fix uploads as needing a new file', () => {
        expect(needsReplacing(document({ status: 'ditolak' }))).toBe(true);
        expect(needsReplacing(document({ status: 'perlu_diperbaiki' }))).toBe(true);
        expect(needsReplacing(document({ status: 'diterima' }))).toBe(false);
        expect(needsReplacing(document({ kind: 'paper', status: 'ditolak' }))).toBe(false);
    });

    it('puts documents to replace first, then uploads, then paper by due date', () => {
        const sorted = sortDocuments([
            document({ id: 1, kind: 'paper', due: 'reregistration' }),
            document({ id: 2, kind: 'paper', due: 'registration' }),
            document({ id: 3 }),
            document({ id: 4, status: 'ditolak' }),
            document({ id: 5 }),
        ]);

        expect(sorted.map((d) => d.id)).toEqual([4, 3, 5, 2, 1]);
    });

    it('refuses files of the wrong type or size before sending', () => {
        const doc = document({ maxBytes: 10, maxLabel: '10 B', formats: 'JPG' });

        expect(fileProblem(new File(['abc'], 'a.jpg', { type: 'image/jpeg' }), doc, t)).toBeNull();
        expect(fileProblem(new File(['x'.repeat(11)], 'a.jpg', { type: 'image/jpeg' }), doc, t)).toBe(
            'CekStatus.tooLarge:["10 B"]',
        );
        expect(fileProblem(new File(['abc'], 'a.pdf', { type: 'application/pdf' }), doc, t)).toBe(
            'CekStatus.wrongType:["JPG"]',
        );
    });

    it('splits the editable fields into address and contact', () => {
        expect(splitFields(['address', 'phone', 'rt', 'contact_email'])).toEqual({
            address: ['address', 'rt'],
            contact: ['phone', 'contact_email'],
        });
    });
});
