import { useWatch } from 'react-hook-form';

import { InputField, RadioGroupField, SpmbForm, SubmitButton, TextareaField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { TranslationFields } from '../components/TranslationFields';
import type { ChoiceLimits, FormValues } from '../types';
import { choiceSchema, choiceValues, type ChoiceInput } from './schema';

/** Add or edit one quick choice inside the dialog of Asisten/Admin/Pengaturan; fields follow the chosen kind. */
export function ChoiceForm({
    values,
    locales,
    limits,
    action,
    onDone,
}: {
    values: FormValues | null;
    locales: string[];
    limits: ChoiceLimits;
    action: string;
    onDone: () => void;
}) {
    const t = useT();
    const form = useSpmbForm({
        schema: choiceSchema(t, limits, locales),
        defaultValues: choiceValues(values, locales),
    });
    const kind = useWatch({ control: form.control, name: 'kind' });

    return (
        <SpmbForm form={form} action={action} onSuccess={onDone} className="grid gap-5">
            <InputField<ChoiceInput>
                name="label"
                label={t('Asisten.fieldLabel')}
                description={t('Asisten.fieldLabelHelp')}
                required
            />
            <RadioGroupField<ChoiceInput>
                name="kind"
                label={t('Asisten.fieldKind')}
                required
                options={[
                    { value: 'link', label: t('Asisten.kindLink'), description: t('Asisten.kindLinkHelp') },
                    { value: 'answer', label: t('Asisten.kindAnswer'), description: t('Asisten.kindAnswerHelp') },
                    {
                        value: 'whatsapp',
                        label: t('Asisten.kindWhatsapp'),
                        description: t('Asisten.kindWhatsappHelp'),
                    },
                ]}
            />
            {kind === 'link' && (
                <InputField<ChoiceInput>
                    name="url"
                    label={t('Asisten.fieldUrl')}
                    description={t('Asisten.fieldUrlHelp')}
                    placeholder="/persyaratan"
                    inputMode="url"
                    autoComplete="off"
                    required
                />
            )}
            {kind === 'answer' && (
                <TextareaField<ChoiceInput>
                    name="answer"
                    label={t('Asisten.fieldAnswer')}
                    description={t('Asisten.fieldAnswerHelp')}
                    rows={6}
                    required
                />
            )}
            <TranslationFields
                locales={locales}
                fields={[
                    { name: 'label', label: t('Asisten.fieldLabel') },
                    ...(kind === 'answer'
                        ? [{ name: 'answer', label: t('Asisten.fieldAnswer'), multiline: true, rows: 4 }]
                        : []),
                ]}
            />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('App.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Asisten.choiceSave')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
