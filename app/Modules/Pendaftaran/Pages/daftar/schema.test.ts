import { describe, expect, it } from 'vitest';

import { translate } from '@/lib/i18n';

import { checkField, cleanPhone, validateStep, type StepContext } from './schema';
import { translations } from './test-fixtures';
import type { DaftarFields } from './types';

const t: StepContext['t'] = (key, replacements) => translate(translations, key, replacements);
const today = new Date('2027-01-15T00:00:00Z');
const context = (fields: DaftarFields, regionPicker = false): StepContext => ({ fields, t, today, regionPicker });

describe('checkField', () => {
    const check = (key: string, value: string, required = false) => checkField(key, value, required, { t, today });

    it('asks required values and lets empty optional ones pass', () => {
        expect(check('full_name', '', true)).toBe('Nama lengkap wajib diisi.');
        expect(check('nisn', '   ')).toBeNull();
        expect(check('gender', '', true)).toBe('Pilih Jenis kelamin.');
        expect(check('origin_school_name', '', true)).toBe('Pilih sekolah dari daftar atau tulis namanya sendiri.');
        expect(checkField('province', '', true, { t, regionPicker: true })).toBe('Pilih Provinsi.');
        expect(checkField('province', '', true, { t, regionPicker: false })).toBe('Provinsi wajib diisi.');
    });

    it('checks the formats of the old server rules', () => {
        expect(check('full_name', "Siti Nur'aini, S.")).toBeNull();
        expect(check('full_name', 'Budi 2')).toContain('hanya boleh berisi huruf');
        expect(check('full_name', 'a'.repeat(101))).toBe('Nama lengkap paling panjang 100 huruf.');
        expect(check('gender', 'X')).toBe('Pilih Jenis kelamin.');
        expect(check('birth_date', '2015-02-30')).toBe('Tanggal lahir belum sesuai. Periksa kembali tanggalnya.');
        expect(check('birth_date', '2030-01-01')).not.toBeNull();
        expect(check('birth_date', '2015-06-01')).toBeNull();
        expect(check('nik', '123')).toBe('NIK harus 16 angka.');
        expect(check('nik', '3319012345678901')).toBeNull();
        expect(check('nisn', '012345678')).toBe('NISN harus 10 angka.');
        expect(check('postal_code', '59311')).toBeNull();
        expect(check('rt', '1234')).toBe('RT paling panjang 3 huruf.');
        expect(check('rt', 'a1')).toBe('RT hanya boleh berisi angka.');
        expect(check('child_order', '21')).toBe('Anak ke- hanya boleh berisi angka.');
        expect(check('child_order', '0')).toBeNull();
        expect(check('graduation_year', '27')).toBe('Tahun lulus belum sesuai.');
        expect(check('contact_email', 'bukan-email')).toBe('Email belum sesuai. Contoh: nama@contoh.com.');
        expect(check('contact_email', 'ibu@contoh.com')).toBeNull();
    });

    it('accepts phone numbers with spaces, dots, dashes and brackets', () => {
        expect(cleanPhone('(0812) 3456-78.90')).toBe('081234567890');
        expect(check('contact_phone', '0812 3456 7890')).toBeNull();
        expect(check('contact_phone', '+62 812-3456-7890')).toBeNull();
        expect(check('contact_phone', '0212345678')).toContain('diawali 08');
        expect(check('alt_phone', '0812')).toContain('diawali 08');
    });
});

describe('validateStep', () => {
    const fields: DaftarFields = {
        full_name: 'required',
        gender: 'required',
        nisn: 'optional',
        address: 'required',
        father_name: 'optional',
        mother_name: 'optional',
        guardian_name: 'optional',
        guardian_relation: 'optional',
        contact_phone: 'required',
        origin_school_name: 'required',
        graduation_year: 'optional',
    };

    it('checks only the fields of the step', () => {
        const problems = validateStep('identitas', {}, context(fields));

        expect(Object.keys(problems)).toEqual(['full_name', 'gender', 'address']);
        expect(validateStep('sekolah', {}, context(fields))).toEqual({
            origin_school_name: 'Pilih sekolah dari daftar atau tulis namanya sendiri.',
        });
    });

    it('leaves out fields that the form does not show', () => {
        expect(
            validateStep('identitas', { full_name: 'Ani', gender: 'P', address: 'Jl. Mawar' }, context(fields)),
        ).toEqual({});
        expect(validateStep('identitas', { nik: 'x' }, context({ full_name: 'optional' }))).toEqual({});
    });

    it('asks the class and the method first', () => {
        expect(validateStep('class', { class_type_id: '', method: '' }, context(fields))).toEqual({
            class_type_id: 'Pilih kelas terlebih dahulu.',
            method: 'Pilih siapa yang mengisi formulir ini.',
        });
        expect(validateStep('class', { class_type_id: '2', method: 'dibantu' }, context(fields))).toEqual({});
    });

    it('needs one parent or guardian name and checks guardian fields only with a guardian', () => {
        const base = { contact_phone: '081234567890', has_guardian: '0', guardian_relation: 'x'.repeat(40) };

        expect(validateStep('ortu', base, context(fields))).toEqual({
            father_name: 'Isi nama salah satu: ayah, ibu, atau wali.',
        });
        expect(validateStep('ortu', { ...base, mother_name: 'Siti' }, context(fields))).toEqual({});
        expect(validateStep('ortu', { ...base, mother_name: 'Siti', has_guardian: '1' }, context(fields))).toEqual({
            guardian_name: 'Nama wali wajib diisi jika ada wali.',
            guardian_relation: 'Hubungan wali paling panjang 30 huruf.',
        });
        expect(
            validateStep(
                'ortu',
                { ...base, has_guardian: '1', guardian_name: 'Pak Dul', guardian_relation: 'paman' },
                context(fields),
            ),
        ).toEqual({});
    });
});
