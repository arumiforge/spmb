import type { ReactNode } from 'react';

import { cn } from '@/lib/utils';

export interface SettingsSectionProps {
    /** Anchor for the "Isi halaman" rail (`#id`). */
    id?: string;
    title: ReactNode;
    description?: ReactNode;
    children: ReactNode;
    className?: string;
}

/**
 * One part of a settings page (shadcn studio account-settings): title and short help on the left, the
 * fields on the right; stacked on phones. Put several in <SettingsSections> to get the dividers and the
 * "Isi halaman" rail of D-101.
 */
export function SettingsSection({ id, title, description, children, className }: SettingsSectionProps) {
    const headingId = id ? `${id}-judul` : undefined;

    return (
        <section
            id={id}
            aria-labelledby={headingId}
            className={cn('grid scroll-mt-20 grid-cols-1 gap-x-10 gap-y-4 py-8 first:pt-0 lg:grid-cols-3', className)}
        >
            <div className="flex flex-col gap-1">
                <h2 id={headingId} className="font-semibold">
                    {title}
                </h2>
                {description && <p className="text-sm text-muted-foreground">{description}</p>}
            </div>
            <div className="flex min-w-0 flex-col gap-5 lg:col-span-2">{children}</div>
        </section>
    );
}

export interface SettingsSectionsProps {
    /** Sections listed in the rail; leave out for short pages (no rail). */
    rail?: { id: string; label: string }[];
    railLabel?: string;
    children: ReactNode;
    className?: string;
}

/** Settings sections with dividers and, from xl up, a sticky "Isi halaman" rail beside them. */
export function SettingsSections({ rail, railLabel = 'Isi halaman', children, className }: SettingsSectionsProps) {
    const sections = <div className="min-w-0 flex-1 divide-y">{children}</div>;

    if (!rail || rail.length < 2) {
        return <div className={className}>{sections}</div>;
    }

    return (
        <div className={cn('flex gap-10', className)}>
            {sections}
            <nav aria-label={railLabel} className="hidden w-52 shrink-0 xl:block">
                <div className="sticky top-20 flex flex-col gap-2">
                    <p className="text-sm font-medium">{railLabel}</p>
                    <ul className="flex flex-col gap-1 border-s text-sm">
                        {rail.map((item) => (
                            <li key={item.id}>
                                <a
                                    href={`#${item.id}`}
                                    className="-ms-px block border-s border-transparent py-1 ps-3 text-muted-foreground hover:border-foreground hover:text-foreground"
                                >
                                    {item.label}
                                </a>
                            </li>
                        ))}
                    </ul>
                </div>
            </nav>
        </div>
    );
}
