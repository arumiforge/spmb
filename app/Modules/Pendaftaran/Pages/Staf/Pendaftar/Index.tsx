import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { registrationColumns } from './list/columns';
import { ExportButtons } from './list/ExportButtons';
import type { IndexProps } from './list/types';

/**
 * Data Pendaftar (pendaftar.view, D-250): every registration of the chosen academic year (the current one by
 * default), with search by registration number, name or NISN and filters by wave, class, status, documents and
 * possible duplicates. On small screens each row becomes a card (DataTable). Holders of pendaftar.export download
 * the same rows as Excel or CSV (D-252); holders of pendaftar.create add one with the backup form (D-254).
 */
export default function Index() {
    const { registrations, options, canExport, exportUrl, can } = usePage<SharedProps & IndexProps>().props;
    const t = useT();
    const canAdd = can.includes('pendaftar.create');
    const toolbar =
        canAdd || canExport ? (
            <div className="flex flex-wrap items-center gap-2">
                {canAdd ? (
                    <Button asChild>
                        <Link href="/admin/pendaftar/tambah" data-testid="pendaftar-tambah">
                            <Icon name="user-add-01" aria-hidden="true" />
                            {t('PendaftaranStafDaftar.add')}
                        </Link>
                    </Button>
                ) : null}
                {canExport ? <ExportButtons meta={registrations.meta} exportUrl={exportUrl} /> : null}
            </div>
        ) : undefined;

    return (
        <div className="flex flex-col gap-4">
            <DataTable
                columns={registrationColumns(t)}
                result={registrations}
                prop="registrations"
                caption={t('PendaftaranStafDaftar.title')}
                searchPlaceholder={t('PendaftaranStafDaftar.search')}
                toolbar={toolbar}
                filters={[
                    {
                        key: 'tahun',
                        label: t('PendaftaranStafDaftar.filters.year'),
                        allLabel: t('PendaftaranStafDaftar.filters.currentYear'),
                        options: options.years,
                    },
                    {
                        key: 'gelombang',
                        label: t('PendaftaranStafDaftar.filters.wave'),
                        allLabel: t('PendaftaranStafDaftar.filters.allWaves'),
                        options: options.waves,
                    },
                    {
                        key: 'kelas',
                        label: t('PendaftaranStafDaftar.filters.classType'),
                        allLabel: t('PendaftaranStafDaftar.filters.allClasses'),
                        options: options.classes,
                    },
                    {
                        key: 'status',
                        label: t('PendaftaranStafDaftar.filters.status'),
                        allLabel: t('PendaftaranStafDaftar.filters.allStatuses'),
                        options: options.statuses,
                    },
                    {
                        key: 'berkas',
                        label: t('PendaftaranStafDaftar.filters.documents'),
                        allLabel: t('PendaftaranStafDaftar.filters.allDocuments'),
                        options: options.documents,
                    },
                    {
                        key: 'ganda',
                        label: t('PendaftaranStafDaftar.filters.duplicates'),
                        allLabel: t('PendaftaranStafDaftar.filters.allRows'),
                        options: [{ value: '1', label: t('PendaftaranStafDaftar.filters.duplicatesOnly') }],
                    },
                ]}
                empty={
                    <EmptyState
                        compact
                        icon="user-search-01"
                        title={t('PendaftaranStafDaftar.empty.title')}
                        description={t('PendaftaranStafDaftar.empty.description')}
                    />
                }
                getRowId={(row) => String(row.id)}
            />
        </div>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
