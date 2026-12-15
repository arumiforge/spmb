import { StatusBadge } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import { announcementTones, type AnnouncementRow } from './types';

/** Status badge plus the publish line ("Terjadwal 5 Januari 2027, 08.00 WIB", "Tayang sejak …"). */
export function AnnouncementStatus({ row }: { row: Pick<AnnouncementRow, 'statusCode' | 'state' | 'publishLabel'> }) {
    const t = useT();

    return (
        <div className="flex flex-col items-start gap-1">
            <StatusBadge
                group="announcement"
                status={row.statusCode}
                tone={announcementTones[row.statusCode]}
                label={t(`Pengumuman.state.${row.state}`)}
            />
            <span className="text-xs text-muted-foreground" data-testid="publish-label">
                {row.publishLabel}
            </span>
        </div>
    );
}
