import { InputField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { FormValues } from '../types';
import { providerSchema, providerValues, type ProviderInput } from './schema';

/**
 * Add or edit one AI connection inside the dialog of Asisten/Admin/Ai. The API key field always starts empty:
 * the saved key never comes back to the browser, and leaving the field empty keeps it.
 */
export function ProviderForm({
    values,
    isNew,
    keySaved,
    action,
    onDone,
}: {
    values: FormValues;
    isNew: boolean;
    keySaved: boolean;
    action: string;
    onDone: () => void;
}) {
    const t = useT();
    const form = useSpmbForm({ schema: providerSchema(t, isNew), defaultValues: providerValues(values) });

    return (
        <SpmbForm form={form} action={action} onSuccess={onDone} className="grid gap-5 sm:grid-cols-2">
            <InputField<ProviderInput>
                name="name"
                label={t('Asisten.fieldName')}
                description={t('Asisten.fieldNameHelp')}
                required
                className="sm:col-span-2"
            />
            <InputField<ProviderInput>
                name="base_url"
                label={t('Asisten.fieldBaseUrl')}
                description={t('Asisten.fieldBaseUrlHelp')}
                inputMode="url"
                autoComplete="off"
                required
                className="sm:col-span-2"
            />
            <InputField<ProviderInput>
                name="model"
                label={t('Asisten.fieldModel')}
                description={t('Asisten.fieldModelHelp')}
                autoComplete="off"
                required
                className="sm:col-span-2"
            />
            <InputField<ProviderInput>
                name="api_key"
                type="password"
                label={t('Asisten.fieldApiKey')}
                description={t(isNew || !keySaved ? 'Asisten.fieldApiKeyHelpNew' : 'Asisten.fieldApiKeyHelpKeep')}
                autoComplete="off"
                required={isNew}
                className="sm:col-span-2"
            />
            <InputField<ProviderInput>
                name="timeout_seconds"
                label={t('Asisten.fieldTimeout')}
                description={t('Asisten.fieldTimeoutHelp')}
                inputMode="numeric"
                required
            />
            <InputField<ProviderInput>
                name="max_tokens"
                label={t('Asisten.fieldMaxTokens')}
                description={t('Asisten.fieldMaxTokensHelp')}
                inputMode="numeric"
                required
            />
            <InputField<ProviderInput>
                name="temperature"
                label={t('Asisten.fieldTemperature')}
                description={t('Asisten.fieldTemperatureHelp')}
                inputMode="decimal"
                required
            />
            <SwitchField<ProviderInput> name="is_active" label={t('Asisten.fieldActive')} className="sm:self-center" />
            <div className="flex flex-col-reverse gap-2 sm:col-span-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('App.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Asisten.providerSave')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
