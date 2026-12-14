import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn, type DataTableFilter } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';

import { listUrl } from './sekolah/list-url';
import { SchoolActions } from './sekolah/SchoolActions';
import { useToggleSchool } from './sekolah/use-toggle-school';
import { SchoolForm } from './sekolah/SchoolForm';
import type { SchoolRow, SekolahProps } from './sekolah/types';

function ActiveBadge({ active }: { active: boolean }) {
    const t = useT();

    return (
        <StatusBadge
            group="active"
            status={active ? 'active' : 'inactive'}
            label={active ? t('Referensi.active') : t('Referensi.inactive')}
            tone={active ? 'success' : 'neutral'}
        />
    );
}

/** State, source and use of the school being edited, with the (de)activate button. */
function SchoolStatus({ school }: { school: SchoolRow }) {
    const t = useT();
    const { toggle, dialog } = useToggleSchool();

    return (
        <section className="flex flex-col gap-3 rounded-lg border p-4" aria-labelledby="status-sekolah">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 id="status-sekolah" className="text-sm font-semibold">
                    {t('Referensi.statusTitle')}
                </h3>
                <ActiveBadge active={school.active} />
            </div>
            <p className="text-sm text-muted-foreground">
                {school.active ? t('Referensi.statusActive') : t('Referensi.statusInactive')}
            </p>
            <p className="text-sm text-muted-foreground">
                {t('Referensi.colSource')}:{' '}
                <span className="text-foreground">{t(`Referensi.source.${school.source}`)}</span>
                {' · '}
                {school.usedBy > 0 ? t('Referensi.usedBy', [school.usedBy]) : t('Referensi.usedByNone')}
            </p>
            <Button
                type="button"
                variant="outline"
                className={school.active ? 'self-start text-destructive' : 'self-start'}
                onClick={() => void toggle(school)}
            >
                <Icon name={school.active ? 'toggle-on' : 'checkmark-circle-02'} />
                {school.active ? t('Referensi.deactivate') : t('Referensi.activate')}
            </Button>
            {dialog}
        </section>
    );
}

/**
 * Sekolah Asal: the SD/MI list applicants choose from. Server-paged table with search (name, NPSN, district),
 * filters (level, province → regency, state); add and edit in a dialog; deactivate hides a school from the
 * registration form. Links to the other-school mapping, the address matching and the import.
 */
export default function Sekolah() {
    const page = usePage<SekolahProps>();
    const { schools, editing: initial, options, defaults, unmapped, links } = page.props;
    const t = useT();
    const [editing, setEditing] = useState<SchoolRow | 'new' | null>(initial);
    const close = () => {
        setEditing(null);
        // The dialog opened at its own address (tambah, <id>/ubah): back to the list's, without a reload, so
        // a refresh or a shared link shows the list and the table's next visit keeps the list address.
        const url = listUrl(page.url, links.index);
        if (url !== null) {
            router.replace({
                url,
                props: (props) => ({ ...props, editing: null }),
                preserveState: true,
                preserveScroll: true,
            });
        }
    };

    const columns: DataTableColumn<SchoolRow>[] = [
        {
            id: 'nama',
            header: t('Referensi.colName'),
            cell: ({ row }) => (
                <div className="flex min-w-48 flex-col gap-0.5 whitespace-normal">
                    <button
                        type="button"
                        className="text-start font-medium underline-offset-4 hover:underline focus-visible:underline"
                        onClick={() => setEditing(row.original)}
                    >
                        {row.original.name}
                    </button>
                    <span className="text-xs text-muted-foreground">
                        {[
                            row.original.level,
                            row.original.ownership && t(`Referensi.ownership.${row.original.ownership}`),
                            row.original.npsn ? t('Referensi.npsnLabel', [row.original.npsn]) : t('Referensi.noNpsn'),
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </span>
                    {row.original.place && <span className="text-sm text-muted-foreground">{row.original.place}</span>}
                </div>
            ),
        },
        {
            id: 'status',
            header: t('Referensi.colStatus'),
            enableSorting: false,
            cell: ({ row }) => <ActiveBadge active={row.original.active} />,
        },
        {
            id: 'aksi',
            header: () => <span className="sr-only">{t('Referensi.colActions')}</span>,
            enableSorting: false,
            cell: ({ row }) => (
                <div className="text-end">
                    <SchoolActions school={row.original} onEdit={() => setEditing(row.original)} />
                </div>
            ),
        },
    ];

    const filters: DataTableFilter[] = [
        {
            key: 'jenjang',
            label: t('Referensi.levelFilter'),
            allLabel: t('Referensi.allLevels'),
            options: options.levels.map((level) => ({ value: level, label: level })),
        },
        {
            key: 'provinsi',
            label: t('Referensi.provinceFilter'),
            allLabel: t('Referensi.allProvinces'),
            options: options.provinces.map((province) => ({ value: province, label: province })),
        },
        ...(options.regencies.length > 0
            ? [
                  {
                      key: 'kabupaten',
                      label: t('Referensi.regencyFilter'),
                      allLabel: t('Referensi.allRegencies'),
                      options: options.regencies.map((regency) => ({ value: regency, label: regency })),
                  },
              ]
            : []),
        {
            key: 'status',
            label: t('Referensi.statusFilter'),
            allLabel: t('Referensi.allStatus'),
            options: [
                { value: 'aktif', label: t('Referensi.active') },
                { value: 'nonaktif', label: t('Referensi.inactive') },
            ],
        },
    ];

    const school = editing === 'new' ? null : editing;

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center gap-2">
                <Button variant="outline" asChild>
                    <a href={links.others}>
                        <Icon name="inbox" />
                        {t('Referensi.others')}
                        {unmapped > 0 && (
                            <Badge variant="outline" className="border-amber-300 text-amber-800 dark:text-amber-200">
                                {t('Referensi.othersWaiting', [unmapped])}
                            </Badge>
                        )}
                    </a>
                </Button>
                <Button variant="outline" asChild>
                    <a href={links.address}>
                        <Icon name="map-pin" />
                        {t('Referensi.addressButton')}
                    </a>
                </Button>
                <Button variant="outline" asChild>
                    <a href={links.import}>
                        <Icon name="file-import" />
                        {t('Referensi.import')}
                    </a>
                </Button>
                <Button type="button" className="sm:ms-auto" onClick={() => setEditing('new')}>
                    <Icon name="add-01" />
                    {t('Referensi.add')}
                </Button>
            </div>

            <DataTable
                columns={columns}
                result={schools}
                prop="schools"
                caption={t('Referensi.tableLabel')}
                searchPlaceholder={t('Referensi.searchLabel')}
                getRowId={(row) => String(row.id)}
                filters={filters}
                empty={
                    <EmptyState
                        compact
                        icon="school:rounded-bulk"
                        title={t('Referensi.emptyTitle')}
                        description={t('Referensi.emptyText')}
                    />
                }
            />

            <Dialog open={editing !== null} onOpenChange={(open) => !open && close()}>
                <DialogContent className="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>{school ? t('Referensi.editTitle') : t('Referensi.addTitle')}</DialogTitle>
                        <DialogDescription>{school ? school.name : t('Referensi.listIntro')}</DialogDescription>
                    </DialogHeader>
                    {school && <SchoolStatus school={school} />}
                    {editing !== null && (
                        <SchoolForm
                            key={school ? school.id : 'new'}
                            school={school}
                            levels={options.levels}
                            province={defaults.province}
                            action={school ? school.links.edit : links.create}
                            regionSearch={links.regionSearch}
                            onDone={close}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}

Sekolah.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
