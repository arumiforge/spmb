import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { InputField, PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { fieldOf, hasErrors, ImageField, SaveBar, SettingField, SettingsSection } from '../components';
import type { SekolahProps } from './types';

const FORM_ID = 'pengaturan-sekolah';

/** Rules live on the server (settings catalogue); the client only shapes the values. */
const schema = z.looseObject({});

const SECTIONS = {
    main: ['name', 'short_name', 'npsn', 'region_code'],
    contact: ['address', 'phone', 'whatsapp', 'email', 'map_embed'],
    social: ['social'],
    motto: ['motto'],
    parent: ['parent_organization_name'],
    mail: ['mail_sender_name', 'mail_reply_to'],
} as const;

/**
 * "Identitas sekolah" (`pengaturan.sekolah`, D-224): name, numbers, address, contacts, social media, motto,
 * parent organisation and outgoing email. Validation comes from the settings catalogue on the server.
 */
export default function Sekolah() {
    const { fields, values, socialNetworks, languages, parentLogo, action } = usePage<SharedProps & SekolahProps>()
        .props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const errors = form.formState.errors as Record<string, unknown>;
    const field = (name: string) => fieldOf(fields, name);
    const sectionIds = Object.keys(SECTIONS) as (keyof typeof SECTIONS)[];

    return (
        <PageLayout
            sections={sectionIds.map((id) => ({
                id: `bagian-${id}`,
                label: t(`PengaturanSekolah.identity.sections.${id}`),
                error: hasErrors(errors, [...SECTIONS[id]]),
            }))}
            save={{ form: FORM_ID, label: t('Pengaturan.save'), processing: form.formState.isSubmitting }}
        >
            <SpmbForm id={FORM_ID} form={form} action={action} method="put" className="flex flex-col gap-6">
                <SettingsSection
                    id="bagian-main"
                    title={t('PengaturanSekolah.identity.sections.main')}
                    intro={t('PengaturanSekolah.identity.sections.mainHelp')}
                    icon="school"
                    fields={[...SECTIONS.main]}
                >
                    <SettingField field={field('name')} required />
                    <div className="grid gap-6 md:grid-cols-2">
                        <SettingField field={field('short_name')} />
                        <SettingField field={field('npsn')} />
                    </div>
                    <SettingField field={field('region_code')} />
                </SettingsSection>

                <SettingsSection
                    id="bagian-contact"
                    title={t('PengaturanSekolah.identity.sections.contact')}
                    intro={t('PengaturanSekolah.identity.sections.contactHelp')}
                    icon="location-01"
                    fields={[...SECTIONS.contact]}
                >
                    <SettingField field={field('address')} />
                    <div className="grid gap-6 md:grid-cols-2">
                        <SettingField field={field('phone')} />
                        <SettingField field={field('whatsapp')} />
                    </div>
                    <SettingField field={field('email')} />
                    <SettingField field={field('map_embed')} description={t('PengaturanSekolah.identity.mapHelp')} />
                </SettingsSection>

                <SettingsSection
                    id="bagian-social"
                    title={t('PengaturanSekolah.identity.sections.social')}
                    intro={t('PengaturanSekolah.identity.sections.socialHelp')}
                    icon="share-01"
                    fields={[...SECTIONS.social]}
                >
                    <div className="grid gap-6 md:grid-cols-2">
                        {socialNetworks.map((network) => (
                            <InputField
                                key={network}
                                name={`social.${network}`}
                                label={t(`PengaturanSekolah.identity.networks.${network}`)}
                                type="url"
                                inputMode="url"
                                placeholder="https://"
                            />
                        ))}
                    </div>
                </SettingsSection>

                <SettingsSection
                    id="bagian-motto"
                    title={t('PengaturanSekolah.identity.sections.motto')}
                    intro={t('PengaturanSekolah.identity.sections.mottoHelp')}
                    icon="quote-up"
                    fields={[...SECTIONS.motto]}
                >
                    <SettingField field={field('motto')} locales={languages} />
                </SettingsSection>

                <SettingsSection
                    id="bagian-parent"
                    title={t('PengaturanSekolah.identity.sections.parent')}
                    intro={t('PengaturanSekolah.identity.sections.parentHelp')}
                    icon="hierarchy-square-01"
                    fields={[...SECTIONS.parent]}
                >
                    <SettingField field={field('parent_organization_name')} />
                    <ImageField
                        label={parentLogo.label}
                        url={parentLogo.url}
                        uploadUrl={parentLogo.uploadUrl}
                        removeUrl={parentLogo.removeUrl}
                        maxKb={parentLogo.maxKb}
                    />
                </SettingsSection>

                <SettingsSection
                    id="bagian-mail"
                    title={t('PengaturanSekolah.identity.sections.mail')}
                    intro={t('PengaturanSekolah.identity.sections.mailHelp')}
                    icon="mail-01"
                    fields={[...SECTIONS.mail]}
                >
                    <div className="grid gap-6 md:grid-cols-2">
                        <SettingField field={field('mail_sender_name')} />
                        <SettingField field={field('mail_reply_to')} />
                    </div>
                </SettingsSection>

                <SaveBar />
            </SpmbForm>
        </PageLayout>
    );
}

Sekolah.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
