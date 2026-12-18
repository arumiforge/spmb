import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Notice } from '@/components/admin/Notice';
import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import type { IndexProps, UserRow } from './types';

/**
 * Staff accounts of the school (pengguna.view). Support accounts of the platform are never listed (the server
 * leaves them out). On small screens each row becomes a card (DataTable).
 */
export default function Index() {
    const { users, roleOptions, limitReached } = usePage<SharedProps & IndexProps>().props;
    const t = useT();

    return (
        <div className="flex flex-col gap-4">
            {limitReached && <Notice tone="warning">{t('Pengguna.list.limitReached')}</Notice>}

            <DataTable
                columns={columns(t)}
                result={users}
                prop="users"
                caption={t('Pengguna.title')}
                searchPlaceholder={t('Pengguna.list.search')}
                filters={[
                    {
                        key: 'peran',
                        label: t('Pengguna.list.role'),
                        options: roleOptions,
                        allLabel: t('Pengguna.list.allRoles'),
                    },
                    {
                        key: 'status',
                        label: t('Pengguna.list.status'),
                        allLabel: t('Pengguna.list.allStatuses'),
                        options: [
                            { value: 'aktif', label: t('Pengguna.status.active') },
                            { value: 'nonaktif', label: t('Pengguna.status.inactive') },
                        ],
                    },
                ]}
                empty={
                    <EmptyState
                        compact
                        icon="user-search-01"
                        title={t('Pengguna.list.emptyTitle')}
                        description={t('Pengguna.list.emptyDescription')}
                    />
                }
                getRowId={(row) => String(row.id)}
            />
        </div>
    );
}

function columns(t: TFunction): DataTableColumn<UserRow>[] {
    return [
        {
            accessorKey: 'name',
            header: t('Pengguna.fields.name'),
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex flex-col">
                    <span className="font-medium">
                        {row.original.name}
                        {row.original.isSelf && (
                            <Badge variant="secondary" className="ms-2">
                                {t('Pengguna.you')}
                            </Badge>
                        )}
                    </span>
                    <span className="text-sm text-muted-foreground">
                        {[row.original.username, row.original.email].filter(Boolean).join(' · ')}
                    </span>
                </div>
            ),
        },
        {
            id: 'roles',
            accessorKey: 'roles',
            header: t('Pengguna.fields.roles'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex flex-wrap gap-1">
                    {row.original.roles.map((role) => (
                        <Badge key={role} variant="outline">
                            {role}
                        </Badge>
                    ))}
                </div>
            ),
        },
        {
            id: 'status',
            accessorKey: 'active',
            header: t('Pengguna.list.status'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="account"
                    status={row.original.active ? 'active' : 'inactive'}
                    tone={row.original.active ? 'success' : 'neutral'}
                    label={row.original.active ? t('Pengguna.status.active') : t('Pengguna.status.inactive')}
                />
            ),
        },
        {
            id: 'twoFactor',
            accessorKey: 'twoFactor',
            header: t('Pengguna.list.twoFactor'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="twoFactor"
                    status={row.original.twoFactor ? 'on' : 'off'}
                    tone={row.original.twoFactor ? 'success' : 'warning'}
                    label={
                        row.original.twoFactor ? t('Pengguna.status.twoFactorOn') : t('Pengguna.status.twoFactorOff')
                    }
                />
            ),
        },
        {
            accessorKey: 'lastLoginAt',
            header: t('Pengguna.list.lastLogin'),
            cell: ({ row }) =>
                row.original.lastLoginAt ? (
                    <time dateTime={row.original.lastLoginAt}>
                        {formatDate(row.original.lastLoginAt, 'id', { dateStyle: 'medium', timeStyle: 'short' })}
                    </time>
                ) : (
                    <span className="text-muted-foreground">{t('Pengguna.list.neverLoggedIn')}</span>
                ),
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">{t('Pengguna.list.edit')}</span>,
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row }) =>
                row.original.canEdit ? (
                    <Button variant="outline" size="sm" asChild>
                        <Link
                            href={`/pengguna/${row.original.id}/ubah`}
                            aria-label={t('Pengguna.list.editLabel', [row.original.name])}
                        >
                            <Icon name="user-edit-01" aria-hidden />
                            {t('Pengguna.list.edit')}
                        </Link>
                    </Button>
                ) : null,
        },
    ];
}

/** Title actions: add an account and, for holders of `sistem.keamanan`, the security page. */
function Actions() {
    const { canCreate, limitReached, canManageSecurity } = usePage<SharedProps & IndexProps>().props;
    const t = useT();

    return (
        <>
            {canManageSecurity && (
                <Button variant="outline" asChild>
                    <Link href="/pengguna/keamanan">
                        <Icon name="security-check" aria-hidden />
                        {t('Pengguna.list.security')}
                    </Link>
                </Button>
            )}
            {canCreate &&
                (limitReached ? (
                    <Button disabled>
                        <Icon name="user-add-01" aria-hidden />
                        {t('Pengguna.add')}
                    </Button>
                ) : (
                    <Button asChild>
                        <Link href="/pengguna/tambah">
                            <Icon name="user-add-01" aria-hidden />
                            {t('Pengguna.add')}
                        </Link>
                    </Button>
                ))}
        </>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout actions={<Actions />}>{page}</AdminLayout>;
