import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import { z } from 'zod';

import {
    EmptyState,
    InputField,
    SelectField,
    SpmbForm,
    StatusBadge,
    SwitchField,
    useSpmbForm,
    type StatusTone,
} from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { current, destroy, status, store, update } from '@/routes/pengaturan/tahun-ajaran';
import type { SharedProps } from '@/types';

import { FormSheet } from './Pendaftaran/FormSheet';
import { formatDay } from './Pendaftaran/format';
import { ListCard } from './Pendaftaran/ListCard';
import { ResponsiveTable } from './Pendaftaran/ResponsiveTable';
import { RowActions, type RowAction } from './Pendaftaran/RowActions';
import type { AcademicYearData, TahunAjaranProps } from './Pendaftaran/types';

const FORM_ID = 'tahun-ajaran-form';
const TONES: Record<string, StatusTone> = { draft: 'neutral', active: 'success', archived: 'warning' };

/** Rules live in SaveAcademicYear on the server; its messages land on the same fields. */
const schema = z.looseObject({});

type Editing = { row: AcademicYearData | null } | null;

/**
 * "Tahun ajaran" (`pengaturan.pendaftaran`, D-224): the school's academic years, which one is current, and
 * their status. Rows in use cannot be deleted; the server says so in a toast.
 */
export default function TahunAjaran() {
    const { years, statusOptions, suggestedCode, locale } = usePage<SharedProps & TahunAjaranProps>().props;
    const t = useT();
    const [editing, setEditing] = useState<Editing>(null);
    const day = (value: string | null) => formatDay(value, locale);

    const add = () => setEditing({ row: null });

    const actions = (row: AcademicYearData): RowAction[] => {
        const name = row.name ?? row.code;
        const list: RowAction[] = [
            {
                key: 'edit',
                label: t('PengaturanPendaftaran.common.edit'),
                icon: 'edit-02',
                onSelect: () => setEditing({ row }),
            },
        ];
        if (!row.isCurrent) {
            list.push({
                key: 'current',
                label: t('PengaturanPendaftaran.years.makeCurrent'),
                icon: 'star',
                confirm: {
                    title: t('PengaturanPendaftaran.years.makeCurrentTitle', { name }),
                    description: t('PengaturanPendaftaran.years.makeCurrentBody'),
                },
                visit: { method: 'put', url: current.url(row.id) },
            });
        }
        if (row.status !== 'active') {
            list.push({
                key: 'activate',
                label: t('PengaturanPendaftaran.years.activate'),
                icon: 'checkmark-circle-02',
                confirm: {
                    title: t('PengaturanPendaftaran.years.activateTitle', { name }),
                    description: t('PengaturanPendaftaran.years.activateBody'),
                },
                visit: { method: 'put', url: status.url(row.id), data: { status: 'active' } },
            });
        }
        if (row.status !== 'archived' && !row.isCurrent) {
            list.push({
                key: 'archive',
                label: t('PengaturanPendaftaran.years.archive'),
                icon: 'calendar-block-01',
                confirm: {
                    title: t('PengaturanPendaftaran.years.archiveTitle', { name }),
                    description: t('PengaturanPendaftaran.years.archiveBody'),
                },
                visit: { method: 'put', url: status.url(row.id), data: { status: 'archived' } },
            });
        }
        if (!row.isCurrent) {
            list.push({
                key: 'delete',
                label: t('PengaturanPendaftaran.common.delete'),
                icon: 'delete-02',
                destructive: true,
                confirm: {
                    title: t('PengaturanPendaftaran.years.deleteTitle', { name }),
                    description: t('PengaturanPendaftaran.years.deleteBody'),
                    destructive: true,
                },
                visit: { method: 'delete', url: destroy.url(row.id) },
            });
        }

        return list;
    };

    const dates = (row: AcademicYearData): ReactNode => {
        if (!row.startsOn && !row.endsOn) {
            return <span className="text-muted-foreground">{t('PengaturanPendaftaran.years.noDates')}</span>;
        }

        return `${day(row.startsOn) ?? '…'} – ${day(row.endsOn) ?? '…'}`;
    };

    const addButton = (
        <Button type="button" onClick={add}>
            <Icon name="add-01" aria-hidden />
            {t('PengaturanPendaftaran.years.add')}
        </Button>
    );

    return (
        <div className="flex flex-col gap-6">
            <ListCard
                title={t('PengaturanPendaftaran.years.listTitle')}
                intro={t('PengaturanPendaftaran.years.listIntro')}
                icon="calendar-03"
                action={years.length > 0 ? addButton : undefined}
            >
                {years.length === 0 ? (
                    <EmptyState
                        icon="calendar-03"
                        title={t('PengaturanPendaftaran.years.emptyTitle')}
                        description={t('PengaturanPendaftaran.years.emptyBody')}
                        action={addButton}
                        compact
                    />
                ) : (
                    <ResponsiveTable
                        rows={years}
                        getId={(row) => row.id}
                        caption={t('PengaturanPendaftaran.years.listTitle')}
                        title={{
                            key: 'code',
                            header: t('PengaturanPendaftaran.years.code'),
                            cell: (row) => (
                                <div className="flex flex-col gap-1">
                                    <span className="flex flex-wrap items-center gap-2">
                                        <span className="tabular-nums">{row.code}</span>
                                        {row.isCurrent && (
                                            <Badge>
                                                <Icon name="star" aria-hidden />
                                                {t('PengaturanPendaftaran.years.current')}
                                            </Badge>
                                        )}
                                    </span>
                                    {row.name && !row.name.includes(row.code) && (
                                        <span className="text-sm font-normal text-muted-foreground">{row.name}</span>
                                    )}
                                </div>
                            ),
                        }}
                        columns={[
                            { key: 'dates', header: t('PengaturanPendaftaran.years.dates'), cell: dates },
                            {
                                key: 'status',
                                header: t('PengaturanPendaftaran.common.status'),
                                cell: (row) => (
                                    <StatusBadge
                                        group="academicYear"
                                        status={row.status}
                                        label={row.statusLabel}
                                        tone={TONES[row.status] ?? 'neutral'}
                                    />
                                ),
                            },
                        ]}
                        actions={(row) => <RowActions name={row.name ?? row.code} actions={actions(row)} />}
                    />
                )}
            </ListCard>

            {editing && (
                <YearForm
                    key={editing.row?.id ?? 'new'}
                    row={editing.row}
                    first={years.length === 0}
                    suggestedCode={suggestedCode}
                    statusOptions={statusOptions}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

function YearForm({
    row,
    first,
    suggestedCode,
    statusOptions,
    onClose,
}: {
    row: AcademicYearData | null;
    first: boolean;
    suggestedCode: string;
    statusOptions: TahunAjaranProps['statusOptions'];
    onClose: () => void;
}) {
    const t = useT();
    const [open, setOpen] = useState(true);
    const form = useSpmbForm({
        schema,
        defaultValues: {
            code: row?.code ?? suggestedCode,
            name: row?.name ?? '',
            starts_on: row?.startsOn ?? '',
            ends_on: row?.endsOn ?? '',
            status: row?.status ?? 'active',
            is_current: row?.isCurrent ?? first,
        },
    });
    const close = (next: boolean) => {
        setOpen(next);
        if (!next) {
            window.setTimeout(onClose, 300);
        }
    };

    return (
        <FormSheet
            open={open}
            onOpenChange={close}
            title={
                row
                    ? t('PengaturanPendaftaran.years.editTitle', { name: row.name ?? row.code })
                    : t('PengaturanPendaftaran.years.addTitle')
            }
            description={t('PengaturanPendaftaran.years.formIntro')}
            formId={FORM_ID}
            processing={form.formState.isSubmitting}
        >
            <SpmbForm
                id={FORM_ID}
                form={form}
                action={row ? update.url(row.id) : store.url()}
                method={row ? 'put' : 'post'}
                // The current year stays current: only "Jadikan tahun berjalan" on another row moves the mark.
                transform={(values) => {
                    const data: Record<string, unknown> = { ...values };
                    if (row?.isCurrent) {
                        delete data.is_current;
                    }

                    return data;
                }}
                className="flex flex-col gap-5"
            >
                <InputField
                    name="code"
                    label={t('PengaturanPendaftaran.years.code')}
                    description={t('PengaturanPendaftaran.years.codeHelp')}
                    inputMode="numeric"
                    required
                />
                <InputField
                    name="name"
                    label={t('PengaturanPendaftaran.years.name')}
                    description={t('PengaturanPendaftaran.years.nameHelp')}
                />
                <div className="grid gap-5 sm:grid-cols-2">
                    <InputField name="starts_on" type="date" label={t('PengaturanPendaftaran.years.startsOn')} />
                    <InputField name="ends_on" type="date" label={t('PengaturanPendaftaran.years.endsOn')} />
                </div>
                <SelectField
                    name="status"
                    label={t('PengaturanPendaftaran.years.status')}
                    description={t('PengaturanPendaftaran.years.statusHelp')}
                    options={statusOptions}
                    required
                />
                {!row?.isCurrent && (
                    <SwitchField
                        name="is_current"
                        label={t('PengaturanPendaftaran.years.isCurrent')}
                        description={t('PengaturanPendaftaran.years.isCurrentHelp')}
                    />
                )}
            </SpmbForm>
        </FormSheet>
    );
}

TahunAjaran.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
