import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { TableResult } from '@/lib/table-query';
import type { SharedProps } from '@/types';

export interface OtherSchoolGroup {
    /** The name as typed (spaces at the ends removed). */
    name: string;
    /** Registrations with that name and no school from the list. */
    total: number;
    /** The mapping page for the name. */
    url: string;
}

export interface SekolahLainProps extends SharedProps {
    groups: TableResult<OtherSchoolGroup>;
    links: { schools: string };
}

/**
 * Sekolah Lain: school names applicants typed because their school was not in the list, grouped by name with
 * the number of registrations, most first. "Petakan" opens the mapping page for one name.
 */
export default function SekolahLain() {
    const { groups, links } = usePage<SekolahLainProps>().props;
    const t = useT();

    const columns: DataTableColumn<OtherSchoolGroup>[] = [
        {
            id: 'nama',
            header: t('Referensi.othersColName'),
            cell: ({ row }) => (
                <span className="block min-w-40 font-medium break-words whitespace-normal">{row.original.name}</span>
            ),
        },
        {
            id: 'jumlah',
            header: t('Referensi.othersColCount'),
            cell: ({ row }) => (
                <span className="whitespace-nowrap tabular-nums">
                    {t('Referensi.othersCount', [row.original.total])}
                </span>
            ),
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('Referensi.colActions')}</span>,
            enableSorting: false,
            cell: ({ row }) => (
                <div className="text-end">
                    <Button size="sm" asChild>
                        <a href={row.original.url}>
                            {t('Referensi.othersMap')}
                            <span className="sr-only"> {row.original.name}</span>
                            <Icon name="arrow-right-01-round" className="rtl:rotate-180" />
                        </a>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <DataTable
            columns={columns}
            result={groups}
            prop="groups"
            caption={t('Referensi.othersTableLabel')}
            searchPlaceholder={t('Referensi.othersSearch')}
            getRowId={(row) => row.name}
            empty={
                <EmptyState
                    compact
                    icon="school:rounded-bulk"
                    title={t('Referensi.othersEmptyTitle')}
                    description={t('Referensi.othersEmptyText')}
                    action={
                        <Button variant="outline" asChild>
                            <a href={links.schools}>{t('Referensi.listTitle')}</a>
                        </Button>
                    }
                />
            }
        />
    );
}

SekolahLain.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
