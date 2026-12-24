import { EmptyState, Timeline } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import type { SeatChange } from './types';

/** Every change of the seat, newest first: what, from and to, the reason, who and when. */
export function SeatHistory({ changes }: { changes: SeatChange[] }) {
    const t = useT();

    if (changes.length === 0) {
        return (
            <EmptyState
                compact
                icon="time-schedule"
                title={t('TesJadwalPendaftar.ui.history.emptyTitle')}
                description={t('TesJadwalPendaftar.ui.history.emptyBody')}
            />
        );
    }

    const sessions = (change: SeatChange): string[] => {
        if (change.from !== null && change.to !== null) {
            return [
                t('TesJadwalPendaftar.ui.history.from', { session: change.from }),
                t('TesJadwalPendaftar.ui.history.to', { session: change.to }),
            ];
        }
        const only = change.to ?? change.from;

        return only === null ? [] : [t('TesJadwalPendaftar.ui.history.session', { session: only })];
    };

    return (
        <Timeline
            compact
            heading="h3"
            items={changes.map((change) => ({
                id: String(change.id),
                title: change.title,
                content: (
                    <div className="flex flex-col gap-1 text-sm" data-testid={`change-${change.id}`}>
                        {sessions(change).map((line) => (
                            <p key={line} className="break-words">
                                {line}
                            </p>
                        ))}
                        {change.reason ? (
                            <p className="break-words">
                                {t('TesJadwalPendaftar.ui.history.reason', { reason: change.reason })}
                            </p>
                        ) : null}
                        <p className="text-muted-foreground">
                            {t('TesJadwalPendaftar.ui.history.by', {
                                name: change.by ?? t('TesJadwalPendaftar.ui.history.system'),
                                at: change.at,
                            })}
                        </p>
                    </div>
                ),
            }))}
        />
    );
}
