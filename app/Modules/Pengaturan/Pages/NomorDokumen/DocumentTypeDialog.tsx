import { useEffect } from 'react';
import { useWatch } from 'react-hook-form';
import { z } from 'zod';

import {
    CheckboxGroupField,
    formatBytes,
    InputField,
    RadioGroupField,
    SelectField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useT } from '@/lib/i18n';

import { TranslationFields } from '../../components';
import type { DocumentOptions, DocumentTypeRow } from './types';

/** Rules live on the server (SaveDocumentType); the client only shapes the values. */
const schema = z.looseObject({});

type Translated = { id: string; en: string; ar: string };

type DocumentForm = {
    name: Translated;
    description: Translated;
    template_label: Translated;
    kind: string;
    due_self: string;
    due_assisted: string;
    is_required: boolean;
    may_follow: boolean;
    max_size_kb: string;
    extensions: string[];
    in_form: boolean;
    show_on_card: boolean;
    template_enabled: boolean;
    is_active: boolean;
};

const DEFAULT_SIZE_KB = 2048;

function translated(id: string | null, en: string | null, ar: string | null): Translated {
    return { id: id ?? '', en: en ?? '', ar: ar ?? '' };
}

function formDefaults(type: DocumentTypeRow | null): DocumentForm {
    return {
        name: translated(type?.name ?? null, type?.nameEn ?? null, type?.nameAr ?? null),
        description: translated(type?.description ?? null, type?.descriptionEn ?? null, type?.descriptionAr ?? null),
        template_label: translated(
            type?.templateLabel ?? null,
            type?.templateLabelEn ?? null,
            type?.templateLabelAr ?? null,
        ),
        kind: type?.kind ?? 'upload',
        due_self: type?.dueSelf ?? 'registration',
        due_assisted: type?.dueAssisted ?? 'registration',
        is_required: type?.isRequired ?? true,
        may_follow: type?.mayFollow ?? false,
        max_size_kb: String(type?.maxSizeKb ?? DEFAULT_SIZE_KB),
        extensions: type?.extensions ?? ['jpg', 'jpeg', 'png', 'pdf'],
        in_form: type?.inForm ?? true,
        show_on_card: type?.showOnCard ?? false,
        template_enabled: type?.templateEnabled ?? false,
        is_active: type?.isActive ?? true,
    };
}

/** "1 MB" style size for a value in KB, or null when the value is not a number. */
function sizeOf(kb: unknown): string | null {
    const value = Number(kb);

    return Number.isFinite(value) && value > 0 ? formatBytes(value * 1024) : null;
}

export interface DocumentTypeDialogProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** The type being changed; null adds a new one. */
    type: DocumentTypeRow | null;
    options: DocumentOptions;
    storeUrl: string;
}

/** Add or change one document type (SaveDocumentType): names in three languages, how and when it is collected. */
export function DocumentTypeDialog({ open, onOpenChange, type, options, storeUrl }: DocumentTypeDialogProps) {
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: formDefaults(type) });
    const { reset, control } = form;
    const kind = useWatch({ control, name: 'kind' });
    const size = useWatch({ control, name: 'max_size_kb' });
    const paper = kind === 'paper';
    const hasTemplate = Boolean(type?.templatePath);

    useEffect(() => {
        if (open) reset(formDefaults(type));
    }, [open, type, reset]);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {t(
                            type
                                ? 'PengaturanNomorDokumen.documents.editTitle'
                                : 'PengaturanNomorDokumen.documents.addTitle',
                        )}
                    </DialogTitle>
                    <DialogDescription>{t('PengaturanNomorDokumen.documents.formIntro')}</DialogDescription>
                </DialogHeader>
                <SpmbForm
                    form={form}
                    action={type ? type.urls.update : storeUrl}
                    method={type ? 'put' : 'post'}
                    visitOptions={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col gap-6"
                >
                    <TranslationFields name="name" label={t('PengaturanNomorDokumen.documents.field.name')} required />
                    <TranslationFields
                        name="description"
                        label={t('PengaturanNomorDokumen.documents.field.description')}
                        multiline
                    />
                    <RadioGroupField
                        name="kind"
                        label={t('PengaturanNomorDokumen.documents.field.kind')}
                        options={options.kinds}
                        required
                    />

                    <fieldset className="flex flex-col gap-4">
                        <legend className="mb-2 text-base font-semibold">
                            {t('PengaturanNomorDokumen.documents.sectionWhen')}
                        </legend>
                        <div className="grid gap-4 md:grid-cols-2">
                            <SelectField
                                name="due_self"
                                label={t('PengaturanNomorDokumen.documents.field.dueSelf')}
                                options={options.dues}
                                required
                            />
                            <SelectField
                                name="due_assisted"
                                label={t('PengaturanNomorDokumen.documents.field.dueAssisted')}
                                options={options.dues}
                                required
                            />
                        </div>
                        <SwitchField
                            name="is_required"
                            label={t('PengaturanNomorDokumen.documents.field.isRequired')}
                            description={t('PengaturanNomorDokumen.documents.field.isRequiredHelp')}
                        />
                        <SwitchField
                            name="may_follow"
                            label={t('PengaturanNomorDokumen.documents.field.mayFollow')}
                            description={t('PengaturanNomorDokumen.documents.field.mayFollowHelp')}
                        />
                    </fieldset>

                    {paper ? (
                        <p className="rounded-md border bg-muted/40 p-3 text-sm text-muted-foreground">
                            {t('PengaturanNomorDokumen.documents.paperHint')}
                        </p>
                    ) : (
                        <fieldset className="flex flex-col gap-4">
                            <legend className="mb-2 text-base font-semibold">
                                {t('PengaturanNomorDokumen.documents.sectionFile')}
                            </legend>
                            <InputField
                                name="max_size_kb"
                                type="number"
                                inputMode="numeric"
                                label={t('PengaturanNomorDokumen.documents.field.maxSize')}
                                description={t('PengaturanNomorDokumen.documents.field.maxSizeHelp', {
                                    size: sizeOf(size) ?? '—',
                                    min: formatBytes(options.minSizeKb * 1024),
                                    max: formatBytes(options.maxSizeKb * 1024),
                                })}
                                required
                            />
                            <CheckboxGroupField
                                name="extensions"
                                label={t('PengaturanNomorDokumen.documents.field.extensions')}
                                options={options.extensions.map((extension) => ({
                                    value: extension,
                                    label: extension.toUpperCase(),
                                }))}
                                required
                            />
                            <SwitchField
                                name="in_form"
                                label={t('PengaturanNomorDokumen.documents.field.inForm')}
                                description={t('PengaturanNomorDokumen.documents.field.inFormHelp')}
                            />
                            <SwitchField
                                name="show_on_card"
                                label={t('PengaturanNomorDokumen.documents.field.showOnCard')}
                                description={t('PengaturanNomorDokumen.documents.field.showOnCardHelp')}
                            />
                        </fieldset>
                    )}

                    <fieldset className="flex flex-col gap-4">
                        <legend className="mb-2 text-base font-semibold">
                            {t('PengaturanNomorDokumen.documents.sectionMore')}
                        </legend>
                        <SwitchField
                            name="template_enabled"
                            label={t('PengaturanNomorDokumen.documents.field.templateEnabled')}
                            description={
                                hasTemplate
                                    ? undefined
                                    : t('PengaturanNomorDokumen.documents.field.templateEnabledHelp')
                            }
                            disabled={!hasTemplate}
                        />
                        {hasTemplate ? (
                            <TranslationFields
                                name="template_label"
                                label={t('PengaturanNomorDokumen.documents.field.templateLabel')}
                            />
                        ) : null}
                        <SwitchField
                            name="is_active"
                            label={t('PengaturanNomorDokumen.documents.field.isActive')}
                            description={t('PengaturanNomorDokumen.documents.field.isActiveHelp')}
                        />
                    </fieldset>

                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                            {t('PengaturanNomorDokumen.documents.cancel')}
                        </Button>
                        <SubmitButton>{t('PengaturanNomorDokumen.documents.save')}</SubmitButton>
                    </DialogFooter>
                </SpmbForm>
            </DialogContent>
        </Dialog>
    );
}
