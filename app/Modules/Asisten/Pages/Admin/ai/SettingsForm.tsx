import { InputField, SpmbForm, SubmitButton, SwitchField, TextareaField, useSpmbForm } from '@/components/spmb';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { AiProps, FormValues } from '../types';
import { aiSettingsSchema, aiSettingsValues, LIMIT_KEYS, type AiSettingsInput } from './schema';

const capitalise = (key: string) => key.charAt(0).toUpperCase() + key.slice(1);

/** "Jawaban AI": the AI switch, the four limits and the extra instruction for the AI. */
export function SettingsForm({
    values,
    limits,
    action,
}: {
    values: FormValues;
    limits: AiProps['limits'];
    action: string;
}) {
    const t = useT();
    const form = useSpmbForm({ schema: aiSettingsSchema(t, limits), defaultValues: aiSettingsValues(values) });

    return (
        <SpmbForm form={form} action={action} className="grid gap-5 md:grid-cols-2 md:items-start">
            <SwitchField<AiSettingsInput>
                name="aiEnabled"
                label={t('Asisten.fieldAiEnabled')}
                description={t('Asisten.fieldAiEnabledHelp')}
                className="md:col-span-2"
            />
            {LIMIT_KEYS.map((key) => (
                <InputField<AiSettingsInput>
                    key={key}
                    name={key}
                    label={t(`Asisten.field${capitalise(key)}`)}
                    description={t(`Asisten.field${capitalise(key)}Help`)}
                    inputMode="numeric"
                    required
                />
            ))}
            <TextareaField<AiSettingsInput>
                name="extraInstructions"
                label={t('Asisten.fieldExtraInstructions')}
                description={t('Asisten.fieldExtraInstructionsHelp')}
                rows={4}
                className="md:col-span-2"
            />
            <div className="flex md:col-span-2 md:justify-end">
                <SubmitButton className="w-full sm:w-auto">
                    <Icon name="floppy-disk" />
                    {t('Asisten.save')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
