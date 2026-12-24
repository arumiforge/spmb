import { z } from 'zod';

import { SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useT } from '@/lib/i18n';
import { SettingField } from '@modules/Pengaturan/components';

import type { VisitorSettings } from './types';

const schema = z.looseObject({});

/** The switch for the visitor counter in the footer of the public website. */
export function CounterSettings({ settings }: { settings: VisitorSettings }) {
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: settings.values });

    return (
        <Card data-testid="pengunjung-pengaturan">
            <CardHeader>
                <CardTitle className="text-base">
                    <h2>{t('AnalitikAdmin.settings.title')}</h2>
                </CardTitle>
                <CardDescription>{t('AnalitikAdmin.settings.intro')}</CardDescription>
            </CardHeader>
            <CardContent>
                <SpmbForm form={form} action={settings.action} method="put" className="flex flex-col gap-4">
                    {settings.fields.map((field) => (
                        <SettingField
                            key={field.name}
                            field={field}
                            label={t('AnalitikAdmin.settings.footer')}
                            description={t('AnalitikAdmin.settings.footerHelp')}
                        />
                    ))}
                    <div>
                        <SubmitButton>{t('AnalitikAdmin.settings.save')}</SubmitButton>
                    </div>
                </SpmbForm>
            </CardContent>
        </Card>
    );
}
