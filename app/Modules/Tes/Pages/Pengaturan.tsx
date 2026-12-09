import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import { InputField, SpmbForm, SubmitButton, SwitchField, TextareaField, useSpmbForm } from '@/components/spmb';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { CheckboxGroupField } from '@modules/Berkas/Pages/components/CheckboxGroupField';
import type { PageProps } from '@/types';

import { testSettingsSchema, type TesLimits } from './settings-schema';

export type TesPengaturanProps = PageProps<{
    values: {
        scheduleVisible: boolean;
        instructions: string;
        eligibleStatuses: string[];
        requireCompleteDocuments: boolean;
        defaultDurationMinutes: string;
    };
    /** Applicant statuses that may be scheduled (cancelled left out). */
    statuses: { value: string; label: string }[];
    limits: TesLimits;
    action: string;
}>;

/**
 * Pengaturan → Tes: what applicants see (schedule, message), who is scheduled automatically (D-060) and the
 * session generator's default length. The other Tes pages stay PHP until overhaul stage 9.
 */
export default function Pengaturan() {
    const { values, statuses, limits, action } = usePage<TesPengaturanProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema: testSettingsSchema(t, limits), defaultValues: values });

    return (
        <SpmbForm form={form} action={action} visitOptions={{ forceFormData: true }} className="flex flex-col gap-6">
            <SettingsSections
                rail={[
                    { id: 'tes-peserta', label: t('TesJadwal.settingsSectionApplicant') },
                    { id: 'tes-otomatis', label: t('TesJadwal.settingsSectionAllocate') },
                    { id: 'tes-sesi', label: t('TesJadwal.settingsSectionGenerator') },
                ]}
            >
                <SettingsSection
                    id="tes-peserta"
                    title={t('TesJadwal.settingsSectionApplicant')}
                    description={t('TesJadwal.settingsSectionApplicantHelp')}
                >
                    <SwitchField
                        name="scheduleVisible"
                        label={t('TesJadwal.scheduleVisible')}
                        description={t('TesJadwal.scheduleVisibleHelp')}
                    />
                    <TextareaField
                        name="instructions"
                        label={t('TesJadwal.instructions')}
                        description={t('TesJadwal.instructionsHelp', [limits.instructions])}
                        rows={3}
                    />
                </SettingsSection>
                <SettingsSection
                    id="tes-otomatis"
                    title={t('TesJadwal.settingsSectionAllocate')}
                    description={t('TesJadwal.settingsSectionAllocateHelp')}
                >
                    <CheckboxGroupField
                        name="eligibleStatuses"
                        label={t('TesJadwal.eligibleStatuses')}
                        description={t('TesJadwal.eligibleStatusesHelp')}
                        options={statuses}
                        required
                    />
                    <SwitchField
                        name="requireCompleteDocuments"
                        label={t('TesJadwal.requireCompleteDocuments')}
                        description={t('TesJadwal.requireCompleteHelp')}
                    />
                </SettingsSection>
                <SettingsSection
                    id="tes-sesi"
                    title={t('TesJadwal.settingsSectionGenerator')}
                    description={t('TesJadwal.settingsSectionGeneratorHelp')}
                >
                    <InputField
                        name="defaultDurationMinutes"
                        label={t('TesJadwal.defaultDuration')}
                        description={t('TesJadwal.defaultDurationHelp')}
                        type="number"
                        inputMode="numeric"
                        required
                        className="md:max-w-xs"
                    />
                </SettingsSection>
            </SettingsSections>
            <div>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('TesJadwal.settingsSave')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}

Pengaturan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
