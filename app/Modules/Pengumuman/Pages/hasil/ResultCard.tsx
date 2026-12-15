import type { ReactNode } from 'react';

import { Checkbox } from '@/components/ui/checkbox';
import { useT } from '@/lib/i18n';

import { AnnouncementCell, OutcomeCell, ScoreCell, StatusCell } from './ResultParts';
import type { ResultRow } from './types';

/** One registration on phones (the table shows from `md` up). */
export function ResultCard({
    row,
    showScores,
    selected,
    onToggle,
    actions,
}: {
    row: ResultRow;
    showScores: boolean;
    selected: boolean;
    onToggle: (row: ResultRow, checked: boolean) => void;
    actions: ReactNode;
}) {
    const t = useT();

    return (
        <div className="flex min-w-0 flex-col gap-3" data-testid={`hasil-card-${row.id}`}>
            <div className="flex items-start gap-3">
                <Checkbox
                    className="mt-1 size-5"
                    checked={selected}
                    onCheckedChange={(checked) => onToggle(row, checked === true)}
                    aria-label={t('HasilSeleksi.selectRow', [row.name])}
                />
                <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                    <a
                        href={row.url}
                        className="font-medium break-words underline-offset-4 hover:underline"
                        aria-label={t('HasilSeleksi.openDetail', [row.name])}
                    >
                        {row.name}
                    </a>
                    <span className="font-mono text-xs break-all text-muted-foreground">{row.number}</span>
                    <span className="text-xs text-muted-foreground">
                        {row.className} · {row.waveName}
                    </span>
                    {row.session && <span className="text-xs text-muted-foreground">{row.session}</span>}
                </div>
                <StatusCell row={row} />
            </div>
            <div className="grid grid-cols-2 gap-3 text-sm">
                <div className="flex min-w-0 flex-col gap-1">
                    <span className="text-xs text-muted-foreground">{t('HasilSeleksi.colResult')}</span>
                    <OutcomeCell row={row} />
                </div>
                {showScores && (
                    <div className="flex min-w-0 flex-col gap-1">
                        <span className="text-xs text-muted-foreground">{t('HasilSeleksi.colScore')}</span>
                        <ScoreCell row={row} />
                    </div>
                )}
                {row.result?.announcement && (
                    <div className="col-span-2 flex min-w-0 flex-col gap-1">
                        <span className="text-xs text-muted-foreground">{t('HasilSeleksi.colAnnouncement')}</span>
                        <AnnouncementCell row={row} />
                    </div>
                )}
            </div>
            {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
        </div>
    );
}
