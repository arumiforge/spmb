import { router, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useConfirm } from '@/components/spmb';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Icon } from '@/icons/Icon';
import AdminLayout from '@/layouts/AdminLayout';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { Roster } from './kehadiran/Roster';
import { ScanPanel } from './kehadiran/ScanPanel';
import { SessionStateBadge } from './kehadiran/SessionCardView';
import type { KehadiranSesiProps, RecordStatus, SessionCounts } from './kehadiran/types';

const tiles: Array<{ key: keyof SessionCounts; label: string; tone?: string }> = [
    { key: 'seated', label: 'TesKehadiran.countSeated' },
    { key: 'present', label: 'TesKehadiran.countPresent', tone: 'text-emerald-700 dark:text-emerald-300' },
    { key: 'absent', label: 'TesKehadiran.countAbsent', tone: 'text-red-700 dark:text-red-300' },
    { key: 'finished', label: 'TesKehadiran.countFinished', tone: 'text-emerald-700 dark:text-emerald-300' },
    { key: 'pending', label: 'TesKehadiran.countPending' },
];

/**
 * Kehadiran per sesi (/admin/tes/kehadiran/sesi/<id>): the scanner on top (camera, typed number or USB
 * scanner → who it is → "Catat Hadir"), the counts, and the roster with a button per status. Every action
 * posts and comes back to this page with a toast; the page keeps its search, filter and scroll position.
 */
export default function KehadiranSesi() {
    const { session, counts, roster, scan, links } = usePage<KehadiranSesiProps>().props;
    const t = useT();
    const { confirm, dialog } = useConfirm();
    const [busy, setBusy] = useState(false);

    const post = (url: string, data: Record<string, string | number>, done?: () => void) => {
        setBusy(true);
        router.post(url, data, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                setBusy(false);
                done?.();
            },
        });
    };

    const record = (registrationId: number, status: RecordStatus, fromScan = false, done?: () => void) =>
        post(links.record, { registration_id: registrationId, status, ...(fromScan ? { pindai: 1 } : {}) }, done);

    const markRemaining = async () => {
        const ok = await confirm({
            title: t('TesKehadiran.allAbsentTitle'),
            description: t('TesKehadiran.allAbsentConfirm', [counts.pending]),
            confirmLabel: t('TesKehadiran.allAbsent'),
            tone: 'destructive',
        });
        if (ok) post(links.remaining, {});
    };

    const ended = session.state === 'ended';

    return (
        <div className="grid grid-cols-[minmax(0,1fr)] gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(20rem,26rem)] lg:items-start">
            <div className="min-w-0 lg:sticky lg:top-20 lg:order-2">
                <ScanPanel
                    scan={scan}
                    sessionFull={session.full}
                    busy={busy}
                    onLookup={(code, done) => post(links.scan, { kode: code }, done)}
                    onRecordPresent={(id, done) => record(id, 'present', true, done)}
                    onMoveHere={(id, overQuota, done) =>
                        post(links.move, { registration_id: id, lebih_kuota: overQuota ? 1 : 0 }, done)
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
                                    {t('TesKehadiran.factWave')}: {session.wave}
                                </span>
                            )}
                            {!session.active && (
                                <span className="text-muted-foreground">{t('TesKehadiran.inactive')}</span>
                            )}
                        </div>
                        <dl className="grid grid-cols-3 gap-2 sm:grid-cols-5">
                            {tiles.map((tile) => (
                                <div key={tile.key} className="rounded-md border bg-muted/30 p-2 text-center">
                                    <dt className="text-xs text-muted-foreground">{t(tile.label)}</dt>
                                    <dd className={cn('text-2xl font-semibold tabular-nums', tile.tone)}>
                                        {counts[tile.key]}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                        <div className="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
                            <Button asChild variant="outline" className="h-11 sm:h-9">
                                <a href={links.sheet} target="_blank" rel="noopener">
                                    <Icon name="printer" />
                                    {t('TesKehadiran.printSheet')}
                                </a>
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 sm:h-9"
                                disabled={busy || !ended || counts.pending === 0}
                                onClick={markRemaining}
                            >
                                <Icon name="user-block-01" />
                                {t('TesKehadiran.allAbsent')}
                            </Button>
                            {!ended && (
                                <p className="text-sm text-muted-foreground">
                                    {t('TesKehadiran.allAbsentWait', [session.endsAt])}
                                </p>
                            )}
                        </div>
                    </CardContent>
                </Card>

                <Roster
                    rows={roster}
                    counts={counts}
                    busy={busy}
                    highlight={scan?.state === 'here' ? scan.applicant.id : null}
                    onRecord={(row, status) => record(row.id, status)}
                />
            </div>
            {dialog}
        </div>
    );
}

KehadiranSesi.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
