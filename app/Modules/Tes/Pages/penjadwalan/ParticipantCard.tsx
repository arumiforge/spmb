import type { ReactNode } from 'react';

import { StatusBadge } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import type { ParticipantRow } from './types';

/**
 * One test participant as a card on phones (DataTable `card`): name and number, class and wave, the session
 * with room and seat (or "Belum dapat jadwal"), attendance, and the schedule button.
 */
export function ParticipantCard({ row, action }: { row: ParticipantRow; action: ReactNode }) {
    const t = useT();
    const seat = row.seat;

    return (
        <article className="flex flex-col gap-2" data-slot="participant-card">
            <div className="flex min-w-0 flex-col gap-0.5">
                {row.links.detail ? (
                    <a
                        href={row.links.detail}
                        className="font-medium break-words underline-offset-4 hover:underline focus-visible:underline"
                    >
                        {row.name}
                    </a>
                ) : (
                    <span className="font-medium break-words">{row.name}</span>
                )}
                <span className="text-xs text-muted-foreground">
                    <span className="font-mono tabular-nums">{row.number}</span>
                    {[row.className, row.waveName].filter(Boolean).map((part) => ` · ${part}`)}
                </span>
            </div>
            {seat ? (
                <div className="flex flex-col gap-0.5 text-sm">
                    <span>{seat.day}</span>
                    <span className="text-muted-foreground">
                        {[
                            seat.time,
                            seat.sessionLabel,
                            seat.room,
                            seat.number !== null ? `${t('TesPenjadwalan.colSeat')} ${seat.number}` : null,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </span>
                </div>
            ) : (
                <p className="text-sm text-muted-foreground">{t('TesPenjadwalan.noSeatYet')}</p>
            )}
            <div className="flex flex-wrap items-center justify-between gap-2">
                <StatusBadge group="test" status={seat ? seat.attendance : 'unscheduled'} />
                {action}
            </div>
        </article>
    );
}
