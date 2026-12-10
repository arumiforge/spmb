import type { MouseEvent } from 'react';

import { cn } from '@/lib/utils';

import type { GuideSection } from './types';

interface GuideContentsProps {
    sections: GuideSection[];
    /** Ids of the sections shown (the others are hidden by the search, and so are their links). */
    shown: Set<string> | null;
    /** Id of the section in view, highlighted. */
    active: string | null;
    onNavigate?: (event: MouseEvent<HTMLAnchorElement>) => void;
}

/** The guide's contents: one link per section to its anchor, the section in view marked as the current one. */
export function GuideContents({ sections, shown, active, onNavigate }: GuideContentsProps) {
    return (
        <ol className="flex flex-col gap-0.5">
            {sections.map((section) => {
                const current = active === section.id;

                return (
                    <li key={section.id} hidden={shown !== null && !shown.has(section.id)}>
                        <a
                            href={`#${section.id}`}
                            onClick={onNavigate}
                            aria-current={current ? 'location' : undefined}
                            className={cn(
                                'flex min-h-9 items-center rounded-md px-3 py-1.5 text-sm outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                current ? 'bg-primary/10 font-semibold text-primary' : 'text-muted-foreground',
                            )}
                        >
                            <bdi>{section.title}</bdi>
                        </a>
                    </li>
                );
            })}
        </ol>
    );
}
