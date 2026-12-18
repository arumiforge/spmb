import type { ReactNode } from 'react';

import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { formatNumber } from '@/lib/locale';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';

import { Moment } from './Moment';
import { StageList } from './StageList';
import type { Wave } from './types';
import { WaveStateBadge } from './WaveStateBadge';

function Row({ icon, label, children }: { icon: IconName; label: string; children: ReactNode }) {
    return (
        // A <div> inside <dl> may hold only <dt>/<dd>, so the icon sits inside the <dt>.
        <div className="relative min-w-0 ps-6.5">
            <dt className="text-xs text-muted-foreground">
                <Icon name={icon} className="absolute start-0 top-0.5 size-4" />
                {label}
            </dt>
            <dd className="text-sm font-medium text-foreground">{children}</dd>
        </div>
    );
}

/**
 * One registration wave (D-121): name, state, opening and closing moment and the quota; `detailed` adds the stages
 * and the description (the /jadwal card). The open wave stands out with a ring.
 */
export function WaveCard({
    wave,
    locale,
    heading: Heading = 'h3',
    detailed = false,
}: {
    wave: Wave;
    locale: SharedProps['locale'];
    heading?: 'h2' | 'h3';
    detailed?: boolean;
}) {
    const t = useT();

    return (
        <article
            data-testid="wave-card"
            data-state={wave.state}
            className={cn(
                'flex h-full flex-col gap-4 rounded-xl border bg-card p-5 text-card-foreground shadow-xs',
                wave.state === 'open' && 'border-primary ring-1 ring-primary',
                wave.state === 'finished' && 'opacity-80',
            )}
        >
            <div className="flex flex-wrap items-start justify-between gap-2">
                <Heading className="text-lg leading-snug font-semibold">
                    <bdi>{wave.name}</bdi>
                </Heading>
                <WaveStateBadge state={wave.state} />
            </div>
            <dl className="grid gap-3 sm:grid-cols-2">
                <Row icon="calendar-03" label={t('SitusJadwal.opens')}>
                    <Moment moment={wave.opens} stacked />
                </Row>
                <Row icon="clock-01" label={t('SitusJadwal.closes')}>
                    <Moment moment={wave.closes} stacked />
                </Row>
                {wave.quota !== null && (
                    <Row icon="user-group" label={t('SitusJadwal.quota')}>
                        {t('SitusJadwal.quotaValue', { n: formatNumber(wave.quota, locale) })}
                    </Row>
                )}
            </dl>
            {detailed && (
                <>
                    {wave.description && (
                        <p dir="auto" className="text-sm whitespace-pre-line text-muted-foreground">
                            {wave.description}
                        </p>
                    )}
                    <div className="border-t pt-4">
                        <StageList stages={wave.stages} label={t('SitusJadwal.stagesLabel', { wave: wave.name })} />
                    </div>
                </>
            )}
        </article>
    );
}
