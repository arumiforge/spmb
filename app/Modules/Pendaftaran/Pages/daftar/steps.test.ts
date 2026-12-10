import { describe, expect, it } from 'vitest';

import { firstErrorPhase, phaseOfErrorKey, sectionFields, stepFields } from './steps';

describe('steps', () => {
    const fields = {
        full_name: 'required',
        address: 'required',
        father_name: 'optional',
        contact_phone: 'required',
        origin_school_name: 'required',
        graduation_year: 'optional',
        new_field: 'optional',
    } as const;

    it('puts the FormFields sections on their steps, in form order', () => {
        expect(stepFields(fields, 'identitas')).toEqual(['full_name', 'address', 'new_field']);
        expect(stepFields(fields, 'sekolah')).toEqual(['origin_school_name', 'graduation_year']);
        expect(stepFields(fields, 'ortu')).toEqual(['father_name', 'contact_phone']);
        expect(stepFields(fields, 'berkas')).toEqual([]);
        expect(sectionFields(fields, 'contact')).toEqual(['contact_phone']);
    });

    it('maps server error keys to the phase that holds them', () => {
        expect(phaseOfErrorKey('class_type_id')).toBe('class');
        expect(phaseOfErrorKey('method')).toBe('class');
        expect(phaseOfErrorKey('full_name')).toBe('identitas');
        expect(phaseOfErrorKey('village_code')).toBe('identitas');
        expect(phaseOfErrorKey('origin_school_id')).toBe('sekolah');
        expect(phaseOfErrorKey('has_guardian')).toBe('ortu');
        expect(phaseOfErrorKey('contact_email')).toBe('ortu');
        expect(phaseOfErrorKey('documents.4')).toBe('berkas');
        expect(phaseOfErrorKey('statements')).toBe('konfirmasi');
        expect(phaseOfErrorKey('website')).toBeNull();
    });

    it('finds the earliest phase with an error', () => {
        expect(firstErrorPhase({ statements: 'x', contact_phone: 'y', 'documents.3': 'z' })).toBe('ortu');
        expect(firstErrorPhase({ 'documents.3': 'z', statements: 'x' })).toBe('berkas');
        expect(firstErrorPhase({ method: 'x', full_name: 'y' })).toBe('class');
        expect(firstErrorPhase({ website: 'x' })).toBeNull();
        expect(firstErrorPhase({ full_name: '' })).toBeNull();
        expect(firstErrorPhase(null)).toBeNull();
    });
});
