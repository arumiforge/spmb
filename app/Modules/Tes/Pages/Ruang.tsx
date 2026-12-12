import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { ActiveBadge } from './jadwal/ActiveBadge';
import { FormDialog } from './jadwal/FormDialog';
import { RoomForm } from './jadwal/RoomForm';
import { RowActions } from './jadwal/RowActions';
import type { RoomRow, RuangProps } from './jadwal/types';

/**
 * Ruang Tes: every room with its capacity, location, sessions and state; add and edit in a dialog, (de)activate
 * and delete (only while no session uses the room). A table on wide screens, cards on phones.
 */
export default function Ruang() {
    const { rooms, editing: initial, limits, links } = usePage<RuangProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<RoomRow | 'new' | null>(() =>
        initial === 'new' ? 'new' : (rooms.find((room) => room.id === initial) ?? null),
    );
    const close = () => setEditing(null);

    const actions = (room: RoomRow) => (
        <RowActions
            name={room.name}
            active={room.active}
            onEdit={() => setEditing(room)}
            toggleUrl={room.links.toggle}
            activateLabel={t('TesJadwal.activate')}
            deactivateLabel={t('TesJadwal.deactivate')}
            deleteUrl={room.links.delete}
            deleteTitle={t('TesJadwal.roomDeleteConfirm', [room.name])}
        />
    );

    const details = (room: RoomRow) => (
        <>
            <div className="font-medium">{room.name}</div>
            {room.location && <div className="text-sm text-muted-foreground">{room.location}</div>}
        </>
    );

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-muted-foreground">
                    {rooms.length > 0 && t('TesJadwal.roomsCount', [rooms.length])}
                </p>
                <div className="flex flex-wrap gap-2">
                    {rooms.length > 0 && (
                        <Button variant="outline" asChild>
                            <a href={links.sessions}>
                                <Icon name="time-schedule" />
                                {t('TesJadwal.sessionsTitle')}
                            </a>
                        </Button>
                    )}
                    <Button type="button" onClick={() => setEditing('new')}>
                        <Icon name="add-01" />
                        {t('TesJadwal.roomAdd')}
                    </Button>
                </div>
            </div>

            <Card className="py-0">
                <CardContent className="px-0">
                    {rooms.length === 0 ? (
                        <EmptyState
                            icon="door-01:rounded-bulk"
                            title={t('TesJadwal.roomEmptyTitle')}
                            description={t('TesJadwal.roomEmptyText')}
                            action={
                                <Button type="button" onClick={() => setEditing('new')}>
                                    <Icon name="add-01" />
                                    {t('TesJadwal.roomAdd')}
                                </Button>
                            }
                        />
                    ) : (
                        <>
                            <Table className="hidden md:table" aria-label={t('TesJadwal.roomsTitle')}>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="ps-6">{t('TesJadwal.roomName')}</TableHead>
                                        <TableHead className="text-end">{t('TesJadwal.roomCapacityShort')}</TableHead>
                                        <TableHead className="text-end">{t('TesJadwal.roomSessions')}</TableHead>
                                        <TableHead className="text-end">{t('TesJadwal.roomOrder')}</TableHead>
                                        <TableHead>{t('TesJadwal.colStatus')}</TableHead>
                                        <TableHead className="pe-6 text-end">
                                            <span className="sr-only">{t('TesJadwal.actions')}</span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rooms.map((room) => (
                                        <TableRow key={room.id}>
                                            <TableCell className="ps-6 whitespace-normal">{details(room)}</TableCell>
                                            <TableCell className="text-end tabular-nums">
                                                {t('TesJadwal.roomCapacityLabel', [room.capacity])}
                                            </TableCell>
                                            <TableCell className="text-end tabular-nums">{room.sessions}</TableCell>
                                            <TableCell className="text-end tabular-nums">{room.sortOrder}</TableCell>
                                            <TableCell>
                                                <ActiveBadge active={room.active} />
                                            </TableCell>
                                            <TableCell className="pe-6 text-end">{actions(room)}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                            <ul className="divide-y md:hidden" aria-label={t('TesJadwal.roomsTitle')}>
                                {rooms.map((room) => (
                                    <li key={room.id} className="flex items-start gap-3 px-4 py-3">
                                        <div className="min-w-0 flex-1">
                                            {details(room)}
                                            <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground">
                                                <span>{t('TesJadwal.roomCapacityLabel', [room.capacity])}</span>
                                                <span>{t('TesJadwal.roomSessionsLabel', [room.sessions])}</span>
                                                <ActiveBadge active={room.active} />
                                            </div>
                                        </div>
                                        {actions(room)}
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </CardContent>
            </Card>

            <FormDialog
                open={editing !== null}
                onOpenChange={(open) => !open && close()}
                title={
                    editing === 'new' || editing === null
                        ? t('TesJadwal.roomAddTitle')
                        : t('TesJadwal.roomEditTitle', [editing.name])
                }
            >
                {editing !== null && (
                    <RoomForm
                        key={editing === 'new' ? 'new' : editing.id}
                        room={editing === 'new' ? null : editing}
                        rooms={rooms}
                        limits={limits}
                        action={editing === 'new' ? links.create : editing.links.update}
                        onDone={close}
                    />
                )}
            </FormDialog>
        </div>
    );
}

Ruang.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
