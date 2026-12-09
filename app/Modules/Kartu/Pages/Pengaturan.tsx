import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import { InputField, RadioGroupField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { cardSettingsSchema, type CardLimits } from './settings-schema';

export type KartuPengaturanProps = PageProps<{
    values: { availableWhen: string; headerText: string; footerNote: string };
    options: string[];
    limits: CardLimits;
    action: string;
}>;

const optionKeys: Record<string, [string, string]> = {
    immediately: ['Kartu.availableImmediately', 'Kartu.availableImmediatelyHelp'],
    verified: ['Kartu.availableVerified', 'Kartu.availableVerifiedHelp'],
};

/** Pengaturan → Kartu Pendaftaran: when applicants may download the card (D-035) and the card's texts. */
export default function Pengaturan() {
    const { values, options, limits, action } = usePage<KartuPengaturanProps>().props;
    const t = useT();
    const form = useSpmbForm({
        schema: cardSettingsSchema(t, limits),
        defaultValues: values as never,
    });

    return (
        <SpmbForm form={form} action={action} visitOptions={{ forceFormData: true }} className="flex flex-col gap-6">
            <SettingsSections
                rail={[
                    { id: 'unduh-kartu', label: t('Kartu.sectionAvailability') },
                    { id: 'tulisan-kartu', label: t('Kartu.sectionText') },
                ]}
            >
                <SettingsSection
                    id="unduh-kartu"
                    title={t('Kartu.sectionAvailability')}
                    description={t('Kartu.sectionAvailabilityHelp')}
                >
                    <RadioGroupField
                        name="availableWhen"
                        label={t('Kartu.availableWhen')}
                        description={t('Kartu.availableWhenHelp')}
                        required
                        options={options.map((option) => ({
                            value: option,
                            label: t(optionKeys[option]?.[0] ?? option),
                            description: optionKeys[option] ? t(optionKeys[option][1]) : undefined,
                        }))}
                    />
                </SettingsSection>
                <SettingsSection
                    id="tulisan-kartu"
                    title={t('Kartu.sectionText')}
                    description={t('Kartu.sectionTextHelp')}
                >
                    <InputField
                        name="headerText"
                        label={t('Kartu.headerText')}
                        description={t('Kartu.headerTextHelp')}
                        required
                    />
                    <InputField
                        name="footerNote"
                        label={t('Kartu.footerNote')}
                        description={t('Kartu.footerNoteHelp')}
                    />
                    <p className="flex items-start gap-2 text-sm text-muted-foreground">
                        <Icon name="information-circle" className="mt-0.5 size-4 shrink-0" />
                        {t('Kartu.preview')}
                    </p>
                </SettingsSection>
            </SettingsSections>
            <div>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Kartu.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

Pengaturan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
