import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

interface HomeSectionProps {
    id: string;
    /** Empty for a school text block without a heading. */
    title: string;
    intro?: string | null;
    /** Alternating bands keep long pages easy to scan. */
    muted?: boolean;
    action?: ReactNode;
    children: ReactNode;
}

/**
 * One band of the home page: a heading, an optional intro and its content, in the page's reading width. Bands below
 * the screen skip layout and paint until they come near (content-visibility), which keeps the first render short
 * on phones; the estimated height keeps the scroll bar steady and the browser remembers the real one.
 */
export function HomeSection({ id, title, intro, muted = false, action, children }: HomeSectionProps) {
    const headingId = `${id}-title`;

    return (
        <section
            aria-labelledby={title ? headingId : undefined}
            className={cn(
                'py-10 [contain-intrinsic-size:auto_40rem] [content-visibility:auto] sm:py-14 print:[content-visibility:visible]',
                muted && 'bg-muted/50',
            )}
            data-testid={`home-section-${id}`}
        >
            <div className="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6">
                {(title || intro || action) && (
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div className="flex max-w-3xl flex-col gap-2">
                            {title && (
                                <h2
                                    id={headingId}
                                    className="text-2xl font-bold tracking-tight text-balance sm:text-3xl"
                                >
                                    {title}
                                </h2>
                            )}
                            {intro && <p className="text-muted-foreground">{intro}</p>}
                        </div>
                        {action}
                    </div>
                )}
                {children}
            </div>
        </section>
    );
}
