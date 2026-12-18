import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { PageLayout, SpmbForm, useSpmbForm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { hasErrors, SaveBar, SettingField, SettingsSection } from '../components';
import type { PdfProps } from './types';

const FORM_ID = 'pengaturan-pdf';
const schema = z.looseObject({});

/**
 * "Pembuatan PDF" (`sistem.pengaturan`, D-224): the engine per document and the backup engines, offered only
 * within the school's plan (`plan.pdf_engines`).
 */
export default function Pdf() {
    const { fields, values, engines, action } = usePage<SharedProps & PdfProps>().props;
    const t = useT();
    const form = useSpmbForm({ schema, defaultValues: values });
    const errors = form.formState.errors as Record<string, unknown>;
    const documents = fields.filter((field) => field.name !== 'fallback');
    const fallback = fields.find((field) => field.name === 'fallback');

    return (
        <PageLayout
            sections={[
                { id: 'bagian-mesin', label: t('PengaturanSistem.pdf.sections.engines') },
                {
                    id: 'bagian-dokumen',
                    label: t('PengaturanSistem.pdf.sections.documents'),
                    error: hasErrors(
                        errors,
                        documents.map((field) => field.name),
                    ),
                },
                {
                    id: 'bagian-cadangan',
                    label: t('PengaturanSistem.pdf.sections.fallback'),
                    error: hasErrors(errors, ['fallback']),
                },
            ]}
        >
            <SettingsSection id="bagian-mesin" title={t('PengaturanSistem.pdf.sections.engines')} icon="printer">
                <ul className="grid gap-3 md:grid-cols-3">
                    {engines.map((engine) => (
                        <li key={engine.value} className="grid content-start gap-1 rounded-lg border p-3">
                            <span className="flex flex-wrap items-center gap-2 font-medium">
                                {engine.label}
                                {!engine.allowed && (
                                    <Badge variant="outline">{t('PengaturanSistem.pdf.notInPlan')}</Badge>
                                )}
                            </span>
                            <span className="text-sm text-muted-foreground">{engine.hint}</span>
                        </li>
                    ))}
                </ul>
            </SettingsSection>

            <SpmbForm id={FORM_ID} form={form} action={action} method="put" className="flex flex-col gap-6">
                <SettingsSection
                    id="bagian-dokumen"
                    title={t('PengaturanSistem.pdf.sections.documents')}
                    intro={t('PengaturanSistem.pdf.sections.documentsHelp')}
                    icon="file-01"
                    fields={documents.map((field) => field.name)}
                >
                    <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                        {documents.map((field) => (
                            <SettingField key={field.name} field={field} />
                        ))}
                    </div>
                </SettingsSection>

                {fallback && (
                    <SettingsSection
                        id="bagian-cadangan"
                        title={t('PengaturanSistem.pdf.sections.fallback')}
                        intro={t('PengaturanSistem.pdf.sections.fallbackHelp')}
                        icon="repeat"
                        fields={['fallback']}
                    >
                        <SettingField field={fallback} />
                    </SettingsSection>
                )}

                <SaveBar />
            </SpmbForm>
        </PageLayout>
    );
}

Pdf.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
