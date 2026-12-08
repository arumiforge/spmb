import { z } from 'zod';

/**
 * Rules of the document type form (Berkas/JenisBerkas). The server checks the same in
 * Modules\Berkas\Controllers\Pengaturan::postedType(); keep both in step.
 */

export type Translate = (
    key: string,
    replacements?: Record<string, string | number> | Array<string | number>,
) => string;

export const KINDS = ['upload', 'paper'] as const;
export const DUE = ['registration', 'reregistration', 'none'] as const;
export const FORMATS = ['jpg', 'png', 'pdf'] as const;
export const SIZE_UNITS = ['KB', 'MB'] as const;

export type Kind = (typeof KINDS)[number];
export type Due = (typeof DUE)[number];
export type Format = (typeof FORMATS)[number];
export type SizeUnit = (typeof SIZE_UNITS)[number];

/** Language keys of the due moments (D-118). */
export const dueKeys: Record<Due, string> = {
    registration: 'Berkas.dueRegistration',
    reregistration: 'Berkas.dueReregistration',
    none: 'Berkas.dueNone',
};

export interface DocumentTypeLimits {
    sizeMinKb: number;
    sizeMaxKb: number;
    templateMaxKb: number;
}

export interface DocumentTypeSchemaOptions {
    limits: DocumentTypeLimits;
    /** Translation languages switched on (en, ar). */
    locales: string[];
    /** The type already has an example file stored. */
    hasTemplate: boolean;
}

/** Translatable fields with their column sizes. */
export const TRANSLATED = { name: 100, description: 255, template_label: 60 } as const;

export const CODE_PATTERN = /^[a-z0-9_-]+$/;

/** Size in KB from the number and unit typed, or null when it is not a positive number. */
export function sizeInKb(size: string, unit: SizeUnit): number | null {
    const text = size.trim().replace(',', '.');
    if (!/^\d+(\.\d+)?$/.test(text)) {
        return null;
    }
    const value = Number(text);
    if (!(value > 0)) {
        return null;
    }

    return Math.round(value * (unit === 'MB' ? 1024 : 1));
}

/** Only an uploaded image (JPG and/or PNG, no PDF) can be the photo printed on the card. */
export function canShowOnCard(kind: Kind, formats: readonly string[]): boolean {
    return kind === 'upload' && formats.length > 0 && formats.every((format) => format === 'jpg' || format === 'png');
}

export function documentTypeSchema(t: Translate, { limits, locales, hasTemplate }: DocumentTypeSchemaOptions) {
    const translated: Record<string, z.ZodOptional<z.ZodString>> = {};
    for (const locale of locales) {
        for (const [field, max] of Object.entries(TRANSLATED)) {
            translated[`${field}_${locale}`] = z
                .string()
                .max(max, t('App.translationTooLong', [new Intl.NumberFormat('id-ID').format(max)]))
                .optional();
        }
    }

    return z
        .object({
            code: z
                .string()
                .trim()
                .min(1)
                .max(30)
                .transform((value) => value.toLowerCase())
                .refine((value) => CODE_PATTERN.test(value), t('Berkas.fieldCodeError')),
            name: z.string().trim().min(1).max(100),
            description: z.string().trim().max(255),
            kind: z.enum(KINDS, t('Berkas.fieldKindError')),
            in_form: z.boolean(),
            due_self: z.enum(DUE, t('Berkas.fieldDueError')),
            due_assisted: z.enum(DUE, t('Berkas.fieldDueError')),
            show_on_card: z.boolean(),
            is_required: z.boolean(),
            may_follow: z.boolean(),
            is_active: z.boolean(),
            max_size: z.string(),
            size_unit: z.enum(SIZE_UNITS),
            formats: z.array(z.enum(FORMATS)),
            template: z.array(z.instanceof(File)),
            template_enabled: z.boolean(),
            template_label: z.string().trim().max(60),
            remove_template: z.boolean(),
            ...translated,
        })
        .superRefine((values, ctx) => {
            if (values.kind === 'upload') {
                if (values.formats.length === 0) {
                    ctx.addIssue({ code: 'custom', path: ['formats'], message: t('Berkas.fieldFormatsError') });
                }
                const kb = sizeInKb(values.max_size, values.size_unit);
                if (kb === null || kb < limits.sizeMinKb || kb > limits.sizeMaxKb) {
                    ctx.addIssue({ code: 'custom', path: ['max_size'], message: t('Berkas.fieldMaxSizeError') });
                }
                if (values.show_on_card && !canShowOnCard(values.kind, values.formats)) {
                    ctx.addIssue({ code: 'custom', path: ['show_on_card'], message: t('Berkas.fieldShowOnCardError') });
                }
            }

            const keepsFile = values.template.length > 0 || (hasTemplate && !values.remove_template);
            if (values.template_enabled && !keepsFile) {
                ctx.addIssue({ code: 'custom', path: ['template'], message: t('Berkas.templateErrNeedFile') });
            }
        });
}

export type DocumentTypeInput = z.input<ReturnType<typeof documentTypeSchema>>;
export type DocumentTypeOutput = z.output<ReturnType<typeof documentTypeSchema>>;

/**
 * What the form sends (multipart, booleans as 1/0): fields that do not apply are switched off the same way
 * the server would, and the example file goes as one file under `template`.
 */
export function documentTypePayload(values: DocumentTypeOutput): Record<string, unknown> {
    const upload = values.kind === 'upload';
    const inForm = upload && values.in_form;
    const { template, ...rest } = values;
    const payload: Record<string, unknown> = {
        ...rest,
        in_form: inForm,
        due_self: inForm ? 'registration' : values.due_self,
        show_on_card: upload && values.show_on_card,
        remove_template: template.length === 0 && values.remove_template,
    };

    if (template[0]) {
        payload.template = template[0];
    }

    return payload;
}
