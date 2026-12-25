import { StatusBadge } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import type { AnnouncementRow, AnnouncementState } from './types';

const tones: Record<AnnouncementState, string> = { draft: 'draft', scheduled: 'approved', live: 'published' };

/** Draf, Terjadwal or Tayang, with the publish time under it. */
export function StateBadge({ row }: { row: Pick<AnnouncementRow, 'state' | 'publishWhen'> }) {
    const t = useT();

    return (
        <span className="flex flex-col items-start gap-1">
            <StatusBadge group="announcement" status={tones[row.state]} label={t(`Pengumuman.state.${row.state}`)} />
            <span className="text-xs text-muted-foreground">{whenText(row, t)}</span>
        </span>
    );
}

function whenText(
    { state, publishWhen }: Pick<AnnouncementRow, 'state' | 'publishWhen'>,
    t: ReturnType<typeof useT>,
): string {
    if (publishWhen === null) {
        return t('Pengumuman.list.noPublishTime');
    }

    const key = { draft: 'proposedAt', scheduled: 'scheduledAt', live: 'liveSince' }[state];

    return t(`Pengumuman.list.${key}`, { when: publishWhen });
}
