import { Link } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { ScoreSessionCard } from './types';

/** One session on "Isi Nilai": how many came, how many of them are complete, and the way to the score sheet. */
export function ScoreSessionCardView({
    session,
    heading: Heading = 'h3',
}: {
    session: ScoreSessionCard;
    heading?: 'h3' | 'h4';
}) {
    const t = useT();
    const came = session.counts.present + session.counts.finished;
    const name = session.label || session.room;
    const progress = t('NilaiIsi.ui.complete', { complete: session.complete, came });

    return (
        <Card className="gap-4">
            <CardHeader className="gap-1">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="flex items-center gap-2 text-lg font-semibold tabular-nums">
                        <Icon name="clock-01" className="text-muted-foreground" />
                        {session.time}
                    </p>
                    {came > 0 && session.complete === came ? (
                        <Badge
                            variant="outline"
                            className="border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200"
                        >
                            {t('NilaiIsi.ui.allComplete')}
                        </Badge>
                    ) : null}
                </div>
                <CardTitle>
                    <Heading>{name}</Heading>
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-3 text-sm">
                <p className="flex items-start gap-2">
                    <Icon name="door-01" className="mt-0.5 text-muted-foreground" />
                    <span>{[session.room, session.location].filter(Boolean).join(' · ')}</span>
                </p>
                {session.wave ? (
                    <p className="flex items-center gap-2 text-muted-foreground">
                        <Icon name="calendar-03" />
                        {session.wave}
                    </p>
                ) : null}
                {came === 0 ? (
                    <p className="text-muted-foreground">{t('NilaiIsi.ui.nobodyCame')}</p>
                ) : (
                    <div className="flex flex-col gap-1.5">
                        <p>{t('NilaiIsi.ui.came', { came, seated: session.counts.seated })}</p>
                        <Progress value={(session.complete / came) * 100} aria-label={progress} />
                        <p className="text-muted-foreground">{progress}</p>
                    </div>
                )}
            </CardContent>
            <CardFooter className="mt-auto">
                <Button asChild size="lg" className="h-11 w-full">
                    <Link
                        href={session.url}
                        aria-label={`${t('NilaiIsi.ui.openSheet')}: ${name}, ${session.day}, ${session.time}`}
                    >
                        {t('NilaiIsi.ui.openSheet')}
                        <Icon name="arrow-right-01-round" flipRtl />
                    </Link>
                </Button>
            </CardFooter>
        </Card>
    );
}
