import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';
import { useWatch } from 'react-hook-form';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import {
    CheckboxField,
    FileField,
    InputField,
    RadioGroupField,
    SelectField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    TextareaField,
    useConfirm,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { CheckboxGroupField } from './components/CheckboxGroupField';
import {
    canShowOnCard,
    documentTypePayload,
    documentTypeSchema,
    DUE,
    dueKeys,
    type DocumentTypeInput,
    type DocumentTypeLimits,
} from './document-type-schema';

/** Formats the school may upload as an example file (TemplateStorage::FORMATS). */
const TEMPLATE_ACCEPT = ['.pdf', '.doc', '.docx', '.jpg', '.jpeg', '.png'];

export type JenisBerkasProps = PageProps<{
    isNew: boolean;
    values: Omit<DocumentTypeInput, 'template' | 'remove_template'> & Record<string, unknown>;
    /** Translation languages switched on: en, ar. */
    locales: string[];
    template: { name: string; url: string } | null;
    limits: DocumentTypeLimits;
    links: { action: string; cancel: string; delete: string | null };
}>;

const localeLabel: Record<string, string> = { en: 'App.translationEnglish', ar: 'App.translationArabic' };

/** English/Arabic versions of one text field, only for the languages that are switched on. */
function Translations({
    field,
    label,
    locales,
    multiline,
}: {
    field: string;
    label: string;
    locales: string[];
    multiline?: boolean;
}) {
    const t = useT();

    return locales.map((locale) =>
        multiline ? (
            <TextareaField<DocumentTypeInput>
                key={locale}
                name={`${field}_${locale}` as keyof DocumentTypeInput}
                label={t(localeLabel[locale] ?? locale, [label])}
                rows={2}
            />
        ) : (
            <InputField<DocumentTypeInput>
                key={locale}
                name={`${field}_${locale}` as keyof DocumentTypeInput}
                label={t(localeLabel[locale] ?? locale, [label])}
            />
        ),
    );
}

/**
 * Add or edit a document type (D-118): name and code, uploaded or on paper, asked inside the form, when it is
 * due per registration method, allowed files and size, the card photo, the example file, required and shown.
 */
export default function JenisBerkas() {
    const { isNew, values, locales, template, limits, links } = usePage<JenisBerkasProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const form = useSpmbForm({
        schema: documentTypeSchema(t, { limits, locales, hasTemplate: template !== null }),
        defaultValues: { ...values, template: [], remove_template: false } as DocumentTypeInput,
    });

    const [kind, inForm, formats, removeTemplate] = useWatch({
        control: form.control,
        name: ['kind', 'in_form', 'formats', 'remove_template'],
    });
    const upload = kind === 'upload';
    const cardAllowed = canShowOnCard(kind, formats ?? []);

    // Asked inside the form: a self-registered child hands it in while registering.
    useEffect(() => {
        if (upload && inForm) {
            form.setValue('due_self', 'registration');
        }
    }, [upload, inForm, form]);

    // The card photo must stay an uploaded image.
    useEffect(() => {
        if (!cardAllowed && form.getValues('show_on_card')) {
            form.setValue('show_on_card', false);
        }
    }, [cardAllowed, form]);

    const dueOptions = DUE.map((due) => ({ value: due, label: t(dueKeys[due]) }));

    const remove = async () => {
        if (!links.delete) {
            return;
        }
        const ok = await confirm({
            title: t('Berkas.deleteConfirm', [values.name]),
            description: t('Berkas.deleteConfirmText'),
            confirmLabel: t('Berkas.delete'),
            tone: 'destructive',
        });
        if (ok) {
            router.post(links.delete, {}, { forceFormData: true });
        }
    };

    const rail = [
        { id: 'nama', label: t('Berkas.sectionName') },
        { id: 'cara', label: t('Berkas.sectionHandIn') },
        ...(upload ? [{ id: 'file', label: t('Berkas.sectionFile') }] : []),
        { id: 'contoh', label: t('Berkas.templateHeading') },
        { id: 'tampil', label: t('Berkas.sectionShow') },
    ];

    return (
        <>
            <SpmbForm
                form={form}
                action={links.action}
                transform={documentTypePayload}
                visitOptions={{ forceFormData: true }}
                className="flex flex-col gap-6"
            >
                <SettingsSections rail={rail}>
                    <SettingsSection
                        id="nama"
                        title={t('Berkas.sectionName')}
                        description={t('Berkas.sectionNameHelp')}
                    >
                        <InputField<DocumentTypeInput>
                            name="name"
                            label={t('Berkas.fieldName')}
                            description={t('Berkas.fieldNameHelp')}
                            required
                        />
                        <InputField<DocumentTypeInput>
                            name="code"
                            label={t('Berkas.fieldCode')}
                            description={t('Berkas.fieldCodeHelp')}
                            autoComplete="off"
                            required
                            className="md:max-w-xs"
                        />
                        <TextareaField<DocumentTypeInput>
                            name="description"
                            label={t('Berkas.fieldDescription')}
                            description={t('Berkas.fieldDescriptionHelp')}
                            rows={2}
                        />
                        {locales.length > 0 && (
                            <div className="flex flex-col gap-4 rounded-md border p-4">
                                <div>
                                    <p className="text-sm font-medium">{t('App.translationTitle')}</p>
                                    <p className="text-sm text-muted-foreground">{t('App.translationIntro')}</p>
                                </div>
                                <Translations field="name" label={t('Berkas.fieldName')} locales={locales} />
                                <Translations
                                    field="description"
                                    label={t('Berkas.fieldDescription')}
                                    locales={locales}
                                    multiline
                                />
                            </div>
                        )}
                    </SettingsSection>

                    <SettingsSection
                        id="cara"
                        title={t('Berkas.sectionHandIn')}
                        description={t('Berkas.sectionHandInHelp')}
                    >
                        <RadioGroupField<DocumentTypeInput>
                            name="kind"
                            label={t('Berkas.fieldKind')}
                            required
                            options={[
                                {
                                    value: 'upload',
                                    label: t('Berkas.kindUpload'),
                                    description: t('Berkas.kindUploadHelp'),
                                },
                                {
                                    value: 'paper',
                                    label: t('Berkas.kindPaper'),
                                    description: t('Berkas.kindPaperHelp'),
                                },
                            ]}
                        />
                        {upload && (
                            <SwitchField<DocumentTypeInput>
                                name="in_form"
                                label={t('Berkas.fieldInForm')}
                                description={t('Berkas.fieldInFormHelp')}
                            />
                        )}
                        <RadioGroupField<DocumentTypeInput>
                            name="due_self"
                            label={t('Berkas.fieldDueSelf')}
                            description={upload && inForm ? t('Berkas.fieldDueSelfInForm') : undefined}
                            disabled={upload && inForm}
                            orientation="row"
                            options={dueOptions}
                        />
                        <RadioGroupField<DocumentTypeInput>
                            name="due_assisted"
                            label={t('Berkas.fieldDueAssisted')}
                            orientation="row"
                            options={dueOptions}
                        />
                        <SwitchField<DocumentTypeInput> name="may_follow" label={t('Berkas.fieldMayFollow')} />
                    </SettingsSection>

                    {upload && (
                        <SettingsSection
                            id="file"
                            title={t('Berkas.sectionFile')}
                            description={t('Berkas.sectionFileHelp')}
                        >
                            <CheckboxGroupField<DocumentTypeInput>
                                name="formats"
                                label={t('Berkas.fieldFormats')}
                                required
                                options={[
                                    { value: 'jpg', label: t('Berkas.formatJpg') },
                                    { value: 'png', label: t('Berkas.formatPng') },
                                    { value: 'pdf', label: t('Berkas.formatPdf') },
                                ]}
                            />
                            <div className="grid grid-cols-[minmax(0,1fr)_7rem] items-start gap-3 md:max-w-md">
                                <InputField<DocumentTypeInput>
                                    name="max_size"
                                    label={t('Berkas.fieldMaxSize')}
                                    inputMode="decimal"
                                    required
                                />
                                <SelectField<DocumentTypeInput>
                                    name="size_unit"
                                    label={t('Berkas.fieldMaxSizeUnit')}
                                    options={[
                                        { value: 'KB', label: 'KB' },
                                        { value: 'MB', label: 'MB' },
                                    ]}
                                />
                                <p className="col-span-2 text-sm text-muted-foreground">
                                    {t('Berkas.fieldMaxSizeHelp')}
                                </p>
                            </div>
                            <SwitchField<DocumentTypeInput>
                                name="show_on_card"
                                label={t('Berkas.fieldShowOnCard')}
                                description={
                                    cardAllowed ? t('Berkas.fieldShowOnCardHelp') : t('Berkas.fieldShowOnCardError')
                                }
                                disabled={!cardAllowed}
                            />
                        </SettingsSection>
                    )}

                    <SettingsSection
                        id="contoh"
                        title={t('Berkas.templateHeading')}
                        description={t('Berkas.templateHelp')}
                    >
                        {template && (
                            <div className="flex flex-col gap-3 rounded-md border p-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                                <p className="min-w-0">
                                    <span className="text-muted-foreground">{t('Berkas.templateCurrent')}: </span>
                                    <span className="font-medium break-all">{template.name}</span>
                                </p>
                                <Button variant="outline" size="sm" asChild>
                                    <a href={template.url} download>
                                        <Icon name="download-04" />
                                        {t('Berkas.templateDownload')}
                                    </a>
                                </Button>
                            </div>
                        )}
                        <FileField<DocumentTypeInput>
                            name="template"
                            label={t('Berkas.templateFile')}
                            description={t('Berkas.templateFileHelp')}
                            accept={TEMPLATE_ACCEPT}
                            maxSize={limits.templateMaxKb * 1024}
                        />
                        {template && (
                            <CheckboxField<DocumentTypeInput>
                                name="remove_template"
                                label={t('Berkas.templateRemove')}
                            />
                        )}
                        <InputField<DocumentTypeInput>
                            name="template_label"
                            label={t('Berkas.templateLabelField')}
                            description={t('Berkas.templateLabelHelp')}
                            placeholder={t('Berkas.templateDefaultLabel')}
                        />
                        <Translations field="template_label" label={t('Berkas.templateLabelField')} locales={locales} />
                        <SwitchField<DocumentTypeInput>
                            name="template_enabled"
                            label={t('Berkas.templateEnabled')}
                            disabled={template !== null && removeTemplate}
                        />
                    </SettingsSection>

                    <SettingsSection
                        id="tampil"
                        title={t('Berkas.sectionShow')}
                        description={t('Berkas.sectionShowHelp')}
                    >
                        <SwitchField<DocumentTypeInput> name="is_required" label={t('Berkas.fieldRequired')} />
                        <SwitchField<DocumentTypeInput>
                            name="is_active"
                            label={t('Berkas.fieldActive')}
                            description={t('Berkas.fieldActiveHelp')}
                        />
                    </SettingsSection>
                </SettingsSections>

                <div className="flex flex-col-reverse gap-3 sm:flex-row">
                    <Button variant="outline" asChild>
                        <Link href={links.cancel}>{t('App.cancel')}</Link>
                    </Button>
                    <SubmitButton>
                        <Icon name="floppy-disk" />
                        {t('Berkas.saveType')}
                    </SubmitButton>
                </div>
            </SpmbForm>

            {!isNew && links.delete && (
                <SettingsSections className="mt-10 border-t pt-8">
                    <SettingsSection title={t('Berkas.deleteHeading')} description={t('Berkas.deleteHelp')}>
                        <div>
                            <Button type="button" variant="destructive" onClick={remove}>
                                <Icon name="delete-02" />
                                {t('Berkas.deleteType')}
                            </Button>
                        </div>
                    </SettingsSection>
                </SettingsSections>
            )}
            {dialog}
        </>
    );
}

JenisBerkas.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
