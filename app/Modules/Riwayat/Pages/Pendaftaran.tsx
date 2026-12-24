import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, type DataTableColumn } from '@/components/spmb';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { DateRange } from './components/DateRange';
import type { HistoryProps, HistoryRow } from './types';

/** Riwayat pendaftaran (D-152, `audit.view`): the steps of all registrations, newest first, read only. */
export default function RiwayatPendaftaran() {
    const { entries, options } = usePage<SharedProps & HistoryProps>().props;
    const t = useT();
    const searched = entries.meta.q !== '' || Object.keys(entries.meta.filters).length > 0;

    return (
        <DataTable
            columns={columns(t)}
            result={entries}
            prop="entries"
            caption={t('Riwayat.history.title')}
            searchPlaceholder={t('Riwayat.history.search')}
            filters={[
                {
                    key: 'bagian',
                    label: t('Riwayat.filters.area'),
                    allLabel: t('Riwayat.filters.allAreas'),
                    options: options.areas,
                },
                {
                    key: 'petugas',
                    label: t('Riwayat.filters.staff'),
                    allLabel: t('Riwayat.filters.allStaff'),
                    options: options.staff,
                },
            ]}
            toolbar={<DateRange meta={entries.meta} />}
            empty={<EmptyState title={t(searched ? 'Riwayat.history.noResults' : 'Riwayat.history.empty')} />}
            getRowId={(row) => String(row.id)}
        />
    );
}

/** "Baru menjadi Terverifikasi", or only the value that is known. */
function changeText(t: TFunction, row: HistoryRow): string {
    return row.from && row.to
        ? t('Riwayat.history.change', { from: row.from, to: row.to })
        : (row.to ?? row.from ?? '');
}

function columns(t: TFunction): DataTableColumn<HistoryRow>[] {
    return [
        {
            id: 'applicant',
            accessorKey: 'name',
            header: t('Riwayat.columns.applicant'),
            enableSorting: false,
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex min-w-0 flex-col">
                    {row.original.url ? (
                        <Link
                            href={row.original.url}
                            className="font-medium break-words text-primary underline-offset-4 hover:underline"
                            aria-label={t('Riwayat.history.openLabel', { name: row.original.name })}
                        >
                            {row.original.name}
                        </Link>
                    ) : (
                        <span className="font-medium break-words">{row.original.name}</span>
                    )}
                    <span className="font-mono text-xs font-normal text-muted-foreground tabular-nums">
                        {row.original.number}
                    </span>
                    {row.original.deleted && (
                        <span className="text-xs font-normal text-muted-foreground">
                            {t('Riwayat.history.deleted')}
                        </span>
                    )}
                </div>
            ),
        },
        {
            id: 'area',
            accessorKey: 'area',
            header: t('Riwayat.columns.area'),
            enableSorting: false,
            cell: ({ row }) => {
                const change = changeText(t, row.original);

                return (
                    <div className="flex min-w-0 flex-col">
                        <span className="font-medium">{row.original.area}</span>
                        {change && <span className="text-sm break-words">{change}</span>}
                        {row.original.reason && (
                            <span className="text-sm break-words text-muted-foreground">
                                {t('Riwayat.history.reason', { reason: row.original.reason })}
                            </span>
                        )}
                    </div>
                );
            },
        },
        { id: 'actor', accessorKey: 'actor', header: t('Riwayat.columns.actor'), enableSorting: false },
        { id: 'at', accessorKey: 'at', header: t('Riwayat.columns.at'), enableSorting: false },
    ];
}

RiwayatPendaftaran.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
