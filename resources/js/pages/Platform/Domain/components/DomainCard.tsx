import { router } from '@inertiajs/react';
import { useState } from 'react';

import { StatusBadge, useConfirm, type StatusTone } from '@/components/spmb';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';

import type { CheckState, DomainRow, DomainStatus } from '../types';

const statusTone: Record<DomainStatus, StatusTone> = { pending: 'neutral', ok: 'success', failed: 'danger' };

const stateIcon: Record<CheckState | 'pending', { name: IconName; className: string }> = {
    ok: { name: 'checkmark-circle-02', className: 'text-emerald-600 dark:text-emerald-400' },
    failed: { name: 'alert-circle', className: 'text-destructive' },
    skipped: { name: 'cancel-01', className: 'text-muted-foreground' },
    pending: { name: 'clock-01', className: 'text-muted-foreground' },
};

function when(value: string): string {
    return formatDate(value, 'id', { dateStyle: 'medium', timeStyle: 'short' });
}

interface Props {
    domain: DomainRow;
    /** `/sekolah/{slug}/domain`. */
    base: string;
    /** Whether Cloudflare is set up, so the domain can be connected automatically. */
    cloudflare: boolean;
    target: string | null;
}

/**
 * One domain of the school: status, the six checklist items with a hint for each problem, the last checks and the
 * actions. Connecting, making primary and removing ask first.
 */
export function DomainCard({ domain, base, cloudflare, target }: Props) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState<string | null>(null);
    const url = `${base}/${domain.id}`;

    const run = (key: string, method: 'post' | 'delete', path: string) => {
        setBusy(key);
        router.visit(path, { method, preserveScroll: true, onFinish: () => setBusy(null) });
    };

    const ask = async (
        key: string,
        method: 'post' | 'delete',
        path: string,
        options: Parameters<typeof confirm>[0],
    ) => {
        if (await confirm(options)) {
            run(key, method, path);
        }
    };

    return (
        <Card>
            <CardHeader className="gap-3">
                <div className="flex flex-wrap items-center gap-2">
                    <CardTitle className="min-w-0 font-mono text-base break-all">{domain.host}</CardTitle>
                    {domain.isPrimary && (
                        <Badge variant="secondary">
                            <Icon name="star" aria-hidden />
                            {t('PlatformDomain.page.primary')}
                        </Badge>
                    )}
                    <StatusBadge
                        group="domain"
                        status={domain.status}
                        tone={statusTone[domain.status]}
                        label={t(`PlatformDomain.status.${domain.status}`)}
                    />
                </div>
                <CardDescription>
                    {domain.checkedAt ? (
                        <time dateTime={domain.checkedAt}>
                            {t('PlatformDomain.page.lastChecked', [when(domain.checkedAt)])}
                        </time>
                    ) : (
                        t('PlatformDomain.page.neverChecked')
                    )}
                </CardDescription>
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" disabled={busy !== null} onClick={() => run('check', 'post', `${url}/periksa`)}>
                        <Icon name="refresh" aria-hidden className={busy === 'check' ? 'animate-spin' : undefined} />
                        {t('PlatformDomain.page.checkNow')}
                    </Button>
                    {cloudflare && (
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={busy !== null}
                            onClick={() =>
                                void ask('connect', 'post', `${url}/hubungkan`, {
                                    title: t('PlatformDomain.page.connectTitle', [domain.host]),
                                    description: t('PlatformDomain.page.connectDescription', [target ?? '']),
                                    confirmLabel: t('PlatformDomain.page.connect'),
                                })
                            }
                        >
                            <Icon name="link-01" aria-hidden />
                            {t('PlatformDomain.page.connect')}
                        </Button>
                    )}
                    {!domain.isPrimary && (
                        <>
                            <Button
                                size="sm"
                                variant="outline"
                                disabled={busy !== null}
                                onClick={() =>
                                    void ask('primary', 'post', `${url}/utama`, {
                                        title: t('PlatformDomain.page.makePrimaryTitle', [domain.host]),
                                        description: t('PlatformDomain.page.makePrimaryDescription'),
                                        confirmLabel: t('PlatformDomain.page.makePrimary'),
                                    })
                                }
                            >
                                <Icon name="star" aria-hidden />
                                {t('PlatformDomain.page.makePrimary')}
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                className="text-destructive"
                                disabled={busy !== null}
                                onClick={() =>
                                    void ask('remove', 'delete', url, {
                                        title: t('PlatformDomain.page.removeTitle', [domain.host]),
                                        description: t('PlatformDomain.page.removeDescription'),
                                        confirmLabel: t('PlatformDomain.page.remove'),
                                        tone: 'destructive',
                                    })
                                }
                            >
                                <Icon name="delete-02" aria-hidden />
                                {t('PlatformDomain.page.remove')}
                            </Button>
                        </>
                    )}
                </div>
            </CardHeader>
            <CardContent className="grid gap-6 lg:grid-cols-[2fr_1fr]">
                <section aria-label={t('PlatformDomain.page.checklist')} className="flex flex-col gap-3">
                    <h3 className="text-sm font-medium">{t('PlatformDomain.page.checklist')}</h3>
                    <ul className="flex flex-col gap-3">
                        {domain.items.map((item) => {
                            const icon = stateIcon[item.state ?? 'pending'];

                            return (
                                <li key={item.key} className="flex items-start gap-2 text-sm">
                                    <Icon
                                        name={icon.name}
                                        className={`mt-0.5 size-4 shrink-0 ${icon.className}`}
                                        aria-hidden
                                    />
                                    <div className="flex min-w-0 flex-col gap-0.5">
                                        <span>
                                            {item.label}
                                            <span className="sr-only">
                                                {': '}
                                                {t(`PlatformDomain.states.${item.state ?? 'pending'}`)}
                                            </span>
                                        </span>
                                        {item.hint && (
                                            <span className="break-words text-muted-foreground">{item.hint}</span>
                                        )}
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                </section>
                <section aria-label={t('PlatformDomain.page.history')} className="flex flex-col gap-3">
                    <h3 className="text-sm font-medium">{t('PlatformDomain.page.history')}</h3>
                    {domain.history.length === 0 ? (
                        <p className="text-sm text-muted-foreground">{t('PlatformDomain.page.noHistory')}</p>
                    ) : (
                        <ol className="flex flex-col gap-2 text-sm">
                            {domain.history.map((check) => (
                                <li key={check.id} className="flex items-start gap-2">
                                    <Icon
                                        name={check.ok ? 'checkmark-circle-02' : 'alert-circle'}
                                        className={`mt-0.5 size-4 shrink-0 ${check.ok ? 'text-emerald-600 dark:text-emerald-400' : 'text-destructive'}`}
                                        aria-hidden
                                    />
                                    <div className="flex min-w-0 flex-col">
                                        <time dateTime={check.checkedAt} className="text-muted-foreground">
                                            {when(check.checkedAt)}
                                        </time>
                                        <span className="break-words">
                                            {check.ok
                                                ? t('PlatformDomain.page.historyOk')
                                                : t('PlatformDomain.page.historyFailed', [check.failed.join(', ')])}
                                        </span>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    )}
                </section>
            </CardContent>
            {dialog}
        </Card>
    );
}
