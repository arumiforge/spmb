import { useRef, type MouseEvent, type ReactNode } from 'react';

import { Button } from '@/components/ui/button';
import { useActiveSection } from '@/hooks/use-active-section';
import { Icon } from '@/icons/Icon';
import { cn } from '@/lib/utils';

import { FoldingControls } from './FoldingCard';
import { useKitText } from './kit-text';

export interface PageSection {
    /** Id of the section element (a FoldingCard id). */
    id: string;
    label: string;
    /** Something in the section needs fixing: a red dot next to the link. */
    error?: boolean;
}

export interface PageLayoutProps {
    /** Sections listed in "Isi halaman"; the list shows from two sections up. */
    sections?: PageSection[];
    /** Name of the list; "Isi halaman" by default. */
    contentsLabel?: string;
    /** A save button under the list, submitting the form with this id (long settings forms). */
    save?: { form: string; label?: string; processing?: boolean };
    className?: string;
    children: ReactNode;
}

/** Open the folded section, scroll to it and put the focus on its title row, as the previous rail did. */
function goToSection(event: MouseEvent<HTMLAnchorElement>, id: string): void {
    const target = document.getElementById(id);

    if (!target) {
        return;
    }

    event.preventDefault();

    if (target instanceof HTMLDetailsElement) {
        target.open = true;
    }

    const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
    target.scrollIntoView?.({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
    (target.querySelector<HTMLElement>('summary') ?? target).focus({ preventScroll: true });
    // Keep Inertia's page state in history; only the hash changes.
    window.history.replaceState(window.history.state, '', `#${id}`);
}

function ContentsList({
    sections,
    active,
    onGo,
}: {
    sections: PageSection[];
    active: string | null;
    onGo?: () => void;
}) {
    const k = useKitText();

    return (
        <ol className="space-y-0.5 text-sm">
            {sections.map((section) => (
                <li key={section.id}>
                    <a
                        href={`#${section.id}`}
                        aria-current={active === section.id ? 'true' : undefined}
                        onClick={(event) => {
                            goToSection(event, section.id);
                            onGo?.();
                        }}
                        className="flex items-center gap-2 border-s-2 border-transparent py-1 ps-3 text-muted-foreground outline-none hover:border-border hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/50 aria-[current=true]:border-primary aria-[current=true]:font-semibold aria-[current=true]:text-primary"
                    >
                        <span className="min-w-0 flex-1">{section.label}</span>
                        {section.error && (
                            <span
                                role="img"
                                aria-label={k('page.sectionError')}
                                className="size-2 shrink-0 rounded-full bg-destructive"
                            />
                        )}
                    </a>
                </li>
            ))}
        </ol>
    );
}

/**
 * Page body in one column (D-102). With two or more sections it adds "Isi halaman": a sticky rail beside the
 * content on wide screens (2xl) that marks the section in view, with the fold buttons and an optional save
 * button, and a list that folds open above the content on smaller screens.
 */
export function PageLayout({ sections = [], contentsLabel, save, className, children }: PageLayoutProps) {
    const k = useKitText();
    const label = contentsLabel ?? k('page.contents');
    const withContents = sections.length >= 2;
    const active = useActiveSection(withContents ? sections.map((section) => section.id) : []);
    const phoneList = useRef<HTMLDetailsElement>(null);

    return (
        <div
            data-folding-scope=""
            data-slot="page-layout"
            className={cn('grid gap-6', withContents && '2xl:grid-cols-[minmax(0,1fr)_16rem]', className)}
        >
            <div className="min-w-0 space-y-6">
                {withContents && (
                    <div className="flex flex-wrap items-start gap-2 2xl:hidden">
                        <details ref={phoneList} className="group min-w-48 flex-1 rounded-lg border bg-card">
                            <summary className="flex cursor-pointer list-none items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium outline-none hover:bg-muted/50 focus-visible:ring-4 focus-visible:ring-ring/50 [&::-webkit-details-marker]:hidden">
                                <Icon name="menu-01" className="size-4 text-muted-foreground" />
                                <span className="flex-1">{label}</span>
                                <Icon
                                    name="arrow-down-01-round"
                                    className="size-4 text-muted-foreground transition-transform group-open:rotate-180 motion-reduce:transition-none"
                                />
                            </summary>
                            <nav aria-label={label} className="px-2 pb-3">
                                <ContentsList
                                    sections={sections}
                                    active={active}
                                    onGo={() => {
                                        if (phoneList.current) {
                                            phoneList.current.open = false;
                                        }
                                    }}
                                />
                            </nav>
                        </details>
                        <FoldingControls />
                    </div>
                )}
                {children}
            </div>
            {withContents && (
                <aside data-slot="page-contents" className="sticky top-20 hidden self-start 2xl:block">
                    <div className="rounded-lg border bg-card p-4">
                        <p
                            aria-hidden="true"
                            className="mb-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            {label}
                        </p>
                        <nav aria-label={label}>
                            <ContentsList sections={sections} active={active} />
                        </nav>
                        <FoldingControls className="mt-3 justify-start border-t pt-3" />
                        {save && (
                            <Button type="submit" form={save.form} disabled={save.processing} className="mt-3 w-full">
                                {save.label ?? k('form.submit')}
                            </Button>
                        )}
                    </div>
                </aside>
            )}
        </div>
    );
}
