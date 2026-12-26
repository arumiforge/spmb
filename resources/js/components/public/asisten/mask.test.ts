import { describe, expect, it } from 'vitest';

import { maskPersonalData } from './mask';

/** The same cases as tests/Unit/Asisten/TextNormaliserTest.php: both sides hide the same things. */
describe('maskPersonalData', () => {
    it('masks long numbers and e-mail addresses only', () => {
        const { text, hidden } = maskPersonalData(
            'NIK anak saya 3319 0123 4567 8901, HP 0812-3456-7890, email ibu@contoh.id',
        );

        expect(hidden).toBe(true);
        expect(text).toBe('NIK anak saya [####], HP [####], email [email]');
        expect(maskPersonalData('Kapan tes tanggal 12 Januari 2027?')).toEqual({
            text: 'Kapan tes tanggal 12 Januari 2027?',
            hidden: false,
        });
    });

    it.each([
        ['+62 812 3456 7890', '[####]'],
        ['0812.3456.7890', '[####]'],
        ['٣٣١٩٠١٢٣٤٥٦٧٨٩٠١', '[####]'],
        ['1234567', '1234567'],
        ['12345678', '[####]'],
        ['Rp150.000', 'Rp150.000'],
        ['tahun 2026/2027', 'tahun 2026/2027'],
    ])('turns "%s" into "%s"', (from, to) => {
        expect(maskPersonalData(from).text).toBe(to);
    });
});
