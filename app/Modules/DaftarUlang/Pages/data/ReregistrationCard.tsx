import { StatusBadge } from '@/components/spmb';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import { AREAS } from './areas';
import type { ReregistrationRow } from './types';

/**
 * One child as a card on phones (DataTable `card`): name (opening the workspace for users who process
 * re-registration), number, class and wave, each status, and the confirmation with its proof number.
 */
export function ReregistrationCard({ row }: { row: ReregistrationRow }) {
    const t = useT();
    const heading = (
        <span className="flex min-w-0 flex-col gap-0.5">
            <span className="font-medium break-words">{row.name}</span>
            <span className="font-mono text-xs text-muted-foreground tabular-nums">{row.number}</span>
        </span>
    );

    return (
        <article className="flex flex-col gap-2" data-slot="reregistration-card">
            {row.url ? (
                <a
                    href={row.url}
                    className="flex items-start justify-between gap-3 rounded-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    aria-label={t('DaftarUlangData.open', [row.name])}
                >
                    {heading}
                    <Icon name="arrow-right-01-round" flipRtl className="mt-0.5 shrink-0 text-muted-foreground" />
                </a>
            ) : (
                heading
            )}
            <p className="text-sm text-muted-foreground">{[row.className, row.waveName].filter(Boolean).join(' · ')}</p>
            <dl className="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3 gap-y-1.5 text-sm">
                {AREAS.map((area) => (
                    <div key={area.key} className="contents">
                        <dt className="text-muted-foreground">{t(`DaftarUlangData.columns.${area.key}`)}</dt>
                        <dd>
                            <StatusBadge group={area.group} status={row[area.field]} />
                        </dd>
                    </div>
                ))}
            </dl>
            {row.confirmedAt && (
                <p className="text-xs text-muted-foreground">
                    {t('DaftarUlangData.columns.confirmedAt')}: {row.confirmedAt}
                    {row.proofNumber && (
                        <>
                            {' · '}
                            <span className="font-mono tabular-nums">{row.proofNumber}</span>
                        </>
                    )}
                </p>
            )}
        </article>
    );
}
