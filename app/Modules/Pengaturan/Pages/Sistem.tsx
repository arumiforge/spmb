import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import type { IconName } from '@/icons/Icon';
import type { SharedProps } from '@/types';

import { hasErrors, SaveBar, SettingField, SettingsSection } from '../components';
import type { SistemProps } from './types';

const FORM_ID = 'pengaturan-sistem';
const schema = z.looseObject({ forget: z.array(z.string()) });

const ICONS: Record<string, IconName> = {
    registration: 'security-check',
    documents: 'file-attachment',
    messages: 'whatsapp',
};

/**
 * "Pengaturan sistem" (`sistem.pengaturan`, D-224): every technical school setting, grouped as the controller
 * sends them. Secrets show only whether they are filled; `forget` lists the ones to clear.
 */
export default function Sistem() {
    const { groups, values, action } = usePage<SharedProps & SistemProps>().props;
    const form = useSpmbForm({ schema, defaultValues: { ...values, forget: [] } });
    const errors = form.formState.errors as Record<string, unknown>;

    return (
        <PageLayout
            sections={groups.map((group) => ({
                id: `bagian-${group.id}`,
                label: group.title,
                error: hasErrors(
                    errors,
                    group.fields.map((field) => field.name),
                ),
            }))}
        >
            <SpmbForm id={FORM_ID} form={form} action={action} method="put" className="flex flex-col gap-6">
                {groups.map((group) => (
                    <SettingsSection
                        key={group.id}
                        id={`bagian-${group.id}`}
                        title={group.title}
                        intro={group.description ?? undefined}
                        icon={ICONS[group.id] ?? 'setting-01'}
                        fields={group.fields.map((field) => field.name)}
                    >
                        <div className="grid gap-6 md:grid-cols-2">
                            {group.fields.map((field) => (
                                <SettingField
                                    key={field.name}
                                    field={field}
                                    className={
                                        field.type === 'boolean' || field.type === 'secret'
                                            ? 'md:col-span-2'
                                            : undefined
                                    }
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

Sistem.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
