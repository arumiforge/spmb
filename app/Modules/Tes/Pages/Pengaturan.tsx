import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import type { IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { hasErrors, SaveBar, SettingField, SettingsSection } from '@modules/Pengaturan/components';
import type { SettingFieldMeta } from '@modules/Pengaturan/components/types';

const FORM_ID = 'pengaturan-tes';
const schema = z.looseObject({});

const WHO_FIELDS = ['eligible_statuses', 'require_complete_documents'];
const APPLICANT_FIELDS = ['schedule_visible', 'instructions'];

export interface TesPengaturanProps {
    title: string;
    description: string;
    breadcrumbs: { label: string; url?: string }[];
    fields: SettingFieldMeta[];
    values: Record<string, unknown>;
    action: string;
}

/**
 * "Pengaturan Tes" (`tes.atur`, D-060, D-062): which applicants are scheduled for the test, whether they see their
 * schedule on the status page and the card, and the instructions shown with it in three languages.
 */
export default function Pengaturan() {
    const { fields, values, action } = usePage<SharedProps & TesPengaturanProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const errors = form.formState.errors as Record<string, unknown>;
    const pick = (names: string[]) => fields.filter((field) => names.includes(field.name));
    const sections: { id: string; title: string; icon: IconName; names: string[] }[] = [
        { id: 'bagian-peserta', title: t('TesPengaturan.whoSection'), icon: 'user-multiple', names: WHO_FIELDS },
        {
            id: 'bagian-pendaftar',
            title: t('TesPengaturan.applicantSection'),
            icon: 'calendar-03',
            names: APPLICANT_FIELDS,
        },
    ];

    return (
        <PageLayout
            sections={sections.map((section) => ({
                id: section.id,
                label: section.title,
                error: hasErrors(errors, section.names),
            }))}
        >
            <SpmbForm id={FORM_ID} form={form} action={action} method="put" className="flex flex-col gap-6">
                {sections.map((section) => (
                    <SettingsSection
                        key={section.id}
                        id={section.id}
                        title={section.title}
                        icon={section.icon}
                        fields={section.names}
                    >
                        <div className="grid gap-6">
                            {pick(section.names).map((field) => (
                                <SettingField
                                    key={field.name}
                                    field={field}
                                    description={t(`TesPengaturan.help.${field.name}`)}
                                    required={field.name === 'eligible_statuses'}
                                />
                            ))}
                        </div>
                    </SettingsSection>
                ))}

                <SaveBar />
            </SpmbForm>
        </PageLayout>
    );
}

Pengaturan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
