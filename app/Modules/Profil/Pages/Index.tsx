import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { StatusBadge } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { PageProps } from '@/types';

import { initials } from './profil-text';

type IndexProps = PageProps<{
    account: {
        name: string;
        fullName: string;
        username: string;
        email: string;
        lastActive: string | null;
        roles: string[];
    };
    twoFactor: { enabled: boolean; required: boolean };
    links: { password: string; twoFactor: string };
}>;

/** Profil Saya: own account data (read only) and the way to the password and two-step pages. */
export default function Index() {
    const { account, twoFactor, links } = usePage<IndexProps>().props;
    const t = useT();
    const rows = [
        { label: t('Akun.fullName'), value: account.fullName || '–' },
        { label: t('Akun.username'), value: account.username },
        { label: t('Akun.email'), value: account.email },
        { label: t('Akun.lastActive'), value: account.lastActive ?? t('Profil.lastActiveNever') },
    ];

    return (
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <Card>
                <CardContent className="flex flex-col gap-5">
                    <div className="flex items-center gap-4">
                        <span
                            aria-hidden="true"
                            className="flex size-14 shrink-0 items-center justify-center rounded-full bg-primary text-xl font-semibold text-primary-foreground"
                        >
                            {initials(account.name)}
                        </span>
                        <div className="min-w-0">
                            <p className="truncate text-lg font-semibold">{account.name}</p>
                            <div className="mt-1 flex flex-wrap gap-1.5" aria-label={t('Akun.roles')}>
                                {account.roles.length === 0 ? (
                                    <span className="text-sm text-muted-foreground">{t('Profil.roleNone')}</span>
                                ) : (
                                    account.roles.map((role) => (
                                        <Badge key={role} variant="secondary">
                                            {role}
                                        </Badge>
                                    ))
                                )}
                            </div>
                        </div>
                    </div>
                    <dl className="divide-y text-sm">
                        {rows.map((row) => (
                            <div key={row.label} className="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                                <dt className="text-muted-foreground">{row.label}</dt>
                                <dd className="font-medium break-words sm:col-span-2">{row.value}</dd>
                            </div>
                        ))}
                    </dl>
                </CardContent>
            </Card>

            <Card className="h-fit">
                <CardHeader>
                    <CardTitle>{t('Akun.security')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <ul className="divide-y">
                        <SecurityRow
                            icon="lock-key"
                            title={t('App.changePassword')}
                            text={t('Profil.passwordText')}
                            href={links.password}
                            action={t('Akun.manage')}
                        />
                        <SecurityRow
                            icon="security-check"
                            title={t('App.twoFactor')}
                            text={t('Profil.twoFactorText')}
                            href={links.twoFactor}
                            action={t('Akun.manage')}
                        >
                            <StatusBadge
                                group="twoFactor"
                                status={twoFactor.enabled ? 'on' : 'off'}
                                label={twoFactor.enabled ? t('Akun.twoFactorOn') : t('Akun.twoFactorOff')}
                                tone={twoFactor.enabled ? 'success' : 'warning'}
                            />
                            {twoFactor.required && (
                                <StatusBadge
                                    group="twoFactor"
                                    status="required"
                                    label={t('Akun.twoFactorRequired')}
                                    tone="info"
                                />
                            )}
                        </SecurityRow>
                    </ul>
                </CardContent>
            </Card>
        </div>
    );
}

function SecurityRow({
    icon,
    title,
    text,
    href,
    action,
    children,
}: {
    icon: IconName;
    title: string;
    text: string;
    href: string;
    action: string;
    children?: ReactNode;
}) {
    return (
        <li className="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex min-w-0 items-start gap-3">
                <Icon name={icon} className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                <div className="grid gap-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-sm font-medium">{title}</span>
                        {children}
                    </div>
                    <p className="text-sm text-muted-foreground">{text}</p>
                </div>
            </div>
            <Button variant="outline" asChild className="shrink-0">
                <a href={href} aria-label={`${action}: ${title}`}>
                    {action}
                </a>
            </Button>
        </li>
    );
}

Index.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
