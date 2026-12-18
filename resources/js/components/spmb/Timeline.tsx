import type { CSSProperties, ReactNode } from 'react';

import { cn } from '@/lib/utils';

import { useKitText } from './kit-text';

export interface TimelineItem {
    /** Stable key; the position is used when absent. */
    id?: string;
    title: ReactNode;
    /** Text or content under the title. */
    content?: ReactNode;
    /** Art or a picture above the "Langkah N" line (an <Art>). */
    media?: ReactNode;
}

export interface TimelineProps {
    items: TimelineItem[];
    /** One row of steps from md up, the content under each circle ("Cara mendaftar"). */
    horizontal?: boolean;
    /** Columns of the horizontal layout; 3 by default. */
    columns?: number;
    /** Smaller circles and spacing, for a side box. */
    compact?: boolean;
    /** Show each item as a bordered card ("Langkah N", title, text), as the home page does. */
    cards?: boolean;
    /** Heading level of the titles. */
    heading?: 'h2' | 'h3' | 'h4';
    /** Colour behind the list, when it is not the page background, so the circles' ring matches it. */
    backdrop?: string;
    className?: string;
}

/**
 * Steps in order as a timeline (D-108): numbered circles joined by a line, vertical on phones and, with
 * `horizontal`, in one row from md. An ordered list, so screen readers announce the count; each title also
 * starts with a hidden "Langkah N:". Styles in resources/css/kits.css (.timeline).
 */
export function Timeline({
    items,
    horizontal = false,
    columns,
    compact = false,
    cards = false,
    heading: Heading = 'h3',
    backdrop,
    className,
}: TimelineProps) {
    const k = useKitText();
    const style = {
        ...(columns ? { '--timeline-columns': String(columns) } : {}),
        ...(backdrop ? { '--timeline-backdrop': backdrop } : {}),
    } as CSSProperties;

    return (
        <ol
            data-slot="timeline"
            className={cn('timeline', horizontal && 'timeline-horizontal', compact && 'timeline-compact', className)}
            style={style}
        >
            {items.map((item, index) => {
                const number = index + 1;
                const step = k('timeline.step', { number });

                return (
                    <li key={item.id ?? index} className="timeline-item">
                        <span className="step-circle" aria-hidden="true">
                            {number}
                        </span>
                        <div
                            className={cn(
                                'timeline-body',
                                cards && 'rounded-2xl border bg-card p-5 text-center text-card-foreground',
                            )}
                        >
                            {item.media}
                            {cards && (
                                <p aria-hidden="true" className="text-sm font-semibold text-primary">
                                    {step}
                                </p>
                            )}
                            <Heading
                                className={cn(
                                    'font-semibold',
                                    compact ? 'text-sm' : cards ? 'mt-1 text-lg' : 'text-base',
                                )}
                            >
                                <span className="sr-only">{step}: </span>
                                {item.title}
                            </Heading>
                            {item.content && (
                                <div className={cn('text-muted-foreground', compact ? 'text-xs' : 'mt-1 text-sm')}>
                                    {item.content}
                                </div>
                            )}
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
