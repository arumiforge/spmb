import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import type { SharedProps } from '@/types';

import { readyDismissKey } from './dismiss';

type Checklist = App.Modules.Pengaturan.Data.ChecklistData;
type ChecklistItem = App.Modules.Pengaturan.Data.ChecklistItemData;

function readDismissed(key: string): boolean {
    try {
        return typeof window !== 'undefined' && window.localStorage.getItem(key) === '1';
    } catch {
        return false;
    }
}

/**
 * Setup checklist of the school dashboard (D-227): the steps the signed-in user may complete, the count done with a
 * progress bar, and a link to the page of each open step. When every step is done a short "ready" message shows
 * instead; the user can hide it (remembered in this browser).
 */
export function SetupChecklist({ checklist }: { checklist: Checklist }) {
    const t = useT();
    const userId = usePage<SharedProps>().props.auth.user?.id;
    const storageKey = readyDismissKey(userId);
    const complete = checklist.done >= checklist.total;
    // Staff pages render in the browser only (D-188), so storage can be read on the first render.
    const [dismissed, setDismissed] = useState(() => readDismissed(storageKey));

    if (complete) {
        if (dismissed) {
            return null;
        }

        const hide = () => {
            try {
                window.localStorage.setItem(storageKey, '1');
            } catch {
                // Private mode without storage: hidden until the page is opened again.
            }
            setDismissed(true);
        };

        return (
            <Card data-testid="setup-checklist-ready">
                <CardContent className="flex items-start gap-3">
                    <Icon name="checkmark-circle-02" className="mt-0.5 size-6 shrink-0 text-primary" aria-hidden />
                    <div className="flex min-w-0 flex-1 flex-col gap-1">
                        <p className="font-semibold">{t('PengaturanChecklist.readyTitle')}</p>
                        <p className="text-sm text-muted-foreground">{t('PengaturanChecklist.readyText')}</p>
                    </div>
                    <Button variant="ghost" size="sm" className="shrink-0" onClick={hide}>
                        {t('PengaturanChecklist.hide')}
                    </Button>
                </CardContent>
            </Card>
        );
    }

    const percent = checklist.total === 0 ? 0 : Math.round((checklist.done / checklist.total) * 100);

    return (
        <Card data-testid="setup-checklist">
            <CardHeader>
                <CardTitle className="text-lg">{t('PengaturanChecklist.title')}</CardTitle>
                <CardDescription>{t('PengaturanChecklist.intro')}</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <div className="flex flex-col gap-2">
                    <p className="text-sm font-medium">
                        {t('PengaturanChecklist.progress', { done: checklist.done, total: checklist.total })}
                    </p>
                    <Progress value={percent} aria-label={t('PengaturanChecklist.progressLabel')} />
                </div>
                <ul className="flex flex-col divide-y rounded-lg border">
                    {checklist.items.map((item) => (
                        <ChecklistRow key={item.key} item={item} />
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}

function ChecklistRow({ item }: { item: ChecklistItem }) {
    const t = useT();

    if (item.done) {
        return (
            <li className="flex items-center gap-3 p-3" data-done="true">
                <Icon name="checkmark-circle-02" className="size-5 shrink-0 text-primary" aria-hidden />
                <p className="min-w-0 flex-1 font-medium text-muted-foreground">{item.label}</p>
                <Badge variant="secondary">{t('PengaturanChecklist.doneBadge')}</Badge>
            </li>
        );
    }

    return (
        <li className="flex flex-col gap-3 p-3 sm:flex-row sm:items-center" data-done="false">
            <div className="flex min-w-0 flex-1 items-start gap-3">
                <Icon name="circle" className="mt-0.5 size-5 shrink-0 text-muted-foreground" aria-hidden />
                <div className="flex min-w-0 flex-col gap-0.5">
                    <p className="font-medium">{item.label}</p>
                    <p className="text-sm text-muted-foreground">{item.hint}</p>
                </div>
            </div>
            {item.url !== null ? (
                <Button variant="outline" size="sm" className="ms-8 self-start sm:ms-0 sm:self-auto" asChild>
                    <Link href={item.url}>
                        {t('PengaturanChecklist.action')}
                        <Icon name="arrow-right-01-round" className="rtl:-scale-x-100" aria-hidden />
                    </Link>
                </Button>
            ) : (
                <span className="ms-8 text-sm text-muted-foreground sm:ms-0">{t('PengaturanChecklist.soon')}</span>
            )}
        </li>
    );
}
