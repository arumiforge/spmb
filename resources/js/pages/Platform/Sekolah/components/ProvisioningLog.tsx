import { router } from '@inertiajs/react';

import { StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';
import { cn } from '@/lib/utils';

import { runTone } from '../status';
import type { ProvisioningRun, StepStatus } from '../types';

const stepIcons: Record<StepStatus, IconName> = {
    pending: 'clock-01',
    running: 'loading',
    failed: 'alert-circle',
    done: 'checkmark-circle-02',
};

function time(value: string | null) {
    return value ? <time dateTime={value}>{formatDate(value, 'id', { timeStyle: 'medium' })}</time> : null;
}

function post(url: string): Promise<void> {
    return new Promise((resolve) => {
        router.post(url, {}, { preserveScroll: true, onFinish: () => resolve() });
    });
}

/**
 * The provisioning run: one line per step with its state, time and log line (or the plain error). Retry runs
 * again from the failed step; the temporary password of the new Super Admin can be revealed once, by the Platform
 * Admin who started the run. The page reloads this card every 2 s while the run is open (Show).
 */
export function ProvisioningLog({ run, slug }: { run: ProvisioningRun; slug: string }) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const base = `/sekolah/${slug}/provisioning`;

    const retry = async () => {
        const ok = await confirm({
            title: t('PlatformSekolah.log.retryTitle'),
            description: t('PlatformSekolah.log.retryDescription'),
            confirmLabel: t('PlatformSekolah.log.retry'),
        });
        if (ok) await post(`${base}/ulangi`);
    };

    const reveal = async () => {
        const ok = await confirm({
            title: t('PlatformSekolah.password.revealTitle'),
            description: t('PlatformSekolah.password.revealDescription'),
            confirmLabel: t('PlatformSekolah.password.reveal'),
        });
        if (ok) await post(`${base}/kata-sandi`);
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex flex-wrap items-center gap-2">
                    {t('PlatformSekolah.log.title')}
                    <StatusBadge
                        group="provisioning"
                        status={run.status}
                        tone={runTone[run.status]}
                        label={t(`PlatformSekolah.log.run.${run.status}`)}
                    />
                </CardTitle>
                <CardDescription>
                    {run.startedBy
                        ? t('PlatformSekolah.log.startedBy', [run.startedBy])
                        : t('PlatformSekolah.log.console')}
                    {run.open && <> · {t('PlatformSekolah.log.description')}</>}
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <ol className="flex flex-col divide-y" aria-live="polite">
                    {run.steps.map((step) => (
                        <li key={step.key} data-step={step.key} data-status={step.status} className="flex gap-3 py-3">
                            <Icon
                                name={stepIcons[step.status]}
                                className={cn(
                                    'mt-0.5 size-5',
                                    step.status === 'failed' && 'text-destructive',
                                    step.status === 'done' && 'text-emerald-600',
                                    (step.status === 'pending' || step.status === 'running') && 'text-muted-foreground',
                                    step.status === 'running' && 'animate-spin',
                                )}
                                aria-hidden
                            />
                            <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                                <div className="flex flex-wrap items-baseline justify-between gap-2">
                                    <span className="font-medium">{step.label}</span>
                                    <span className="text-xs text-muted-foreground">
                                        {t(`PlatformSekolah.log.step.${step.status}`)}
                                        {step.finishedAt ? (
                                            <> · {time(step.finishedAt)}</>
                                        ) : step.startedAt ? (
                                            <> · {time(step.startedAt)}</>
                                        ) : null}
                                    </span>
                                </div>
                                {step.message && (
                                    <p className="font-mono text-xs break-words text-muted-foreground">
                                        {step.message}
                                    </p>
                                )}
                                {step.error && (
                                    <p className="font-mono text-xs break-words text-destructive" role="alert">
                                        {step.error}
                                    </p>
                                )}
                            </div>
                        </li>
                    ))}
                </ol>

                {run.canRetry && (
                    <div>
                        <Button type="button" onClick={() => void retry()}>
                            <Icon name="refresh" aria-hidden />
                            {t('PlatformSekolah.log.retry')}
                        </Button>
                    </div>
                )}

                {run.canRevealPassword && (
                    <div className="flex flex-col gap-2 rounded-lg border p-4">
                        <p className="font-medium">{t('PlatformSekolah.password.title')}</p>
                        <p className="text-sm text-muted-foreground">
                            {t('PlatformSekolah.password.body', [run.adminName ?? ''])}
                        </p>
                        <div>
                            <Button type="button" variant="outline" onClick={() => void reveal()}>
                                <Icon name="eye" aria-hidden />
                                {t('PlatformSekolah.password.reveal')}
                            </Button>
                        </div>
                    </div>
                )}
            </CardContent>
            {dialog}
        </Card>
    );
}
