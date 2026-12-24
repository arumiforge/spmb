import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, type DataTableColumn } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { DateRange } from './components/DateRange';
import { EntrySheet } from './components/EntrySheet';
import type { ChangeRow, ChangesProps } from './types';

/** Opens (or closes) one record: a partial reload keeps the table and the filters. */
function openEntry(id: number | null) {
    const params = new URLSearchParams(window.location.search);

    if (id === null) {
        params.delete('catatan');
    } else {
        params.set('catatan', String(id));
    }

    const query = params.toString();
    router.get(
        `${window.location.pathname}${query ? `?${query}` : ''}`,
        {},
        { only: ['opened'], preserveState: true, preserveScroll: true, replace: true },
    );
}

/** Riwayat perubahan (D-152, `audit.view`): every recorded change of the school, newest first, read only. */
export default function RiwayatPerubahan() {
    const { entries, options, opened } = usePage<SharedProps & ChangesProps>().props;
    const t = useT();
    const searched = entries.meta.q !== '' || Object.keys(entries.meta.filters).length > 0;

    return (
        <>
            <DataTable
                columns={columns(t)}
                result={entries}
                prop="entries"
                caption={t('Riwayat.changes.title')}
                searchPlaceholder={t('Riwayat.changes.search')}
                filters={[
                    {
                        key: 'petugas',
                        label: t('Riwayat.filters.staff'),
                        allLabel: t('Riwayat.filters.allStaff'),
                        options: options.staff,
                    },
                    {
                        key: 'kegiatan',
                        label: t('Riwayat.filters.event'),
                        allLabel: t('Riwayat.filters.allEvents'),
                        options: options.events,
                    },
                    {
                        key: 'data',
                        label: t('Riwayat.filters.kind'),
                        allLabel: t('Riwayat.filters.allKinds'),
                        options: options.kinds,
                    },
                ]}
                toolbar={<DateRange meta={entries.meta} />}
                empty={<EmptyState title={t(searched ? 'Riwayat.changes.noResults' : 'Riwayat.changes.empty')} />}
                getRowId={(row) => String(row.id)}
            />
            <EntrySheet entry={opened} onClose={() => openEntry(null)} />
        </>
    );
}

function columns(t: TFunction): DataTableColumn<ChangeRow>[] {
    return [
        {
            id: 'subject',
            accessorKey: 'subject',
            header: t('Riwayat.columns.kind'),
            enableSorting: false,
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex min-w-0 flex-col">
                    <span className="font-medium break-words">{row.original.subject ?? row.original.kind}</span>
                    {row.original.subject && (
                        <span className="text-xs font-normal text-muted-foreground">{row.original.kind}</span>
                    )}
                </div>
            ),
        },
        {
            id: 'event',
            accessorKey: 'eventLabel',
            header: t('Riwayat.columns.event'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex min-w-0 flex-col items-start gap-1">
                    <Badge variant="secondary">{row.original.eventLabel}</Badge>
                    {row.original.summary && (
                        <span className="text-xs break-words text-muted-foreground">{row.original.summary}</span>
                    )}
                </div>
            ),
        },
        { id: 'actor', accessorKey: 'actor', header: t('Riwayat.columns.actor'), enableSorting: false },
        { id: 'at', accessorKey: 'at', header: t('Riwayat.columns.at'), enableSorting: false },
        {
            id: 'open',
            header: '',
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row }) => (
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => openEntry(row.original.id)}
                    aria-label={t('Riwayat.changes.openLabel', {
                        subject: row.original.subject ?? row.original.kind,
                        at: row.original.at,
                    })}
                >
                    <Icon name="view" />
                    {t('Riwayat.changes.open')}
                </Button>
            ),
        },
    ];
}

RiwayatPerubahan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
