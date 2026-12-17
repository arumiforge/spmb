import { Link } from '@inertiajs/react';

import { EmptyState, StatusBadge } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useT } from '@/lib/i18n';

import type { LaterArea } from './types';

/** Placeholder for parts that later stages fill in (results, re-registration, payment, equipment). */
export function LaterTab({ area }: { area: LaterArea }) {
    const t = useT();
    const name = t(`Pendaftar.tabs.${area.key}`);

    return (
        <Card>
            <CardContent>
                <EmptyState
                    compact
                    icon="task-daily-01"
                    title={area.url ? t('Pendaftar.later.reregistrationTitle') : t('Pendaftar.later.title')}
                    description={
                        area.url
                            ? t('Pendaftar.later.reregistrationText')
                            : t('Pendaftar.later.text', [name.toLowerCase()])
                    }
                    action={
                        <span className="flex flex-col items-center gap-3">
                            <span className="flex items-center gap-2 text-sm text-muted-foreground">
                                {t('Pendaftar.later.status')}
                                <StatusBadge group={area.group} status={area.status} />
                            </span>
                            {area.url && (
                                <Button asChild>
                                    <Link href={area.url}>{t('Pendaftar.later.openReregistration')}</Link>
                                </Button>
                            )}
                        </span>
                    }
                />
            </CardContent>
        </Card>
    );
}
