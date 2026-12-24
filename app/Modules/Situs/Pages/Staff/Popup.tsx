import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { popup } from '@/routes/situs-admin';
import * as image from '@/routes/situs-admin/popup/image';
import type { SharedProps } from '@/types';
import {
    fieldOf,
    hasErrors,
    ImageField,
    SaveBar,
    SettingField,
    SettingsSection,
    TranslationFields,
} from '@modules/Pengaturan/components';

import { OpenSiteButton } from './components/OpenSiteButton';
import type { PopupProps } from './components/types';

const schema = z.looseObject({});

const CONTENT_FIELDS = ['enabled', 'title', 'body'];
const BUTTON_FIELDS = ['link_url', 'button_label'];
const TIME_FIELDS = ['starts_at', 'ends_at', 'frequency'];

/**
 * "Popup" (`situs.kelola`, D-072, D-264): the announcement box of the public home page. The picture is saved as soon
 * as it is uploaded; the preview button opens the home page with the popup as last saved.
 */
export default function Popup() {
    const { fields, values, image: picture, previewUrl } = usePage<SharedProps & PopupProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const errors = form.formState.errors as Record<string, unknown>;
    const field = (name: string) => fieldOf(fields, name);
    const sections = [
        { id: 'isi-popup', label: t('SitusAdmin.popup.contentTitle'), names: CONTENT_FIELDS },
        { id: 'gambar-popup', label: t('SitusAdmin.popup.imageTitle'), names: [] },
        { id: 'tombol-popup', label: t('SitusAdmin.popup.buttonTitle'), names: BUTTON_FIELDS },
        { id: 'waktu-popup', label: t('SitusAdmin.popup.timeTitle'), names: TIME_FIELDS },
    ];

    return (
        <PageLayout sections={sections.map(({ id, label, names }) => ({ id, label, error: hasErrors(errors, names) }))}>
            <SpmbForm form={form} action={popup.url()} method="put" className="flex flex-col gap-6">
                <div className="flex flex-col gap-3 rounded-lg border bg-card p-4 sm:flex-row sm:items-center">
                    <p className="flex-1 text-sm text-muted-foreground">{t('SitusAdmin.popup.previewHelp')}</p>
                    <OpenSiteButton href={previewUrl} label={t('SitusAdmin.popup.preview')} icon="view" />
                </div>

                <SettingsSection
                    id="isi-popup"
                    title={t('SitusAdmin.popup.contentTitle')}
                    icon="megaphone-01"
                    fields={CONTENT_FIELDS}
                >
                    <div className="grid gap-6">
                        <SettingField field={field('enabled')} label={t('SitusAdmin.popup.enabled')} />
                        <TranslationFields name="title" label={t('SitusAdmin.popup.titleLabel')} />
                        <TranslationFields
                            name="body"
                            label={t('SitusAdmin.popup.bodyLabel')}
                            description={t('SitusAdmin.popup.bodyHelp')}
                            multiline
                        />
                    </div>
                </SettingsSection>

                <SettingsSection id="gambar-popup" title={t('SitusAdmin.popup.imageTitle')} icon="image-01" fields={[]}>
                    <ImageField
                        label={t('SitusAdmin.popup.imageLabel')}
                        description={t('SitusAdmin.popup.imageHelp')}
                        url={picture.url}
                        uploadUrl={image.store.url()}
                        removeUrl={image.destroy.url()}
                        maxKb={picture.maxKb}
                        shape="wide"
                    />
                </SettingsSection>

                <SettingsSection
                    id="tombol-popup"
                    title={t('SitusAdmin.popup.buttonTitle')}
                    icon="link-01"
                    fields={BUTTON_FIELDS}
                >
                    <div className="grid gap-6">
                        <SettingField
                            field={field('link_url')}
                            label={t('SitusAdmin.popup.link')}
                            description={t('SitusAdmin.linkHelp')}
                        />
                        <SettingField
                            field={field('button_label')}
                            label={t('SitusAdmin.popup.buttonLabel')}
                            description={t('SitusAdmin.popup.buttonHelp')}
                        />
                    </div>
                </SettingsSection>

                <SettingsSection
                    id="waktu-popup"
                    title={t('SitusAdmin.popup.timeTitle')}
                    icon="calendar-03"
                    fields={TIME_FIELDS}
                >
                    <div className="grid gap-6">
                        <div className="grid gap-2">
                            <div className="grid items-start gap-6 sm:grid-cols-2">
                                <SettingField field={field('starts_at')} label={t('SitusAdmin.popup.startsAt')} />
                                <SettingField field={field('ends_at')} label={t('SitusAdmin.popup.endsAt')} />
                            </div>
                            <p className="text-sm text-muted-foreground">{t('SitusAdmin.popup.timeHelp')}</p>
                        </div>
                        <SettingField field={field('frequency')} label={t('SitusAdmin.popup.frequency')} />
                    </div>
                </SettingsSection>

                <SaveBar label={t('SitusAdmin.popup.save')} />
            </SpmbForm>
        </PageLayout>
    );
}

Popup.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
