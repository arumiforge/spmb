import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { schoolTone } from './status';
import type { IndexProps, SchoolRow } from './types';

/**
 * Schools on the platform (`/sekolah`, central hosts only): central data only (name, code, primary domain, status,
 * plan, date), never anything from a school's own database. On small screens each row becomes a card (DataTable).
 */
export default function Index() {
    const { schools, statuses } = usePage<SharedProps & IndexProps>().props;
    const t = useT();

    return (
        <DataTable
            columns={columns(t)}
            result={schools}
            prop="schools"
            caption={t('PlatformSekolah.title')}
            searchPlaceholder={t('PlatformSekolah.list.search')}
            filters={[
                {
                    key: 'status',
                    label: t('PlatformSekolah.list.status'),
                    allLabel: t('PlatformSekolah.list.allStatuses'),
                    options: statuses.map((status) => ({
                        value: status,
                        label: t(`PlatformSekolah.status.${status}`),
                    })),
                },
            ]}
            empty={
                <EmptyState
                    compact
                    icon="school"
                    title={t('PlatformSekolah.list.emptyTitle')}
                    description={t('PlatformSekolah.list.emptyDescription')}
                />
            }
            getRowId={(row) => row.id}
        />
    );
}

function columns(t: TFunction): DataTableColumn<SchoolRow>[] {
    return [
        {
            accessorKey: 'name',
            header: t('PlatformSekolah.fields.name'),
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex flex-col">
                    <span className="font-medium">{row.original.name}</span>
                    <span className="font-mono text-sm text-muted-foreground">{row.original.slug}</span>
                </div>
            ),
        },
        {
            id: 'domain',
            accessorKey: 'domain',
            header: t('PlatformSekolah.list.domain'),
            enableSorting: false,
            cell: ({ row }) =>
                row.original.domain ? (
                    <span className="font-mono text-sm">{row.original.domain}</span>
                ) : (
                    <span className="text-muted-foreground">{t('PlatformSekolah.list.noDomain')}</span>
                ),
        },
        {
            id: 'status',
            accessorKey: 'status',
            header: t('PlatformSekolah.list.status'),
            enableSorting: false,
            cell: ({ row }) => (
                <StatusBadge
                    group="school"
                    status={row.original.status}
                    tone={schoolTone[row.original.status]}
                    label={t(`PlatformSekolah.status.${row.original.status}`)}
                />
            ),
        },
        {
            id: 'plan',
            accessorKey: 'plan',
            header: t('PlatformSekolah.list.plan'),
            enableSorting: false,
            cell: ({ row }) =>
                row.original.plan ?? <span className="text-muted-foreground">{t('PlatformSekolah.list.noPlan')}</span>,
        },
        {
            accessorKey: 'createdAt',
            header: t('PlatformSekolah.list.created'),
            cell: ({ row }) =>
                row.original.createdAt ? (
                    <time dateTime={row.original.createdAt}>
                        {formatDate(row.original.createdAt, 'id', { dateStyle: 'medium' })}
                    </time>
                ) : null,
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">{t('PlatformSekolah.list.open')}</span>,
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row }) => (
                <Button variant="outline" size="sm" asChild>
                    <Link
                        href={`/sekolah/${row.original.slug}`}
                        aria-label={t('PlatformSekolah.list.openLabel', [row.original.name])}
                    >
                        <Icon name="view" aria-hidden />
                        {t('PlatformSekolah.list.open')}
                    </Link>
                </Button>
            ),
        },
    ];
}

/** Title action: add a school (the provisioning wizard). */
function Actions() {
    const t = useT();

    return (
        <Button asChild>
            <Link href="/sekolah/baru">
                <Icon name="add-01" aria-hidden />
                {t('PlatformSekolah.add')}
            </Link>
        </Button>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout actions={<Actions />}>{page}</AdminLayout>;
