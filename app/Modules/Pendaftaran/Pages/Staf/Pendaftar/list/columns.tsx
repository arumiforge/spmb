import { Link } from '@inertiajs/react';

import { StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import type { TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';

import type { RegistrationRow } from './types';

/** Columns of Data Pendaftar; the ids `nomor`, `nama` and `daftar` are the server's sort keys (D-250). */
export function registrationColumns(t: TFunction): DataTableColumn<RegistrationRow>[] {
    return [
        {
            id: 'nama',
            accessorKey: 'name',
            header: t('PendaftaranStafDaftar.columns.name'),
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex flex-wrap items-center gap-2">
                    <Link
                        href={row.original.url}
                        className="font-medium text-primary underline-offset-4 hover:underline"
                        aria-label={t('PendaftaranStafDaftar.openLabel', [row.original.name])}
                    >
                        {row.original.name}
                    </Link>
                    {row.original.possibleDuplicate && (
                        <Badge variant="outline" title={t('PendaftaranStafDaftar.duplicateHint')}>
                            {t('PendaftaranStafDaftar.duplicate')}
                        </Badge>
                    )}
                </div>
            ),
        },
        {
            id: 'nomor',
            accessorKey: 'number',
            header: t('PendaftaranStafDaftar.columns.number'),
            cell: ({ row }) => <span className="font-mono text-sm tabular-nums">{row.original.number}</span>,
        },
        {
            id: 'wave',
            accessorKey: 'wave',
            header: t('PendaftaranStafDaftar.columns.wave'),
            enableSorting: false,
        },
        {
            id: 'classType',
            accessorKey: 'classType',
            header: t('PendaftaranStafDaftar.columns.classType'),
            enableSorting: false,
        },
        {
            id: 'originSchool',
            accessorKey: 'originSchool',
            header: t('PendaftaranStafDaftar.columns.originSchool'),
            enableSorting: false,
            cell: ({ row }) =>
                row.original.originSchool ?? (
                    <span className="text-muted-foreground">{t('PendaftaranStafDaftar.noOriginSchool')}</span>
                ),
        },
        {
            id: 'daftar',
            accessorKey: 'registeredAt',
            header: t('PendaftaranStafDaftar.columns.registeredAt'),
            cell: ({ row }) => (
                <time dateTime={row.original.registeredAt} className="whitespace-nowrap">
                    {formatDate(row.original.registeredAt, 'id', { dateStyle: 'medium', timeStyle: 'short' })}
                </time>
            ),
        },
        {
            id: 'status',
            accessorKey: 'status',
            header: t('PendaftaranStafDaftar.columns.status'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge group="applicant" status={row.original.status.value} label={row.original.status.label} />
            ),
        },
        {
            id: 'documents',
            accessorKey: 'documents',
            header: t('PendaftaranStafDaftar.columns.documents'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="documents"
                    status={row.original.documents.value}
                    label={row.original.documents.label}
                />
            ),
        },
    ];
}
