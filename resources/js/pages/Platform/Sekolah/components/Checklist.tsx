import { StatusBadge } from '@/components/spmb';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { checklistTone } from '../status';
import type { ChecklistItem } from '../types';

const icons: Record<ChecklistItem['key'], IconName> = {
    database: 'database-01',
    preset: 'package',
    domain: 'globe',
    superAdmin: 'mail-01',
    subscription: 'crown',
};

/** The provisioning checklist of D-203: database, preset, domain and DNS, Super Admin invitation, subscription. */
export function Checklist({ items }: { items: ChecklistItem[] }) {
    const t = useT();

    return (
        <Card>
            <CardHeader>
                <CardTitle>{t('PlatformSekolah.checklist.title')}</CardTitle>
                <CardDescription>{t('PlatformSekolah.checklist.description')}</CardDescription>
            </CardHeader>
            <CardContent>
                <ul className="flex flex-col divide-y">
                    {items.map((item) => (
                        <li key={item.key} data-checklist={item.key} className="flex items-start gap-3 py-3">
                            <Icon name={icons[item.key]} className="mt-0.5 size-5 text-muted-foreground" aria-hidden />
                            <div className="flex min-w-0 flex-1 flex-col">
                                <span className="font-medium">{t(`PlatformSekolah.checklist.${item.key}`)}</span>
                                {item.detail && (
                                    <span className="text-sm text-muted-foreground">
                                        {t(`PlatformSekolah.checklist.detail.${item.detail}`, item.detailArgs)}
                                    </span>
                                )}
                            </div>
                            <StatusBadge
                                group="checklist"
                                status={item.state}
                                tone={checklistTone[item.state]}
                                label={t(`PlatformSekolah.checklist.state.${item.state}`)}
                            />
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}
