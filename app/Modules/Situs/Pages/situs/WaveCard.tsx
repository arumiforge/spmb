import type { ReactNode } from 'react';

import { StatusBadge } from '@/components/spmb/StatusBadge';
import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { FoldText } from './FoldText';
import { waveTone } from './logic';
import type { WaveCard as Wave, WaveStatus } from './types';

/** Wave status label (SitusPublik.waves.status.*) with its tone; "aktif" is green. */
export function WaveStatusBadge({ status }: { status: WaveStatus }) {
    const t = useT();

    return (
        <StatusBadge
            group="wave"
            status={status}
            label={t(`SitusPublik.waves.status.${status}`)}
            tone={waveTone(status)}
            data-testid="wave-status"
        />
    );
}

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
 * One registration wave (D-121): name, status, opening and closing time; `detailed` adds quota, test,
 * announcement, re-registration and the description (the /jadwal card). The open wave stands out with a ring.
 */
export function WaveCard({
    wave,
    heading: Heading = 'h3',
    detailed = false,
}: {
    wave: Wave;
    heading?: 'h2' | 'h3';
    detailed?: boolean;
}) {
    const t = useT();
    const active = wave.status === 'aktif';

    return (
        <article
            data-testid="wave-card"
            data-status={wave.status}
            className={cn(
                'flex h-full flex-col gap-4 rounded-xl border bg-card p-5 text-card-foreground shadow-xs',
                active && 'border-primary ring-1 ring-primary',
            )}
        >
            <div className="flex flex-wrap items-start justify-between gap-2">
                <Heading className="text-lg leading-snug font-semibold">
                    <bdi>{wave.name}</bdi>
                </Heading>
                <WaveStatusBadge status={wave.status} />
            </div>
            <dl className="grid gap-3">
                <Row icon="calendar-03" label={t('SitusPublik.waves.opens')}>
                    {wave.opens}
                </Row>
                <Row icon="clock-01" label={t('SitusPublik.waves.closes')}>
                    {wave.closes}
                </Row>
                {detailed && (
                    <>
                        {wave.quota && (
                            <Row icon="user-group" label={t('SitusPublik.waves.quota')}>
                                {t('SitusPublik.waves.quotaValue', [wave.quota])}
                            </Row>
                        )}
                        <Row icon="note-edit" label={t('SitusPublik.waves.test')}>
                            {wave.test ?? (
                                <span className="font-normal text-muted-foreground">
                                    {t('SitusPublik.waves.testPending')}
                                </span>
                            )}
                        </Row>
                        <Row icon="megaphone-01" label={t('SitusPublik.waves.announcement')}>
                            {wave.announcement ?? (
                                <span className="font-normal text-muted-foreground">
                                    {t('SitusPublik.waves.notYet')}
                                </span>
                            )}
                        </Row>
                        <Row icon="calendar-check-in-01" label={t('SitusPublik.waves.reregistration')}>
                            {wave.reregistration ?? (
                                <span className="font-normal text-muted-foreground">
                                    {t('SitusPublik.waves.notYet')}
                                </span>
                            )}
                        </Row>
                    </>
                )}
            </dl>
            {detailed && wave.description && <FoldText text={wave.description} className="border-t pt-3" />}
        </article>
    );
}
