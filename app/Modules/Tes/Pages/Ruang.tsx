import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { z } from 'zod';

import { EmptyState, InputField, SpmbForm, useSpmbForm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';
import { FormSheet } from '@modules/Pengaturan/Pages/Pendaftaran/FormSheet';
import { ListCard } from '@modules/Pengaturan/Pages/Pendaftaran/ListCard';
import { ResponsiveTable } from '@modules/Pengaturan/Pages/Pendaftaran/ResponsiveTable';
import { RowActions, type RowAction } from '@modules/Pengaturan/Pages/Pendaftaran/RowActions';

import { useSheet, type Crumb } from './jadwal';

export interface RoomRow {
    id: number;
    name: string;
    capacity: number;
    location: string | null;
    isActive: boolean;
    sessionsCount: number;
    urls: { update: string; status: string; destroy: string };
}

export interface RuangProps {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    rooms: RoomRow[];
    limits: { capacityMax: number; nameMax: number; locationMax: number };
    storeUrl: string;
}

const FORM = 'ruang-form';
/** Rules live in RuangController on the server; its messages land on the same fields. */
const schema = z.looseObject({});

/** "Ruang Tes" (`tes.atur`, D-059): the rooms tests take place in; a room's capacity is a new session's quota. */
export default function Ruang() {
    const { rooms, storeUrl } = usePage<SharedProps & RuangProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<{ row: RoomRow | null } | null>(null);

    const actions = (row: RoomRow): RowAction[] => [
        {
            key: 'edit',
            label: t('TesJadwal.common.edit'),
            icon: 'edit-02',
            onSelect: () => setEditing({ row }),
        },
        row.isActive
            ? {
                  key: 'status',
                  label: t('TesJadwal.common.deactivate'),
                  icon: 'view-off',
                  confirm: {
                      title: t('TesJadwal.rooms.deactivateTitle', { name: row.name }),
                      description: t('TesJadwal.rooms.deactivateBody'),
                  },
                  visit: { method: 'put', url: row.urls.status, data: { active: false } },
              }
            : {
                  key: 'status',
                  label: t('TesJadwal.common.activate'),
                  icon: 'checkmark-circle-02',
                  visit: { method: 'put', url: row.urls.status, data: { active: true } },
              },
        {
            key: 'delete',
            label: t('TesJadwal.common.delete'),
            icon: 'delete-02',
            destructive: true,
            confirm: {
                title: t('TesJadwal.rooms.deleteTitle', { name: row.name }),
                description: t('TesJadwal.rooms.deleteBody'),
                destructive: true,
            },
            visit: { method: 'delete', url: row.urls.destroy },
        },
    ];

    const add = (
        <Button type="button" onClick={() => setEditing({ row: null })}>
            <Icon name="add-01" aria-hidden />
            {t('TesJadwal.rooms.add')}
        </Button>
    );

    return (
        <>
            <ListCard
                title={t('TesJadwal.rooms.listTitle')}
                intro={t('TesJadwal.rooms.listIntro')}
                icon="door-01"
                action={rooms.length > 0 ? add : undefined}
            >
                {rooms.length === 0 ? (
                    <EmptyState
                        icon="door-01"
                        title={t('TesJadwal.rooms.emptyTitle')}
                        description={t('TesJadwal.rooms.emptyBody')}
                        action={add}
                        compact
                    />
                ) : (
                    <ResponsiveTable
                        rows={rooms}
                        getId={(row) => row.id}
                        caption={t('TesJadwal.rooms.listTitle')}
                        title={{
                            key: 'name',
                            header: t('TesJadwal.rooms.name'),
                            cell: (row) => (
                                <span className="flex flex-wrap items-center gap-2">
                                    <span className="font-medium break-words">{row.name}</span>
                                    {!row.isActive && <Badge variant="outline">{t('TesJadwal.common.inactive')}</Badge>}
                                </span>
                            ),
                        }}
                        columns={[
                            {
                                key: 'capacity',
                                header: t('TesJadwal.rooms.capacity'),
                                cell: (row) => t('TesJadwal.rooms.capacityValue', { count: row.capacity }),
                                className: 'tabular-nums',
                            },
                            {
                                key: 'location',
                                header: t('TesJadwal.rooms.location'),
                                cell: (row) =>
                                    row.location ?? (
                                        <span className="text-muted-foreground">{t('TesJadwal.rooms.noLocation')}</span>
                                    ),
                            },
                            {
                                key: 'sessions',
                                header: t('TesJadwal.rooms.sessions'),
                                cell: (row) => t('TesJadwal.rooms.sessionsValue', { count: row.sessionsCount }),
                                className: 'tabular-nums',
                            },
                        ]}
                        actions={(row) => <RowActions name={row.name} actions={actions(row)} />}
                    />
                )}
            </ListCard>

            {editing && (
                <RoomForm
                    key={editing.row?.id ?? 'new'}
                    row={editing.row}
                    storeUrl={storeUrl}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

function RoomForm({ row, storeUrl, onClose }: { row: RoomRow | null; storeUrl: string; onClose: () => void }) {
    const t = useT();
    const sheet = useSheet(onClose);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            name: row?.name ?? '',
            capacity: row ? String(row.capacity) : '',
            location: row?.location ?? '',
        },
    });

    return (
        <FormSheet
            {...sheet}
            title={row ? t('TesJadwal.rooms.editTitle', { name: row.name }) : t('TesJadwal.rooms.addTitle')}
            description={t('TesJadwal.rooms.formIntro')}
            formId={FORM}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={FORM}
                form={form}
                action={row ? row.urls.update : storeUrl}
                method={row ? 'put' : 'post'}
                onSuccess={() => sheet.onOpenChange(false)}
                className="flex flex-col gap-5"
            >
                <InputField
                    name="name"
                    label={t('TesJadwal.rooms.name')}
                    description={t('TesJadwal.rooms.nameHelp')}
                    autoComplete="off"
                    required
                />
                <InputField
                    name="capacity"
                    type="number"
                    inputMode="numeric"
                    label={t('TesJadwal.rooms.capacity')}
                    description={t('TesJadwal.rooms.capacityHelp')}
                    required
                />
                <InputField
                    name="location"
                    label={t('TesJadwal.rooms.location')}
                    description={t('TesJadwal.rooms.locationHelp')}
                />
            </SpmbForm>
        </FormSheet>
    );
}

Ruang.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
