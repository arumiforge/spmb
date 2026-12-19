import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState } from '@/components/spmb';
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
 * the same rows as Excel or CSV (D-252).
 */
export default function Index() {
    const { registrations, options, canExport, exportUrl } = usePage<SharedProps & IndexProps>().props;
    const t = useT();

    return (
        <div className="flex flex-col gap-4">
            <DataTable
                columns={registrationColumns(t)}
                result={registrations}
                prop="registrations"
                caption={t('PendaftaranStafDaftar.title')}
                searchPlaceholder={t('PendaftaranStafDaftar.search')}
                toolbar={canExport ? <ExportButtons meta={registrations.meta} exportUrl={exportUrl} /> : undefined}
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
