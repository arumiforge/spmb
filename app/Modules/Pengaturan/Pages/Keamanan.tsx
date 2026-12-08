import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { SettingsSection, SettingsSections } from '@/components/admin/SettingsSection';
import { SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { CheckboxListField } from './components/CheckboxListField';
import { keamananSchema, type SecurityRole } from './keamanan-form';

type KeamananProps = PageProps<{ roles: SecurityRole[]; required: string[]; action: string }>;

/** Keamanan (Super Admin): which roles must use two-step verification. */
export default function Keamanan() {
    const { roles, required, action } = usePage<KeamananProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema: keamananSchema, defaultValues: { roles: required } });

    return (
        <SpmbForm form={form} action={action} visitOptions={{ forceFormData: true }}>
            <SettingsSections>
                <SettingsSection
                    id="dua-langkah"
                    title={t('Pengaturan.requiredRoles')}
                    description={t('Pengaturan.requiredHelp')}
                >
                    <CheckboxListField
                        name="roles"
                        legend={t('Pengaturan.requiredRoles')}
                        choices={roles.map((role) => ({
                            value: role.key,
                            label: role.title,
                            description: role.description,
                            aside: t('Pengaturan.enabledCount', [role.enabled, role.total]),
                        }))}
                    />
                    <div className="flex justify-end">
                        <SubmitButton className="w-full sm:w-auto">{t('App.save')}</SubmitButton>
                    </div>
                </SettingsSection>
            </SettingsSections>
        </SpmbForm>
    );
}

Keamanan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
