import { describe, expect, it } from 'vitest';

import { controllerKeys, firstError, schoolType, splitSendErrors, stepPayload } from './answers';
import { acceptList, localDateTime, tooBig } from './format';
import type { FormProps } from './types';

const base = { help: null, required: true, custom: false, choices: [], max: null, digits: null };
const form: FormProps = {
    version: 1,
    custom_keys: [],
    steps: [
        {
            key: 'parents',
            label: 'Orang tua',
            sections: [
                {
                    key: 'guardian',
                    label: 'Wali',
                    kind: 'fields',
                    fields: [
                        { ...base, key: 'has_guardian', type: 'yes_no', label: 'Ada wali?', visible_if: null },
                        {
                            ...base,
                            key: 'guardian_name',
                            type: 'text',
                            label: 'Nama wali',
                            visible_if: { field: 'has_guardian', equals: true },
                        },
                        {
                            ...base,
                            key: 'origin_school_name',
                            type: 'school',
                            label: 'Sekolah',
                            visible_if: null,
                            lookup: { search: '/sekolah-asal/cari' },
                        },
                    ],
                },
            ],
        },
        {
            key: 'check',
            label: 'Periksa',
            sections: [{ key: 'statements', label: 'Pernyataan', kind: 'statements', statements: [] }],
        },
    ],
};

describe('answers helpers', () => {
    it('sends the guardian switch as "no" and leaves hidden fields out', () => {
        const payload = stepPayload(
            form.steps[0]!,
            { parents: { guardian_name: 'Lama', origin_school_name: 'SD Contoh' } },
            controllerKeys(form),
        );

        expect(payload).toEqual({
            has_guardian: false,
            origin_school_name: 'SD Contoh',
            origin_school_reference_id: null,
            origin_school_npsn: null,
            origin_school_type: null,
        });
        expect(stepPayload(form.steps[1]!, { check: { statements: ['a'] } }, new Set())).toEqual({ statements: ['a'] });
    });

    it('splits the send errors per step and keeps the general ones', () => {
        const split = splitSendErrors(
            {
                'answers.parents.guardian_name': 'Wajib.',
                consent: 'Centang semua.',
                turnstile: 'Ulangi.',
                form: 'Belum lengkap.',
            },
            'check',
        );

        expect(split.steps).toEqual({
            parents: { guardian_name: ['Wajib.'] },
            check: { statements: ['Centang semua.'] },
        });
        expect(split.general).toEqual({ consent: 'Centang semua.', turnstile: 'Ulangi.', form: 'Belum lengkap.' });
    });

    it('finds nested errors, maps school levels and checks files', () => {
        expect(firstError({ 'statements.1': ['Wajib.'] }, 'statements')).toBe('Wajib.');
        expect(schoolType('sd')).toBe('SD');
        expect(schoolType('mi')).toBe('MI');
        expect(schoolType('smp')).toBe('other');
        expect(acceptList(['jpg', 'PDF'])).toEqual(['.jpg', '.jpeg', '.pdf']);
        expect(tooBig(new File(['x'.repeat(3000)], 'a.pdf', { type: 'application/pdf' }), 2)).toBe(true);
        expect(tooBig(new File(['x'.repeat(3000)], 'a.jpg', { type: 'image/jpeg' }), 2)).toBe(false);
        expect(localDateTime('2027-01-12 08:00', 'id', 'Asia/Jakarta')).toMatch(/12 Januari 2027.*08[.:]00 WIB$/);
        expect(localDateTime(null, 'id', 'Asia/Jakarta')).toBeNull();
    });
});
