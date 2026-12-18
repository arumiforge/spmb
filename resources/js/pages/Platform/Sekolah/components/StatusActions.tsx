import { router } from '@inertiajs/react';

import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { SchoolAbilities, SchoolDetail } from '../types';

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

/** Suspend, re-activate or archive the school: a status change only, after a confirm dialog (audited). */
export function StatusActions({ school, abilities }: { school: SchoolDetail; abilities: SchoolAbilities }) {
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const allowed = ACTIONS.filter((action) => abilities[action.key]);

    const ask = async (action: Action) => {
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
        </Card>
    );
}
