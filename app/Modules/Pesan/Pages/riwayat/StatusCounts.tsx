import { useT } from '@/lib/i18n';

import { MessageStatus } from './MessageStatus';
import type { MessageStatus as Status } from './types';

const ORDER: Status[] = ['queued', 'sending', 'sent', 'delivered', 'read', 'failed'];

/** One badge per delivery state that has messages, with its count: "Terkirim 12". */
export function StatusCounts({ counts }: { counts: Record<Status, number> }) {
    const t = useT();
    const shown = ORDER.filter((status) => (counts[status] ?? 0) > 0);

    if (shown.length === 0) return <span className="text-muted-foreground">–</span>;

    return (
        <div className="flex flex-wrap gap-1.5">
            {shown.map((status) => (
                <MessageStatus
                    key={status}
                    status={status}
                    label={`${t(`PesanStatus.status.${status}`)} ${counts[status]}`}
                />
            ))}
        </div>
    );
}
