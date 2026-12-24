import { Link, router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { z } from 'zod';

import {
    CheckboxField,
    EmptyState,
    InputField,
    SelectField,
    SpmbForm,
    TextareaField,
    useSpmbForm,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Form } from '@/components/ui/form';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { FormSheet } from '@modules/Pengaturan/Pages/Pendaftaran/FormSheet';
import { formatDay } from '@modules/Pengaturan/Pages/Pendaftaran/format';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';
import { ResponsiveTable } from '@modules/Pengaturan/Pages/Pendaftaran/ResponsiveTable';
import { RowActions, type RowAction } from '@modules/Pengaturan/Pages/Pendaftaran/RowActions';

import { timeRange, useSheet, type Crumb } from './jadwal';

export interface SessionRow {
    id: number;
    name: string;
    date: string;
    startsAt: string;
    endsAt: string;
    roomId: number;
    roomName: string;
    quota: number;
    filled: number;
    free: number;
    waveId: number | null;
    waveName: string | null;
    label: string | null;
    notes: string | null;
    isActive: boolean;
    isPast: boolean;
    urls: { update: string; status: string; destroy: string };
}

export interface SessionRoom {
    id: number;
    name: string;
    capacity: number;
    isActive: boolean;
}

export interface SesiFilters {
    from: string;
    to: string;
    room: string;
    /** A wave id, `tanpa` (sessions for every wave) or empty. */
    wave: string;
    /** `aktif`, `nonaktif` or empty. */
    status: string;
}

export interface SesiProps {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    hasYear: boolean;
    filters: SesiFilters;
    sessions: SessionRow[];
    pagination: { page: number; lastPage: number; total: number; previous: string | null; next: string | null } | null;
    rooms: SessionRoom[];
    waves: { id: number; name: string }[];
    limits: { quotaMax: number; labelMax: number; notesMax: number };
    urls: { index: string; store: string; rooms: string };
}

const FORM = 'sesi-form';
/** Select value for "no choice" (a select item cannot be empty). */
const ALL = 'semua';
/** Rules live in SaveSession on the server; its messages land on the same fields. */
const schema = z.looseObject({});

/** The list's query string: `dari` is always sent (empty means every date), the other filters only when set. */
function query(values: Record<string, unknown>): Record<string, string> {
    return Object.fromEntries(
        Object.entries(values)
            .filter(([key, value]) => value !== ALL && (key === 'dari' || (typeof value === 'string' && value !== '')))
            .map(([key, value]) => [key, typeof value === 'string' ? value : '']),
    );
}

/**
 * "Sesi Tes" (`tes.atur`, D-059, D-061, D-064): one room on one date and time. No session on a holiday or over
 * another session of the same room; the quota never drops below the participants; moving a session that has
 * participants needs a confirmation; a session with participants is switched off, not deleted.
 */
export default function Sesi() {
    const { hasYear, filters, sessions, pagination, rooms, waves, urls, locale } = usePage<SharedProps & SesiProps>()
        .props;
    const t = useT();
    const [editing, setEditing] = useState<{ row: SessionRow | null } | null>(null);
    const filtered = Object.values(filters).some((value) => value !== '');
    const canAdd = hasYear && rooms.some((room) => room.isActive);

    const actions = (row: SessionRow): RowAction[] => [
        { key: 'edit', label: t('TesJadwal.common.edit'), icon: 'edit-02', onSelect: () => setEditing({ row }) },
        row.isActive
            ? {
                  key: 'status',
                  label: t('TesJadwal.common.deactivate'),
                  icon: 'view-off',
                  confirm: {
                      title: t('TesJadwal.sessions.deactivateTitle', { name: row.name }),
                      description: t('TesJadwal.sessions.deactivateBody'),
                  },
                  visit: { method: 'put', url: row.urls.status, data: { active: false } },
              }
            : {
                  key: 'status',
                  label: t('TesJadwal.common.activate'),
                  icon: 'checkmark-circle-02',
                  confirm: {
                      title: t('TesJadwal.sessions.activateTitle', { name: row.name }),
                      description: t('TesJadwal.sessions.activateBody'),
                  },
                  visit: { method: 'put', url: row.urls.status, data: { active: true } },
              },
        {
            key: 'delete',
            label: t('TesJadwal.common.delete'),
            icon: 'delete-02',
            destructive: true,
            confirm: {
                title: t('TesJadwal.sessions.deleteTitle', { name: row.name }),
                description: t('TesJadwal.sessions.deleteBody'),
                destructive: true,
            },
            visit: { method: 'delete', url: row.urls.destroy },
        },
    ];

    const add = canAdd ? (
        <Button type="button" onClick={() => setEditing({ row: null })}>
            <Icon name="add-01" aria-hidden />
            {t('TesJadwal.sessions.add')}
        </Button>
    ) : undefined;

    const seats = (row: SessionRow) =>
        row.free > 0
            ? t('TesJadwal.sessions.seatsLeft', { filled: row.filled, quota: row.quota, free: row.free })
            : t('TesJadwal.sessions.seatsFull', { filled: row.filled, quota: row.quota });

    return (
        <div className="flex flex-col gap-6">
            {!hasYear && (
                <p role="status" className="rounded-lg border border-dashed p-4 text-sm">
                    {t('TesJadwal.sessions.noYear')}
                </p>
            )}
            {hasYear && !rooms.some((room) => room.isActive) && (
                <p role="status" className="rounded-lg border border-dashed p-4 text-sm">
                    {t('TesJadwal.sessions.noRooms')}{' '}
                    <Link href={urls.rooms} className="font-medium underline">
                        {t('TesJadwal.rooms.title')}
                    </Link>
                </p>
            )}

            <ListCard
                title={t('TesJadwal.sessions.listTitle')}
                intro={t('TesJadwal.sessions.listIntro')}
                icon="clock-01"
                action={add}
            >
                {hasYear && <Filters filters={filters} rooms={rooms} waves={waves} indexUrl={urls.index} />}

                {sessions.length === 0 ? (
                    <EmptyState
                        icon="clock-01"
                        title={t(filtered ? 'TesJadwal.sessions.noMatchTitle' : 'TesJadwal.sessions.emptyTitle')}
                        description={t(filtered ? 'TesJadwal.sessions.noMatchBody' : 'TesJadwal.sessions.emptyBody')}
                        action={add}
                        compact
                    />
                ) : (
                    <ResponsiveTable
                        rows={sessions}
                        getId={(row) => row.id}
                        caption={t('TesJadwal.sessions.listTitle')}
                        title={{
                            key: 'date',
                            header: t('TesJadwal.sessions.date'),
                            cell: (row) => (
                                <span className="flex flex-col gap-1">
                                    <span className="font-medium">{formatDay(row.date, locale)}</span>
                                    <span className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                        <span className="tabular-nums">{timeRange(row.startsAt, row.endsAt)}</span>
                                        {row.label && <span>{row.label}</span>}
                                        {!row.isActive && (
                                            <Badge variant="outline">{t('TesJadwal.sessions.closed')}</Badge>
                                        )}
                                        {row.isPast && (
                                            <Badge variant="secondary">{t('TesJadwal.sessions.past')}</Badge>
                                        )}
                                    </span>
                                </span>
                            ),
                        }}
                        columns={[
                            { key: 'room', header: t('TesJadwal.sessions.room'), cell: (row) => row.roomName },
                            {
                                key: 'wave',
                                header: t('TesJadwal.sessions.wave'),
                                cell: (row) => row.waveName ?? t('TesJadwal.sessions.waveAll'),
                            },
                            {
                                key: 'filled',
                                header: t('TesJadwal.sessions.filled'),
                                cell: seats,
                                className: 'tabular-nums',
                            },
                        ]}
                        actions={(row) => <RowActions name={row.name} actions={actions(row)} />}
                    />
                )}

                {pagination && pagination.lastPage > 1 && (
                    <nav className="mt-4 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <span>{t('TesJadwal.common.page', { page: pagination.page, last: pagination.lastPage })}</span>
                        <span className="flex gap-2">
                            {pagination.previous && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={pagination.previous} preserveScroll>
                                        {t('TesJadwal.common.previous')}
                                    </Link>
                                </Button>
                            )}
                            {pagination.next && (
                                <Button asChild variant="outline" size="sm">
                                    <Link href={pagination.next} preserveScroll>
                                        {t('TesJadwal.common.next')}
                                    </Link>
                                </Button>
                            )}
                        </span>
                    </nav>
                )}
            </ListCard>

            {editing && (
                <SessionForm
                    key={editing.row?.id ?? 'new'}
                    row={editing.row}
                    rooms={rooms}
                    waves={waves}
                    storeUrl={urls.store}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

function Filters({
    filters,
    rooms,
    waves,
    indexUrl,
}: {
    filters: SesiFilters;
    rooms: SessionRoom[];
    waves: SesiProps['waves'];
    indexUrl: string;
}) {
    const t = useT();
    const form = useSpmbForm({
        schema,
        defaultValues: {
            dari: filters.from,
            sampai: filters.to,
            ruang: filters.room === '' ? ALL : filters.room,
            gelombang: filters.wave === '' ? ALL : filters.wave,
            status: filters.status === '' ? ALL : filters.status,
        },
    });
    const all = { value: ALL, label: t('TesJadwal.common.all') };

    return (
        <Form {...form}>
            <form
                onSubmit={form.handleSubmit((values) => router.get(indexUrl, query(values), { preserveScroll: true }))}
                className="mb-4 grid gap-3 rounded-lg border p-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end"
                aria-label={t('TesJadwal.common.filter')}
            >
                <InputField name="dari" type="date" label={t('TesJadwal.sessions.filterFrom')} />
                <InputField name="sampai" type="date" label={t('TesJadwal.sessions.filterTo')} />
                <SelectField
                    name="ruang"
                    label={t('TesJadwal.sessions.filterRoom')}
                    options={[all, ...rooms.map((room) => ({ value: String(room.id), label: room.name }))]}
                />
                <SelectField
                    name="gelombang"
                    label={t('TesJadwal.sessions.filterWave')}
                    options={[
                        all,
                        { value: 'tanpa', label: t('TesJadwal.sessions.filterWaveNone') },
                        ...waves.map((wave) => ({ value: String(wave.id), label: wave.name })),
                    ]}
                />
                <SelectField
                    name="status"
                    label={t('TesJadwal.sessions.filterStatus')}
                    options={[
                        all,
                        { value: 'aktif', label: t('TesJadwal.common.active') },
                        { value: 'nonaktif', label: t('TesJadwal.common.inactive') },
                    ]}
                />
                <div className="flex flex-wrap gap-2">
                    <Button type="submit">{t('TesJadwal.common.filter')}</Button>
                    <Button type="button" variant="ghost" onClick={() => router.get(indexUrl, { dari: '' })}>
                        {t('TesJadwal.common.reset')}
                    </Button>
                </div>
            </form>
        </Form>
    );
}

function SessionForm({
    row,
    rooms,
    waves,
    storeUrl,
    onClose,
}: {
    row: SessionRow | null;
    rooms: SessionRoom[];
    waves: SesiProps['waves'];
    storeUrl: string;
    onClose: () => void;
}) {
    const t = useT();
    const sheet = useSheet(onClose);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            test_date: row?.date ?? '',
            starts_at: row?.startsAt ?? '',
            ends_at: row?.endsAt ?? '',
            room_id: row ? String(row.roomId) : '',
            quota: row ? String(row.quota) : '',
            wave_id: row?.waveId ? String(row.waveId) : ALL,
            label: row?.label ?? '',
            notes: row?.notes ?? '',
            confirmed: false,
        },
    });
    const roomOptions = rooms
        .filter((room) => room.isActive || room.id === row?.roomId)
        .map((room) => ({
            value: String(room.id),
            label: room.isActive
                ? t('TesJadwal.sessions.roomOption', { name: room.name, count: room.capacity })
                : t('TesJadwal.sessions.roomOptionInactive', { name: room.name }),
        }));

    return (
        <FormSheet
            {...sheet}
            title={row ? t('TesJadwal.sessions.editTitle') : t('TesJadwal.sessions.addTitle')}
            description={t('TesJadwal.sessions.formIntro')}
            formId={FORM}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={FORM}
                form={form}
                action={row ? row.urls.update : storeUrl}
                method={row ? 'put' : 'post'}
                transform={(values) => ({
                    ...values,
                    room_id: values.room_id === '' ? null : Number(values.room_id),
                    quota: values.quota === '' ? null : Number(values.quota),
                    wave_id: values.wave_id === ALL ? null : Number(values.wave_id),
                })}
                onSuccess={() => sheet.onOpenChange(false)}
                className="flex flex-col gap-5"
            >
                <InputField name="test_date" type="date" label={t('TesJadwal.sessions.date')} required />
                <div className="grid grid-cols-2 gap-3">
                    <InputField name="starts_at" type="time" label={t('TesJadwal.sessions.startsAt')} required />
                    <InputField name="ends_at" type="time" label={t('TesJadwal.sessions.endsAt')} required />
                </div>
                <SelectField name="room_id" label={t('TesJadwal.sessions.room')} options={roomOptions} required />
                <InputField
                    name="quota"
                    type="number"
                    inputMode="numeric"
                    label={t('TesJadwal.sessions.quota')}
                    description={t('TesJadwal.sessions.quotaHelp')}
                />
                <SelectField
                    name="wave_id"
                    label={t('TesJadwal.sessions.wave')}
                    description={t('TesJadwal.sessions.waveHelp')}
                    options={[
                        { value: ALL, label: t('TesJadwal.sessions.waveAll') },
                        ...waves.map((wave) => ({ value: String(wave.id), label: wave.name })),
                    ]}
                />
                <InputField
                    name="label"
                    label={t('TesJadwal.sessions.label')}
                    description={t('TesJadwal.sessions.labelHelp')}
                />
                <TextareaField
                    name="notes"
                    label={t('TesJadwal.sessions.notes')}
                    description={t('TesJadwal.sessions.notesHelp')}
                />
                {row && row.filled > 0 && (
                    <CheckboxField
                        name="confirmed"
                        label={t('TesJadwal.sessions.confirmed', { count: row.filled })}
                        description={t('TesJadwal.sessions.confirmedHelp')}
                    />
                )}
            </SpmbForm>
        </FormSheet>
    );
}

Sesi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
