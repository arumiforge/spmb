import type { CSSProperties, MouseEvent } from 'react';

import { cn } from '@/lib/utils';

import { useKitText, type KitKey } from './kit-text';

export interface StepperStep {
    /** Id of the step's panel; the link points at it. */
    id: string;
    title: string;
    /** Shorter label under the circle, for long titles. */
    short?: string;
    /** Filled in already; by default every step before the current one counts as done. */
    done?: boolean;
    /** Something in this step needs fixing: a red dot on the circle. */
    error?: boolean;
}

export interface StepperProps {
    steps: StepperStep[];
    /** Index of the current step, from 0. */
    current: number;
    /** Name of the step list for screen readers, e.g. "Langkah pendaftaran". */
    label: string;
    /** Go to a step; given, the steps already done become links. */
    onSelect?: (index: number) => void;
    className?: string;
}

type StepState = 'done' | 'current' | 'upcoming';

const statusKey: Record<StepState, KitKey> = {
    done: 'stepper.done',
    current: 'stepper.current',
    upcoming: 'stepper.upcoming',
};

/**
 * Numbered steps of a multi-step form (D-107): circles joined by a line, a check mark on the steps done and a
 * red dot on a step with errors. On phones the labels hide and "Langkah 2 dari 5 · title" with a thin progress
 * bar takes their place. Styles in resources/css/kits.css (.stepper).
 */
export function Stepper({ steps, current, label, onSelect, className }: StepperProps) {
    const k = useKitText();
    const total = steps.length;
    const position = Math.min(Math.max(current, 0), Math.max(total - 1, 0));
    const style = { '--stepper-progress': `${total > 0 ? ((position + 1) / total) * 100 : 0}%` } as CSSProperties;

    return (
        <nav aria-label={label} data-slot="stepper" className={cn('stepper', className)} style={style}>
            <p className="stepper-summary" aria-hidden="true">
                <span>{k('stepper.counter', { current: position + 1, total })}</span>
                <span>·</span>
                <span className="stepper-summary-title">{steps[position]?.title}</span>
            </p>
            <div className="stepper-progress" aria-hidden="true">
                <span />
            </div>
            <ol className="stepper-list">
                {steps.map((step, index) => {
                    const state: StepState =
                        index === position ? 'current' : (step.done ?? index < position) ? 'done' : 'upcoming';
                    const status = step.error ? k('stepper.error') : k(statusKey[state]);
                    const inner = (
                        <>
                            <span className="step-circle">
                                <span className="step-number">{index + 1}</span>
                            </span>
                            <span className="stepper-label">{step.short ?? step.title}</span>
                            <span className="sr-only">, {status}</span>
                        </>
                    );
                    const clickable = onSelect !== undefined && state === 'done';

                    return (
                        <li
                            key={step.id}
                            className={cn('stepper-item', `is-${state}`, step.error && 'has-error')}
                            data-state={state}
                        >
                            {clickable ? (
                                <a
                                    href={`#${step.id}`}
                                    className="stepper-link"
                                    onClick={(event: MouseEvent<HTMLAnchorElement>) => {
                                        event.preventDefault();
                                        onSelect(index);
                                    }}
                                >
                                    {inner}
                                </a>
                            ) : (
                                <span className="stepper-link" aria-current={state === 'current' ? 'step' : undefined}>
                                    {inner}
                                </span>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
