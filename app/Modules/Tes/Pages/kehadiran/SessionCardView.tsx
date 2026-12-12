import { Link } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import type { SessionCard } from './types';

const stateKey = { later: 'sessionLater', now: 'sessionNow', ended: 'sessionEnded' } as const;

/** Badge for a session's state now: belum mulai, sedang berlangsung, sudah selesai. */
export function SessionStateBadge({ state }: { state: SessionCard['state'] }) {
    const t = useT();

    return (
        <Badge
            variant="outline"
            className={cn(
                state === 'now' &&
                    'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
                state === 'ended' && 'bg-muted text-muted-foreground',
            )}
        >
            {t(`TesKehadiran.${stateKey[state]}`)}
        </Badge>
    );
}

/** One session on the list: time, label, room, how many came, and a large "Buka Sesi" button. */
export function SessionCardView({ session, showDay = false }: { session: SessionCard; showDay?: boolean }) {
    const t = useT();
    const came = session.counts.present + session.counts.finished;
    const name = session.label || session.room;

    return (
        <Card className="gap-4">
            <CardHeader className="gap-1">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="flex items-center gap-2 text-lg font-semibold tabular-nums">
                        <Icon name="clock-01" className="text-muted-foreground" />
                        {session.time}
                    </p>
                    <SessionStateBadge state={session.state} />
                </div>
                <CardTitle>
                    <h3>{name}</h3>
                </CardTitle>
                {showDay && <p className="text-sm text-muted-foreground">{session.day}</p>}
            </CardHeader>
            <CardContent className="flex flex-col gap-3 text-sm">
                <p className="flex items-start gap-2">
                    <Icon name="door-01" className="mt-0.5 text-muted-foreground" />
                    <span>{[session.room, session.location].filter(Boolean).join(' · ')}</span>
                </p>
                {session.wave && (
                    <p className="flex items-center gap-2 text-muted-foreground">
                        <Icon name="calendar-03" />
                        {session.wave}
                    </p>
                )}
                <div className="flex flex-col gap-1.5">
                    <p>{t('TesKehadiran.presentOf', [came, session.counts.seated])}</p>
                    <Progress
                        value={session.counts.seated === 0 ? 0 : (came / session.counts.seated) * 100}
                        aria-label={t('TesKehadiran.presentOf', [came, session.counts.seated])}
                    />
                    <p className="text-muted-foreground">
                        {t('TesKehadiran.seatedOf', [session.counts.seated, session.quota])}
                    </p>
                </div>
                {!session.active && <p className="text-muted-foreground">{t('TesKehadiran.inactive')}</p>}
            </CardContent>
            <CardFooter className="mt-auto">
                <Button asChild size="lg" className="h-11 w-full">
                    <Link href={session.url} aria-label={`${t('TesKehadiran.openSession')}: ${name}, ${session.time}`}>
                        {t('TesKehadiran.openSession')}
                        <Icon name="arrow-right-01-round" flipRtl />
                    </Link>
                </Button>
            </CardFooter>
        </Card>
    );
}
