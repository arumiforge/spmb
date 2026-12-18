import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { DataTable, EmptyState, StatusBadge, type DataTableColumn } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { subscriptionTone } from './status';
import type { IndexProps, SubscriptionRow } from './types';

/**
 * Subscriptions of every school (`/langganan`, central hosts only): plan, status, last day and the "held" marker.
 * Schools without a subscription are listed too ("Belum berlangganan"). On small screens each row becomes a card.
 */
export default function Index() {
    const { schools, statuses } = usePage<SharedProps & IndexProps>().props;
    const t = useT();

    return (
        <DataTable
            columns={columns(t)}
            result={schools}
            prop="schools"
            caption={t('BillingLangganan.title')}
            searchPlaceholder={t('BillingLangganan.list.search')}
            filters={[
                {
                    key: 'status',
                    label: t('BillingLangganan.list.status'),
                    allLabel: t('BillingLangganan.list.allStatuses'),
                    options: statuses,
                },
            ]}
            empty={
                <EmptyState
                    compact
                    icon="wallet-01"
                    title={t('BillingLangganan.list.emptyTitle')}
                    description={t('BillingLangganan.list.emptyDescription')}
                />
            }
            getRowId={(row) => row.id}
        />
    );
}

function columns(t: TFunction): DataTableColumn<SubscriptionRow>[] {
    return [
        {
            accessorKey: 'name',
            header: t('BillingLangganan.list.school'),
            meta: { card: 'title' },
            cell: ({ row }) => (
                <div className="flex flex-col">
                    <span className="font-medium">{row.original.name}</span>
                    <span className="font-mono text-sm text-muted-foreground">{row.original.slug}</span>
                </div>
            ),
        },
        {
            id: 'plan',
            accessorKey: 'plan',
            header: t('BillingLangganan.list.plan'),
            enableSorting: false,
            cell: ({ row }) =>
                row.original.plan ?? <span className="text-muted-foreground">{t('BillingLangganan.noPlan')}</span>,
        },
        {
            id: 'status',
            header: t('BillingLangganan.list.status'),
            enableSorting: false,
            cell: ({ row }) => {
                const subscription = row.original.subscription;
                if (!subscription) {
                    return <span className="text-muted-foreground">{t('BillingLangganan.none')}</span>;
                }

                return (
                    <span className="flex flex-wrap items-center gap-1.5">
                        <StatusBadge
                            group="subscription"
                            status={subscription.status}
                            tone={subscriptionTone[subscription.status]}
                            label={subscription.statusLabel}
                        />
                        {subscription.held && (
                            <StatusBadge
                                group="subscription"
                                status="held"
                                tone="info"
                                label={t('BillingLangganan.held')}
                                title={subscription.holdReason ?? undefined}
                            />
                        )}
                    </span>
                );
            },
        },
        {
            id: 'endsOn',
            header: t('BillingLangganan.list.endsOn'),
            enableSorting: false,
            cell: ({ row }) =>
                row.original.subscription ? (
                    <time dateTime={row.original.subscription.endsOn}>
                        {formatDate(row.original.subscription.endsOn, 'id', { dateStyle: 'medium' })}
                    </time>
                ) : null,
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">{t('BillingLangganan.list.open')}</span>,
            enableSorting: false,
            meta: { card: 'actions' },
            cell: ({ row }) => (
                <Button variant="outline" size="sm" asChild>
                    <Link
                        href={`/langganan/${row.original.slug}`}
                        aria-label={t('BillingLangganan.list.openLabel', [row.original.name])}
                    >
                        {t('BillingLangganan.list.open')}
                    </Link>
                </Button>
            ),
        },
    ];
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
