import { useT } from '@/lib/i18n';

import type { MessageRow } from './types';

/** The times worth knowing about one message: scheduled, next try, sent, delivered and read. */
export function MessageTimes({ row }: { row: MessageRow }) {
    const t = useT();
    const lines = [
        row.scheduledAt && row.status === 'queued' ? t('Pesan.scheduledFor', [row.scheduledAt]) : null,
        row.nextAttemptAt && row.attempts > 0 ? t('Pesan.waitingUntil', [row.nextAttemptAt]) : null,
        row.sentAt ? t('Pesan.sentAt', [row.sentAt]) : null,
        row.deliveredAt ? t('Pesan.deliveredAt', [row.deliveredAt]) : null,
        row.readAt ? t('Pesan.readAt', [row.readAt]) : null,
    ].filter((line): line is string => line !== null);

    if (lines.length === 0) return <span className="text-muted-foreground">–</span>;

    return (
        <ul className="flex flex-col gap-0.5 text-sm">
            {lines.map((line) => (
                <li key={line} className="whitespace-nowrap">
                    {line}
                </li>
            ))}
        </ul>
    );
}
