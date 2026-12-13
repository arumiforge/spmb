import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import type { RiwayatDetailProps } from './types';

function OldValue({ value }: { value: string }) {
    return (
        <span className="rounded bg-red-50 px-1.5 py-0.5 break-words text-red-800 line-through decoration-red-300 dark:bg-red-950/40 dark:text-red-300">
            {value}
        </span>
    );
}

function NewValue({ value }: { value: string }) {
    return (
        <span className="rounded bg-emerald-50 px-1.5 py-0.5 break-words text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
            {value}
        </span>
    );
}

/**
 * Detail Perubahan: what changed field by field (readable labels and values, secrets shown as
 * "(disembunyikan)"), and who, when, from where. Links to every entry of the same record.
 */
export default function Detail() {
    const { entry, changes, links } = usePage<RiwayatDetailProps>().props;
    const t = useT();
    const hasOld = changes.some((change) => change.old !== null);
    const hasNew = changes.some((change) => change.new !== null);

    const facts: Array<[string, string, boolean?]> = [
        [t('Riwayat.colTime'), entry.time],
        [t('Riwayat.colUser'), entry.who],
        [t('Riwayat.colSubject'), entry.subject],
        ...(entry.ip ? [[t('Riwayat.ipAddress'), entry.ip] as [string, string]] : []),
        ...(entry.device ? [[t('Riwayat.device'), entry.device, true] as [string, string, boolean]] : []),
        ...(entry.page ? [[t('Riwayat.page'), entry.page, true] as [string, string, boolean]] : []),
    ];

    return (
        <div className="flex flex-col gap-4">
            <div>
                <Button variant="outline" asChild>
                    <a href={links.index}>
                        <Icon name="arrow-left-01-round" className="rtl:rotate-180" />
                        {t('Riwayat.backToList')}
                    </a>
                </Button>
            </div>
            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <Card className="min-w-0" aria-labelledby="yang-berubah">
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle id="yang-berubah">{t('Riwayat.changes')}</CardTitle>
                        <StatusBadge
                            group="audit"
                            status={entry.event.code}
                            label={entry.event.label}
                            tone={entry.event.tone}
                        />
                    </CardHeader>
                    <CardContent>
                        {changes.length === 0 ? (
                            <p className="text-sm text-muted-foreground">{t('Riwayat.noChanges')}</p>
                        ) : (
                            <>
                                <div className="hidden overflow-hidden rounded-md border md:block">
                                    <Table aria-label={t('Riwayat.changes')}>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead className="bg-muted/40">{t('Riwayat.field')}</TableHead>
                                                {hasOld && (
                                                    <TableHead className="bg-muted/40">{t('Riwayat.before')}</TableHead>
                                                )}
                                                {hasNew && (
                                                    <TableHead className="bg-muted/40">{t('Riwayat.after')}</TableHead>
                                                )}
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {changes.map((change) => (
                                                <TableRow key={change.field} className="align-top">
                                                    <TableHead scope="row" className="font-medium whitespace-normal">
                                                        {change.label}
                                                    </TableHead>
                                                    {hasOld && (
                                                        <TableCell className="whitespace-normal">
                                                            {change.old !== null && <OldValue value={change.old} />}
                                                        </TableCell>
                                                    )}
                                                    {hasNew && (
                                                        <TableCell className="whitespace-normal">
                                                            {change.new !== null && <NewValue value={change.new} />}
                                                        </TableCell>
                                                    )}
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                                <ul className="divide-y rounded-md border md:hidden" aria-label={t('Riwayat.changes')}>
                                    {changes.map((change) => (
                                        <li key={change.field} className="p-3">
                                            <p className="font-medium">{change.label}</p>
                                            <dl className="mt-2 flex flex-col gap-2 text-sm">
                                                {change.old !== null && (
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            {t('Riwayat.before')}
                                                        </dt>
                                                        <dd className="mt-0.5">
                                                            <OldValue value={change.old} />
                                                        </dd>
                                                    </div>
                                                )}
                                                {change.new !== null && (
                                                    <div>
                                                        <dt className="text-xs text-muted-foreground">
                                                            {t('Riwayat.after')}
                                                        </dt>
                                                        <dd className="mt-0.5">
                                                            <NewValue value={change.new} />
                                                        </dd>
                                                    </div>
                                                )}
                                            </dl>
                                        </li>
                                    ))}
                                </ul>
                            </>
                        )}
                    </CardContent>
                </Card>

                <Card className="h-fit" aria-labelledby="siapa-kapan">
                    <CardHeader>
                        <CardTitle id="siapa-kapan">{t('Riwayat.whoWhen')}</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <dl className="flex flex-col gap-3">
                            {facts.map(([label, value, small]) => (
                                <div key={label}>
                                    <dt className="text-sm text-muted-foreground">{label}</dt>
                                    <dd
                                        className={
                                            small
                                                ? 'mt-0.5 text-sm break-all'
                                                : 'mt-0.5 text-sm font-medium break-words'
                                        }
                                    >
                                        {value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        {(links.subjectHistory || links.openSubject) && (
                            <div className="flex flex-col items-start gap-1 border-t pt-4">
                                {links.subjectHistory && (
                                    <Button variant="link" className="h-auto px-0" asChild>
                                        <a href={links.subjectHistory}>
                                            <Icon name="time-quarter-pass" />
                                            {t('Riwayat.subjectHistory')}
                                        </a>
                                    </Button>
                                )}
                                {links.openSubject && (
                                    <Button variant="link" className="h-auto px-0" asChild>
                                        <a href={links.openSubject}>
                                            <Icon name="arrow-right-01-round" className="rtl:rotate-180" />
                                            {t('Riwayat.openSubject')}
                                        </a>
                                    </Button>
                                )}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

Detail.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
