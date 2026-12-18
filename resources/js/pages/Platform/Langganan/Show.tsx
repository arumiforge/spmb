import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { EmptyState, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT, type TFunction } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { SubscriptionActions } from './components/SubscriptionActions';
import { subscriptionTone } from './status';
import type { ShowProps, SubscriptionEventRow } from './types';

/**
 * One school's subscription (`/langganan/{slug}`): the current state, a place for invoices and payments, the full
 * history (newest first) and the manual actions. Central data only.
 */
export default function Show() {
    const props = usePage<SharedProps & ShowProps>().props;
    const { school, subscription, events, today } = props;
    const t = useT();
    const date = (value: string) => <time dateTime={value}>{formatDate(value, 'id', { dateStyle: 'medium' })}</time>;

    const row = (label: string, value: ReactNode) => (
        <div className="flex flex-col gap-0.5 sm:flex-row sm:gap-4">
            <dt className="text-sm text-muted-foreground sm:w-48">{label}</dt>
            <dd className="min-w-0 break-words">{value}</dd>
        </div>
    );

    return (
        <div className="flex flex-col gap-6">
            <Card>
                <CardHeader>
                    <CardTitle className="flex flex-wrap items-center gap-2">
                        {t('BillingLangganan.show.current')}
                        {subscription && (
                            <StatusBadge
                                group="subscription"
                                status={subscription.status}
                                tone={subscriptionTone[subscription.status]}
                                label={subscription.statusLabel}
                            />
                        )}
                        {subscription?.held && (
                            <StatusBadge
                                group="subscription"
                                status="held"
                                tone="info"
                                label={t('BillingLangganan.held')}
                            />
                        )}
                    </CardTitle>
                    <CardAction>
                        <Button asChild variant="outline" size="sm">
                            <Link href={`/sekolah/${school.slug}`}>
                                <Icon name="school" aria-hidden />
                                {t('BillingLangganan.show.schoolPage')}
                            </Link>
                        </Button>
                    </CardAction>
                </CardHeader>
                <CardContent>
                    {subscription ? (
                        <dl className="flex flex-col gap-3">
                            {row(t('BillingLangganan.show.plan'), subscription.plan ?? t('BillingLangganan.noPlan'))}
                            {row(t('BillingLangganan.show.startsOn'), date(subscription.startsOn))}
                            {row(t('BillingLangganan.show.endsOn'), date(subscription.endsOn))}
                            {row(t('BillingLangganan.show.statusSince'), date(subscription.statusSince))}
                            {subscription.held &&
                                subscription.heldSince &&
                                row(
                                    t('BillingLangganan.held'),
                                    t('BillingLangganan.heldHint', [
                                        formatDate(subscription.heldSince, 'id', { dateStyle: 'medium' }),
                                        subscription.holdReason ?? '',
                                    ]),
                                )}
                            {row(t('BillingLangganan.show.today'), date(today))}
                        </dl>
                    ) : (
                        <EmptyState
                            compact
                            icon="wallet-01"
                            title={t('BillingLangganan.show.noneTitle')}
                            description={t('BillingLangganan.show.noneDescription')}
                        />
                    )}
                </CardContent>
            </Card>

            <SubscriptionActions {...props} />

            {/* Invoices and payments: the Pembayaran pages (R9 wave 2) fill this place. */}
            <Card data-slot="billing">
                <CardHeader>
                    <CardTitle>{t('BillingLangganan.show.billing')}</CardTitle>
                    <CardDescription>{t('BillingLangganan.show.billingEmpty')}</CardDescription>
                    {/* R9 b1: the school's payments. */}
                    <CardAction>
                        <Button asChild variant="outline" size="sm">
                            <Link href={`/pembayaran?filter[school]=${encodeURIComponent(school.slug)}`}>
                                <Icon name="money-01" aria-hidden />
                                {t.or('BillingLangganan.show.payments', 'Pembayaran sekolah ini')}
                            </Link>
                        </Button>
                    </CardAction>
                </CardHeader>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>{t('BillingLangganan.show.history')}</CardTitle>
                </CardHeader>
                <CardContent>
                    {events.length === 0 ? (
                        <p className="text-muted-foreground">{t('BillingLangganan.show.historyEmpty')}</p>
                    ) : (
                        <ol className="flex flex-col divide-y">
                            {events.map((event) => (
                                <HistoryItem key={event.id} event={event} t={t} />
                            ))}
                        </ol>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}

function HistoryItem({ event, t }: { event: SubscriptionEventRow; t: TFunction }) {
    const empty = t('BillingLangganan.show.empty');
    const day = (value: string | null) => (value ? formatDate(value, 'id', { dateStyle: 'medium' }) : empty);
    const changes: string[] = [];
    if (event.fromStatus !== event.toStatus && event.toStatus) {
        changes.push(t('BillingLangganan.show.statusChange', [event.fromStatus ?? empty, event.toStatus]));
    }
    if (event.fromPlan !== event.toPlan && (event.fromPlan || event.toPlan)) {
        changes.push(t('BillingLangganan.show.planChange', [event.fromPlan ?? empty, event.toPlan ?? empty]));
    }
    if (event.fromEndsOn !== event.toEndsOn && event.toEndsOn) {
        changes.push(t('BillingLangganan.show.endsOnChange', [day(event.fromEndsOn), day(event.toEndsOn)]));
    }

    return (
        <li className="flex flex-col gap-1 py-3 first:pt-0 last:pb-0">
            <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <span className="font-medium">{event.typeLabel}</span>
                <time dateTime={event.createdAt} className="text-sm text-muted-foreground">
                    {formatDate(event.createdAt, 'id', { dateStyle: 'medium', timeStyle: 'short' })}
                </time>
            </div>
            {changes.map((change) => (
                <p key={change} className="text-sm">
                    {change}
                </p>
            ))}
            {event.reason && <p className="text-sm">{t('BillingLangganan.show.reason', [event.reason])}</p>}
            <p className="text-sm text-muted-foreground">
                {t('BillingLangganan.show.by', [event.actorName ?? t('BillingLangganan.show.system')])}
            </p>
        </li>
    );
}

Show.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
