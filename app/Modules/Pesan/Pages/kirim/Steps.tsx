import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

import { STEP_KEYS } from './query';

/**
 * Where the user is in the wizard. Narrow screens show "Langkah 2 dari 4 · Pilih penerima"; from `sm` up every
 * step shows, done steps with a tick.
 */
export function Steps({ current }: { current: number }) {
    const t = useT();
    const label = (index: number) => t(`Pesan.steps.${STEP_KEYS[index]}`);

    return (
        <nav aria-label={t('Pesan.stepOf', [current, STEP_KEYS.length])}>
            <p className="text-sm font-medium sm:hidden" data-slot="step-mobile">
                {t('Pesan.stepOf', [current, STEP_KEYS.length])} · {label(current - 1)}
            </p>
            <ol className="hidden gap-2 sm:grid sm:grid-cols-4">
                {STEP_KEYS.map((key, index) => {
                    const number = index + 1;
                    const done = number < current;
                    const active = number === current;

                    return (
                        <li
                            key={key}
                            aria-current={active ? 'step' : undefined}
                            className={cn(
                                'flex min-w-0 items-center gap-2 rounded-md border px-3 py-2 text-sm',
                                active && 'border-primary bg-primary/5 font-medium',
                                !active && !done && 'text-muted-foreground',
                            )}
                        >
                            <span
                                className={cn(
                                    'flex size-6 shrink-0 items-center justify-center rounded-full border text-xs',
                                    (active || done) && 'border-primary bg-primary text-primary-foreground',
                                )}
                            >
                                {done ? <Icon name="checkmark-circle-02" className="size-4" /> : number}
                            </span>
                            <span className="truncate">{label(index)}</span>
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
