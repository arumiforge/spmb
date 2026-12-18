import { useEffect, useRef, useState, useSyncExternalStore, type ReactNode } from 'react';

import { cn } from '@/lib/utils';
import { Icon, type IconName } from '@/icons/Icon';

import { useKitText } from './kit-text';

/** Marks of a field with an error inside a card: the form kit sets aria-invalid, older markup a data attribute. */
const ERROR_SELECTOR = '[aria-invalid="true"], [data-field-error]';

/** localStorage key of a card's open state, per page path (the same key as the previous system). */
function foldingStorageKey(id: string, path: string): string {
    return `lipatan:${path}:${id}`;
}

function readStored(key: string): boolean | null {
    try {
        const value = window.localStorage.getItem(key);

        return value === null ? null : value === '1';
    } catch {
        return null;
    }
}

function store(key: string, open: boolean): void {
    try {
        window.localStorage.setItem(key, open ? '1' : '0');
    } catch {
        // Private mode or blocked storage: the card simply forgets its state.
    }
}

export interface FoldingCardProps {
    /** Anchor of the card; the page contents rail links to it. */
    id: string;
    title: ReactNode;
    /** One line under the title. */
    intro?: ReactNode;
    icon?: IconName;
    /** Shown before the chevron (a StatusBadge, a count). */
    badge?: ReactNode;
    /** Open on first visit; afterwards the card remembers what the visitor chose. */
    defaultOpen?: boolean;
    /** Something inside needs fixing: the card opens (fields with aria-invalid open it too). */
    error?: boolean;
    /** Remember the open state per page in localStorage. */
    remember?: boolean;
    heading?: 'h2' | 'h3';
    className?: string;
    children: ReactNode;
}

/**
 * A card that folds (D-100): a native <details> that works without JavaScript. It remembers whether it was open,
 * opens by itself when a field inside has an error or the browser rejects a field on submit, and tells charts
 * inside to measure again when it opens. FoldingControls opens or closes every card of a page at once.
 */
export function FoldingCard({
    id,
    title,
    intro,
    icon,
    badge,
    defaultOpen = true,
    error = false,
    remember = true,
    heading: Heading = 'h2',
    className,
    children,
}: FoldingCardProps) {
    const ref = useRef<HTMLDetailsElement>(null);
    // Only the first render sets the attribute; afterwards the element itself holds the state, so the
    // visitor's clicks, FoldingControls and the rail all work on the same thing.
    const [initialOpen] = useState(defaultOpen || error);

    useEffect(() => {
        const details = ref.current;

        if (!details) {
            return;
        }

        if (remember) {
            const stored = readStored(foldingStorageKey(id, window.location.pathname));

            if (stored !== null) {
                details.open = stored;
            }
        }

        if (details.querySelector(ERROR_SELECTOR)) {
            details.open = true;
        }

        // The browser checks required fields on submit; a field in a closed card cannot get the focus.
        const onInvalid = () => {
            details.open = true;
        };
        details.addEventListener('invalid', onInvalid, true);

        return () => details.removeEventListener('invalid', onInvalid, true);
    }, [id, remember]);

    useEffect(() => {
        if (error && ref.current) {
            ref.current.open = true;
        }
    }, [error]);

    const onToggle = () => {
        const details = ref.current;

        if (!details) {
            return;
        }

        if (remember) {
            store(foldingStorageKey(id, window.location.pathname), details.open);
        }

        // Charts measure their box; a chart that was folded away has none until it is shown.
        if (details.open && details.querySelector('[data-chart]')) {
            window.dispatchEvent(new Event('resize'));
        }
    };

    return (
        <details
            ref={ref}
            id={id}
            data-folding={id}
            data-error={error ? 'true' : undefined}
            open={initialOpen}
            onToggle={onToggle}
            aria-labelledby={`${id}-title`}
            className={cn('group scroll-mt-20 rounded-lg border bg-card text-card-foreground', className)}
        >
            <summary className="flex cursor-pointer list-none items-start gap-3 rounded-lg p-5 outline-none hover:bg-muted/50 focus-visible:ring-4 focus-visible:ring-ring/50 sm:p-6 [&::-webkit-details-marker]:hidden">
                {icon && (
                    <span className="grid size-9 shrink-0 place-items-center rounded-full bg-primary/10 text-primary">
                        <Icon name={icon} className="size-5" />
                    </span>
                )}
                <span className="min-w-0 flex-1">
                    <Heading id={`${id}-title`} className="text-lg font-semibold">
                        {title}
                    </Heading>
                    {intro && <span className="mt-1 block text-sm text-muted-foreground">{intro}</span>}
                </span>
                {badge && <span className="shrink-0 self-center">{badge}</span>}
                <Icon
                    name="arrow-down-01-round"
                    className="mt-1 size-5 text-muted-foreground transition-transform group-open:rotate-180 motion-reduce:transition-none"
                />
            </summary>
            <div className="px-5 pb-5 sm:px-6 sm:pb-6">{children}</div>
        </details>
    );
}

/** A settings group (D-100): a folding card whose fields stack with even space. */
export function SettingsSection({ children, ...props }: FoldingCardProps) {
    return (
        <FoldingCard {...props}>
            <div className="grid gap-6">{children}</div>
        </FoldingCard>
    );
}

const noSubscription = () => () => {};

export interface FoldingControlsProps {
    className?: string;
}

/**
 * "Buka semua" and "Tutup semua" for the folding cards in the nearest [data-folding-scope] (PageLayout sets
 * it), or the whole page. Hidden until JavaScript runs, since they do nothing without it.
 */
export function FoldingControls({ className }: FoldingControlsProps) {
    const k = useKitText();
    const ref = useRef<HTMLDivElement>(null);
    // False on the server and while hydrating, true in the browser afterwards.
    const ready = useSyncExternalStore(
        noSubscription,
        () => true,
        () => false,
    );

    const setAll = (open: boolean) => {
        const scope: ParentNode = ref.current?.closest('[data-folding-scope]') ?? document;
        scope.querySelectorAll<HTMLDetailsElement>('details[data-folding]').forEach((details) => {
            details.open = open;
        });
    };

    const button =
        'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium text-muted-foreground outline-none hover:bg-muted hover:text-foreground focus-visible:ring-4 focus-visible:ring-ring/50';

    return (
        <div
            ref={ref}
            hidden={!ready}
            data-slot="folding-controls"
            className={cn('flex flex-wrap items-center justify-end gap-1', className)}
        >
            <button type="button" className={button} onClick={() => setAll(true)}>
                <Icon name="unfold-more-round" className="size-4" />
                {k('fold.openAll')}
            </button>
            <button type="button" className={button} onClick={() => setAll(false)}>
                <Icon name="unfold-less-round" className="size-4" />
                {k('fold.closeAll')}
            </button>
        </div>
    );
}
