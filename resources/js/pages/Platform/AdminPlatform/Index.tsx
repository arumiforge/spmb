import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import type { AdminRow, IndexProps } from './types';

/**
 * Platform Admin accounts (`/admin-platform`, central hosts only). Every Platform Admin may manage the others;
 * what they may not do (their own account, the last active admin) is explained on the edit page. On small screens
 * each row becomes a card (DataTable).
 */
export default function Index() {
    const { admins } = usePage<SharedProps & IndexProps>().props;
    const t = useT();

    return (
        <DataTable
            columns={columns(t)}
            result={admins}
            prop="admins"
            caption={t('AdminPlatform.title')}
            searchPlaceholder={t('AdminPlatform.list.search')}
            filters={[
                {
                    key: 'status',
                    label: t('AdminPlatform.list.status'),
                    allLabel: t('AdminPlatform.list.allStatuses'),
                    options: [
                        { value: 'aktif', label: t('AdminPlatform.status.active') },
                        { value: 'nonaktif', label: t('AdminPlatform.status.inactive') },
                    ],
                },
            ]}
            empty={
                <EmptyState
                    compact
                    icon="user-search-01"
                    title={t('AdminPlatform.list.emptyTitle')}
                    description={t('AdminPlatform.list.emptyDescription')}
                />
            }
            getRowId={(row) => String(row.id)}
        />
    );
}

function columns(t: TFunction): DataTableColumn<AdminRow>[] {
    return [
        {
            accessorKey: 'name',
            header: t('AdminPlatform.fields.name'),
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex flex-col">
                    <span className="font-medium">
                        {row.original.name}
                        {row.original.isSelf && (
                            <Badge variant="secondary" className="ms-2">
                                {t('AdminPlatform.you')}
                            </Badge>
                        )}
                    </span>
                    <span className="text-sm text-muted-foreground">{row.original.email}</span>
                </div>
            ),
        },
        {
            id: 'status',
            accessorKey: 'active',
            header: t('AdminPlatform.list.status'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="account"
                    status={row.original.active ? 'active' : 'inactive'}
                    tone={row.original.active ? 'success' : 'neutral'}
                    label={row.original.active ? t('AdminPlatform.status.active') : t('AdminPlatform.status.inactive')}
                />
            ),
        },
        {
            id: 'twoFactor',
            accessorKey: 'twoFactor',
            header: t('AdminPlatform.list.twoFactor'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="twoFactor"
                    status={row.original.twoFactor ? 'on' : 'off'}
                    tone={row.original.twoFactor ? 'success' : 'warning'}
                    label={
                        row.original.twoFactor
                            ? t('AdminPlatform.status.twoFactorOn')
                            : t('AdminPlatform.status.twoFactorOff')
                    }
                />
            ),
        },
        {
            id: 'passkeys',
            accessorKey: 'passkeys',
            header: t('AdminPlatform.list.passkeys'),
            enableSorting: false,
            cell: ({ row }) =>
                row.original.passkeys > 0 ? (
                    t('AdminPlatform.list.passkeyCount', [String(row.original.passkeys)])
                ) : (
                    <span className="text-muted-foreground">{t('AdminPlatform.list.noPasskeys')}</span>
                ),
        },
        {
            accessorKey: 'lastLoginAt',
            header: t('AdminPlatform.list.lastLogin'),
            cell: ({ row }) =>
                row.original.lastLoginAt ? (
                    <time dateTime={row.original.lastLoginAt}>
                        {formatDate(row.original.lastLoginAt, 'id', { dateStyle: 'medium', timeStyle: 'short' })}
                    </time>
                ) : (
                    <span className="text-muted-foreground">{t('AdminPlatform.list.neverLoggedIn')}</span>
                ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">{t('AdminPlatform.list.edit')}</span>,
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row }) => (
                <Button variant="outline" size="sm" asChild>
                    <Link
                        href={`/admin-platform/${row.original.id}/ubah`}
                        aria-label={t('AdminPlatform.list.editLabel', [row.original.name])}
                    >
                        <Icon name="user-edit-01" aria-hidden />
                        {t('AdminPlatform.list.edit')}
                    </Link>
                </Button>
            ),
        },
    ];
}

/** Title action: add a Platform Admin. */
function Actions() {
    const t = useT();

    return (
        <Button asChild>
            <Link href="/admin-platform/tambah">
                <Icon name="user-add-01" aria-hidden />
                {t('AdminPlatform.add')}
            </Link>
        </Button>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout actions={<Actions />}>{page}</AdminLayout>;
