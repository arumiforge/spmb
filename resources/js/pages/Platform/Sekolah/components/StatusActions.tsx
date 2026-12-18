import { router } from '@inertiajs/react';
import { useState } from 'react';
import { z } from 'zod';

import { TextareaField, useConfirm, useSpmbForm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import { useT, type TFunction } from '@/lib/i18n';

import { ActionDialog } from '../../Langganan/components/ActionDialog';
import type { SchoolAbilities, SchoolDetail, SchoolSubscription } from '../types';

interface Action {
    key: keyof SchoolAbilities;
    path: string;
    icon: IconName;
    destructive: boolean;
}

const ACTIONS: Action[] = [
    { key: 'activate', path: 'aktifkan', icon: 'play', destructive: false },
    { key: 'suspend', path: 'tangguhkan', icon: 'stop', destructive: true },
    { key: 'archive', path: 'arsipkan', icon: 'package', destructive: true },
];

/** The reason a Platform Admin gives for a status change through the subscription (max 500 characters). */
function reasonSchema(t: TFunction) {
    return z.object({
        reason: z
            .string()
            .trim()
            .min(1, t('PlatformSekolah.actions.reasonRequired'))
            .max(500, t('PlatformSekolah.actions.reasonTooLong')),
    });
}

/**
 * Suspend, re-activate or archive the school (audited). Without a subscription it is a status change after a
 * confirm dialog; with one the change goes through the subscription and asks for a reason (D-230).
 */
export function StatusActions({
    school,
    abilities,
    subscription,
}: {
    school: SchoolDetail;
    abilities: SchoolAbilities;
    subscription: SchoolSubscription | null;
}) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [reasonFor, setReasonFor] = useState<Action | null>(null);
    const form = useSpmbForm({ schema: reasonSchema(t), defaultValues: { reason: '' } });
    const allowed = ACTIONS.filter((action) => abilities[action.key]);
    const needsReason = subscription?.reasonRequired ?? false;

    const ask = async (action: Action) => {
        if (needsReason) {
            setReasonFor(action);

            return;
        }
        const label = t(`PlatformSekolah.actions.${action.key}`);
        const ok = await confirm({
            title: t(`PlatformSekolah.actions.${action.key}Title`, [school.name]),
            description: t(`PlatformSekolah.actions.${action.key}Description`),
            confirmLabel: label,
            tone: action.destructive ? 'destructive' : 'default',
        });
        if (ok) {
            await new Promise<void>((resolve) => {
                router.post(
                    `/sekolah/${school.slug}/${action.path}`,
                    {},
                    { preserveScroll: true, onFinish: () => resolve() },
                );
            });
        }
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('PlatformSekolah.actions.title')}</CardTitle>
                {school.status === 'provisioning' && (
                    <CardDescription>{t('PlatformSekolah.actions.provisioning')}</CardDescription>
                )}
                {needsReason && <CardDescription>{t('PlatformSekolah.actions.throughSubscription')}</CardDescription>}
            </CardHeader>
            {allowed.length > 0 && (
                <CardContent className="flex flex-wrap gap-2">
                    {allowed.map((action) => (
                        <Button
                            key={action.key}
                            type="button"
                            variant={action.destructive ? 'destructive' : 'outline'}
                            onClick={() => void ask(action)}
                        >
                            <Icon name={action.icon} aria-hidden />
                            {t(`PlatformSekolah.actions.${action.key}`)}
                        </Button>
                    ))}
                </CardContent>
            )}
            {dialog}
            {reasonFor && (
                <ActionDialog
                    open
                    onOpenChange={(open) => {
                        if (!open) setReasonFor(null);
                    }}
                    form={form}
                    action={`/sekolah/${school.slug}/${reasonFor.path}`}
                    title={t(`PlatformSekolah.actions.${reasonFor.key}Title`, [school.name])}
                    description={t(`PlatformSekolah.actions.${reasonFor.key}Description`)}
                    submitLabel={t(`PlatformSekolah.actions.${reasonFor.key}`)}
                    cancelLabel={t('PlatformSekolah.actions.cancel')}
                    destructive={reasonFor.destructive}
                >
                    <TextareaField
                        name="reason"
                        label={t('PlatformSekolah.actions.reason')}
                        description={t('PlatformSekolah.actions.reasonHint')}
                        rows={3}
                        required
                    />
                </ActionDialog>
            )}
        </Card>
    );
}
