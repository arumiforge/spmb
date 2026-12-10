import { Progress } from '@/components/ui/progress';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { STEPS, type StepId } from './steps';

/**
 * Numbered steps joined by a line from the small breakpoint up; "Langkah 2 dari 5" with a progress bar on
 * phones (D-107). Steps already passed can be opened again; later ones only through "Lanjut".
 */
export function Stepper({ current, onOpen }: { current: StepId; onOpen: (step: StepId) => void }) {
    const t = useT();
    const index = STEPS.indexOf(current);
    const total = STEPS.length;

    return (
        <nav aria-label={t('Daftar.stepsLabel')}>
            <div className="flex flex-col gap-2 sm:hidden">
                <p className="flex items-baseline justify-between gap-2 text-sm">
                    <span className="font-medium">{t(`Daftar.steps.${current}`)}</span>
                    <span className="text-muted-foreground">{t('Daftar.stepOf', { current: index + 1, total })}</span>
                </p>
                <Progress
                    value={((index + 1) / total) * 100}
                    aria-label={t('Daftar.stepOf', { current: index + 1, total })}
                />
            </div>
            <ol className="hidden items-start sm:flex">
                {STEPS.map((step, position) => {
                    const done = position < index;
                    const active = position === index;
                    const marker = (
                        <span
                            className={cn(
                                'relative z-10 flex size-8 items-center justify-center rounded-full border bg-background text-sm font-semibold',
                                active && 'border-primary bg-primary text-primary-foreground',
                                done && 'border-primary text-primary',
                                !done && !active && 'text-muted-foreground',
                            )}
                        >
                            {done ? <Icon name="tick-02" className="size-4" /> : position + 1}
                        </span>
                    );
                    const label = (
                        <span
                            className={cn(
                                'text-center text-xs leading-tight',
                                active ? 'font-semibold text-foreground' : 'text-muted-foreground',
                            )}
                        >
                            {t(`Daftar.steps.${step}`)}
                        </span>
                    );

                    return (
                        <li
                            key={step}
                            className="relative flex flex-1 flex-col items-center gap-2"
                            aria-current={active ? 'step' : undefined}
                        >
                            {position > 0 && (
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'absolute end-1/2 top-4 h-px w-full -translate-y-1/2',
                                        position <= index ? 'bg-primary' : 'bg-border',
                                    )}
                                />
                            )}
                            {done ? (
                                <button
                                    type="button"
                                    onClick={() => onOpen(step)}
                                    className="flex flex-col items-center gap-2 rounded-md px-1 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    {marker}
                                    {label}
                                </button>
                            ) : (
                                <span className="flex flex-col items-center gap-2 px-1">
                                    {marker}
                                    {label}
                                </span>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
