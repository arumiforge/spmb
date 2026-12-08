import { z } from 'zod';

/** One brand image field (App\Libraries\BrandingAssets::ASSETS), as the controller sends it. */
export interface BrandImage {
    key: string;
    accept: string[];
    maxSize: number;
    url: string | null;
    slide: boolean;
}

/** School texts with an optional English/Arabic version (Sekolah::TRANSLATED) and their limits. */
export const TRANSLATED = {
    tagline: { max: 150, multiline: false },
    motto: { max: 200, multiline: false },
    address: { max: 500, multiline: true },
    footerText: { max: 255, multiline: false },
} as const;

export type TranslatedField = keyof typeof TRANSLATED;

export const TEXT_FIELDS = [
    'name',
    'shortName',
    'tagline',
    'motto',
    'address',
    'phone',
    'whatsapp',
    'email',
    'website',
    'mapEmbed',
    'socialInstagram',
    'socialFacebook',
    'socialYoutube',
    'socialTiktok',
    'primaryColor',
    'timezoneLabel',
    'footerText',
    'partnerName',
    'illustrationAccent',
] as const;

export const SOCIAL_FIELDS = {
    socialInstagram: 'instagram.com/…',
    socialFacebook: 'facebook.com/…',
    socialYoutube: 'youtube.com/@…',
    socialTiktok: 'tiktok.com/@…',
} as const;

/** Radix choices cannot have an empty value: the default accent ('') is sent as this word. */
export const DEFAULT_ACCENT = 'bawaan';

export type SekolahValues = Record<string, string | boolean | File[]>;

export interface SekolahText {
    colorInvalid: string;
    phoneInvalid: string;
    translationTooLong: (max: number) => string;
}

const optionalUrl = z.union([z.literal(''), z.url({ protocol: /^https?$/ }).max(200)]);
const phone = (message: string) =>
    z
        .string()
        .trim()
        .max(30)
        .regex(/^[0-9+() .-]*$/, message);

/**
 * Client checks of Identitas Sekolah; the same rules as Sekolah::update(), which checks again.
 * Translation fields exist only for the website languages that are switched on.
 */
export function sekolahSchema(text: SekolahText, translations: string[], images: BrandImage[]) {
    const shape: Record<string, z.ZodType> = {
        name: z.string().trim().min(1).max(150),
        shortName: z.string().trim().min(1).max(40),
        tagline: z.string().trim().max(150),
        motto: z.string().trim().max(200),
        address: z.string().trim().max(500),
        regionCode: z.string(),
        phone: phone(text.phoneInvalid),
        whatsapp: phone(text.phoneInvalid),
        email: z.union([z.literal(''), z.email().max(150)]),
        website: optionalUrl,
        mapEmbed: z.string().trim().max(3000),
        primaryColor: z.string().regex(/^#[0-9a-fA-F]{6}$/, text.colorInvalid),
        timezoneLabel: z.enum(['WIB', 'WITA', 'WIT']),
        footerText: z.string().trim().max(255),
        partnerName: z.string().trim().max(150),
        illustrationAccent: z.enum([DEFAULT_ACCENT, 'hijau']),
        languageEn: z.boolean(),
        languageAr: z.boolean(),
    };

    for (const social of Object.keys(SOCIAL_FIELDS)) {
        shape[social] = z.union([z.literal(''), z.url({ protocol: /^https?$/ }).max(255)]);
    }

    for (const locale of translations) {
        for (const [field, rule] of Object.entries(TRANSLATED)) {
            shape[`${field}_${locale}`] = z.string().max(rule.max, text.translationTooLong(rule.max));
        }
    }

    for (const image of images) {
        shape[image.key] = z.array(z.instanceof(File)).max(1);
        shape[`remove_${image.key}`] = z.boolean();
    }

    return z.object(shape);
}

/** Saved settings → form values (strings, switches, no chosen files). */
export function sekolahDefaults(
    values: Record<string, string | boolean>,
    translations: string[],
    images: BrandImage[],
): SekolahValues {
    const text = (key: string) => (typeof values[key] === 'string' ? (values[key] as string) : '');
    const defaults: SekolahValues = {};

    for (const field of TEXT_FIELDS) {
        defaults[field] = text(field);
    }
    defaults.primaryColor = text('primaryColor') || '#2563eb';
    defaults.timezoneLabel = text('timezoneLabel') || 'WIB';
    defaults.illustrationAccent = text('illustrationAccent') === 'hijau' ? 'hijau' : DEFAULT_ACCENT;
    defaults.regionCode = text('regionCode');
    defaults.languageEn = values.languageEn === true;
    defaults.languageAr = values.languageAr === true;

    for (const locale of translations) {
        for (const field of Object.keys(TRANSLATED)) {
            defaults[`${field}_${locale}`] = text(`${field}_${locale}`);
        }
    }

    for (const image of images) {
        defaults[image.key] = [];
        defaults[`remove_${image.key}`] = false;
    }

    return defaults;
}

/**
 * Form values → the fields Sekolah::update() reads: switches as '1'/'0', one file per image (left out when
 * none is chosen), `remove_<key>` only when ticked, the default accent as ''.
 */
export function sekolahPayload(values: Record<string, unknown>, images: BrandImage[]): Record<string, unknown> {
    const payload: Record<string, unknown> = {};
    const imageKeys = new Set(images.flatMap((image) => [image.key, `remove_${image.key}`]));

    for (const [key, value] of Object.entries(values)) {
        if (imageKeys.has(key)) {
            continue;
        }
        payload[key] = typeof value === 'boolean' ? (value ? '1' : '0') : value;
    }

    if (payload.illustrationAccent === DEFAULT_ACCENT) {
        payload.illustrationAccent = '';
    }

    for (const image of images) {
        const files = values[image.key];
        if (Array.isArray(files) && files[0]) {
            payload[image.key] = files[0];
        } else if (values[`remove_${image.key}`] === true) {
            payload[`remove_${image.key}`] = '1';
        }
    }

    return payload;
}
