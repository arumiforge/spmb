import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, useConfirm, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import type { TableResult } from '@/lib/table-query';
import { activate, deactivate } from '@/routes/referensi/sekolah';

import { SekolahForm, type OriginSchool, type Option } from './SekolahForm';

/**
 * The school's own list of origin schools (Referensi module): schools applicants come from that are missing
 * from the national list. Staff add, edit, deactivate and reactivate them; nothing is ever deleted.
 */

export interface SekolahProps {
    schools: TableResult<OriginSchool>;
    levels: Option[];
    statuses: Option[];
}

/** "Kec. Susukan, Kabupaten Banjarnegara": the place line of a row. */
export function placeLabel(school: OriginSchool, t: TFunction): string {
    const parts = [
        school.districtName ? t('Referensi.districtShort', [school.districtName]) : null,
        school.regencyName,
    ].filter((part): part is string => Boolean(part));

    return parts.join(', ');
}

/** Columns of the list; their ids are the server's sort keys (`nama`, `npsn`). */
export function schoolColumns(
    t: TFunction,
    onEdit: (school: OriginSchool) => void,
    onToggle: (school: OriginSchool) => void,
): DataTableColumn<OriginSchool>[] {
    return [
        {
            id: 'nama',
            accessorKey: 'name',
            header: t('Referensi.colName'),
            meta: { card: 'title' },
            cell: ({ row }) => <span className="font-medium">{row.original.name}</span>,
        },
        {
            id: 'npsn',
            accessorKey: 'npsn',
            header: t('Referensi.colNpsn'),
            cell: ({ row }) =>
                row.original.npsn ?? <span className="text-muted-foreground">{t('Referensi.noNpsn')}</span>,
        },
        {
            id: 'jenjang',
            header: t('Referensi.colLevel'),
            enableSorting: false,
            cell: ({ row }) => [row.original.levelLabel, row.original.statusLabel].filter(Boolean).join(' · '),
        },
        {
            id: 'tempat',
            header: t('Referensi.colPlace'),
            enableSorting: false,
            cell: ({ row }) => placeLabel(row.original, t),
        },
        {
            id: 'status',
            header: t('Referensi.colStatus'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="originSchool"
                    status={row.original.isActive ? 'active' : 'inactive'}
                    label={t(row.original.isActive ? 'Referensi.active' : 'Referensi.inactive')}
                    tone={row.original.isActive ? 'success' : 'neutral'}
                />
            ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">{t('Referensi.colActions')}</span>,
            meta: { cardLabel: t('Referensi.colActions') },
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex justify-end gap-2 whitespace-nowrap">
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => onEdit(row.original)}
                        aria-label={t('Referensi.editFor', [row.original.name])}
                    >
                        <Icon name="edit-02" aria-hidden />
                        {t('Referensi.edit')}
                    </Button>
                    <Button variant="ghost" size="sm" onClick={() => onToggle(row.original)}>
                        <Icon name={row.original.isActive ? 'cancel-01' : 'refresh'} aria-hidden />
                        {t(row.original.isActive ? 'Referensi.deactivate' : 'Referensi.activate')}
                    </Button>
                </div>
            ),
        },
    ];
}

export default function Sekolah({ schools, levels, statuses }: SekolahProps) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [editing, setEditing] = useState<OriginSchool | null>(null);
    const [open, setOpen] = useState(false);

    const openForm = (school: OriginSchool | null) => {
        setEditing(school);
        setOpen(true);
    };

    const toggle = async (school: OriginSchool) => {
        const off = school.isActive;
        const ok = await confirm({
            title: t(off ? 'Referensi.deactivateAsk' : 'Referensi.activateAsk', [school.name]),
            description: t(off ? 'Referensi.deactivateText' : 'Referensi.activateText'),
            confirmLabel: t(off ? 'Referensi.deactivate' : 'Referensi.activate'),
            cancelLabel: t('Referensi.cancel'),
            tone: off ? 'destructive' : 'default',
        });

        if (ok) {
            router.post((off ? deactivate : activate).url(school.id), {}, { preserveScroll: true });
        }
    };

    const columns = schoolColumns(t, openForm, (school) => void toggle(school));
    const addButton = (
        <Button onClick={() => openForm(null)}>
            <Icon name="add-01" aria-hidden />
            {t('Referensi.add')}
        </Button>
    );

    return (
        <div className="flex flex-col gap-6">
            <DataTable
                columns={columns}
                result={schools}
                prop="schools"
                caption={t('Referensi.tableLabel')}
                searchPlaceholder={t('Referensi.search')}
                getRowId={(row) => String(row.id)}
                toolbar={addButton}
                filters={[
                    {
                        key: 'status',
                        label: t('Referensi.statusFilter'),
                        options: [
                            { value: 'aktif', label: t('Referensi.active') },
                            { value: 'nonaktif', label: t('Referensi.inactive') },
                        ],
                    },
                    { key: 'jenjang', label: t('Referensi.levelFilter'), options: levels },
                ]}
                empty={
                    <EmptyState
                        icon="school:rounded-bulk"
                        title={t('Referensi.emptyTitle')}
                        description={t('Referensi.emptyText')}
                        action={addButton}
                    />
                }
            />

            <SekolahForm school={editing} open={open} onOpenChange={setOpen} levels={levels} statuses={statuses} />
            {dialog}
        </div>
    );
}

Sekolah.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
