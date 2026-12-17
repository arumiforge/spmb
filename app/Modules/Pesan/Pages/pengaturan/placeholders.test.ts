import { describe, expect, it } from 'vitest';

import { insertAt, renderTemplate, unknownPlaceholders, usedPlaceholders } from './placeholders';

const allowed = ['nama', 'nomor', 'jadwal_tes'];

describe('template placeholders (mirror of Placeholders.php)', () => {
    it('fills only allowed keys, like the server', () => {
        const body = 'Halo Bapak/Ibu, {nama} nomor {nomor}. {penghasilan} {jadwal_tes}';

        expect(renderTemplate(body, { nama: 'Ahmad', nomor: '2711001', penghasilan: '5000000' }, allowed)).toBe(
            'Halo Bapak/Ibu, Ahmad nomor 2711001. {penghasilan} -',
        );
    });

    it('lists used and unknown keys in order of first use', () => {
        expect(usedPlaceholders('{nama} {nomor} {nama}')).toEqual(['nama', 'nomor']);
        expect(unknownPlaceholders('{nama} {penghasilan} {nik} {nomor}', allowed)).toEqual(['penghasilan', 'nik']);
        expect(unknownPlaceholders('{Nama} {nama-ku}', allowed)).toEqual([]);
    });

    it('inserts at the cursor or over a selection', () => {
        expect(insertAt('Halo !', 5, 5, '{nama}')).toEqual({ value: 'Halo {nama}!', cursor: 11 });
        expect(insertAt('Halo XX', 5, 7, '{nama}')).toEqual({ value: 'Halo {nama}', cursor: 11 });
        expect(insertAt('Hi', 99, 99, '{nomor}')).toEqual({ value: 'Hi{nomor}', cursor: 9 });
    });
});
