import { usePage } from '@inertiajs/react';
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

import { announcementSchema, EVERY_WAVE, toPost } from './pengumuman/form-schema';
import { TranslationFold } from './pengumuman/TranslationFold';
import type { PengumumanFormProps } from './pengumuman/types';

/**
 * Write or edit an announcement (/admin/pengumuman/tambah, /admin/pengumuman/<id>/ubah, pengumuman.kelola): kind,
 * optional wave, title and body in Indonesian (required), English and Arabic in a fold, and a proposed publish
 * time (the approver sets the real one). Editing an approved or published announcement says first that saving
 * sends it back to draft. A result announcement points to Hasil Seleksi for its audience and results.
 */
export default function PengumumanForm() {
    const { editing, values, waves, locales, timezone, limits, links } = usePage<PengumumanFormProps>().props;
    const t = useT();

    const form = useSpmbForm({
        schema: announcementSchema(t, limits),
        defaultValues: { ...values, wave_id: values.wave_id === '' ? EVERY_WAVE : values.wave_id },
    });
    const kind = form.watch('kind');
    const approved = editing !== null && editing.state !== 'draft';
    const translated = locales.some(
        (locale) => (values[`title_${locale}`] ?? '') !== '' || (values[`body_${locale}`] ?? '') !== '',
    );

    return (
        <Card>
            <CardContent>
                <SpmbForm form={form} action={links.action} transform={toPost} className="grid gap-6">
                    {approved && (
                        <Notice tone="warning">
                            <span data-testid="back-to-draft">{t('Pengumuman.backToDraftNotice')}</span>
                        </Notice>
                    )}

                    <RadioGroupField
                        name="kind"
                        label={t('Pengumuman.fieldKind')}
                        required
                        orientation="row"
                        options={[
                            {
                                value: 'general',
                                label: t('Pengumuman.kind.general'),
                                description: t('Pengumuman.kindGeneralHelp'),
                            },
                            {
                                value: 'result',
                                label: t('Pengumuman.kind.result'),
                                description: t('Pengumuman.kindResultHelp'),
                            },
                        ]}
                    />

                    {kind === 'result' && (
                        <Notice tone="info">
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <span>{t('Pengumuman.resultNotice')}</span>
                                <Button asChild size="sm" variant="outline" className="self-start">
                                    <a href={links.hasilSeleksi}>{t('Pengumuman.resultLink')}</a>
                                </Button>
                            </div>
                        </Notice>
                    )}

                    <div className="grid gap-5 lg:grid-cols-2">
                        <SelectField
                            name="wave_id"
                            label={t('Pengumuman.fieldWave')}
                            description={t('Pengumuman.waveHelp')}
                            options={[{ value: EVERY_WAVE, label: t('Pengumuman.everyWave') }, ...waves]}
                        />
                        <InputField
                            name="publish_at"
                            type="datetime-local"
                            label={t('Pengumuman.fieldPublishAt')}
                            description={t('Pengumuman.publishAtHelp', [timezone])}
                        />
                    </div>

                    <InputField
                        name="title"
                        label={t('Pengumuman.fieldTitle')}
                        description={t('Pengumuman.titleHelp')}
                        required
                    />
                    <TextareaField
                        name="body"
                        label={t('Pengumuman.fieldBody')}
                        description={t('Pengumuman.bodyHelp')}
                        rows={10}
                        required
                    />

                    <TranslationFold locales={locales} open={translated} />

                    <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button asChild variant="outline">
                            <a href={links.cancel}>{t('Pengumuman.cancel')}</a>
                        </Button>
                        <SubmitButton>
                            <Icon name="floppy-disk" />
                            {editing === null ? t('Pengumuman.saveDraft') : t('Pengumuman.saveChanges')}
                        </SubmitButton>
                    </div>
                </SpmbForm>
            </CardContent>
        </Card>
    );
}

PengumumanForm.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
