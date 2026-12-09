import { describe, expect, it } from 'vitest';

import { idErrorMap } from '@/lib/zod-id';

import {
    canShowOnCard,
    documentTypePayload,
    documentTypeSchema,
    sizeInKb,
    type DocumentTypeInput,
} from './document-type-schema';
import { berkasSettingsSchema, isIsoDate } from './settings-schema';

const t = (key: string) => key;
const limits = { sizeMinKb: 100, sizeMaxKb: 10240, templateMaxKb: 5120 };

const base: DocumentTypeInput = {
    code: 'kk',
    name: 'Kartu Keluarga',
    description: '',
    kind: 'upload',
    in_form: false,
    due_self: 'reregistration',
    due_assisted: 'registration',
    show_on_card: false,
    is_required: true,
    may_follow: false,
    is_active: true,
    max_size: '2',
    size_unit: 'MB',
    formats: ['jpg', 'pdf'],
    template: [],
    template_enabled: false,
    template_label: '',
    remove_template: false,
};

function check(values: Partial<DocumentTypeInput> & Record<string, unknown>, options = {}) {
    const schema = documentTypeSchema(t, { limits, locales: ['en', 'ar'], hasTemplate: false, ...options });

    return schema.safeParse({ ...base, ...values }, { error: idErrorMap });
}

function errors(values: Partial<DocumentTypeInput> & Record<string, unknown>, options = {}) {
    const result = check(values, options);

    return result.success ? {} : Object.fromEntries(result.error.issues.map((i) => [i.path.join('.'), i.message]));
}

describe('sizeInKb', () => {
    it('reads KB and MB, also with a decimal comma', () => {
        expect(sizeInKb('500', 'KB')).toBe(500);
        expect(sizeInKb('2', 'MB')).toBe(2048);
        expect(sizeInKb('1,5', 'MB')).toBe(1536);
        expect(sizeInKb('', 'KB')).toBeNull();
        expect(sizeInKb('dua', 'MB')).toBeNull();
        expect(sizeInKb('0', 'MB')).toBeNull();
    });
});

describe('canShowOnCard', () => {
    it('allows only uploaded images', () => {
        expect(canShowOnCard('upload', ['jpg', 'png'])).toBe(true);
        expect(canShowOnCard('upload', ['jpg', 'pdf'])).toBe(false);
        expect(canShowOnCard('upload', [])).toBe(false);
        expect(canShowOnCard('paper', ['jpg'])).toBe(false);
    });
});

describe('documentTypeSchema', () => {
    it('accepts a valid upload type and lowercases the code', () => {
        const result = check({ code: ' Sehat ' });

        expect(result.success).toBe(true);
        expect(result.data?.code).toBe('sehat');
    });

    it('needs a name and a simple code', () => {
        expect(errors({ name: ' ', code: 'k k' })).toEqual({ name: 'Wajib diisi.', code: 'Berkas.fieldCodeError' });
    });

    it('checks formats and size only for uploads', () => {
        expect(errors({ formats: [], max_size: '50', size_unit: 'KB' })).toEqual({
            formats: 'Berkas.fieldFormatsError',
            max_size: 'Berkas.fieldMaxSizeError',
        });
        expect(errors({ max_size: '11', size_unit: 'MB' })).toEqual({ max_size: 'Berkas.fieldMaxSizeError' });
        expect(errors({ kind: 'paper', formats: [], max_size: '' })).toEqual({});
    });

    it('prints only an image upload on the card', () => {
        expect(errors({ show_on_card: true })).toEqual({ show_on_card: 'Berkas.fieldShowOnCardError' });
        expect(errors({ show_on_card: true, formats: ['jpg', 'png'] })).toEqual({});
    });

    it('asks for a due moment from the list', () => {
        expect(errors({ due_self: 'kapan-saja' as never })).toEqual({ due_self: 'Berkas.fieldDueError' });
    });

    it('needs an example file before it can be shown', () => {
        expect(errors({ template_enabled: true })).toEqual({ template: 'Berkas.templateErrNeedFile' });
        expect(errors({ template_enabled: true }, { hasTemplate: true })).toEqual({});
        expect(errors({ template_enabled: true, remove_template: true }, { hasTemplate: true })).toEqual({
            template: 'Berkas.templateErrNeedFile',
        });
        const file = new File(['%PDF'], 'contoh.pdf', { type: 'application/pdf' });
        expect(errors({ template_enabled: true, template: [file] })).toEqual({});
    });

    it('limits the translations of the switched-on languages', () => {
        expect(errors({ name_en: 'x'.repeat(101), template_label_ar: 'x'.repeat(61) })).toEqual({
            name_en: 'App.translationTooLong',
            template_label_ar: 'App.translationTooLong',
        });
    });
});

describe('documentTypePayload', () => {
    it('switches off what a paper document cannot have', () => {
        const values = check({ kind: 'paper', in_form: true, show_on_card: true }).data!;

        expect(documentTypePayload(values)).toMatchObject({ kind: 'paper', in_form: false, show_on_card: false });
    });

    it('asks a document inside the form while registering', () => {
        const values = check({ in_form: true, due_self: 'none' }).data!;

        expect(documentTypePayload(values)).toMatchObject({ in_form: true, due_self: 'registration' });
    });

    it('sends one example file and drops "remove" when a new file is chosen', () => {
        const file = new File(['%PDF'], 'contoh.pdf', { type: 'application/pdf' });
        const payload = documentTypePayload(check({ template: [file], remove_template: true }).data!);

        expect(payload.template).toBe(file);
        expect(payload.remove_template).toBe(false);
        expect('template' in documentTypePayload(check({}).data!)).toBe(false);
    });
});

describe('berkasSettingsSchema', () => {
    const schema = berkasSettingsSchema(t);

    it('accepts the defaults and an empty deadline', () => {
        expect(schema.safeParse({ imageMaxEdge: '1600', imageQuality: '80', deadline: '' }).success).toBe(true);
    });

    it('rejects values outside the limits and impossible dates', () => {
        const result = schema.safeParse({ imageMaxEdge: '100', imageQuality: '99', deadline: '2027-02-30' });

        expect(result.success).toBe(false);
        expect(result.error?.issues.map((issue) => issue.message)).toEqual([
            'Berkas.imageMaxEdgeError',
            'Berkas.imageQualityError',
            'Berkas.deadlineError',
        ]);
    });

    it('knows real dates', () => {
        expect(isIsoDate('2028-02-29')).toBe(true);
        expect(isIsoDate('2027-02-29')).toBe(false);
        expect(isIsoDate('31-03-2027')).toBe(false);
    });
});
