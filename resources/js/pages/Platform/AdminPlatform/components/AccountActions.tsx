import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { AdminAccount } from '../types';

interface Action {
    key: string;
    label: string;
    icon: IconName;
    title: string;
    description: string;
    destructive: boolean;
    run: () => Promise<void>;
}

function visit(method: 'post' | 'delete', url: string): Promise<void> {
    return new Promise((resolve) => {
        router.visit(url, { method, preserveScroll: true, onFinish: () => resolve() });
    });
}

/**
 * Deactivate or reactivate, make a new password and switch off two-step verification of another Platform Admin.
 * Each asks first; what the admin may not do is explained with the policy's own reason (AdminPolicy).
 */
export function AccountActions({ account }: { account: AdminAccount }) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const { abilities } = account;
    const base = `/admin-platform/${account.id}`;
    const text = (key: string) => t(`AdminPlatform.actions.${key}`, [account.name]);

    const actions: Action[] = [];
    const reasons = new Set<string>();
    const refuse = (reason: string | null) => {
        if (reason) reasons.add(reason);
    };

    const statusAbility = account.active ? abilities.deactivate : abilities.activate;
    if (statusAbility.allowed) {
        const kind = account.active ? 'deactivate' : 'activate';
        actions.push({
            key: kind,
            label: text(kind),
            icon: account.active ? 'user-block-01' : 'user-check-01',
            title: text(`${kind}Title`),
            description: text(`${kind}Description`),
            destructive: account.active,
            run: () => visit('post', `${base}/${account.active ? 'nonaktifkan' : 'aktifkan'}`),
        });
    } else {
        refuse(statusAbility.reason);
    }

    if (abilities.resetPassword.allowed) {
        actions.push({
            key: 'resetPassword',
            label: text('resetPassword'),
            icon: 'password-validation',
            title: text('resetPasswordTitle'),
            description: text('resetPasswordDescription'),
            destructive: false,
            run: () => visit('post', `${base}/kata-sandi`),
        });
    } else {
        refuse(abilities.resetPassword.reason);
    }

    if (account.twoFactor) {
        if (abilities.disableTwoFactor.allowed) {
            actions.push({
                key: 'disableTwoFactor',
                label: text('disableTwoFactor'),
                icon: 'square-unlock-02',
                title: text('disableTwoFactorTitle'),
                description: text('disableTwoFactorDescription'),
                destructive: true,
                run: () => visit('delete', `${base}/verifikasi-dua-langkah`),
            });
        } else {
            refuse(abilities.disableTwoFactor.reason);
        }
    }

    const ask = async (action: Action) => {
        const ok = await confirm({
            title: action.title,
            description: action.description,
            confirmLabel: action.label,
            tone: action.destructive ? 'destructive' : 'default',
        });
        if (ok) {
            await action.run();
        }
    };

    const line = (icon: IconName, children: ReactNode) => (
        <p className="flex items-center gap-2 text-sm">
            <Icon name={icon} className="size-4 text-muted-foreground" aria-hidden />
            {children}
        </p>
    );

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('AdminPlatform.actions.title')}</CardTitle>
                <CardDescription className="flex flex-col gap-1">
                    {line(
                        account.active ? 'user-check-01' : 'user-block-01',
                        text(account.active ? 'statusActive' : 'statusInactive'),
                    )}
                    {line(
                        account.twoFactor ? 'square-lock-check-02' : 'square-unlock-02',
                        text(account.twoFactor ? 'twoFactorOn' : 'twoFactorOff'),
                    )}
                </CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-3">
                {actions.length > 0 && (
                    <div className="flex flex-wrap gap-2">
                        {actions.map((action) => (
                            <Button
                                key={action.key}
                                type="button"
                                variant={action.destructive ? 'destructive' : 'outline'}
                                onClick={() => void ask(action)}
                            >
                                <Icon name={action.icon} aria-hidden />
                                {action.label}
                            </Button>
                        ))}
                    </div>
                )}
                {[...reasons].map((reason) => (
                    <p key={reason} className="text-sm text-muted-foreground">
                        {reason}
                    </p>
                ))}
            </CardContent>
            {dialog}
        </Card>
    );
}
