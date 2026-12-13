import { InputField, SpmbForm, SubmitButton, SwitchField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { TranslationFields } from '../components/TranslationFields';
import type { FormValues } from '../types';
import { linkSchema, linkValues, type LinkInput, type LinkLimits } from './schema';

/** Add or edit one footer link inside the dialog of Situs/Admin/TautanFooter. */
export function LinkForm({
    values,
    locales,
    limits,
    action,
    onDone,
}: {
    values: FormValues | null;
    locales: string[];
    limits: LinkLimits;
    action: string;
    onDone: () => void;
}) {
    const t = useT();
    const form = useSpmbForm({ schema: linkSchema(t, limits, locales), defaultValues: linkValues(values, locales) });

    return (
        <SpmbForm form={form} action={action} onSuccess={onDone} className="grid gap-5">
            <InputField<LinkInput>
                name="label"
                label={t('Situs.linkFieldLabel')}
                description={t('Situs.linkFieldLabelHelp')}
                required
            />
            <TranslationFields locales={locales} fields={[{ name: 'label', label: t('Situs.linkFieldLabel') }]} />
            <InputField<LinkInput>
                name="url"
                label={t('Situs.linkFieldUrl')}
                description={t('Situs.linkHelp')}
                placeholder="/jadwal"
                inputMode="url"
                autoComplete="off"
                required
            />
            <SwitchField<LinkInput> name="active" label={t('Situs.linkFieldActive')} />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('App.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Situs.linkSave')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
