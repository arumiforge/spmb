import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import {
    InputField,
    RadioGroupField,
    SelectField,
    SpmbForm,
    SubmitButton,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { BodyPreview } from './BodyPreview';
import { announcementSchema, EVERY_WAVE, toPost } from './form-schema';
import { TranslationFold } from './TranslationFold';
import type { FormulirProps } from './types';

/**
 * Write or edit an announcement (pengumuman.kelola): kind, wave, proposed publish time, Indonesian text, and the
 * school's other languages in a fold. Saving a change to an approved or public one takes it off the website, so a
 * warning says that first.
 */
export default function Formulir() {
    const { values, state, kindLocked, waves, locales, timezone, limits, actions } = usePage<
        SharedProps & FormulirProps
    >().props;
    const t = useT();
    const translations = locales.filter((locale) => locale !== 'id');
    const translated = translations.some((locale) => values.title[locale] || values.body[locale]);

    const form = useSpmbForm({
        schema: announcementSchema(t, locales, limits),
        defaultValues: {
            ...values,
            wave_id: values.wave_id === '' ? EVERY_WAVE : values.wave_id,
        },
    });
    const kind = form.watch('kind');

    return (
        <Card>
            <CardContent>
                <SpmbForm form={form} action={actions.save} transform={toPost} className="grid min-w-0 gap-6">
                    {state !== null && state !== 'draft' && (
                        <Notice tone="warning">
                            <span data-testid="kembali-draf">
                                {t('Pengumuman.form.returnsToDraft')}
                                {values.kind === 'result' && <> {t('Pengumuman.form.returnsResults')}</>}
                            </span>
                        </Notice>
                    )}

                    <RadioGroupField
                        name="kind"
                        label={t('Pengumuman.form.kind')}
                        description={kindLocked ? t('Pengumuman.form.kindLocked') : undefined}
                        required
                        disabled={kindLocked}
                        options={[
                            {
                                value: 'general',
                                label: t('Pengumuman.kind.general'),
                                description: t('Pengumuman.form.kindGeneralHelp'),
                            },
                            {
                                value: 'result',
                                label: t('Pengumuman.kind.result'),
                                description: t('Pengumuman.form.kindResultHelp'),
                            },
                        ]}
                    />

                    {kind === 'result' && (
                        <Notice tone="info">
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <span>{t('Pengumuman.form.resultNotice')}</span>
                                {actions.results && (
                                    <Button asChild size="sm" variant="outline" className="self-start">
                                        <Link href={actions.results}>{t('Pengumuman.form.resultLink')}</Link>
                                    </Button>
                                )}
                            </div>
                        </Notice>
                    )}

                    <div className="grid gap-5 lg:grid-cols-2">
                        <SelectField
                            name="wave_id"
                            label={t('Pengumuman.form.wave')}
                            description={t('Pengumuman.form.waveHelp')}
                            options={[{ value: EVERY_WAVE, label: t('Pengumuman.everyWave') }, ...waves]}
                        />
                        <InputField
                            name="publish_at"
                            type="datetime-local"
                            label={t('Pengumuman.form.publishAt')}
                            description={t('Pengumuman.form.publishAtHelp', { zone: timezone })}
                        />
                    </div>

                    <InputField
                        name="title.id"
                        label={t('Pengumuman.form.title')}
                        description={t('Pengumuman.form.titleHelp')}
                        required
                    />
                    <TextareaField
                        name="body.id"
                        label={t('Pengumuman.form.body')}
                        description={t('Pengumuman.form.bodyHelp')}
                        rows={10}
                        required
                    />
                    <BodyPreview url={actions.preview} />

                    <TranslationFold locales={translations} open={translated} />

                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button asChild variant="outline" className="h-11 sm:h-9">
                            <Link href={actions.cancel}>{t('Pengumuman.cancel')}</Link>
                        </Button>
                        <SubmitButton className="h-11 sm:h-9">
                            <Icon name="floppy-disk" aria-hidden />
                            {t(state === null ? 'Pengumuman.form.saveDraft' : 'Pengumuman.form.saveChanges')}
                        </SubmitButton>
                    </div>
                </SpmbForm>
            </CardContent>
        </Card>
    );
}

Formulir.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
