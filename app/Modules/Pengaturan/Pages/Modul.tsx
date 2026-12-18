import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { PageLayout, SettingsSection, useConfirm } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Switch } from '@/components/ui/switch';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import type { ModuleRow, ModulProps } from './types';

/**
 * "Modul" (`sistem.modul`, D-224): core modules are always on; the others are switched on or off one at a time,
 * only within the school's plan. Every switch is saved straight away (and audited by the ModuleManager).
 */
export default function Modul() {
    const { modules } = usePage<SharedProps & ModulProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState<string | null>(null);
    const core = modules.filter((module) => module.core);
    const optional = modules.filter((module) => !module.core);

    const toggle = async (module: ModuleRow, enabled: boolean) => {
        if (!enabled) {
            const sure = await confirm({
                title: t('PengaturanSistem.modules.confirmOffTitle', { name: module.label }),
                description: t('PengaturanSistem.modules.confirmOffBody', { name: module.label }),
                confirmLabel: t('PengaturanSistem.modules.confirmOff'),
                tone: 'destructive',
            });
            if (!sure) {
                return;
            }
        }
        setBusy(module.key);
        router.put(module.url, { enabled }, { preserveScroll: true, onFinish: () => setBusy(null) });
    };

    return (
        <PageLayout
            sections={[
                { id: 'bagian-pilihan', label: t('PengaturanSistem.modules.optionalSection') },
                { id: 'bagian-inti', label: t('PengaturanSistem.modules.coreSection') },
            ]}
        >
            <SettingsSection id="bagian-pilihan" title={t('PengaturanSistem.modules.optionalSection')} icon="toggle-on">
                {optional.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{t('PengaturanSistem.modules.empty')}</p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {optional.map((module) => (
                            <li key={module.key} className="flex items-center justify-between gap-4 p-3 sm:p-4">
                                <div className="grid min-w-0 gap-1">
                                    <span className="font-medium break-words">{module.label}</span>
                                    <span className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                        {module.enabled
                                            ? t('PengaturanSistem.modules.on')
                                            : t('PengaturanSistem.modules.off')}
                                        {!module.allowed && (
                                            <Badge variant="outline">
                                                {t('PengaturanSistem.modules.notInPlanBadge')}
                                            </Badge>
                                        )}
                                    </span>
                                </div>
                                <Switch
                                    checked={module.enabled}
                                    disabled={busy !== null || (!module.allowed && !module.enabled)}
                                    onCheckedChange={(enabled) => void toggle(module, enabled)}
                                    aria-label={t('PengaturanSistem.modules.toggle', { name: module.label })}
                                />
                            </li>
                        ))}
                    </ul>
                )}
            </SettingsSection>

            <SettingsSection id="bagian-inti" title={t('PengaturanSistem.modules.coreSection')} icon="security-check">
                <ul className="divide-y rounded-lg border">
                    {core.map((module) => (
                        <li key={module.key} className="flex items-center justify-between gap-4 p-3 sm:p-4">
                            <span className="min-w-0 font-medium break-words">{module.label}</span>
                            <Badge variant="secondary">{t('PengaturanSistem.modules.coreBadge')}</Badge>
                        </li>
                    ))}
                </ul>
            </SettingsSection>
            {dialog}
        </PageLayout>
    );
}

Modul.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
