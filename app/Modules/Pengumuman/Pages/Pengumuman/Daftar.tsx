import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { StateBadge } from './StateBadge';
import type { AnnouncementRow, DaftarProps } from './types';

/** Announcements of the current school year (/admin/pengumuman, pengumuman.kelola): search, state, kind, newest first. */
export default function Daftar() {
    const { announcements, year, actions } = usePage<SharedProps & DaftarProps>().props;
    const t = useT();

    const add = actions.create && (
        <Button asChild>
            <Link href={actions.create}>
                <Icon name="add-01" aria-hidden />
                {t('Pengumuman.list.add')}
            </Link>
        </Button>
    );

    if (year === null) {
        return (
            <EmptyState
                icon="calendar-03"
                title={t('Pengumuman.noYearTitle')}
                description={t('Pengumuman.noYearText')}
            />
        );
    }

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p className="text-sm text-muted-foreground" data-testid="tahun-pengumuman">
                    {t('Pengumuman.list.year', { year })}
                </p>
                {add}
            </div>
            <DataTable
                columns={columns(t, actions.index)}
                result={announcements}
                prop="announcements"
                caption={t('Pengumuman.list.caption')}
                searchPlaceholder={t('Pengumuman.list.search')}
                filters={[
                    {
                        key: 'status',
                        label: t('Pengumuman.list.status'),
                        allLabel: t('Pengumuman.list.allStatuses'),
                        options: [
                            { value: 'draf', label: t('Pengumuman.state.draft') },
                            { value: 'terjadwal', label: t('Pengumuman.state.scheduled') },
                            { value: 'tayang', label: t('Pengumuman.state.live') },
                        ],
                    },
                    {
                        key: 'jenis',
                        label: t('Pengumuman.list.kind'),
                        allLabel: t('Pengumuman.list.allKinds'),
                        options: [
                            { value: 'umum', label: t('Pengumuman.kind.general') },
                            { value: 'hasil', label: t('Pengumuman.kind.result') },
                        ],
                    },
                ]}
                empty={
                    <EmptyState
                        compact
                        icon="megaphone-01"
                        title={t('Pengumuman.list.emptyTitle')}
                        description={t('Pengumuman.list.emptyText')}
                    />
                }
                getRowId={(row) => String(row.id)}
            />
        </div>
    );
}

function columns(t: TFunction, index: string): DataTableColumn<AnnouncementRow>[] {
    return [
        {
            accessorKey: 'title',
            header: t('Pengumuman.list.title'),
            enableSorting: false,
            meta: { card: 'title' },
            cell: ({ row }) => (
                <Link
                    href={`${index}/${row.original.id}`}
                    className="font-medium wrap-anywhere underline-offset-4 hover:underline"
                >
                    {row.original.title}
                </Link>
            ),
        },
        {
            accessorKey: 'kind',
            header: t('Pengumuman.list.kind'),
            enableSorting: false,
            meta: { card: 'field', cardLabel: t('Pengumuman.list.kind') },
            cell: ({ row }) => t(`Pengumuman.kind.${row.original.kind}`),
        },
        {
            accessorKey: 'wave',
            header: t('Pengumuman.list.wave'),
            enableSorting: false,
            meta: { card: 'field', cardLabel: t('Pengumuman.list.wave') },
            cell: ({ row }) => row.original.wave ?? t('Pengumuman.everyWave'),
        },
        {
            accessorKey: 'state',
            header: t('Pengumuman.list.status'),
            enableSorting: false,
            meta: { card: 'field', cardLabel: t('Pengumuman.list.status') },
            cell: ({ row }) => <StateBadge row={row.original} />,
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">{t('Pengumuman.list.actions')}</span>,
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row }) => (
                <div className="flex flex-wrap items-center gap-2 md:justify-end">
                    <Button asChild variant="outline" size="sm" className="h-11 md:h-8">
                        <Link
                            href={`${index}/${row.original.id}`}
                            aria-label={t('Pengumuman.list.openLabel', { title: row.original.title })}
                        >
                            {t('Pengumuman.list.open')}
                        </Link>
                    </Button>
                    {row.original.publicUrl && (
                        <Button asChild variant="ghost" size="sm" className="h-11 md:h-8">
                            <a
                                href={row.original.publicUrl}
                                target="_blank"
                                rel="noopener"
                                aria-label={t('Pengumuman.list.websiteLabel', { title: row.original.title })}
                            >
                                <Icon name="global" aria-hidden />
                                {t('Pengumuman.list.website')}
                            </a>
                        </Button>
                    )}
                </div>
            ),
        },
    ];
}

Daftar.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
