import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn, type DataTableFilter } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { scoreTone } from './nilai/format';
import type { NilaiProps, ScoreSessionRow, ScoreStatus } from './nilai/types';

const order: ScoreStatus[] = ['draft', 'approved', 'published'];

/** The score states of a session as small badges ("3 Draf", "20 Disetujui"), or "Belum ada nilai". */
function Statuses({ row }: { row: ScoreSessionRow }) {
    const t = useT();
    const shown = order.filter((status) => row.statuses[status] > 0);

    if (shown.length === 0) {
        return <span className="text-sm text-muted-foreground">{t('TesNilai.noStatus')}</span>;
    }

    return (
        <div className="flex flex-wrap gap-1">
            {shown.map((status) => (
                <span key={status} className="inline-flex items-center gap-1 text-sm">
                    <span className="font-medium tabular-nums">{row.statuses[status]}</span>
                    <StatusBadge group="score" status={status} tone={scoreTone(status)} />
                </span>
            ))}
        </div>
    );
}

function OpenButton({ row }: { row: ScoreSessionRow }) {
    const t = useT();

    return (
        <Button asChild size="sm" variant={row.today ? 'default' : 'outline'} className="h-11 sm:h-8">
            <a href={row.url} aria-label={`${t('TesNilai.openSheet')}: ${row.label || row.room}, ${row.day}`}>
                <Icon name="note-edit" />
                {t('TesNilai.openSheet')}
            </a>
        </Button>
    );
}

/**
 * Isi Nilai (/admin/tes/nilai): the sessions of this year with today first, how many children sat and came,
 * how many have every score, and the score states. "Isi nilai" opens the score sheet of a session.
 */
export default function Nilai() {
    const { sessions, hasAny, hasComponents, options, links } = usePage<NilaiProps>().props;
    const t = useT();

    const progress = (row: ScoreSessionRow) => (
        <span className="whitespace-nowrap tabular-nums">{t('TesNilai.completeOf', [row.complete, row.present])}</span>
    );

    const columns: DataTableColumn<ScoreSessionRow>[] = [
        {
            id: 'tanggal',
            header: t('TesNilai.colDate'),
            cell: ({ row }) => (
                <div className="flex min-w-40 flex-col gap-1">
                    <span className="font-medium whitespace-nowrap">{row.original.day}</span>
                    {row.original.today && <Badge className="w-fit">{t('TesNilai.today')}</Badge>}
                </div>
            ),
        },
        {
            id: 'jam',
            header: t('TesNilai.colTime'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap tabular-nums">{row.original.time}</span>,
        },
        {
            id: 'sesi',
            header: t('TesNilai.colSession'),
            enableSorting: false,
            cell: ({ row }) => row.original.label || <span className="text-muted-foreground">-</span>,
        },
        {
            id: 'ruang',
            header: t('TesNilai.colRoom'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.room}</span>,
        },
        {
            id: 'peserta',
            header: t('TesNilai.colSeated'),
            enableSorting: false,
            cell: ({ row }) => (
                <span className="whitespace-nowrap tabular-nums">
                    {t('TesNilai.seatedCount', [row.original.seated])} ·{' '}
                    {t('TesNilai.presentCount', [row.original.present])}
                </span>
            ),
        },
        {
            id: 'lengkap',
            header: t('TesNilai.colComplete'),
            enableSorting: false,
            cell: ({ row }) => progress(row.original),
        },
        {
            id: 'status',
            header: t('TesNilai.colScoreStatus'),
            enableSorting: false,
            cell: ({ row }) => <Statuses row={row.original} />,
        },
        {
            id: 'buka',
            header: () => <span className="sr-only">{t('TesNilai.openSheet')}</span>,
            enableSorting: false,
            cell: ({ row }) => (
                <div className="text-end">
                    <OpenButton row={row.original} />
                </div>
            ),
        },
    ];

    const filters: DataTableFilter[] = [
        {
            key: 'tanggal',
            label: t('TesNilai.filterDate'),
            allLabel: t('TesNilai.filterAllDates'),
            options: options.dates,
        },
        {
            key: 'ruang',
            label: t('TesNilai.filterRoom'),
            allLabel: t('TesNilai.filterAllRooms'),
            options: options.rooms,
        },
    ];

    if (!hasComponents) {
        return (
            <EmptyState
                icon="task-done-02:rounded-bulk"
                title={t('TesNilai.noComponentsTitle')}
                description={t('TesNilai.noComponentsText')}
                action={
                    links.components ? (
                        <Button asChild>
                            <a href={links.components}>
                                <Icon name="task-01" />
                                {t('TesNilai.noComponentsAction')}
                            </a>
                        </Button>
                    ) : undefined
                }
            />
        );
    }

    return (
        <DataTable
            columns={columns}
            result={sessions}
            prop="sessions"
            caption={t('TesNilai.title')}
            searchPlaceholder={t('TesNilai.search')}
            getRowId={(row) => String(row.id)}
            filters={filters}
            card={(row) => (
                <article className="flex flex-col gap-2" data-slot="score-session-card">
                    <div className="flex items-start justify-between gap-3">
                        <div className="flex min-w-0 flex-col gap-0.5">
                            <span className="font-medium">{row.day}</span>
                            <span className="text-sm break-words text-muted-foreground">
                                {[row.time, row.label, row.room].filter(Boolean).join(' · ')}
                            </span>
                        </div>
                        {row.today && <Badge className="shrink-0">{t('TesNilai.today')}</Badge>}
                    </div>
                    <p className="text-sm tabular-nums">
                        {t('TesNilai.seatedCount', [row.seated])} · {t('TesNilai.presentCount', [row.present])} ·{' '}
                        {t('TesNilai.completeOf', [row.complete, row.present])}
                    </p>
                    <Statuses row={row} />
                    <OpenButton row={row} />
                </article>
            )}
            empty={
                <EmptyState
                    compact={hasAny}
                    icon="calendar-03:rounded-bulk"
                    title={t('TesNilai.emptyTitle')}
                    description={t('TesNilai.emptyText')}
                />
            }
        />
    );
}

Nilai.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
