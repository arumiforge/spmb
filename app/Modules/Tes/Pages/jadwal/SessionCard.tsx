import type { ReactNode } from 'react';

import { Badge } from '@/components/ui/badge';
import { useT } from '@/lib/i18n';

import { ActiveBadge } from './ActiveBadge';
import { seatText } from './format';
import type { SessionRow } from './types';

/**
 * One test session as a card on phones (DataTable `card`): day, time, name and room, the wave, seats taken
 * and left, open or closed, and the row menu.
 */
export function SessionCard({ row, actions }: { row: SessionRow; actions: ReactNode }) {
    const t = useT();

    return (
        <article className="flex flex-col gap-2" data-slot="session-card">
            <div className="flex items-start justify-between gap-3">
                <div className="flex min-w-0 flex-col gap-0.5">
                    <span className="font-medium">{row.day}</span>
                    <span className="text-sm break-words text-muted-foreground">
                        {[row.time, row.label, row.room.name].filter(Boolean).join(' · ')}
                    </span>
                </div>
                <div className="shrink-0">{actions}</div>
            </div>
            <p className="text-sm text-muted-foreground">
                {t('TesJadwal.colWave')}: {row.wave?.name ?? t('TesJadwal.sessionWaveAny')}
            </p>
            <div className="flex flex-wrap items-center gap-2 text-sm">
                <span
                    className={
                        row.free === 0 ? 'font-medium text-amber-700 tabular-nums dark:text-amber-300' : 'tabular-nums'
                    }
                >
                    {seatText(row, t)}
                </span>
                <ActiveBadge active={row.active} on={t('TesJadwal.sessionOpen')} off={t('TesJadwal.sessionClosed')} />
                {row.past && (
                    <Badge variant="outline" className="text-muted-foreground">
                        {t('TesJadwal.sessionPast')}
                    </Badge>
                )}
            </div>
        </article>
    );
}
