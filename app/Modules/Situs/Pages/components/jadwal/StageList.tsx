import { Icon, type IconName } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { Period } from './Moment';
import type { WaveStage } from './types';

const ICONS: Record<WaveStage['key'], IconName> = {
    registration: 'note-edit',
    test: 'task-01',
    announcement: 'megaphone-01',
    reregistration: 'calendar-check-in-01',
};

const DOTS: Record<WaveStage['state'], string> = {
    past: 'bg-muted text-muted-foreground',
    current: 'bg-primary text-primary-foreground ring-4 ring-primary/20',
    upcoming: 'border border-primary/40 bg-background text-primary',
    unscheduled: 'border border-dashed bg-background text-muted-foreground',
};

/**
 * The dated stages of a wave as a vertical timeline (D-107): an icon per stage, its dates and its state in words
 * (the colour is a hint only). The current stage stands out.
 */
export function StageList({ stages, label }: { stages: WaveStage[]; label: string }) {
    const t = useT();

    return (
        <ol aria-label={label} className="flex flex-col">
            {stages.map((stage, index) => (
                <li
                    key={stage.key}
                    data-testid="wave-stage"
                    data-stage={stage.key}
                    data-state={stage.state}
                    className="relative flex gap-3 pb-5 last:pb-0"
                >
                    {index < stages.length - 1 && (
                        <span aria-hidden="true" className="absolute start-4 top-9 bottom-1 w-px bg-border" />
                    )}
                    <span
                        aria-hidden="true"
                        className={cn(
                            'relative grid size-8 shrink-0 place-items-center rounded-full',
                            DOTS[stage.state],
                        )}
                    >
                        <Icon name={stage.state === 'past' ? 'tick-02' : ICONS[stage.key]} className="size-4" />
                    </span>
                    <div className="flex min-w-0 flex-col gap-0.5 pt-1">
                        <p className="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span className={cn('font-semibold', stage.state === 'past' && 'text-muted-foreground')}>
                                {t(`SitusJadwal.stage.${stage.key}`)}
                            </span>
                            <span
                                className={cn(
                                    'text-xs',
                                    stage.state === 'current' ? 'font-semibold text-primary' : 'text-muted-foreground',
                                )}
                            >
                                {t(`SitusJadwal.stageState.${stage.state}`)}
                            </span>
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {stage.start ? (
                                <Period start={stage.start} end={stage.end} until={t('SitusJadwal.until')} />
                            ) : stage.pending ? (
                                t('SitusJadwal.testPending')
                            ) : (
                                t('SitusJadwal.notSet')
                            )}
                        </p>
                    </div>
                </li>
            ))}
        </ol>
    );
}
