import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { AnnouncementStatus } from './pengumuman/AnnouncementStatus';
import type { AnnouncementRow, PengumumanProps } from './pengumuman/types';

/**
 * Pengumuman (/admin/pengumuman, pengumuman.kelola): the announcements of one academic year with the state worked
 * out at the time of the request (Draf, Terjadwal with its time, Tayang), filters for state, kind and wave, and a
 * search on the title. "Tulis pengumuman" opens the form; each row opens the preview with the approval buttons.
 */
export default function Pengumuman() {
    const { year, years, announcements, options, links } = usePage<PengumumanProps>().props;
    const t = useT();

    const open = (row: AnnouncementRow) => (
        <Button asChild size="sm" variant="outline">
            <a href={row.url} aria-label={t('Pengumuman.openFor', [row.title])}>
                <Icon name="view" />
                {t('Pengumuman.open')}
            </a>
        </Button>
    );

    const addButton = (
        <Button asChild>
            <a href={links.create}>
                <Icon name="add-01" />
                {t('Pengumuman.add')}
            </a>
        </Button>
    );

    const columns: DataTableColumn<AnnouncementRow>[] = [
        {
            id: 'judul',
            header: t('Pengumuman.colTitle'),
            cell: ({ row }) => (
                <a href={row.original.url} className="block min-w-48 font-medium hover:underline">
                    {row.original.title}
                </a>
            ),
        },
        {
            id: 'jenis',
            header: t('Pengumuman.colKind'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{t(`Pengumuman.kind.${row.original.kind}`)}</span>,
        },
        {
            id: 'gelombang',
            header: t('Pengumuman.colWave'),
            enableSorting: false,
            cell: ({ row }) => (
                <span className="whitespace-nowrap">{row.original.wave ?? t('Pengumuman.everyWave')}</span>
            ),
        },
        {
            id: 'terbit',
            header: t('Pengumuman.colStatus'),
            cell: ({ row }) => <AnnouncementStatus row={row.original} />,
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('Pengumuman.colActions')}</span>,
            enableSorting: false,
            cell: ({ row }) => <div className="text-end">{open(row.original)}</div>,
        },
    ];

    return (
        <div className="flex flex-col gap-4">
            {years.length > 1 && (
                <div className="flex w-full flex-col gap-2 sm:w-64">
                    <Label htmlFor="pilih-tahun">{t('Pengumuman.year')}</Label>
                    <Select
                        value={String(year.id)}
                        onValueChange={(value) => router.get(links.index, { tahun: value }, { preserveScroll: true })}
                    >
                        <SelectTrigger id="pilih-tahun" className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {years.map((option) => (
                                <SelectItem key={option.id} value={String(option.id)}>
                                    {option.current ? t('Pengumuman.yearCurrent', [option.code]) : option.code}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            )}
            <DataTable
                columns={columns}
                result={announcements}
                prop="announcements"
                caption={t('Pengumuman.table')}
                searchPlaceholder={t('Pengumuman.search')}
                getRowId={(row) => String(row.id)}
                toolbar={addButton}
                card={(row) => (
                    <article className="flex flex-col gap-2" data-slot="announcement-card">
                        <a href={row.url} className="font-medium hover:underline">
                            {row.title}
                        </a>
                        <p className="text-sm text-muted-foreground">
                            {t(`Pengumuman.kind.${row.kind}`)} · {row.wave ?? t('Pengumuman.everyWave')}
                        </p>
                        <div className="flex flex-wrap items-end justify-between gap-2">
                            <AnnouncementStatus row={row} />
                            {open(row)}
                        </div>
                    </article>
                )}
                filters={[
                    {
                        key: 'status',
                        label: t('Pengumuman.filterStatus'),
                        allLabel: t('Pengumuman.allStatuses'),
                        options: [
                            { value: 'draf', label: t('Pengumuman.state.draft') },
                            { value: 'terjadwal', label: t('Pengumuman.state.scheduled') },
                            { value: 'tayang', label: t('Pengumuman.state.live') },
                        ],
                    },
                    {
                        key: 'jenis',
                        label: t('Pengumuman.filterKind'),
                        allLabel: t('Pengumuman.allKinds'),
                        options: [
                            { value: 'umum', label: t('Pengumuman.kind.general') },
                            { value: 'hasil', label: t('Pengumuman.kind.result') },
                        ],
                    },
                    {
                        key: 'gelombang',
                        label: t('Pengumuman.filterWave'),
                        allLabel: t('Pengumuman.allWaves'),
                        options: options.waves,
                    },
                ]}
                empty={
                    <EmptyState
                        compact
                        icon="megaphone-01"
                        title={t('Pengumuman.emptyTitle')}
                        description={t('Pengumuman.emptyText')}
                        action={addButton}
                    />
                }
            />
        </div>
    );
}

Pengumuman.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
