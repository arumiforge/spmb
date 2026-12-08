import { describe, expect, it } from 'vitest';

import { idErrorMap } from '@/lib/zod-id';

import { DEFAULT_ACCENT, sekolahDefaults, sekolahPayload, sekolahSchema, type BrandImage } from './sekolah-form';

const images: BrandImage[] = [
    { key: 'logo', accept: ['image/png'], maxSize: 2048 * 1024, url: '/aset/logo?v=1', slide: false },
    { key: 'heroSlide1', accept: ['image/png'], maxSize: 2048 * 1024, url: null, slide: true },
];
const text = {
    colorInvalid: 'Warna salah.',
    phoneInvalid: 'Nomor salah.',
    translationTooLong: (max: number) => `Maks ${max}.`,
};
const saved = {
    name: 'SMP Contoh',
    shortName: 'SMP C',
    primaryColor: '#0e7490',
    timezoneLabel: 'WITA',
    languageEn: true,
    languageAr: false,
    motto_en: 'Good',
};

describe('Identitas Sekolah form', () => {
    it('starts from the saved settings, with empty files and switches as booleans', () => {
        const values = sekolahDefaults(saved, ['en'], images);

        expect(values).toMatchObject({
            name: 'SMP Contoh',
            timezoneLabel: 'WITA',
            illustrationAccent: DEFAULT_ACCENT,
            languageEn: true,
            languageAr: false,
            motto_en: 'Good',
            address_en: '',
            logo: [],
            remove_logo: false,
        });
        expect(values).not.toHaveProperty('motto_ar');
        expect(sekolahDefaults({}, [], []).primaryColor).toBe('#2563eb');
    });

    it('checks the same rules as the server', () => {
        const schema = sekolahSchema(text, ['ar'], images);
        const valid = sekolahDefaults(saved, ['ar'], images);

        expect(schema.safeParse(valid).success).toBe(true);

        const bad = schema.safeParse(
            {
                ...valid,
                name: ' ',
                primaryColor: 'red',
                phone: '0812-abc',
                website: 'javascript:alert(1)',
                socialFacebook: 'ftp://x.y',
                tagline_ar: 'x'.repeat(151),
            },
            { error: idErrorMap },
        );
        expect(bad.success).toBe(false);
        const issues = Object.fromEntries(bad.error!.issues.map((issue) => [issue.path.join('.'), issue.message]));
        expect(issues).toMatchObject({
            name: 'Wajib diisi.',
            primaryColor: 'Warna salah.',
            phone: 'Nomor salah.',
            tagline_ar: 'Maks 150.',
        });
        expect(issues).toHaveProperty('website');
        expect(issues).toHaveProperty('socialFacebook');
    });

    it('allows empty optional fields and a common phone format', () => {
        const schema = sekolahSchema(text, [], images);
        const values = {
            ...sekolahDefaults(saved, [], images),
            phone: '(0291) 123-456',
            whatsapp: '+62 812 3456 7890',
            email: '',
            website: '',
        };

        expect(schema.safeParse(values).success).toBe(true);
    });

    it('sends switches as 1/0, one file per image and the default accent as empty', () => {
        const logo = new File(['x'], 'logo.png', { type: 'image/png' });
        const values = {
            ...sekolahDefaults(saved, [], images),
            logo: [logo],
            remove_logo: true,
            remove_heroSlide1: true,
            illustrationAccent: DEFAULT_ACCENT,
        };

        const payload = sekolahPayload(values, images);

        expect(payload).toMatchObject({
            name: 'SMP Contoh',
            languageEn: '1',
            languageAr: '0',
            illustrationAccent: '',
            logo,
            remove_heroSlide1: '1',
        });
        expect(payload).not.toHaveProperty('remove_logo');
        expect(payload).not.toHaveProperty('heroSlide1');
    });

    it('keeps the green accent', () => {
        expect(sekolahPayload({ illustrationAccent: 'hijau' }, []).illustrationAccent).toBe('hijau');
    });
});
