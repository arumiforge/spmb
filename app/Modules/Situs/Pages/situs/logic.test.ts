import { describe, expect, it } from 'vitest';

import {
    documentTeaser,
    dueKey,
    hasContact,
    heroGuideLink,
    isLongText,
    nextIndex,
    requirementSteps,
    sortDocuments,
    splitDocuments,
    waveTone,
} from './logic';
import { doc, links, paper } from './test-fixtures';

describe('Situs page rules', () => {
    it('gives the open wave the success tone and finished ones a neutral one', () => {
        expect(waveTone('aktif')).toBe('success');
        expect(waveTone('belum_dibuka')).toBe('info');
        expect(waveTone('ditutup')).toBe('neutral');
        expect(waveTone('selesai')).toBe('neutral');
    });

    it('puts uploads before paper originals and keeps the server order inside each group', () => {
        const list = [paper({ id: 1 }), doc({ id: 2 }), paper({ id: 3 }), doc({ id: 4 })];

        expect(sortDocuments(list).map((d) => d.id)).toEqual([2, 4, 1, 3]);
        expect(splitDocuments(list)).toEqual({ uploads: [list[1], list[3]], paper: [list[0], list[2]] });
    });

    it('teases at most six documents and counts the rest', () => {
        const list = Array.from({ length: 8 }, (_, i) => doc({ id: i + 1 }));

        expect(documentTeaser(list).shown).toHaveLength(6);
        expect(documentTeaser(list).more).toBe(2);
        expect(documentTeaser(list.slice(0, 3))).toEqual({ shown: list.slice(0, 3), more: 0 });
        expect(documentTeaser([]).more).toBe(0);
    });

    it('names when a paper original is brought', () => {
        expect(dueKey('registration')).toBe('SitusPublik.documents.dueRegistration');
        expect(dueKey('reregistration')).toBe('SitusPublik.documents.dueReregistration');
        expect(dueKey('none')).toBe('SitusPublik.documents.dueNone');
    });

    it('lists the requirement steps as the modules allow', () => {
        const base = 'SitusPublik.persyaratan.steps.';

        expect(requirementSteps({ hasDocuments: true, berkasOn: true, kartuOn: true })).toEqual(
            ['prepare', 'form', 'number', 'upload', 'card', 'test'].map((key) => base + key),
        );
        expect(requirementSteps({ hasDocuments: false, berkasOn: false, kartuOn: false })).toEqual(
            ['prepareNoDocs', 'form', 'number', 'test'].map((key) => base + key),
        );
    });

    it('picks the hero guide link', () => {
        expect(heroGuideLink(links())).toEqual({ kind: 'requirements', url: '/persyaratan' });
        expect(heroGuideLink(links({ requirements: null }))).toEqual({ kind: 'guide', url: '/panduan' });
        // Without Pendaftaran (nothing to do online) the guide comes first.
        expect(heroGuideLink(links({ register: null, checkStatus: null }))).toEqual({ kind: 'guide', url: '/panduan' });
        expect(heroGuideLink(links({ register: null, checkStatus: null, guide: null }))).toEqual({
            kind: 'requirements',
            url: '/persyaratan',
        });
        expect(heroGuideLink(links({ requirements: null, guide: null }))).toBeNull();
    });

    it('knows when the school has any contact', () => {
        const none = { address: '', phone: '', phoneHref: '', whatsapp: '', whatsappUrl: '', email: '' };

        expect(hasContact(none)).toBe(false);
        expect(hasContact({ ...none, email: 'info@sekolah.test' })).toBe(true);
        expect(hasContact({ ...none, address: 'Jl. Contoh 1' })).toBe(true);
    });

    it('folds only long text', () => {
        expect(isLongText(null)).toBe(false);
        expect(isLongText('Pendek.')).toBe(false);
        expect(isLongText('a'.repeat(221))).toBe(true);
        expect(isLongText('1\n2\n3\n4')).toBe(false);
        expect(isLongText('1\n2\n3\n4\n5')).toBe(true);
    });

    it('wraps the slide index both ways', () => {
        expect(nextIndex(0, 3)).toBe(1);
        expect(nextIndex(2, 3)).toBe(0);
        expect(nextIndex(0, 3, -1)).toBe(2);
        expect(nextIndex(0, 1)).toBe(0);
        expect(nextIndex(4, 0)).toBe(0);
    });
});
