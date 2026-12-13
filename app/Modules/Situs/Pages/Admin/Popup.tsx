import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import {
    CheckboxField,
    FileField,
    InputField,
    SelectField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { TranslationFields } from './components/TranslationFields';
import { popupPayload, popupSchema, popupValues, type PopupInput } from './popup/schema';
import type { PopupProps } from './types';

const IMAGE_ACCEPT = ['.jpg', '.jpeg', '.png', '.webp'];
const ATTACHMENT_ACCEPT = ['.pdf', '.doc', '.docx', '.xls', '.xlsx'];

const stateNotice = {
    live: { tone: 'success', key: 'Situs.popupStateLive' },
    waiting: { tone: 'warning', key: 'Situs.popupStateWaiting' },
    off: { tone: 'info', key: 'Situs.popupStateOff' },
} as const;

/**
 * Website → Popup beranda (situs.kelola): the announcement on the home page. One form in three parts (content,
 * extras, schedule); the image and attachment go with it as files. Every save counts as a new version, so
 * "sekali saja" shows the popup again.
 */
export default function Popup() {
    const { values, state, image, attachment, frequencies, locales, limits, links } = usePage<PopupProps>().props;
    const t = useT();
    const form = useSpmbForm({
        schema: popupSchema(t, limits, locales),
        defaultValues: popupValues(values, locales),
    });

    const rail = [
        { id: 'isi', label: t('Situs.popupContentTitle') },
        { id: 'tambahan', label: t('Situs.popupExtrasTitle') },
        { id: 'jadwal', label: t('Situs.popupScheduleTitle') },
    ];

    return (
        <div className="flex flex-col gap-6">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <Notice tone={stateNotice[state].tone} className="flex-1">
                    {t(stateNotice[state].key)} {t('Situs.popupPreviewHelp')}
                </Notice>
                <Button variant="outline" asChild className="shrink-0">
                    <a href={links.preview} target="_blank" rel="noopener">
                        <Icon name="eye" />
                        {t('Situs.popupPreviewLink')}
                        <span className="sr-only">{t('Situs.opensNewTab')}</span>
                    </a>
                </Button>
            </div>

            <SpmbForm
                form={form}
                action={links.action}
                transform={popupPayload}
                visitOptions={{ forceFormData: true }}
                className="flex flex-col gap-6"
            >
                <SettingsSections rail={rail}>
                    <SettingsSection id="isi" title={t('Situs.popupContentTitle')}>
                        <SwitchField<PopupInput> name="enabled" label={t('Situs.popupEnabled')} />
                        <InputField<PopupInput>
                            name="title"
                            label={t('Situs.popupFieldTitle')}
                            description={t('Situs.popupFieldTitleHelp')}
                        />
                        <TextareaField<PopupInput>
                            name="text"
                            label={t('Situs.popupFieldText')}
                            description={t('Situs.popupFieldTextHelp')}
                            rows={7}
                        />
                        <TranslationFields
                            locales={locales}
                            fields={[
                                { name: 'title', label: t('Situs.popupFieldTitle') },
                                { name: 'text', label: t('Situs.popupFieldText'), multiline: true, rows: 5 },
                                { name: 'buttonLabel', label: t('Situs.popupFieldButtonLabel') },
                            ]}
                        />
                    </SettingsSection>

                    <SettingsSection id="tambahan" title={t('Situs.popupExtrasTitle')}>
                        {image && (
                            <div className="flex flex-wrap items-end gap-4">
                                <img
                                    src={image}
                                    alt={t('Situs.popupImageCurrent')}
                                    className="h-24 w-auto max-w-48 rounded-md border object-contain"
                                />
                                <CheckboxField<PopupInput> name="remove_image" label={t('Situs.popupRemoveImage')} />
                            </div>
                        )}
                        <FileField<PopupInput>
                            name="image"
                            label={t('Situs.popupFieldImage')}
                            description={t('Situs.popupFieldImageHelp')}
                            accept={IMAGE_ACCEPT}
                            maxSize={limits.imageKb * 1024}
                        />
                        <div className="grid gap-5 md:grid-cols-2">
                            <InputField<PopupInput>
                                name="buttonLabel"
                                label={t('Situs.popupFieldButtonLabel')}
                                description={t('Situs.popupFieldButtonLabelHelp')}
                            />
                            <InputField<PopupInput>
                                name="buttonUrl"
                                label={t('Situs.popupFieldButtonUrl')}
                                description={t('Situs.linkHelp')}
                                placeholder="/daftar"
                                inputMode="url"
                                autoComplete="off"
                            />
                        </div>
                        {attachment && (
                            <div className="flex flex-col gap-3">
                                <a
                                    href={attachment.url}
                                    className="inline-flex items-center gap-1.5 text-sm font-medium break-all text-primary hover:underline"
                                >
                                    <Icon name="file-attachment" className="size-4 shrink-0" />
                                    {t('Situs.popupAttachmentCurrent', [attachment.name])}
                                </a>
                                <CheckboxField<PopupInput>
                                    name="remove_attachment"
                                    label={t('Situs.popupRemoveAttachment')}
                                />
                            </div>
                        )}
                        <FileField<PopupInput>
                            name="attachment"
                            label={t('Situs.popupFieldAttachment')}
                            description={t('Situs.popupFieldAttachmentHelp')}
                            accept={ATTACHMENT_ACCEPT}
                            maxSize={limits.attachmentKb * 1024}
                        />
                    </SettingsSection>

                    <SettingsSection id="jadwal" title={t('Situs.popupScheduleTitle')}>
                        <div className="grid gap-5 md:grid-cols-2">
                            <InputField<PopupInput>
                                name="startsOn"
                                type="date"
                                label={t('Situs.fieldStartsOn')}
                                description={t('Situs.dateHelp')}
                            />
                            <InputField<PopupInput>
                                name="endsOn"
                                type="date"
                                label={t('Situs.fieldEndsOn')}
                                description={t('Situs.dateHelp')}
                            />
                        </div>
                        <SelectField<PopupInput>
                            name="frequency"
                            label={t('Situs.popupFieldFrequency')}
                            description={t('Situs.popupFrequencyHelp')}
                            options={frequencies}
                            required
                        />
                    </SettingsSection>
                </SettingsSections>

                <div className="flex">
                    <SubmitButton className="w-full sm:w-auto">
                        <Icon name="floppy-disk" />
                        {t('Situs.popupSave')}
                    </SubmitButton>
                </div>
            </SpmbForm>
        </div>
    );
}

Popup.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
