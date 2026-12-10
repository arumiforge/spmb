import type { ReactNode } from 'react';

import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

/** A home page section: a full-width band with the h2, its intro and the content in the page container. */
export function Section({
    id,
    title,
    intro,
    children,
    muted = false,
    testId,
}: {
    id: string;
    title: string;
    intro?: string;
    children: ReactNode;
    muted?: boolean;
    testId?: string;
}) {
    return (
        <section aria-labelledby={`${id}-title`} data-testid={testId} className={cn(muted && 'bg-muted/40')}>
            <div className="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
                <header className="flex max-w-2xl flex-col gap-2">
                    <h2 id={`${id}-title`} className="text-2xl font-bold tracking-tight text-balance sm:text-3xl">
                        {title}
                    </h2>
                    {intro && <p className="text-muted-foreground sm:text-lg">{intro}</p>}
                </header>
                {children}
            </div>
        </section>
    );
}

/** "Lihat semua …" link under a teaser. */
export function MoreLink({ href, children, testId }: { href: string; children: ReactNode; testId?: string }) {
    return (
        <a
            href={href}
            data-testid={testId}
            className="inline-flex w-fit items-center gap-1.5 rounded-sm font-medium text-primary hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
        >
            {children}
            <Icon name="arrow-right-01-round" className="size-4" flipRtl />
        </a>
    );
}
