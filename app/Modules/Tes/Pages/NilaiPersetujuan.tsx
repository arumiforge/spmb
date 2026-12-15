import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { scoreTones, type ApprovalSessionRow, type NilaiPersetujuanProps, type ScoreStatus } from './persetujuan/types';

const STATUSES: ScoreStatus[] = ['draft', 'approved', 'published'];
const COUNT_LABEL: Record<ScoreStatus, string> = {
    draft: 'TesNilaiPersetujuan.countDraft',
    approved: 'TesNilaiPersetujuan.countApproved',
    published: 'TesNilaiPersetujuan.countPublished',
};

/** The results per status as small badges; statuses with no result are left out. */
function StatusCounts({ row }: { row: ApprovalSessionRow }) {
    const t = useT();
    const shown = STATUSES.filter((status) => row.counts[status] > 0);

    if (shown.length === 0) {
        return <span className="text-sm text-muted-foreground">–</span>;
    }

    return (
        <div className="flex flex-wrap gap-1.5">
            {shown.map((status) => (
                // A group without translations, so the badge shows the count label ("3 draf").
                <StatusBadge
                    key={status}
                    group="scoreCount"
                    status={status}
                    tone={scoreTones[status]}
                    label={t(COUNT_LABEL[status], [row.counts[status]])}
                />
            ))}
        </div>
    );
}

/**
 * Persetujuan Nilai (/admin/tes/nilai/persetujuan, nilai.setujui): the test sessions of the current year with
 * the seated children, how many have every score filled in, and the results per status. Opens one session's
 * roster to approve and announce.
 */
export default function NilaiPersetujuan() {
    const { sessions, componentCount, options, links } = usePage<NilaiPersetujuanProps>().props;
    const t = useT();

    const open = (row: ApprovalSessionRow) => (
        <Button asChild size="sm" variant={row.counts.draft > 0 || row.counts.approved > 0 ? 'default' : 'outline'}>
            <a href={row.url} aria-label={t('TesNilaiPersetujuan.openFor', [sessionName(row)])}>
                <Icon name="validation-approval" />
                {t('TesNilaiPersetujuan.open')}
            </a>
        </Button>
    );

    const complete = (row: ApprovalSessionRow) => (
        <span className="whitespace-nowrap tabular-nums">
            {t('TesNilaiPersetujuan.completeOf', [row.complete, row.seated])}
        </span>
    );

    const columns: DataTableColumn<ApprovalSessionRow>[] = [
        {
            id: 'tanggal',
            header: t('TesNilaiPersetujuan.colSession'),
            cell: ({ row }) => (
                <div className="flex min-w-44 flex-col gap-0.5">
                    <span className="font-medium whitespace-nowrap">{row.original.day}</span>
                    <span className="text-xs whitespace-nowrap text-muted-foreground">
                        {row.original.time}
                        {row.original.label ? ` · ${row.original.label}` : ''}
                    </span>
                </div>
            ),
        },
        {
            id: 'ruang',
            header: t('TesNilaiPersetujuan.colRoom'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.room}</span>,
        },
        {
            id: 'peserta',
            header: t('TesNilaiPersetujuan.colSeated'),
            enableSorting: false,
            cell: ({ row }) => <span className="tabular-nums">{row.original.seated}</span>,
        },
        {
            id: 'lengkap',
            header: t('TesNilaiPersetujuan.colComplete'),
            enableSorting: false,
            cell: ({ row }) => complete(row.original),
        },
        {
            id: 'status',
            header: t('TesNilaiPersetujuan.colStatus'),
            enableSorting: false,
            cell: ({ row }) => <StatusCounts row={row.original} />,
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('TesNilaiPersetujuan.colActions')}</span>,
            enableSorting: false,
            cell: ({ row }) => <div className="text-end">{open(row.original)}</div>,
        },
    ];

    return (
        <div className="flex flex-col gap-4">
            {componentCount === 0 && (
                <Notice tone="warning">
                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <span>{t('TesNilaiPersetujuan.noComponents')}</span>
                        {links.components && (
                            <Button asChild size="sm" variant="outline" className="self-start">
                                <a href={links.components}>{t('TesNilaiPersetujuan.toComponents')}</a>
                            </Button>
                        )}
                    </div>
                </Notice>
            )}
            <DataTable
                columns={columns}
                result={sessions}
                prop="sessions"
                caption={t('TesNilaiPersetujuan.sessionsTable')}
                searchPlaceholder={t('TesNilaiPersetujuan.search')}
                getRowId={(row) => String(row.id)}
                card={(row) => (
                    <article className="flex flex-col gap-2" data-slot="score-session-card">
                        <div className="flex min-w-0 flex-col gap-0.5">
                            <span className="font-medium">{row.day}</span>
                            <span className="text-sm text-muted-foreground">
                                {[row.time, row.label, row.room].filter(Boolean).join(' · ')}
                            </span>
                        </div>
                        <p className="text-sm">
                            {t('TesNilaiPersetujuan.colComplete')}: {complete(row)}
                        </p>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <StatusCounts row={row} />
                            {open(row)}
                        </div>
                    </article>
                )}
                filters={[
                    {
                        key: 'tanggal',
                        label: t('TesNilaiPersetujuan.filterDate'),
                        allLabel: t('TesNilaiPersetujuan.allDates'),
                        options: options.dates,
                    },
                    {
                        key: 'ruang',
                        label: t('TesNilaiPersetujuan.filterRoom'),
                        allLabel: t('TesNilaiPersetujuan.allRooms'),
                        options: options.rooms,
                    },
                    {
                        key: 'nilai',
                        label: t('TesNilaiPersetujuan.filterScores'),
                        allLabel: t('TesNilaiPersetujuan.allScores'),
                        options: [
                            { value: 'ada-draf', label: t('TesNilaiPersetujuan.filterDraft') },
                            { value: 'ada-disetujui', label: t('TesNilaiPersetujuan.filterApproved') },
                            { value: 'ada-diumumkan', label: t('TesNilaiPersetujuan.filterPublished') },
                        ],
                    },
                ]}
                empty={
                    <EmptyState
                        compact
                        icon="task-done-02:rounded-bulk"
                        title={t('TesNilaiPersetujuan.emptyTitle')}
                        description={t('TesNilaiPersetujuan.emptyText')}
                    />
                }
            />
        </div>
    );
}

function sessionName(row: ApprovalSessionRow): string {
    return [row.day, row.time, row.label || row.room].filter(Boolean).join(' · ');
}

NilaiPersetujuan.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
