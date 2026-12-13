import { router, usePage } from '@inertiajs/react';
import { useId, type ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { DataTable, EmptyState, StatusBadge, type DataTableColumn, type DataTableFilter } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { rangeUrl } from './date-range';
import type { AuditRow, RiwayatIndexProps } from './types';

/**
 * Riwayat Perubahan: every change to data and settings, newest first. Search in the description, filters by
 * staff member, event and kind of record, a date range, and "only this record" from a detail page. Each row
 * links to its detail page with the fields before and after.
 */
export default function Index() {
    const page = usePage<RiwayatIndexProps>();
    const { entries, options, range, dateInvalid, subject } = page.props;
    const t = useT();
    const id = useId();

    const setRange = (next: { dari: string; sampai: string }) =>
        router.get(rangeUrl(page.url, next), {}, { preserveState: true, preserveScroll: true, replace: true });

    const columns: DataTableColumn<AuditRow>[] = [
        {
            id: 'waktu',
            header: t('Riwayat.colTime'),
            cell: ({ row }) => (
                <div className="flex w-28 flex-col gap-0.5 whitespace-normal sm:w-auto sm:min-w-44">
                    <span>{row.original.time}</span>
                    <span className="text-xs text-muted-foreground">{row.original.who}</span>
                </div>
            ),
        },
        {
            // One column for the event, the summary and the record, so a phone shows all of it without scrolling.
            id: 'keterangan',
            header: t('Riwayat.colSummary'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex max-w-xl min-w-0 flex-col items-start gap-1 whitespace-normal">
                    <StatusBadge
                        group="audit"
                        status={row.original.event.code}
                        label={row.original.event.label}
                        tone={row.original.event.tone}
                        className="max-w-full whitespace-normal"
                    />
                    <a
                        href={row.original.url}
                        className="line-clamp-2 font-medium break-words underline-offset-4 hover:underline focus-visible:underline"
                        aria-label={t('Riwayat.openDetail', [row.original.summary])}
                    >
                        {row.original.summary}
                    </a>
                    <span className="text-xs break-words text-muted-foreground">{row.original.subject}</span>
                </div>
            ),
        },
    ];

    const filters: DataTableFilter[] = [
        { key: 'pengguna', label: t('Riwayat.filterUser'), allLabel: t('Riwayat.allUsers'), options: options.users },
        { key: 'kegiatan', label: t('Riwayat.filterEvent'), allLabel: t('Riwayat.allEvents'), options: options.events },
        {
            key: 'data',
            label: t('Riwayat.filterSubject'),
            allLabel: t('Riwayat.allSubjects'),
            options: options.subjects,
        },
    ];

    const filtered = range.dari !== '' || range.sampai !== '' || subject !== null;

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-end gap-3">
                <div className="flex w-full flex-col gap-2 sm:w-44">
                    <Label htmlFor={`${id}-dari`}>{t('Riwayat.filterFrom')}</Label>
                    <Input
                        id={`${id}-dari`}
                        type="date"
                        value={range.dari}
                        max={range.sampai || undefined}
                        onChange={(event) => setRange({ ...range, dari: event.target.value })}
                    />
                </div>
                <div className="flex w-full flex-col gap-2 sm:w-44">
                    <Label htmlFor={`${id}-sampai`}>{t('Riwayat.filterTo')}</Label>
                    <Input
                        id={`${id}-sampai`}
                        type="date"
                        value={range.sampai}
                        min={range.dari || undefined}
                        onChange={(event) => setRange({ ...range, sampai: event.target.value })}
                    />
                </div>
                {(range.dari !== '' || range.sampai !== '') && (
                    <Button type="button" variant="ghost" onClick={() => setRange({ dari: '', sampai: '' })}>
                        <Icon name="cancel-01" />
                        {t('Riwayat.clearDates')}
                    </Button>
                )}
                {subject && (
                    <span className="inline-flex max-w-full items-center gap-2 rounded-full border bg-muted/50 py-1 ps-3 pe-1 text-sm">
                        <span className="truncate">{t('Riwayat.onlySubject', [subject.label])}</span>
                        <Button variant="ghost" size="icon-sm" className="rounded-full" asChild>
                            <a href={subject.clearUrl} aria-label={t('Riwayat.clearSubject')}>
                                <Icon name="cancel-01" />
                            </a>
                        </Button>
                    </span>
                )}
            </div>

            {dateInvalid && <Notice tone="warning">{t('Riwayat.dateInvalid')}</Notice>}

            <DataTable
                columns={columns}
                result={entries}
                prop="entries"
                caption={t('Riwayat.tableLabel')}
                searchPlaceholder={t('Riwayat.searchLabel')}
                getRowId={(row) => String(row.id)}
                filters={filters}
                empty={
                    filtered ? (
                        <EmptyState
                            compact
                            icon="search-remove:rounded-bulk"
                            title={t('Riwayat.emptyFilteredTitle')}
                            description={t('Riwayat.emptyFilteredText')}
                        />
                    ) : (
                        <EmptyState
                            compact
                            icon="time-quarter-pass:rounded-bulk"
                            title={t('Riwayat.emptyTitle')}
                            description={t('Riwayat.emptyText')}
                        />
                    )
                }
            />
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
