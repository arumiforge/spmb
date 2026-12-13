import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { z } from 'zod';

import { FileField, SpmbForm, SubmitButton, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

/** The report of the last upload (Modules\Referensi\Controllers\Impor::upload(), flash data). */
export interface ImportReport {
    created: number;
    updated: number;
    unchanged: number;
    failed: number;
    more: number;
    file: string;
    errors: Array<{ row: number; name: string; message: string }>;
}

export interface ImporProps extends SharedProps {
    report: ImportReport | null;
    limits: { maxBytes: number };
    links: { upload: string; template: string; schools: string };
}

/** Extensions and types the server accepts (csv, txt, xlsx). */
const IMPORT_ACCEPT = [
    '.xlsx',
    '.csv',
    '.txt',
    'text/csv',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
];

const COUNTS = ['created', 'updated', 'unchanged', 'failed'] as const;

/**
 * Impor Sekolah: upload an Excel or CSV file (FileDrop), download the example file, and read the report of the
 * last import (new, updated, unchanged and skipped rows with the reason per row).
 */
export default function Impor() {
    const { report, limits, links, locale } = usePage<ImporProps>().props;
    const t = useT();
    const numbers = new Intl.NumberFormat(locale === 'en' ? 'en-GB' : 'id-ID');
    const schema = z.object({ berkas: z.array(z.instanceof(File)).min(1, t('Referensi.importNoFile')) });
    const form = useSpmbForm({ schema, defaultValues: { berkas: [] } });

    return (
        <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div className="flex min-w-0 flex-col gap-6">
                <Card>
                    <CardContent>
                        <SpmbForm
                            form={form}
                            action={links.upload}
                            transform={(values) => ({ berkas: values.berkas[0] })}
                            onSuccess={() => form.reset({ berkas: [] })}
                            className="grid gap-5"
                        >
                            <FileField<z.input<typeof schema>>
                                name="berkas"
                                label={t('Referensi.importFile')}
                                description={t('Referensi.importFileHelp')}
                                required
                                accept={IMPORT_ACCEPT}
                                maxSize={limits.maxBytes}
                            />
                            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <Button variant="outline" asChild>
                                    <a href={links.schools}>{t('App.back')}</a>
                                </Button>
                                <SubmitButton>
                                    <Icon name="upload-04" />
                                    {t('Referensi.importSubmit')}
                                </SubmitButton>
                            </div>
                        </SpmbForm>
                    </CardContent>
                </Card>

                {report && (
                    <Card aria-labelledby="hasil-impor">
                        <CardHeader>
                            <CardTitle id="hasil-impor">{t('Referensi.importReport')}</CardTitle>
                            <CardDescription className="break-all">{report.file}</CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-col gap-6">
                            <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                {COUNTS.map((key) => (
                                    <div key={key} className="rounded-lg border p-3">
                                        <dt className="text-xs text-muted-foreground">
                                            {t(`Referensi.import${key[0]!.toUpperCase()}${key.slice(1)}`)}
                                        </dt>
                                        <dd
                                            className={
                                                key === 'failed' && report.failed > 0
                                                    ? 'mt-1 text-2xl font-semibold text-destructive tabular-nums'
                                                    : 'mt-1 text-2xl font-semibold tabular-nums'
                                            }
                                        >
                                            {numbers.format(report[key])}
                                        </dd>
                                    </div>
                                ))}
                            </dl>

                            {report.errors.length > 0 && (
                                <div className="flex flex-col gap-3">
                                    <h3 className="font-semibold">{t('Referensi.importErrorsTitle')}</h3>
                                    <div className="max-h-96 overflow-auto rounded-md border">
                                        <Table aria-label={t('Referensi.importErrorsLabel')}>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead className="bg-muted/40">
                                                        {t('Referensi.colRow')}
                                                    </TableHead>
                                                    <TableHead className="bg-muted/40">
                                                        {t('Referensi.colName')}
                                                    </TableHead>
                                                    <TableHead className="bg-muted/40">
                                                        {t('Referensi.colProblem')}
                                                    </TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {report.errors.map((error) => (
                                                    <TableRow key={error.row}>
                                                        <TableCell className="font-mono tabular-nums">
                                                            {error.row}
                                                        </TableCell>
                                                        <TableCell className="whitespace-normal">
                                                            {error.name || '-'}
                                                        </TableCell>
                                                        <TableCell className="min-w-48 whitespace-normal">
                                                            {error.message}
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </div>
                                    {report.more > 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            {t('Referensi.importErrorsMore', [numbers.format(report.more)])}
                                        </p>
                                    )}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>

            <Card className="h-fit">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <Icon name="information-circle" className="size-5 text-primary" />
                        {t('Referensi.importHowTitle')}
                    </CardTitle>
                </CardHeader>
                <CardContent className="flex flex-col gap-4 text-sm text-muted-foreground">
                    <p>{t('Referensi.importHowText')}</p>
                    <p>{t('Referensi.importHowSafe')}</p>
                    <Button variant="outline" asChild>
                        <a href={links.template} download>
                            <Icon name="file-download" />
                            {t('Referensi.importTemplate')}
                        </a>
                    </Button>
                </CardContent>
            </Card>
        </div>
    );
}

Impor.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
