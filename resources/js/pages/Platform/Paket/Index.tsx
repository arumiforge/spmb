import { Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { EmptyState, StatusBadge, useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { formatPrice } from './plan-form';
import type { IndexProps, PlanRow } from './types';

/**
 * Subscription plans (`/paket`, central hosts only): active plans first, then retired ones, each with price, period
 * and the number of schools on it. A plan is never deleted; it is retired (no longer offered) or offered again.
 */
export default function Index() {
    const { plans } = usePage<SharedProps & IndexProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();

    const toggle = async (plan: PlanRow) => {
        const key = plan.retired ? 'restore' : 'retire';
        const ok = await confirm({
            title: t(`BillingPaket.actions.${key}Title`, [plan.name]),
            description: t(`BillingPaket.actions.${key}Description`),
            confirmLabel: t(`BillingPaket.actions.${key}`),
            tone: plan.retired ? 'default' : 'destructive',
        });
        if (ok) {
            await new Promise<void>((resolve) => {
                router.post(
                    `/paket/${plan.id}/${plan.retired ? 'pakai-lagi' : 'pensiunkan'}`,
                    {},
                    { preserveScroll: true, onFinish: () => resolve() },
                );
            });
        }
    };

    if (plans.length === 0) {
        return (
            <EmptyState
                icon="package"
                title={t('BillingPaket.list.emptyTitle')}
                description={t('BillingPaket.list.emptyDescription')}
            />
        );
    }

    return (
        <>
            <ul className="grid gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label={t('BillingPaket.title')}>
                {plans.map((plan) => (
                    <li key={plan.id}>
                        <Card className={plan.retired ? 'h-full opacity-80' : 'h-full'}>
                            <CardHeader>
                                <CardTitle className="flex flex-wrap items-center gap-2">
                                    {plan.name}
                                    <StatusBadge
                                        group="plan"
                                        status={plan.retired ? 'retired' : 'active'}
                                        tone={plan.retired ? 'neutral' : 'success'}
                                        label={t(`BillingPaket.status.${plan.retired ? 'retired' : 'active'}`)}
                                    />
                                </CardTitle>
                                <CardDescription className="font-mono">{plan.code}</CardDescription>
                            </CardHeader>
                            <CardContent className="flex flex-1 flex-col gap-4">
                                <dl className="grid grid-cols-2 gap-3 text-sm">
                                    <div>
                                        <dt className="text-muted-foreground">{t('BillingPaket.list.price')}</dt>
                                        <dd className="font-medium">{formatPrice(plan.price)}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground">{t('BillingPaket.list.period')}</dt>
                                        <dd>{t(`BillingPaket.period.${plan.period}`)}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-muted-foreground">{t('BillingPaket.list.schools')}</dt>
                                        <dd>{t('BillingPaket.list.schoolsCount', [String(plan.schools)])}</dd>
                                    </div>
                                </dl>
                                {plan.description && (
                                    <p className="text-sm text-muted-foreground">{plan.description}</p>
                                )}
                                <div className="mt-auto flex flex-wrap gap-2">
                                    <Button variant="outline" size="sm" asChild>
                                        <Link
                                            href={`/paket/${plan.id}/ubah`}
                                            aria-label={t('BillingPaket.list.editLabel', [plan.name])}
                                        >
                                            <Icon name="edit-02" aria-hidden />
                                            {t('BillingPaket.list.edit')}
                                        </Link>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant={plan.retired ? 'outline' : 'ghost'}
                                        size="sm"
                                        onClick={() => void toggle(plan)}
                                    >
                                        <Icon name={plan.retired ? 'restore-bin' : 'package-receive'} aria-hidden />
                                        {t(`BillingPaket.actions.${plan.retired ? 'restore' : 'retire'}`)}
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    </li>
                ))}
            </ul>
            {dialog}
        </>
    );
}

/** Title action: add a plan. */
function Actions() {
    const t = useT();

    return (
        <Button asChild>
            <Link href="/paket/baru">
                <Icon name="add-01" aria-hidden />
                {t('BillingPaket.add')}
            </Link>
        </Button>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout actions={<Actions />}>{page}</AdminLayout>;
