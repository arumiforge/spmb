import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn, type DataTableFilter } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { exportUrl } from './list/export-url';
import { RegistrationCard } from './list/RegistrationCard';
import type { IndexProps, RegistrationRow } from './list/types';

const STATUS = ['registered', 'verified', 'cancelled'];
const DOCUMENTS = ['incomplete', 'pending', 'to_follow', 'complete'];
const TESTS = ['unscheduled', 'scheduled', 'present', 'absent', 'finished'];
const METHODS = ['mandiri', 'dibantu'];

/**
 * Registrations of one academic year: search, filters (class, wave, method, status per area, possible
 * duplicates), sortable number, name and time; the name opens the detail page. Backup form and Excel
 * download in the toolbar for users who may use them.
 */
export default function Index() {
    const page = usePage<IndexProps>();
    const { registrations, years, year, options, show, links } = page.props;
    const t = useT();
    const statusOptions = (group: string, codes: string[]) =>
        codes.map((code) => ({ value: code, label: t(`Status.${group}.${code}`) }));

    const columns: DataTableColumn<RegistrationRow>[] = [
        {
            id: 'nomor',
            header: t('Pendaftar.columns.number'),
            cell: ({ row }) => <span className="font-mono whitespace-nowrap tabular-nums">{row.original.number}</span>,
        },
        {
            id: 'nama',
            header: t('Pendaftar.columns.name'),
            cell: ({ row }) => (
                <div className="flex min-w-48 flex-col gap-0.5">
                    <a
                        href={row.original.url}
                        className="font-medium underline-offset-4 hover:underline focus-visible:underline"
                        aria-label={t('Pendaftar.open', [row.original.name])}
                    >
                        {row.original.name}
                    </a>
                    {row.original.secondLine && (
                        <span className="text-xs text-muted-foreground">{row.original.secondLine}</span>
                    )}
                    {row.original.possibleDuplicate && (
                        <Badge variant="outline" className="w-fit border-amber-300 text-amber-800 dark:text-amber-200">
                            {t('Pendaftar.duplicateBadge')}
                        </Badge>
                    )}
                </div>
            ),
        },
        {
            id: 'kelas',
            header: t('Pendaftar.columns.class'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.className}</span>,
        },
        {
            id: 'gelombang',
            header: t('Pendaftar.columns.wave'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.waveName}</span>,
        },
        {
            id: 'cara',
            header: t('Pendaftar.columns.method'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{t(`Status.method.${row.original.method}`)}</span>,
        },
        {
            id: 'status',
            header: t('Pendaftar.columns.status'),
            enableSorting: false,
            cell: ({ row }) => <StatusBadge group="applicant" status={row.original.status} />,
        },
        ...(show.documents
            ? [
                  {
                      id: 'berkas',
                      header: t('Pendaftar.columns.documents'),
                      enableSorting: false,
                      cell: ({ row }) => <StatusBadge group="documents" status={row.original.documentStatus} />,
                  } satisfies DataTableColumn<RegistrationRow>,
              ]
            : []),
        ...(show.test
            ? [
                  {
                      id: 'tes',
                      header: t('Pendaftar.columns.test'),
                      enableSorting: false,
                      cell: ({ row }) => <StatusBadge group="test" status={row.original.testStatus} />,
                  } satisfies DataTableColumn<RegistrationRow>,
              ]
            : []),
        {
            id: 'daftar',
            header: t('Pendaftar.columns.registeredAt'),
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.registeredAt}</span>,
        },
    ];

    const filters: DataTableFilter[] = [
        {
            key: 'kelas',
            label: t('Pendaftar.filters.class'),
            allLabel: t('Pendaftar.filters.allClasses'),
            options: options.classes,
        },
        {
            key: 'gelombang',
            label: t('Pendaftar.filters.wave'),
            allLabel: t('Pendaftar.filters.allWaves'),
            options: options.waves,
        },
        {
            key: 'cara',
            label: t('Pendaftar.filters.method'),
            allLabel: t('Pendaftar.filters.allMethods'),
            options: statusOptions('method', METHODS),
        },
        {
            key: 'status',
            label: t('Pendaftar.filters.status'),
            allLabel: t('Pendaftar.filters.allStatus'),
            options: statusOptions('applicant', STATUS),
        },
        ...(show.documents
            ? [
                  {
                      key: 'berkas',
                      label: t('Pendaftar.filters.documents'),
                      allLabel: t('Pendaftar.filters.allDocuments'),
                      options: statusOptions('documents', DOCUMENTS),
                  },
              ]
            : []),
        ...(show.test
            ? [
                  {
                      key: 'tes',
                      label: t('Pendaftar.filters.test'),
                      allLabel: t('Pendaftar.filters.allTests'),
                      options: statusOptions('test', TESTS),
                  },
              ]
            : []),
        {
            key: 'ganda',
            label: t('Pendaftar.filters.duplicate'),
            allLabel: t('Pendaftar.filters.allDuplicates'),
            options: [{ value: '1', label: t('Pendaftar.filters.duplicateOnly') }],
        },
    ];

    return (
        <div className="flex flex-col gap-4">
            {years.length > 1 && year && (
                <div className="flex max-w-xs flex-col gap-2">
                    <Label htmlFor="pilih-tahun">{t('Pendaftar.year')}</Label>
                    <Select
                        value={String(year.id)}
                        onValueChange={(value) => router.get(links.index, { tahun: value })}
                    >
                        <SelectTrigger id="pilih-tahun" className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {years.map((option) => (
                                <SelectItem key={option.id} value={String(option.id)}>
                                    {option.isCurrent ? t('Pendaftar.yearCurrent', [option.code]) : option.code}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            )}
            <DataTable
                columns={columns}
                result={registrations}
                prop="registrations"
                caption={t('Pendaftar.tableLabel')}
                searchPlaceholder={t('Pendaftar.searchLabel')}
                getRowId={(row) => String(row.id)}
                card={(row) => <RegistrationCard row={row} show={show} />}
                filters={filters}
                toolbar={
                    (links.create || links.export) && (
                        <>
                            {links.export && (
                                <Button variant="outline" asChild>
                                    <a href={exportUrl(links.export, page.url)} download>
                                        <Icon name="file-export" />
                                        {t('Pendaftar.exportButton')}
                                    </a>
                                </Button>
                            )}
                            {links.create && (
                                <Button asChild>
                                    <a href={links.create}>
                                        <Icon name="user-add-01" />
                                        {t('Pendaftar.backupForm')}
                                    </a>
                                </Button>
                            )}
                        </>
                    )
                }
                empty={
                    <EmptyState
                        compact
                        icon="user-multiple:rounded-bulk"
                        title={year ? t('Pendaftar.emptyTitle') : t('Pendaftar.noYearTitle')}
                        description={year ? t('Pendaftar.emptyText') : t('Pendaftar.listIntroNoYear')}
                    />
                }
            />
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
