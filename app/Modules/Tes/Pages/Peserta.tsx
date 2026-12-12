import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import type { ParticipantRow, PesertaProps } from './penjadwalan/types';

const ATTENDANCE = ['pending', 'present', 'absent', 'finished', 'rescheduled'];

/**
 * Peserta Tes (/admin/tes/peserta, tes.kehadiran): applicants of the current year with their session, room,
 * seat and attendance. Search by number or name; filters by session, date, wave, class and attendance; the
 * filter "Belum dapat jadwal" lists applicants without a seat so staff can give one.
 */
export default function Peserta() {
    const { participants, filters, links } = usePage<PesertaProps>().props;
    const t = useT();

    const columns: DataTableColumn<ParticipantRow>[] = [
        {
            id: 'nomor',
            header: t('TesPenjadwalan.colNumber'),
            cell: ({ row }) => <span className="font-mono whitespace-nowrap tabular-nums">{row.original.number}</span>,
        },
        {
            id: 'nama',
            header: t('TesPenjadwalan.colName'),
            cell: ({ row }) => (
                <div className="flex min-w-40 flex-col gap-0.5">
                    {row.original.links.detail ? (
                        <a
                            href={row.original.links.detail}
                            className="font-medium underline-offset-4 hover:underline focus-visible:underline"
                        >
                            {row.original.name}
                        </a>
                    ) : (
                        <span className="font-medium">{row.original.name}</span>
                    )}
                    <span className="text-xs text-muted-foreground">{row.original.waveName}</span>
                </div>
            ),
        },
        {
            id: 'kelas',
            header: t('TesPenjadwalan.colClass'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.className}</span>,
        },
        {
            id: 'jadwal',
            header: t('TesPenjadwalan.colSchedule'),
            cell: ({ row }) => {
                const seat = row.original.seat;
                if (!seat) {
                    return <span className="text-muted-foreground">{t('TesPenjadwalan.noSeatYet')}</span>;
                }

                return (
                    <div className="flex min-w-44 flex-col gap-0.5">
                        <span className="whitespace-nowrap">{seat.day}</span>
                        <span className="text-xs whitespace-nowrap text-muted-foreground">
                            {seat.time}
                            {seat.sessionLabel ? ` · ${seat.sessionLabel}` : ''}
                        </span>
                    </div>
                );
            },
        },
        {
            id: 'ruang',
            header: t('TesPenjadwalan.colRoom'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.seat?.room ?? '–'}</span>,
        },
        {
            id: 'kursi',
            header: t('TesPenjadwalan.colSeat'),
            cell: ({ row }) => <span className="tabular-nums">{row.original.seat?.number ?? '–'}</span>,
        },
        {
            id: 'kehadiran',
            header: t('TesPenjadwalan.colAttendance'),
            enableSorting: false,
            cell: ({ row }) =>
                row.original.seat ? (
                    <StatusBadge group="test" status={row.original.seat.attendance} />
                ) : (
                    <StatusBadge group="test" status="unscheduled" />
                ),
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('TesPenjadwalan.colActions')}</span>,
            enableSorting: false,
            cell: ({ row }) => (
                <div className="text-end">
                    <Button asChild size="sm" variant={row.original.seat ? 'outline' : 'default'}>
                        <a
                            href={row.original.links.schedule}
                            aria-label={t(
                                row.original.seat ? 'TesPenjadwalan.manageSeatFor' : 'TesPenjadwalan.giveSeatFor',
                                [row.original.name],
                            )}
                        >
                            <Icon name={row.original.seat ? 'user-arrow-left-right' : 'calendar-plus-01'} />
                            {t(row.original.seat ? 'TesPenjadwalan.manageSeat' : 'TesPenjadwalan.giveSeatShort')}
                        </a>
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <DataTable
            columns={columns}
            result={participants}
            prop="participants"
            caption={t('TesPenjadwalan.participantsTable')}
            searchPlaceholder={t('TesPenjadwalan.searchLabel')}
            getRowId={(row) => String(row.id)}
            filters={[
                {
                    key: 'jadwal',
                    label: t('TesPenjadwalan.filterSeat'),
                    allLabel: t('TesPenjadwalan.seatFilterDefault'),
                    options: [
                        { value: 'belum', label: t('TesPenjadwalan.seatFilterNone') },
                        { value: 'semua', label: t('TesPenjadwalan.seatFilterAll') },
                    ],
                },
                {
                    key: 'tanggal',
                    label: t('TesPenjadwalan.filterDate'),
                    allLabel: t('TesPenjadwalan.allDates'),
                    options: filters.dates,
                },
                {
                    key: 'sesi',
                    label: t('TesPenjadwalan.filterSession'),
                    allLabel: t('TesPenjadwalan.allSessions'),
                    options: filters.sessions,
                },
                {
                    key: 'gelombang',
                    label: t('TesPenjadwalan.filterWave'),
                    allLabel: t('Tes.allWaves'),
                    options: filters.waves,
                },
                {
                    key: 'kelas',
                    label: t('TesPenjadwalan.filterClass'),
                    allLabel: t('TesPenjadwalan.allClasses'),
                    options: filters.classes,
                },
                {
                    key: 'kehadiran',
                    label: t('TesPenjadwalan.filterAttendance'),
                    allLabel: t('TesPenjadwalan.allAttendance'),
                    options: ATTENDANCE.map((code) => ({ value: code, label: t(`Status.test.${code}`) })),
                },
            ]}
            toolbar={
                <Button asChild variant="outline">
                    <a href={links.log}>
                        <Icon name="time-schedule" />
                        {t('TesPenjadwalan.toLog')}
                    </a>
                </Button>
            }
            empty={
                <EmptyState
                    compact
                    icon="user-multiple:rounded-bulk"
                    title={t('TesPenjadwalan.emptyTitle')}
                    description={t('TesPenjadwalan.emptyText')}
                    action={
                        links.allocation ? (
                            <Button asChild>
                                <a href={links.allocation}>
                                    <Icon name="calendar-check-in-01" />
                                    {t('TesPenjadwalan.toAllocation')}
                                </a>
                            </Button>
                        ) : undefined
                    }
                />
            }
        />
    );
}

Peserta.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
