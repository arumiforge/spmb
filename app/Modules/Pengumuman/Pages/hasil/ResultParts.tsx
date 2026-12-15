import { StatusBadge } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { useT } from '@/lib/i18n';

import type { ResultRow } from './types';

/** The outcome, the class placed in and the note of one row ("Belum ada" without a result). */
export function OutcomeCell({ row }: { row: ResultRow }) {
    const t = useT();
    const result = row.result;

    if (result === null) {
        return <span className="text-muted-foreground">{t('HasilSeleksi.noResult')}</span>;
    }

    return (
        <div className="flex min-w-28 flex-col gap-0.5">
            <span className="font-medium">{result.outcomeLabel}</span>
            {result.placedClass && (
                <span className="text-xs text-muted-foreground">
                    {t('HasilSeleksi.placedIn', [result.placedClass])}
                </span>
            )}
            {result.note && (
                <span className="line-clamp-2 max-w-64 text-xs break-words text-muted-foreground" title={result.note}>
                    {result.note}
                </span>
            )}
        </div>
    );
}

/** The result's status badge, or "Belum ada". */
export function StatusCell({ row }: { row: ResultRow }) {
    const t = useT();

    return row.result === null ? (
        <span className="text-muted-foreground">{t('HasilSeleksi.noResult')}</span>
    ) : (
        <StatusBadge group="admission" status={row.result.status} />
    );
}

/** The announcement a result is attached to, with whether parents can see it yet. */
export function AnnouncementCell({ row }: { row: ResultRow }) {
    const t = useT();
    const announcement = row.result?.announcement ?? null;

    if (announcement === null) {
        return <span className="text-muted-foreground">-</span>;
    }

    return (
        <div className="flex max-w-44 min-w-28 flex-col gap-1">
            <span className="line-clamp-2 text-sm break-words">{announcement.title}</span>
            <Badge
                variant="outline"
                className={
                    announcement.visible
                        ? 'w-fit border-emerald-300 text-emerald-800 dark:text-emerald-200'
                        : 'w-fit text-muted-foreground'
                }
            >
                {announcement.visible ? t('HasilSeleksi.shown') : t('HasilSeleksi.notShown')}
            </Badge>
        </div>
    );
}

/** The score summary from test_summaries (Tes on). */
export function ScoreCell({ row }: { row: ResultRow }) {
    const t = useT();
    const score = row.score;

    if (score === null || (score.total === null && score.weightedTotal === null)) {
        return <span className="text-muted-foreground">{t('HasilSeleksi.noScore')}</span>;
    }

    return (
        <div className="flex flex-col gap-1 text-sm tabular-nums">
            {score.weightedTotal !== null && (
                <span className="font-medium whitespace-nowrap">
                    {t('HasilSeleksi.scoreWeighted', [score.weightedTotal])}
                </span>
            )}
            {score.total !== null && (
                <span className="text-xs whitespace-nowrap text-muted-foreground">
                    {t('HasilSeleksi.scoreTotal', [score.total])}
                </span>
            )}
            <StatusBadge group="score" status={score.status} className="w-fit" />
        </div>
    );
}
