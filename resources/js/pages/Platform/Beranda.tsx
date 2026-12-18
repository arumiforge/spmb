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

import { runTone, schoolTone } from './Sekolah/status';
import type { RunStatus, SchoolStatus } from './Sekolah/types';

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
    const { name, schools, schoolsUrl, runs, failedDomains, links, locale } = usePage<SharedProps & BerandaProps>()
        .props;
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

Beranda.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
