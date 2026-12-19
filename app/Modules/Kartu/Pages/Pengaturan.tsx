import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { hasErrors, SaveBar, SettingField, SettingsSection } from '@modules/Pengaturan/components';
import type { SettingFieldMeta } from '@modules/Pengaturan/components/types';

const FORM_ID = 'pengaturan-kartu';
const schema = z.looseObject({});

const CARD_FIELDS = ['available_when', 'note'];
const STATUS_FIELDS = ['corrections_enabled', 'uploads_enabled'];

export interface KartuPengaturanProps {
    title: string;
    description: string;
    breadcrumbs: { label: string; url?: string }[];
    fields: SettingFieldMeta[];
    values: Record<string, unknown>;
    action: string;
}

/**
 * "Kartu dan halaman status" (`pengaturan.pendaftaran`, D-246, D-247): when applicants may download their card, the
 * note printed on it, and what the applicant's status page lets them do.
 */
export default function Pengaturan() {
    const { fields, values, action } = usePage<SharedProps & KartuPengaturanProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const errors = form.formState.errors as Record<string, unknown>;
    const pick = (names: string[]) => fields.filter((field) => names.includes(field.name));
    const sections = [
        { id: 'bagian-kartu', title: t.or('Kartu.settings.cardSection', 'Kartu pendaftaran'), names: CARD_FIELDS },
        { id: 'bagian-status', title: t.or('Kartu.settings.statusSection', 'Halaman status'), names: STATUS_FIELDS },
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
                        icon={section.id === 'bagian-kartu' ? 'student-card' : 'task-done-02'}
                        fields={section.names}
                    >
                        <div className="grid gap-6">
                            {pick(section.names).map((field) => (
                                <SettingField key={field.name} field={field} />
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
