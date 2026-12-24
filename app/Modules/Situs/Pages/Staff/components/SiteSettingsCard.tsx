import type { ReactNode } from 'react';
import { z } from 'zod';

import { SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { useT } from '@/lib/i18n';
import { SettingField } from '@modules/Pengaturan/components';
import type { SettingFieldMeta } from '@modules/Pengaturan/components/types';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';

const schema = z.looseObject({});

export interface SiteSettings {
    fields: SettingFieldMeta[];
    values: Record<string, unknown>;
}

/** The few settings of a website page (switch and the like) beside its list, with their own save button. */
export function SiteSettingsCard({
    id,
    title,
    settings,
    action,
    texts,
}: {
    id: string;
    title: string;
    settings: SiteSettings;
    /** PUT address. */
    action: string;
    /** Label and help per field name; the catalogue label is used when left out. */
    texts: Record<string, { label: string; description?: ReactNode }>;
}) {
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: settings.values });

    return (
        <ListCard id={id} title={title} icon="setting-01">
            <SpmbForm
                form={form}
                action={action}
                method="put"
                visitOptions={{ preserveScroll: true }}
                className="grid gap-5"
            >
                {settings.fields.map((field) => (
                    <SettingField key={field.name} field={field} {...texts[field.name]} />
                ))}
                <SubmitButton className="justify-self-end">{t('Pengaturan.save')}</SubmitButton>
            </SpmbForm>
        </ListCard>
    );
}
