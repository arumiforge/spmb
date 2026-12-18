import { describe, expect, it } from 'vitest';

import { cleanTranslations, customKey, sectionErrors, usedKeys } from './helpers';
import type { FormDefinition } from './types';

describe('customKey', () => {
    it('makes a key from the Indonesian label', () => {
        expect(customKey('Ukuran Seragam', new Set())).toBe('ukuran_seragam');
        expect(customKey('Hobi & Prestasi (2026)', new Set())).toBe('hobi_prestasi_2026');
    });

    it('starts with a letter and falls back when nothing is left', () => {
        expect(customKey('123 Nomor', new Set())).toBe('nomor');
        expect(customKey('!!!', new Set())).toBe('isian');
    });

    it('adds a number while the key is taken', () => {
        expect(customKey('Hobi', new Set(['hobi', 'hobi_2']))).toBe('hobi_3');
    });

    it('keeps the key short and without a trailing underscore', () => {
        const key = customKey('Nama kegiatan yang paling disukai di luar sekolah', new Set());

        expect(key.length).toBeLessThanOrEqual(32);
        expect(key).toMatch(/^[a-z][a-z0-9_]*[a-z0-9]$/);
    });
});

describe('sectionErrors', () => {
    it('keeps messages about the section and leaves field messages to the rows', () => {
        const errors = {
            'definition.steps.0.sections.1': 'Bagian kosong.',
            'definition.steps.0.sections.1.fields.2.mode': 'Cara pengisian tidak dikenal.',
            'definition.steps.0.sections.10': 'Bagian lain.',
        };

        expect(sectionErrors(errors, 'definition.steps.0.sections.1')).toEqual(['Bagian kosong.']);
    });
});

describe('usedKeys and cleanTranslations', () => {
    it('collects every field key of the form', () => {
        const definition: FormDefinition = {
            steps: [
                {
                    key: 'student',
                    label: { id: 'Data calon murid' },
                    sections: [
                        {
                            key: 'identity',
                            label: { id: 'Identitas' },
                            kind: 'fields',
                            fields: [{ key: 'full_name', mode: 'required' }],
                        },
                        { key: 'files', label: { id: 'Berkas' }, kind: 'documents' },
                    ],
                },
            ],
        } as FormDefinition;

        expect([...usedKeys(definition)]).toEqual(['full_name']);
    });

    it('drops empty translations', () => {
        expect(cleanTranslations({ id: ' Hobi ', en: '', ar: '  ' })).toEqual({ id: 'Hobi' });
    });
});
