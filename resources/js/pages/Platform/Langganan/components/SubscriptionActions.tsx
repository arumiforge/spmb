import { useState } from 'react';

import { InputField, RadioGroupField, SelectField, TextareaField, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatDate } from '@/lib/locale';

import { addMonths, extendSchema, planSchema, reasonSchema, startSchema } from '../subscription-form';
import type { ShowProps, SubscriptionAbilities } from '../types';
import { ActionDialog } from './ActionDialog';

type ActionKey = keyof SubscriptionAbilities;

interface Action {
    key: ActionKey;
    path: string;
    icon: IconName;
    destructive: boolean;
}

const ACTIONS: Action[] = [
    { key: 'start', path: 'mulai', icon: 'play', destructive: false },
    { key: 'extend', path: 'perpanjang', icon: 'calendar-plus-01', destructive: false },
    { key: 'changePlan', path: 'ganti-paket', icon: 'package', destructive: false },
    { key: 'activate', path: 'aktifkan', icon: 'play', destructive: false },
    { key: 'suspend', path: 'hentikan', icon: 'stop', destructive: true },
    { key: 'archive', path: 'arsipkan', icon: 'package-receive', destructive: true },
];

type Props = Pick<ShowProps, 'school' | 'subscription' | 'plans' | 'startStatuses' | 'today' | 'abilities'>;

/** The manual actions on a subscription, each in a dialog with a required reason (D-230). */
export function SubscriptionActions(props: Props) {
    const t = useT();
    const [open, setOpen] = useState<ActionKey | null>(null);
    const allowed = ACTIONS.filter((action) => props.abilities[action.key]);

    if (allowed.length === 0) {
        return null;
    }

    const dialogProps = (action: Action) => ({
        open: open === action.key,
        onOpenChange: (next: boolean) => setOpen(next ? action.key : null),
        action: `/langganan/${props.school.slug}/${action.path}`,
        title: t(`BillingLangganan.actions.${action.key}`),
        description: t(`BillingLangganan.actions.${action.key}Description`),
        submitLabel: t(`BillingLangganan.actions.${action.key}`),
        cancelLabel: t('BillingLangganan.actions.cancel'),
        destructive: action.destructive,
    });

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('BillingLangganan.actions.title')}</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-wrap gap-2">
                {allowed.map((action) => (
                    <Button
                        key={action.key}
                        type="button"
                        variant={action.destructive ? 'destructive' : 'outline'}
                        onClick={() => setOpen(action.key)}
                    >
                        <Icon name={action.icon} aria-hidden />
                        {t(`BillingLangganan.actions.${action.key}`)}
                    </Button>
                ))}
            </CardContent>
            {allowed.map((action) => {
                const common = dialogProps(action);
                switch (action.key) {
                    case 'start':
                        return (
                            <StartDialog
                                key={action.key}
                                {...common}
                                plans={props.plans}
                                startStatuses={props.startStatuses}
                                today={props.today}
                            />
                        );
                    case 'extend':
                        return (
                            <ExtendDialog
                                key={action.key}
                                {...common}
                                endsOn={props.subscription?.endsOn ?? props.today}
                            />
                        );
                    case 'changePlan':
                        return (
                            <PlanDialog
                                key={action.key}
                                {...common}
                                plans={props.plans}
                                currentPlanId={props.subscription?.planId ?? null}
                            />
                        );
                    default:
                        return <ReasonDialog key={action.key} {...common} />;
                }
            })}
        </Card>
    );
}

interface CommonProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    action: string;
    title: string;
    description: string;
    submitLabel: string;
    cancelLabel: string;
    destructive: boolean;
}

function ReasonField() {
    const t = useT();

    return (
        <TextareaField
            name="reason"
            label={t('BillingLangganan.fields.reason')}
            description={t('BillingLangganan.hints.reason')}
            rows={3}
            required
        />
    );
}

function ReasonDialog(common: CommonProps) {
    const t = useT();
    const form = useSpmbForm({ schema: reasonSchema(t), defaultValues: { reason: '' } });

    return (
        <ActionDialog {...common} form={form}>
            <ReasonField />
        </ActionDialog>
    );
}

function StartDialog({
    plans,
    startStatuses,
    today,
    ...common
}: CommonProps & Pick<Props, 'plans' | 'startStatuses' | 'today'>) {
    const t = useT();
    const form = useSpmbForm({
        schema: startSchema(t),
        defaultValues: { plan_id: '', status: 'trial', starts_on: today, ends_on: addMonths(today, 1), reason: '' },
    });

    return (
        <ActionDialog {...common} form={form}>
            <SelectField
                name="plan_id"
                label={t('BillingLangganan.fields.plan')}
                options={plans.map((plan) => ({ value: plan.id, label: plan.name }))}
                required
            />
            <RadioGroupField
                name="status"
                label={t('BillingLangganan.fields.status')}
                options={startStatuses}
                orientation="row"
                required
            />
            <div className="grid gap-4 sm:grid-cols-2">
                <InputField name="starts_on" type="date" label={t('BillingLangganan.fields.startsOn')} required />
                <InputField name="ends_on" type="date" label={t('BillingLangganan.fields.endsOn')} required />
            </div>
            <ReasonField />
        </ActionDialog>
    );
}

function ExtendDialog({ endsOn, ...common }: CommonProps & { endsOn: string }) {
    const t = useT();
    const form = useSpmbForm({
        schema: extendSchema(t, endsOn),
        defaultValues: { to: addMonths(addDays(endsOn, 1), 12), reason: '' },
    });

    return (
        <ActionDialog {...common} form={form}>
            <InputField
                name="to"
                type="date"
                label={t('BillingLangganan.fields.to')}
                description={t('BillingLangganan.hints.to', [formatDate(endsOn, 'id', { dateStyle: 'medium' })])}
                required
            />
            <ReasonField />
        </ActionDialog>
    );
}

function PlanDialog({
    plans,
    currentPlanId,
    ...common
}: CommonProps & { plans: Props['plans']; currentPlanId: string | null }) {
    const t = useT();
    const form = useSpmbForm({ schema: planSchema(t, currentPlanId), defaultValues: { plan_id: '', reason: '' } });

    return (
        <ActionDialog {...common} form={form}>
            <SelectField
                name="plan_id"
                label={t('BillingLangganan.fields.plan')}
                options={plans.map((plan) => ({
                    value: plan.id,
                    label: plan.name,
                    disabled: plan.id === currentPlanId,
                }))}
                required
            />
            <ReasonField />
        </ActionDialog>
    );
}

function addDays(date: string, days: number): string {
    const result = new Date(`${date}T00:00:00Z`);
    result.setUTCDate(result.getUTCDate() + days);

    return result.toISOString().slice(0, 10);
}
