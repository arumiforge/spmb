import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { foundFrom } from './kehadiran/found';
import { Roster } from './kehadiran/Roster';
import { ScanPanel } from './kehadiran/ScanPanel';
import { SessionStateBadge } from './kehadiran/SessionCardView';
import type { KehadiranSesiProps, RecordStatus, SessionCounts } from './kehadiran/types';

const UI = 'TesKehadiran.ui';

const tiles: Array<{ key: keyof SessionCounts; label: string; tone?: string }> = [
    { key: 'seated', label: `${UI}.countSeated` },
    { key: 'present', label: `${UI}.countPresent`, tone: 'text-emerald-700 dark:text-emerald-300' },
    { key: 'absent', label: `${UI}.countAbsent`, tone: 'text-red-700 dark:text-red-300' },
    { key: 'finished', label: `${UI}.countFinished`, tone: 'text-emerald-700 dark:text-emerald-300' },
    { key: 'pending', label: `${UI}.countPending` },
];

/**
 * Attendance at one session (/admin/tes/kehadiran/sesi/<id>): the scan panel (camera, typed number or USB
 * scanner, then who it is, then "Catat Hadir"), the counts, and the roster with a button per status. Every
 * action posts and comes back to this page with a toast; the search, filter and scroll position stay.
 */
export default function KehadiranSesi() {
    const page = usePage<SharedProps & KehadiranSesiProps>();
    const { session, roster, shown, abilities, actions, errors } = page.props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState(false);

    const post = (url: string, data: Record<string, string | number | boolean>, done?: (refused: boolean) => void) => {
        let refused = false;
        setBusy(true);
        router.post(url, data, {
            preserveScroll: true,
            preserveState: true,
            onError: () => {
                refused = true;
            },
            onFinish: () => {
                setBusy(false);
                done?.(refused);
            },
        });
    };

    const markRemaining = async () => {
        const ok = await confirm({
            title: t(`${UI}.allAbsentTitle`),
            description: t(`${UI}.allAbsentConfirm`, { count: session.counts.pending }),
            confirmLabel: t(`${UI}.allAbsent`),
            tone: 'destructive',
        });
        if (ok) post(actions.remaining, {});
    };

    const ended = session.state === 'ended';

    return (
        <div className="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(20rem,26rem)] lg:items-start">
            <div className="min-w-0 lg:sticky lg:top-20 lg:order-2">
                <ScanPanel
                    shown={shown}
                    found={foundFrom(page.flash)}
                    refusal={errors?.kode ?? null}
                    sessionFull={session.full}
                    manages={abilities.manage}
                    busy={busy}
                    onLookup={(code, done) => post(actions.scan, { kode: code }, done)}
                    onRecordPresent={(id, done) =>
                        post(actions.record, { registration: id, status: 'present', panel: true }, done)
                    }
                    onMoveHere={(id, allowFull, done) =>
                        post(actions.move, { registration: id, allow_full: allowFull }, done)
                    }
                />
            </div>

            <div className="flex min-w-0 flex-col gap-6 lg:order-1">
                <Card className="gap-4 py-4">
                    <CardContent className="flex flex-col gap-4 px-4">
                        <div className="flex flex-wrap items-center gap-2 text-sm">
                            <SessionStateBadge state={session.state} />
                            {session.wave && (
                                <span className="text-muted-foreground">
                                    {t(`${UI}.wave`)}: {session.wave}
                                </span>
                            )}
                            {!session.active && <span className="text-muted-foreground">{t(`${UI}.inactive`)}</span>}
                        </div>
                        <dl className="grid grid-cols-3 gap-2 sm:grid-cols-5">
                            {tiles.map((tile) => (
                                <div key={tile.key} className="rounded-md border bg-muted/30 p-2 text-center">
                                    <dt className="text-xs text-muted-foreground">{t(tile.label)}</dt>
                                    <dd className={cn('text-2xl font-semibold tabular-nums', tile.tone)}>
                                        {session.counts[tile.key]}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                            {actions.sheet && (
                                <Button asChild variant="outline" className="h-11">
                                    <a href={actions.sheet} target="_blank" rel="noopener">
                                        <Icon name="printer" />
                                        {t(`${UI}.printSheet`)}
                                    </a>
                                </Button>
                            )}
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11"
                                disabled={busy || !ended || session.counts.pending === 0}
                                onClick={markRemaining}
                            >
                                <Icon name="user-block-01" />
                                {t(`${UI}.allAbsent`)}
                            </Button>
                            {!ended && (
                                <p className="text-sm text-muted-foreground">
                                    {t(`${UI}.allAbsentWait`, { time: session.endsAt })}
                                </p>
                            )}
                        </div>
                    </CardContent>
                </Card>

                <Roster
                    rows={roster}
                    counts={session.counts}
                    busy={busy}
                    highlight={shown?.state === 'here' ? shown.id : null}
                    onRecord={(row, status: RecordStatus) => post(actions.record, { registration: row.id, status })}
                />
            </div>
            {dialog}
        </div>
    );
}

KehadiranSesi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
