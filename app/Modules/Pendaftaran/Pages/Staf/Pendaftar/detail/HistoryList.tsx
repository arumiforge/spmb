import { EmptyState, Timeline } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import type { HistoryRow } from './types';

/** "Riwayat": every change with its area, from → to, reason, who and when (newest first). */
export function HistoryList({ rows }: { rows: HistoryRow[] }) {
    const t = useT();

    if (rows.length === 0) {
        return (
            <EmptyState
                compact
                title={t('PendaftaranStafDetail.ui.history.emptyTitle')}
                description={t('PendaftaranStafDetail.ui.history.emptyBody')}
            />
        );
    }

    return (
        <Timeline
            compact
            heading="h3"
            items={rows.map((row) => ({
                id: String(row.id),
                title: row.title,
                content: (
                    <div className="flex flex-col gap-1 text-sm" data-testid={`history-${row.id}`}>
                        {row.from !== null || row.to !== null ? (
                            <p className="break-words">
                                {t('PendaftaranStafDetail.ui.history.change', {
                                    from: row.from ?? '–',
                                    to: row.to ?? '–',
                                })}
                            </p>
                        ) : null}
                        {row.reason ? (
                            <p className="break-words">
                                {t(
                                    // Berkas rows carry the staff note of a check or a receipt, not a reason.
                                    row.area === 'berkas'
                                        ? 'PendaftaranStafDetail.ui.history.note'
                                        : 'PendaftaranStafDetail.ui.history.reason',
                                    { reason: row.reason },
                                )}
                            </p>
                        ) : null}
                        <p className="text-muted-foreground">
                            {t('PendaftaranStafDetail.ui.history.by', {
                                name: row.by ?? t('PendaftaranStafDetail.ui.history.system'),
                                at: row.at ?? '',
                            })}
                        </p>
                    </div>
                ),
            }))}
        />
    );
}
