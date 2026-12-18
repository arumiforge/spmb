import { Link, usePage, usePoll } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';

import { StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import type { SharedProps } from '@/types';

import { Checklist } from './components/Checklist';
import { ProvisioningLog } from './components/ProvisioningLog';
import { StatusActions } from './components/StatusActions';
import { TempPassword } from './components/TempPassword';
import { subscriptionTone } from '../Langganan/status';
import { schoolTone } from './status';
import { temporaryPasswordFrom } from './temporary-password';
import type { ShowProps } from './types';

const DOMAIN_TONE = { pending: 'neutral', ok: 'success', failed: 'danger' } as const;

/**
 * One school (`/sekolah/{slug}`): its central data and domains (each linked to the domain page), the D-203 checklist, the provisioning log (reloaded
 * every 2 s while the run is open) and the status actions. Nothing from the school's own database is shown.
 */
export default function Show() {
    const page = usePage<SharedProps & ShowProps>();
    const { school, checklist, run, subscription, abilities } = page.props;
    const t = useT();
    const temporaryPassword = temporaryPasswordFrom(page.flash);
    const open = run?.open ?? false;
    const domainPage = `/sekolah/${school.slug}/domain`;

    const { start, stop } = usePoll(
        2000,
        { only: ['school', 'checklist', 'run', 'subscription', 'abilities'] },
        { autoStart: false },
    );
    useEffect(() => {
        if (open) start();
        else stop();

        return stop;
    }, [open, start, stop]);

    const row = (label: string, value: ReactNode) => (
        <div className="flex flex-col gap-0.5 sm:flex-row sm:gap-4">
            <dt className="text-sm text-muted-foreground sm:w-32">{label}</dt>
            <dd className="min-w-0 break-words">{value}</dd>
        </div>
    );

    return (
        <div className="flex flex-col gap-6">
            {temporaryPassword && <TempPassword key={temporaryPassword.password} value={temporaryPassword} />}

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="flex flex-wrap items-center gap-2">
                            {t('PlatformSekolah.show.identity')}
                            <StatusBadge
                                group="school"
                                status={school.status}
                                tone={schoolTone[school.status]}
                                label={t(`PlatformSekolah.status.${school.status}`)}
                            />
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="flex flex-col gap-3">
                            {row(t('PlatformSekolah.show.slug'), <span className="font-mono">{school.slug}</span>)}
                            {row(
                                t('PlatformSekolah.show.database'),
                                <span className="font-mono">{school.database}</span>,
                            )}
                            {row(t('PlatformSekolah.show.plan'), school.plan ?? t('PlatformSekolah.list.noPlan'))}
                            {school.createdAt &&
                                row(
                                    t('PlatformSekolah.show.created'),
                                    <time dateTime={school.createdAt}>
                                        {formatDate(school.createdAt, 'id', {
                                            dateStyle: 'medium',
                                            timeStyle: 'short',
                                        })}
                                    </time>,
                                )}
                        </dl>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>{t('PlatformSekolah.show.domains')}</CardTitle>
                        <CardAction>
                            <Button asChild variant="outline" size="sm">
                                <Link href={domainPage}>
                                    <Icon name="global" aria-hidden />
                                    {t('PlatformSekolah.show.manageDomains')}
                                </Link>
                            </Button>
                        </CardAction>
                    </CardHeader>
                    <CardContent>
                        {school.domains.length === 0 ? (
                            <p className="text-muted-foreground">{t('PlatformSekolah.list.noDomain')}</p>
                        ) : (
                            <ul className="flex flex-col gap-2">
                                {school.domains.map((domain) => (
                                    <li key={domain.host} className="flex flex-wrap items-center gap-2">
                                        <Link
                                            href={domainPage}
                                            className="font-mono text-sm underline-offset-4 hover:underline"
                                            aria-label={t('PlatformSekolah.show.domainLink', [domain.host])}
                                        >
                                            {domain.host}
                                        </Link>
                                        {domain.primary && (
                                            <StatusBadge
                                                group="domain"
                                                status="primary"
                                                tone="info"
                                                label={t('PlatformSekolah.show.primary')}
                                            />
                                        )}
                                        <StatusBadge
                                            group="domain"
                                            status={domain.status}
                                            tone={DOMAIN_TONE[domain.status]}
                                            label={t(`PlatformSekolah.show.domainStatus.${domain.status}`)}
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Checklist items={checklist} />
            {run && <ProvisioningLog run={run} slug={school.slug} />}

            <Card>
                <CardHeader>
                    <CardTitle className="flex flex-wrap items-center gap-2">
                        {t('PlatformSekolah.subscription.title')}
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
                                label={t('PlatformSekolah.subscription.held')}
                            />
                        )}
                    </CardTitle>
                    <CardAction>
                        <Button asChild variant="outline" size="sm">
                            <Link href={subscription?.path ?? `/langganan/${school.slug}`}>
                                <Icon name="wallet-01" aria-hidden />
                                {t('PlatformSekolah.subscription.open')}
                            </Link>
                        </Button>
                    </CardAction>
                </CardHeader>
                <CardContent>
                    {subscription ? (
                        <dl className="flex flex-col gap-3">
                            {row(
                                t('PlatformSekolah.subscription.endsOn'),
                                <time dateTime={subscription.endsOn}>
                                    {formatDate(subscription.endsOn, 'id', { dateStyle: 'medium' })}
                                </time>,
                            )}
                        </dl>
                    ) : (
                        <p className="text-muted-foreground">{t('PlatformSekolah.subscription.none')}</p>
                    )}
                </CardContent>
            </Card>

            <StatusActions school={school} abilities={abilities} subscription={subscription} />
        </div>
    );
}

Show.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
