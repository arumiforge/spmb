import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { DataTable, EmptyState, type DataTableColumn, type DataTableFilter } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { ActiveBadge } from './jadwal/ActiveBadge';
import { seatText } from './jadwal/format';
import { FormDialog } from './jadwal/FormDialog';
import { RowActions } from './jadwal/RowActions';
import { SessionForm } from './jadwal/SessionForm';
import type { SesiProps, SessionRow } from './jadwal/types';

/**
 * Sesi Tes: every session of the academic year (from today unless "Sudah lewat" or a date is chosen), with
 * filters for date, wave, room, state and time, search on name and room, and the seats taken and left. Add and
 * edit open a dialog; the generator has its own page.
 */
export default function Sesi() {
    const { sessions, hasAny, options, form, editing: initial, links } = usePage<SesiProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<SessionRow | 'new' | null>(initial);
    const close = () => setEditing(null);
    const noRooms = form.rooms.every((room) => room.active === false);

    const columns: DataTableColumn<SessionRow>[] = [
        {
            id: 'tanggal',
            header: t('TesJadwal.colDate'),
            cell: ({ row }) => (
                <div className="flex min-w-40 flex-col gap-1">
                    <span className="font-medium whitespace-nowrap">{row.original.day}</span>
                    <span className="text-muted-foreground md:hidden">
                        {[row.original.time, row.original.label, row.original.room.name].filter(Boolean).join(' · ')}
                    </span>
                    {row.original.past && (
                        <Badge variant="outline" className="w-fit text-muted-foreground">
                            {t('TesJadwal.sessionPast')}
                        </Badge>
                    )}
                </div>
            ),
        },
        {
            id: 'jam',
            header: t('TesJadwal.colTime'),
            cell: ({ row }) => <span className="whitespace-nowrap tabular-nums">{row.original.time}</span>,
        },
        {
            id: 'nama',
            header: t('TesJadwal.sessionLabel'),
            enableSorting: false,
            cell: ({ row }) => row.original.label || <span className="text-muted-foreground">-</span>,
        },
        {
            id: 'ruang',
            header: t('TesJadwal.colRoom'),
            enableSorting: false,
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.room.name}</span>,
        },
        {
            id: 'gelombang',
            header: t('TesJadwal.colWave'),
            enableSorting: false,
            cell: ({ row }) => (
                <span className="whitespace-nowrap">{row.original.wave?.name ?? t('TesJadwal.sessionWaveAny')}</span>
            ),
        },
        {
            id: 'kursi',
            header: t('TesJadwal.colFilled'),
            enableSorting: false,
            cell: ({ row }) => (
                <span
                    className={
                        row.original.free === 0
                            ? 'font-medium whitespace-nowrap text-amber-700 tabular-nums dark:text-amber-300'
                            : 'whitespace-nowrap tabular-nums'
                    }
                >
                    {seatText(row.original, t)}
                </span>
            ),
        },
        {
            id: 'status',
            header: t('TesJadwal.colStatus'),
            enableSorting: false,
            cell: ({ row }) => (
                <ActiveBadge
                    active={row.original.active}
                    on={t('TesJadwal.sessionOpen')}
                    off={t('TesJadwal.sessionClosed')}
                />
            ),
        },
        {
            id: 'pilihan',
            header: () => <span className="sr-only">{t('TesJadwal.actions')}</span>,
            enableSorting: false,
            cell: ({ row }) => (
                <div className="text-end">
                    <RowActions
                        name={[row.original.label, row.original.day, row.original.time].filter(Boolean).join(', ')}
                        active={row.original.active}
                        onEdit={() => setEditing(row.original)}
                        toggleUrl={row.original.links.toggle}
                        activateLabel={t('TesJadwal.sessionOpenAction')}
                        deactivateLabel={t('TesJadwal.sessionCloseAction')}
                        deleteUrl={row.original.links.delete}
                        deleteTitle={t('TesJadwal.sessionDeleteConfirm', [
                            [row.original.label, row.original.day].filter(Boolean).join(', '),
                        ])}
                        deleteText={t('TesJadwal.sessionDeleteText')}
                    />
                </div>
            ),
        },
    ];

    const filters: DataTableFilter[] = [
        {
            key: 'waktu',
            label: t('TesJadwal.filterTime'),
            allLabel: t('TesJadwal.filterTimeDefault'),
            options: [
                { value: 'lewat', label: t('TesJadwal.filterTimePast') },
                { value: 'semua', label: t('TesJadwal.filterTimeAll') },
            ],
        },
        {
            key: 'tanggal',
            label: t('TesJadwal.filterDate'),
            allLabel: t('TesJadwal.filterAllDates'),
            options: options.dates,
        },
        {
            key: 'gelombang',
            label: t('TesJadwal.filterWave'),
            allLabel: t('TesJadwal.filterAllWaves'),
            options: options.waves,
        },
        {
            key: 'ruang',
            label: t('TesJadwal.filterRoom'),
            allLabel: t('TesJadwal.filterAllRooms'),
            options: options.rooms,
        },
        {
            key: 'status',
            label: t('TesJadwal.filterActive'),
            allLabel: t('TesJadwal.filterAllStates'),
            options: [
                { value: 'aktif', label: t('TesJadwal.sessionOpen') },
                { value: 'nonaktif', label: t('TesJadwal.sessionClosed') },
            ],
        },
    ];

    return (
        <div className="flex flex-col gap-4">
            <DataTable
                columns={columns}
                result={sessions}
                prop="sessions"
                caption={t('TesJadwal.sessionsTitle')}
                searchPlaceholder={t('TesJadwal.sessionSearch')}
                getRowId={(row) => String(row.id)}
                filters={filters}
                toolbar={
                    <>
                        <Button variant="outline" asChild>
                            <a href={links.calendar}>
                                <Icon name="calendar-03" />
                                {t('TesJadwal.calendarTitle')}
                            </a>
                        </Button>
                        <Button variant="outline" asChild>
                            <a href={links.generator}>
                                <Icon name="calendar-plus-01" />
                                {t('TesJadwal.sessionGenerate')}
                            </a>
                        </Button>
                        <Button type="button" onClick={() => setEditing('new')}>
                            <Icon name="add-01" />
                            {t('TesJadwal.sessionAdd')}
                        </Button>
                    </>
                }
                empty={
                    hasAny ? (
                        <EmptyState
                            compact
                            icon="calendar-03:rounded-bulk"
                            title={t('TesJadwal.sessionNoUpcomingTitle')}
                            description={t('TesJadwal.sessionNoUpcomingText')}
                        />
                    ) : (
                        <EmptyState
                            icon="calendar-03:rounded-bulk"
                            title={t('TesJadwal.sessionEmptyTitle')}
                            description={noRooms ? t('TesJadwal.sessionNoRooms') : t('TesJadwal.sessionEmptyText')}
                            action={
                                noRooms ? (
                                    <Button asChild>
                                        <a href={links.rooms}>
                                            <Icon name="door-01" />
                                            {t('TesJadwal.roomAdd')}
                                        </a>
                                    </Button>
                                ) : (
                                    <Button asChild>
                                        <a href={links.generator}>
                                            <Icon name="calendar-plus-01" />
                                            {t('TesJadwal.sessionGenerate')}
                                        </a>
                                    </Button>
                                )
                            }
                        />
                    )
                }
            />

            <FormDialog
                open={editing !== null}
                onOpenChange={(open) => !open && close()}
                title={
                    editing === 'new' || editing === null
                        ? t('TesJadwal.sessionAddTitle')
                        : t('TesJadwal.sessionEditTitle')
                }
                description={
                    editing !== null && editing !== 'new'
                        ? [editing.label, editing.day, editing.time, editing.room.name].filter(Boolean).join(' · ')
                        : undefined
                }
            >
                {editing !== null && (
                    <SessionForm
                        key={editing === 'new' ? 'new' : editing.id}
                        row={editing === 'new' ? null : editing}
                        action={editing === 'new' ? links.create : editing.links.update}
                        onDone={close}
                    />
                )}
            </FormDialog>
        </div>
    );
}

Sesi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
