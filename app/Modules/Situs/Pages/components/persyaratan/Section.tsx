import type { ReactNode } from 'react';

import { Icon, type IconName } from '@/icons/Icon';

/** One block of the requirements page: an icon, a heading with its anchor and a short lead, then the content. */
export function Section({
    id,
    icon,
    title,
    lead,
    children,
}: {
    id: string;
    icon: IconName;
    title: string;
    lead?: string;
    children: ReactNode;
}) {
    return (
        <section aria-labelledby={`${id}-title`} className="scroll-mt-24">
            <div className="mb-5 flex items-start gap-3">
                <Icon name={icon} className="mt-0.5 size-6 text-primary" />
                <div>
                    <h2 id={`${id}-title`} className="text-xl font-semibold tracking-tight sm:text-2xl">
                        {title}
                    </h2>
                    {lead && <p className="mt-1 text-muted-foreground">{lead}</p>}
                </div>
            </div>
            {children}
        </section>
    );
}

/** Short friendly note when a list is still empty (the school has not filled it in yet). */
export function EmptyNote({ children }: { children: ReactNode }) {
    return (
        <p className="flex items-center gap-3 rounded-lg border border-dashed px-4 py-5 text-muted-foreground">
            <Icon name="information-circle" className="size-5" />
            <span>{children}</span>
        </p>
    );
}
