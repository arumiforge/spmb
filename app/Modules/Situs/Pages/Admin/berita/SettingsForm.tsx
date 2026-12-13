import { InputField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { newsSettingsSchema, type NewsLimits, type NewsSettingsInput } from './schema';

/** "Tampilan" of the news ticker: on or off and how long each item shows. */
export function SettingsForm({
    settings,
    limits,
    action,
}: {
    settings: NewsSettingsInput;
    limits: NewsLimits;
    action: string;
}) {
    const t = useT();
    const form = useSpmbForm({ schema: newsSettingsSchema(t, limits), defaultValues: settings });

    return (
        <SpmbForm form={form} action={action} className="grid gap-5 md:grid-cols-2 md:items-start">
            <SwitchField<NewsSettingsInput>
                name="enabled"
                label={t('Situs.newsEnabled')}
                description={t('Situs.newsEnabledHelp')}
            />
            <InputField<NewsSettingsInput>
                name="interval"
                label={t('Situs.newsInterval')}
                description={t('Situs.newsIntervalHelp')}
                inputMode="numeric"
                required
            />
            <div className="flex md:col-span-2 md:justify-end">
                <SubmitButton className="w-full sm:w-auto">
                    <Icon name="floppy-disk" />
                    {t('Situs.newsSettingsSave')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
