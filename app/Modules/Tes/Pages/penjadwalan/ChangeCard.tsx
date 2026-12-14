import { StatusBadge } from '@/components/spmb';
import { useT } from '@/lib/i18n';

import { ChangeLine } from './ChangeLine';
import { kindTones } from './logic';
import type { ChangeRow } from './types';

/**
 * One schedule change as a card on phones (DataTable `card`): applicant, kind and time, from → to, the
 * reason and who made it.
 */
export function ChangeCard({ row }: { row: ChangeRow }) {
    const t = useT();

    return (
        <article className="flex flex-col gap-2" data-slot="change-card">
            <div className="flex items-start justify-between gap-3">
                <div className="flex min-w-0 flex-col gap-0.5">
                    <a
                        href={row.applicant.url ?? row.applicant.schedule}
                        className="font-medium break-words underline-offset-4 hover:underline focus-visible:underline"
                    >
                        {row.applicant.name}
                    </a>
                    <span className="font-mono text-xs text-muted-foreground tabular-nums">{row.applicant.number}</span>
                </div>
                <StatusBadge
                    group="scheduleChange"
                    status={row.kind}
                    label={row.kindLabel}
                    tone={kindTones[row.kind] ?? 'neutral'}
                    className="shrink-0"
                />
            </div>
            <div className="text-sm [&>div]:min-w-0">
                <ChangeLine from={row.from} to={row.to} />
            </div>
            <dl className="grid grid-cols-[auto_minmax(0,1fr)] gap-x-3 gap-y-1 text-sm">
                <dt className="text-muted-foreground">{t('TesPenjadwalan.colReason')}</dt>
                <dd className="break-words">{row.reason ?? t('TesPenjadwalan.none')}</dd>
                <dt className="text-muted-foreground">{t('TesPenjadwalan.colBy')}</dt>
                <dd className="break-words">{row.by}</dd>
                <dt className="text-muted-foreground">{t('TesPenjadwalan.colWhen')}</dt>
                <dd>{row.at}</dd>
            </dl>
        </article>
    );
}
