import { StatusBadge } from '@/components/spmb';
import { Badge } from '@/components/ui/badge';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';

import type { RegistrationRow } from './types';

/**
 * One registration as a card on phones (DataTable `card`): name opening the detail, number and second
 * line, class and wave, the status of each area that is switched on, and the registration time.
 */
export function RegistrationCard({ row, show }: { row: RegistrationRow; show: { documents: boolean; test: boolean } }) {
    const t = useT();
    const areas = [
        { label: t('Pendaftar.columns.status'), group: 'applicant', status: row.status },
        ...(show.documents
            ? [{ label: t('Pendaftar.columns.documents'), group: 'documents', status: row.documentStatus }]
            : []),
        ...(show.test ? [{ label: t('Pendaftar.columns.test'), group: 'test', status: row.testStatus }] : []),
    ];

    return (
        <article className="flex flex-col gap-2" data-slot="registration-card">
            <a
                href={row.url}
                className="flex items-start justify-between gap-3 rounded-sm focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                aria-label={t('Pendaftar.open', [row.name])}
            >
                <span className="flex min-w-0 flex-col gap-0.5">
                    <span className="font-medium break-words">{row.name}</span>
                    <span className="text-xs text-muted-foreground">
                        <span className="font-mono tabular-nums">{row.number}</span>
                        {row.secondLine && <> · {row.secondLine}</>}
                    </span>
                </span>
                <Icon name="arrow-right-01-round" flipRtl className="mt-0.5 shrink-0 text-muted-foreground" />
            </a>
            <p className="text-sm text-muted-foreground">
                {[row.className, row.waveName, t(`Status.method.${row.method}`)].filter(Boolean).join(' · ')}
            </p>
            {row.possibleDuplicate && (
                <Badge variant="outline" className="w-fit border-amber-300 text-amber-800 dark:text-amber-200">
                    {t('Pendaftar.duplicateBadge')}
                </Badge>
            )}
            <dl className="grid grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3 gap-y-1.5 text-sm">
                {areas.map((area) => (
                    <div key={area.group} className="contents">
                        <dt className="text-muted-foreground">{area.label}</dt>
                        <dd>
                            <StatusBadge group={area.group} status={area.status} />
                        </dd>
                    </div>
                ))}
            </dl>
            <p className="text-xs text-muted-foreground">
                {t('Pendaftar.columns.registeredAt')}: {row.registeredAt}
            </p>
        </article>
    );
}
