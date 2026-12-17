import { describe, expect, it } from 'vitest';

import { draftParams, formatLocal, initialDraft, recipientsReady, sendPayload } from './query';
import type { Draft } from './types';

const child = (id: number) => ({ id, name: `Anak ${id}`, number: `27${id}`, className: 'Reguler', hasNumber: true });

describe('Pesan/kirim/query', () => {
    it('sends the filters that are set, or the picked ids', () => {
        const draft: Draft = { templateId: 3, mode: 'filter', filters: { kelas: '2', status: '' }, picked: [child(5)] };

        expect(draftParams(draft)).toEqual({ templat: '3', filter: { kelas: '2' } });
        expect(draftParams({ ...draft, mode: 'pick' })).toEqual({ templat: '3', pilih: '5' });
        expect(draftParams({ templateId: null, mode: 'filter', filters: {}, picked: [] })).toEqual({});
    });

    it('adds the time only for a scheduled send-out', () => {
        const draft: Draft = { templateId: 1, mode: 'pick', filters: {}, picked: [child(1), child(2)] };

        expect(sendPayload(draft, 'sekarang', '2027-02-03T09:30', 'k')).toEqual({
            templat: '1',
            pilih: '1,2',
            waktu: 'sekarang',
            kunci: 'k',
        });
        expect(sendPayload(draft, 'nanti', '2027-02-03T09:30', 'k')).toMatchObject({ jadwal: '2027-02-03T09:30' });
    });

    it('starts in pick mode when the address picked children', () => {
        expect(initialDraft({ template: null, filters: {}, ids: [1], picked: [child(1)] }).mode).toBe('pick');
        expect(initialDraft({ template: 2, filters: { kelas: '1' }, ids: [], picked: [] })).toEqual({
            templateId: 2,
            mode: 'filter',
            filters: { kelas: '1' },
            picked: [],
        });
        expect(recipientsReady({ templateId: 1, mode: 'pick', filters: {}, picked: [] })).toBe(false);
        expect(recipientsReady({ templateId: 1, mode: 'filter', filters: {}, picked: [] })).toBe(true);
    });

    it('reads a datetime-local value as written', () => {
        expect(formatLocal('2027-02-03T09:30', 'WIB')).toBe('3 Februari 2027, 09.30 WIB');
        expect(formatLocal('salah', 'WIB')).toBe('salah');
    });
});
