import { describe, expect, it } from 'vitest';

import { checkOutcomes, codeFromLabel, type OutcomeRow } from './outcomes';

const t = (key: string, replacements: Array<string | number> = []) => [key, ...replacements].join(':');

const limits = { code: 20, label: 40, note: 300, rows: 3 };

const row = (code: string, label: string): OutcomeRow => ({
    key: code || label,
    code,
    label,
    placed: false,
    used: 0,
    isNew: true,
});

describe('hasil/outcomes', () => {
    it('makes a code from a label', () => {
        expect(codeFromLabel('Diterima Bersyarat')).toBe('diterima_bersyarat');
        expect(codeFromLabel('  Belum  diterima! ')).toBe('belum_diterima');
        expect(codeFromLabel('2 Cadangan')).toBe('cadangan');
        expect(codeFromLabel('Lulus Ujian Masuk Kelas Khusus', 20)).toBe('lulus_ujian_masuk_ke');
        expect(codeFromLabel('Pemeriksaan Dokumen_', 12)).toBe('pemeriksaan');
    });

    it('accepts a valid list', () => {
        expect(checkOutcomes([row('diterima', 'Diterima'), row('cadangan', 'Cadangan')], 'Catatan', limits, t)).toEqual(
            {},
        );
    });

    it('reports the same errors as the server', () => {
        expect(checkOutcomes([], '', limits, t)).toEqual({ outcomes: 'HasilSeleksi.settings.needOne' });

        const errors = checkOutcomes(
            [row('diterima', 'Diterima'), row('diterima', ''), row('9x', 'x'.repeat(41)), row('ok', 'Ok')],
            'n'.repeat(301),
            limits,
            t,
        );

        expect(errors).toEqual({
            outcomes: 'HasilSeleksi.settings.tooMany:3',
            'outcomes.1.code': 'HasilSeleksi.settings.codeTaken',
            'outcomes.1.label': 'HasilSeleksi.settings.labelRequired',
            'outcomes.2.code': 'HasilSeleksi.settings.codeInvalid:20',
            'outcomes.2.label': 'HasilSeleksi.settings.labelTooLong:40',
            resultNote: 'HasilSeleksi.settings.noteTooLong:300',
        });
    });
});
