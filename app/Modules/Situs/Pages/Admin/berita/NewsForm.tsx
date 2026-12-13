import { InputField, SpmbForm, SubmitButton, SwitchField, TextareaField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { TranslationFields } from '../components/TranslationFields';
import type { FormValues } from '../types';
import { newsSchema, newsValues, type NewsInput, type NewsLimits } from './schema';

/** Add or edit one news item inside the dialog of Situs/Admin/BeritaSingkat. */
export function NewsForm({
    values,
    locales,
    limits,
    action,
    onDone,
}: {
    values: FormValues | null;
    locales: string[];
    limits: NewsLimits;
    action: string;
    onDone: () => void;
}) {
    const t = useT();
    const form = useSpmbForm({ schema: newsSchema(t, limits, locales), defaultValues: newsValues(values, locales) });

    return (
        <SpmbForm form={form} action={action} onSuccess={onDone} className="grid gap-5">
            <TextareaField<NewsInput>
                name="text"
                label={t('Situs.newsFieldText')}
                description={t('Situs.newsFieldTextHelp')}
                required
                rows={2}
            />
            <TranslationFields
                locales={locales}
                fields={[{ name: 'text', label: t('Situs.newsFieldText'), multiline: true, rows: 2 }]}
            />
            <InputField<NewsInput>
                name="url"
                label={t('Situs.newsFieldUrl')}
                description={t('Situs.linkHelp')}
                placeholder="/jadwal"
                inputMode="url"
                autoComplete="off"
            />
            <div className="grid gap-5 sm:grid-cols-2">
                <InputField<NewsInput>
                    name="starts_on"
                    type="date"
                    label={t('Situs.fieldStartsOn')}
                    description={t('Situs.dateHelp')}
                />
                <InputField<NewsInput>
                    name="ends_on"
                    type="date"
                    label={t('Situs.fieldEndsOn')}
                    description={t('Situs.dateHelp')}
                />
            </div>
            <SwitchField<NewsInput> name="is_active" label={t('Situs.newsFieldActive')} />
            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Button type="button" variant="outline" onClick={onDone}>
                    {t('App.cancel')}
                </Button>
                <SubmitButton>
                    <Icon name="floppy-disk" />
                    {t('Situs.newsSave')}
                </SubmitButton>
            </div>
        </SpmbForm>
    );
}
