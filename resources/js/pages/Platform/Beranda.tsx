import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { EmptyState, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { formatDate, formatNumber } from '@/lib/locale';
import type { SharedProps } from '@/types';

// R9 billing overview
import { formatRupiah, subscriptionTone } from '../Langganan/format';
import type { SubscriptionStatus } from './Langganan/types';
// R9 billing overview end
import { runTone, schoolTone } from './Sekolah/status';
import type { RunStatus, SchoolStatus } from './Sekolah/types';

// R9 billing overview
/** The "Langganan & pembayaran" section (PlatformDashboard::billing()): central subscriptions and payments only. */
export interface BillingOverview {
    subscriptionsUrl: string | null;
    paymentsUrl: string | null;
    statuses: { status: SubscriptionStatus; label: string; count: number; url: string | null }[];
    held: number;
    ending: {
        days: number;
        total: number;
        items: {
            id: string;
            school: string;
            plan: string | null;
            endsOn: string;
            status: SubscriptionStatus;
            statusLabel: string;
            url: string | null;
        }[];
    };
    pending: {
        total: number;
        url: string | null;
        items: { id: number; school: string; amount: string; submittedAt: string | null; url: string | null }[];
    };
    confirmedThisMonth: { amount: string; month: string };
}

/** A calendar day or month from the server ("2026-12-31", "2026-12-01"), shown without a time-zone shift. */
const DAY: Intl.DateTimeFormatOptions = { dateStyle: 'medium', timeZone: 'UTC' };
const MONTH: Intl.DateTimeFormatOptions = { month: 'long', year: 'numeric', timeZone: 'UTC' };
// R9 billing overview end

export interface BerandaProps {
    title: string;
    name: string;
    schools: { status: SchoolStatus; count: number }[];
    schoolsUrl: string | null;
    runs: { id: number; status: RunStatus; school: string; url: string; at: string | null }[];
    failedDomains: {
        total: number;
        items: { id: number; host: string; school: string; url: string; checkedAt: string | null }[];
    };
    links: { key: 'newSchool' | 'server'; url: string }[];
    // R9 billing overview
    billing: BillingOverview;
    // R9 billing overview end
}

const LINK_ICONS: Record<BerandaProps['links'][number]['key'], IconName> = {
    newSchool: 'add-01',
    server: 'computer',
};

const WHEN: Intl.DateTimeFormatOptions = { dateStyle: 'medium', timeStyle: 'short' };

/**
 * Platform Admin home page (`/` on a central host, D-167): schools per status, the latest provisioning runs, the
 * domains whose last check failed and shortcuts. Central data only (school names, slugs, hosts); nothing from a
 * school's own database.
 */
export default function Beranda() {
    const { name, schools, schoolsUrl, runs, failedDomains, links, billing, locale } = usePage<
        SharedProps & BerandaProps
    >().props;
    const t = useT();
    const more = failedDomains.total - failedDomains.items.length;

    return (
        <div className="flex flex-col gap-6">
            <p className="text-lg font-semibold">{t('PlatformBeranda.welcome', [name])}</p>

            <section aria-labelledby="beranda-sekolah" className="flex flex-col gap-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="beranda-sekolah" className="text-base font-semibold">
                        {t('PlatformBeranda.schools.title')}
                    </h2>
                    {schoolsUrl && (
                        <Button asChild variant="link" size="sm" className="px-0">
                            <Link href={schoolsUrl}>{t('PlatformBeranda.schools.all')}</Link>
                        </Button>
                    )}
                </div>
                <ul className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    {schools.map(({ status, count }) => {
                        const label = t(`PlatformBeranda.schools.status.${status}`);
                        const body = (
                            <>
                                <span className="text-3xl font-semibold tabular-nums">
                                    {formatNumber(count, locale)}
                                </span>
                                <StatusBadge group="school" status={status} tone={schoolTone[status]} label={label} />
                            </>
                        );

                        return (
                            <li key={status} data-status={status}>
                                <Card className="h-full py-4">
                                    <CardContent className="px-4">
                                        {schoolsUrl ? (
                                            <Link
                                                href={`${schoolsUrl}?filter[status]=${status}`}
                                                aria-label={t('PlatformBeranda.schools.filterLabel', [label])}
                                                className="flex flex-col items-start gap-2 rounded-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                            >
                                                {body}
                                            </Link>
                                        ) : (
                                            <div className="flex flex-col items-start gap-2">{body}</div>
                                        )}
                                    </CardContent>
                                </Card>
                            </li>
                        );
                    })}
                </ul>
            </section>

            {/* R9 billing overview */}
            <BillingSection billing={billing} locale={locale} />
            {/* R9 billing overview end */}

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2>{t('PlatformBeranda.runs.title')}</h2>
                        </CardTitle>
                        <CardDescription>{t('PlatformBeranda.runs.description')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {runs.length === 0 ? (
                            <EmptyState
                                compact
                                icon="school"
                                title={t('PlatformBeranda.runs.emptyTitle')}
                                description={t('PlatformBeranda.runs.emptyDescription')}
                            />
                        ) : (
                            <ul className="divide-y" data-testid="beranda-runs">
                                {runs.map((run) => (
                                    <li key={run.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                                        <div className="flex min-w-0 flex-col">
                                            <Link
                                                href={run.url}
                                                aria-label={t('PlatformBeranda.runs.open', [run.school])}
                                                className="truncate font-medium text-primary hover:underline"
                                            >
                                                {run.school}
                                            </Link>
                                            {run.at && (
                                                <time dateTime={run.at} className="text-sm text-muted-foreground">
                                                    {formatDate(run.at, locale, WHEN)}
                                                </time>
                                            )}
                                        </div>
                                        <StatusBadge
                                            group="provisioning"
                                            status={run.status}
                                            tone={runTone[run.status]}
                                            label={t(`PlatformBeranda.runs.state.${run.status}`)}
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h2>{t('PlatformBeranda.domains.title')}</h2>
                        </CardTitle>
                        <CardDescription>{t('PlatformBeranda.domains.description')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {failedDomains.items.length === 0 ? (
                            <EmptyState
                                compact
                                icon="checkmark-circle-02"
                                title={t('PlatformBeranda.domains.emptyTitle')}
                                description={t('PlatformBeranda.domains.emptyDescription')}
                            />
                        ) : (
                            <>
                                <ul className="divide-y" data-testid="beranda-domains">
                                    {failedDomains.items.map((domain) => (
                                        <li
                                            key={domain.id}
                                            className="flex flex-wrap items-center justify-between gap-2 py-3"
                                        >
                                            <div className="flex min-w-0 flex-col">
                                                <Link
                                                    href={domain.url}
                                                    aria-label={t('PlatformBeranda.domains.open', [domain.host])}
                                                    className="truncate font-medium text-primary hover:underline"
                                                >
                                                    <bdi dir="ltr">{domain.host}</bdi>
                                                </Link>
                                                <span className="text-sm text-muted-foreground">{domain.school}</span>
                                            </div>
                                            <span className="text-sm text-muted-foreground">
                                                {domain.checkedAt
                                                    ? t('PlatformBeranda.domains.checked', [
                                                          formatDate(domain.checkedAt, locale, WHEN),
                                                      ])
                                                    : t('PlatformBeranda.domains.notChecked')}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                                {more > 0 && (
                                    <p className="mt-3 text-sm text-muted-foreground">
                                        {t('PlatformBeranda.domains.more', [formatNumber(more, locale)])}
                                    </p>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>

            {links.length > 0 && (
                <section aria-labelledby="beranda-pintasan" className="flex flex-col gap-3">
                    <h2 id="beranda-pintasan" className="text-base font-semibold">
                        {t('PlatformBeranda.links.title')}
                    </h2>
                    <div className="flex flex-wrap gap-3">
                        {links.map((link) => (
                            <Button key={link.key} asChild variant="outline">
                                <Link href={link.url}>
                                    <Icon name={LINK_ICONS[link.key]} />
                                    {t(`PlatformBeranda.links.${link.key}`)}
                                </Link>
                            </Button>
                        ))}
                    </div>
                </section>
            )}
        </div>
    );
}

// R9 billing overview
/**
 * Subscriptions per status (each opening the filtered Langganan list), the payments confirmed this month, the schools
 * held by the open-wave hold, the subscriptions ending soon and the payments waiting for review.
 */
function BillingSection({ billing, locale }: { billing: BillingOverview; locale: string }) {
    const t = useT();
    const { statuses, held, ending, pending, confirmedThisMonth, subscriptionsUrl } = billing;
    const moreEnding = ending.total - ending.items.length;
    const morePending = pending.total - pending.items.length;

    return (
        <section aria-labelledby="beranda-langganan" className="flex flex-col gap-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 id="beranda-langganan" className="text-base font-semibold">
                    {t('BillingBeranda.title')}
                </h2>
                {subscriptionsUrl && (
                    <Button asChild variant="link" size="sm" className="px-0">
                        <Link href={subscriptionsUrl}>{t('BillingBeranda.all')}</Link>
                    </Button>
                )}
            </div>

            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5" data-testid="beranda-langganan-status">
                {statuses.map(({ status, label, count, url }) => {
                    const body = (
                        <>
                            <span className="text-3xl font-semibold tabular-nums">{formatNumber(count, locale)}</span>
                            <StatusBadge
                                group="subscription"
                                status={status}
                                tone={subscriptionTone[status]}
                                label={label}
                            />
                        </>
                    );

                    return (
                        <li key={status} data-status={status}>
                            <Card className="h-full py-4">
                                <CardContent className="px-4">
                                    {url ? (
                                        <Link
                                            href={url}
                                            aria-label={t('BillingBeranda.filterLabel', [label])}
                                            className="flex flex-col items-start gap-2 rounded-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                        >
                                            {body}
                                        </Link>
                                    ) : (
                                        <div className="flex flex-col items-start gap-2">{body}</div>
                                    )}
                                </CardContent>
                            </Card>
                        </li>
                    );
                })}
            </ul>

            <div className="grid gap-3 sm:grid-cols-2">
                <Card className="py-4">
                    <CardContent className="flex flex-col gap-1 px-4">
                        <span className="text-sm text-muted-foreground">{t('BillingBeranda.confirmed.title')}</span>
                        <span className="text-2xl font-semibold tabular-nums" data-testid="beranda-diterima">
                            {formatRupiah(confirmedThisMonth.amount)}
                        </span>
                        <span className="text-sm text-muted-foreground">
                            {t('BillingBeranda.confirmed.description', [
                                formatDate(`${confirmedThisMonth.month}-01`, locale, MONTH),
                            ])}
                        </span>
                    </CardContent>
                </Card>
                <Card className="py-4">
                    <CardContent className="flex items-start gap-3 px-4">
                        <Icon name="clock-01" className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                        <p className="text-sm" data-testid="beranda-ditahan">
                            {held > 0
                                ? t('BillingBeranda.held', [formatNumber(held, locale)])
                                : t('BillingBeranda.heldNone')}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h3>{t('BillingBeranda.ending.title')}</h3>
                        </CardTitle>
                        <CardDescription>
                            {t('BillingBeranda.ending.description', [formatNumber(ending.days, locale)])}
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {ending.items.length === 0 ? (
                            <EmptyState
                                compact
                                icon="calendar-03"
                                title={t('BillingBeranda.ending.emptyTitle')}
                                description={t('BillingBeranda.ending.emptyDescription', [
                                    formatNumber(ending.days, locale),
                                ])}
                            />
                        ) : (
                            <>
                                <ul className="divide-y" data-testid="beranda-berakhir">
                                    {ending.items.map((item) => (
                                        <li
                                            key={item.id}
                                            className="flex flex-wrap items-center justify-between gap-2 py-3"
                                        >
                                            <div className="flex min-w-0 flex-col">
                                                {item.url ? (
                                                    <Link
                                                        href={item.url}
                                                        aria-label={t('BillingBeranda.ending.open', [item.school])}
                                                        className="truncate font-medium text-primary hover:underline"
                                                    >
                                                        {item.school}
                                                    </Link>
                                                ) : (
                                                    <span className="truncate font-medium">{item.school}</span>
                                                )}
                                                <span className="text-sm text-muted-foreground">
                                                    {item.plan ?? t('BillingBeranda.ending.noPlan')}
                                                    {' · '}
                                                    <time dateTime={item.endsOn}>
                                                        {t('BillingBeranda.ending.endsOn', [
                                                            formatDate(item.endsOn, locale, DAY),
                                                        ])}
                                                    </time>
                                                </span>
                                            </div>
                                            <StatusBadge
                                                group="subscription"
                                                status={item.status}
                                                tone={subscriptionTone[item.status]}
                                                label={item.statusLabel}
                                            />
                                        </li>
                                    ))}
                                </ul>
                                {moreEnding > 0 && (
                                    <p className="mt-3 text-sm text-muted-foreground">
                                        {t('BillingBeranda.ending.more', [formatNumber(moreEnding, locale)])}
                                    </p>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            <h3>{t('BillingBeranda.pending.title')}</h3>
                        </CardTitle>
                        <CardDescription>{t('BillingBeranda.pending.description')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        {pending.items.length === 0 ? (
                            <EmptyState
                                compact
                                icon="checkmark-circle-02"
                                title={t('BillingBeranda.pending.emptyTitle')}
                                description={t('BillingBeranda.pending.emptyDescription')}
                            />
                        ) : (
                            <>
                                <ul className="divide-y" data-testid="beranda-menunggu">
                                    {pending.items.map((payment) => (
                                        <li
                                            key={payment.id}
                                            className="flex flex-wrap items-center justify-between gap-2 py-3"
                                        >
                                            <div className="flex min-w-0 flex-col">
                                                {payment.url ? (
                                                    <Link
                                                        href={payment.url}
                                                        aria-label={t('BillingBeranda.pending.open', [payment.school])}
                                                        className="truncate font-medium text-primary hover:underline"
                                                    >
                                                        {payment.school}
                                                    </Link>
                                                ) : (
                                                    <span className="truncate font-medium">{payment.school}</span>
                                                )}
                                                {payment.submittedAt && (
                                                    <time
                                                        dateTime={payment.submittedAt}
                                                        className="text-sm text-muted-foreground"
                                                    >
                                                        {t('BillingBeranda.pending.submitted', [
                                                            formatDate(payment.submittedAt, locale, WHEN),
                                                        ])}
                                                    </time>
                                                )}
                                            </div>
                                            <span className="font-medium tabular-nums">
                                                {formatRupiah(payment.amount)}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                                {morePending > 0 && (
                                    <p className="mt-3 text-sm text-muted-foreground">
                                        {t('BillingBeranda.pending.more', [formatNumber(morePending, locale)])}
                                    </p>
                                )}
                                {pending.url && (
                                    <Button asChild variant="link" size="sm" className="mt-2 px-0">
                                        <Link href={pending.url}>
                                            {t('BillingBeranda.pending.all', [formatNumber(pending.total, locale)])}
                                        </Link>
                                    </Button>
                                )}
                            </>
                        )}
                    </CardContent>
                </Card>
            </div>
        </section>
    );
}
// R9 billing overview end

Beranda.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
