import { describe, expect, it } from 'vitest';

import { countModes, groupFields, initialModes, parentNameMissing, type FormFieldInfo } from './field-modes';

const all = ['required', 'optional', 'staff', 'hidden'] as const;
const field = (key: string, section: string, extra: Partial<FormFieldInfo> = {}): FormFieldInfo => ({
    key,
    label: key,
    section,
    core: false,
    modes: [...all],
    default: 'optional',
    ...extra,
});

const fields = [
    field('full_name', 'student', { core: true, modes: [], default: 'required' }),
    field('nisn', 'student', { default: 'required' }),
    field('father_name', 'parents'),
    field('mother_name', 'parents'),
    field('guardian_name', 'parents'),
];
const parents = ['father_name', 'mother_name', 'guardian_name'];

describe('groupFields', () => {
    it('keeps the section order and leaves empty sections out', () => {
        const groups = groupFields(fields, ['student', 'address', 'parents']);

        expect(groups.map((g) => g.key)).toEqual(['student', 'parents']);
        expect(groups[1]?.fields.map((f) => f.key)).toEqual(parents);
    });
});

describe('initialModes', () => {
    it('uses saved modes the field allows, else its default, and skips core fields', () => {
        expect(initialModes(fields, { nisn: 'hidden', father_name: 'nonsense', full_name: 'hidden' })).toEqual({
            nisn: 'hidden',
            father_name: 'optional',
            mother_name: 'optional',
            guardian_name: 'optional',
        });
    });
});

describe('parentNameMissing', () => {
    it('is true only when no name stays on the public form', () => {
        expect(parentNameMissing({ father_name: 'staff', mother_name: 'hidden', guardian_name: 'staff' }, parents)).toBe(
            true,
        );
        expect(parentNameMissing({ father_name: 'hidden', mother_name: 'required', guardian_name: 'hidden' }, parents)).toBe(
            false,
        );
        expect(parentNameMissing({ father_name: 'optional' }, parents)).toBe(false);
    });
});

describe('countModes', () => {
    it('counts each mode', () => {
        expect(countModes({ a: 'required', b: 'hidden', c: 'hidden', d: 'odd' })).toEqual({
            required: 1,
            optional: 0,
            staff: 0,
            hidden: 2,
        });
    });
});
