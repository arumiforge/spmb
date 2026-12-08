import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

import { initials } from './pengguna-form';

export interface UserRow {
    id: number;
    name: string;
    username: string;
    email: string;
    roles: Array<{ key: string; title: string }>;
    active: boolean;
    twoFactor: boolean;
    lastActive: string | null;
    self: boolean;
    editUrl: string;
}

type IndexProps = PageProps<{
    users: TableResult<UserRow>;
    roles: Array<{ value: string; label: string }>;
    canCreate: boolean;
    canEdit: boolean;
    createUrl: string;
}>;

/** Staff accounts: search, filter by role and status, roles as badges. */
export default function Index() {
    const { users, roles, canCreate, canEdit, createUrl } = usePage<IndexProps>().props;
    const t = useT();

    const columns: DataTableColumn<UserRow>[] = [
        {
            id: 'nama',
            header: t('Pengguna.colName'),
            cell: ({ row }) => (
                <div className="flex min-w-48 items-center gap-3">
                    <span
                        aria-hidden="true"
                        className="flex size-9 shrink-0 items-center justify-center rounded-full bg-muted text-sm font-semibold"
                    >
                        {initials(row.original.name)}
                    </span>
                    <div className="min-w-0">
                        <p className="truncate font-medium">
                            {row.original.name}
                            {row.original.self && (
                                <span className="ms-1 text-xs font-normal text-muted-foreground">
                                    ({t('Pengguna.you')})
                                </span>
                            )}
                        </p>
                        <p className="truncate text-muted-foreground">{row.original.email}</p>
                    </div>
                </div>
            ),
        },
        {
            id: 'peran',
            header: t('Pengguna.colRoles'),
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex min-w-40 flex-wrap gap-1">
                    {row.original.roles.map((role) => (
                        <Badge key={role.key} variant="secondary">
                            {role.title}
                        </Badge>
                    ))}
                </div>
            ),
        },
        {
            id: 'status',
            header: t('Pengguna.colStatus'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="user"
                    status={row.original.active ? 'active' : 'inactive'}
                    label={row.original.active ? t('Pengguna.active') : t('Pengguna.inactive')}
                    tone={row.original.active ? 'success' : 'danger'}
                />
            ),
        },
        {
            id: 'duaLangkah',
            header: t('Pengguna.colTwoFactor'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="twoFactor"
                    status={row.original.twoFactor ? 'on' : 'off'}
                    label={row.original.twoFactor ? t('Pengguna.on') : t('Pengguna.off')}
                    tone={row.original.twoFactor ? 'success' : 'neutral'}
                />
            ),
        },
        {
            id: 'terakhir',
            header: t('Pengguna.colLastActive'),
            cell: ({ row }) => <span className="whitespace-nowrap">{row.original.lastActive ?? '–'}</span>,
        },
        ...(canEdit
            ? [
                  {
                      id: 'aksi',
                      header: () => <span className="sr-only">{t('Pengguna.colActions')}</span>,
                      enableSorting: false,
                      cell: ({ row }) => (
                          <div className="text-end">
                              <Button variant="outline" size="sm" asChild>
                                  <a
                                      href={row.original.editUrl}
                                      aria-label={`${t('Pengguna.edit')} ${row.original.name}`}
                                  >
                                      <Icon name="user-edit-01" />
                                      {t('Pengguna.edit')}
                                  </a>
                              </Button>
                          </div>
                      ),
                  } satisfies DataTableColumn<UserRow>,
              ]
            : []),
    ];

    return (
        <DataTable
            columns={columns}
            result={users}
            prop="users"
            caption={t('Pengguna.tableLabel')}
            searchPlaceholder={t('Pengguna.searchLabel')}
            getRowId={(row) => String(row.id)}
            filters={[
                { key: 'peran', label: t('Pengguna.roleFilter'), allLabel: t('Pengguna.allRoles'), options: roles },
                {
                    key: 'status',
                    label: t('Pengguna.statusFilter'),
                    allLabel: t('Pengguna.allStatus'),
                    options: [
                        { value: 'aktif', label: t('Pengguna.active') },
                        { value: 'nonaktif', label: t('Pengguna.inactive') },
                    ],
                },
            ]}
            toolbar={
                canCreate && (
                    <Button asChild>
                        <a href={createUrl}>
                            <Icon name="user-add-01" />
                            {t('Pengguna.add')}
                        </a>
                    </Button>
                )
            }
            empty={
                <EmptyState
                    compact
                    icon="inbox:rounded-bulk"
                    title={t('Pengguna.emptyListTitle')}
                    description={t('Pengguna.emptyListText')}
                />
            }
        />
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
