import { type KeyboardEvent, useId, useRef } from 'react';

import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Icon } from '@/icons/Icon';
import type { Segment } from '@/lib/page-search';
import { cn } from '@/lib/utils';

export interface PageSearchProps {
    /** The query; the page owns it and filters its parts with lib/page-search. */
    value: string;
    onValueChange: (value: string) => void;
    label: string;
    hint?: string;
    clearLabel: string;
    /** Number of matching parts, or null while the box is empty (no message). */
    count: number | null;
    /** Message for one or more matches ("{n} pertanyaan cocok."). */
    found: (count: number) => string;
    /** Message for no match. */
    none: string;
    className?: string;
}

/**
 * Search box inside a public page (D-097): a labelled search field, a clear button, Escape to clear and a polite
 * live message with the number of matches. Rendered on the server as a plain field; reads no browser state.
 */
export function PageSearch({
    value,
    onValueChange,
    label,
    hint,
    clearLabel,
    count,
    found,
    none,
    className,
}: PageSearchProps) {
    const id = useId();
    const input = useRef<HTMLInputElement>(null);
    const inputId = `${id}-cari`;
    const hintId = `${id}-petunjuk`;
    const statusId = `${id}-hasil`;
    const message = count === null ? '' : count > 0 ? found(count) : none;

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Escape' && value !== '') {
            event.preventDefault();
            onValueChange('');
        }
    };

    return (
        <div role="search" className={cn('flex flex-col gap-2', className)} data-testid="page-search">
            <Label htmlFor={inputId}>{label}</Label>
            <div className="relative">
                <Icon
                    name="search"
                    className="pointer-events-none absolute start-3 top-1/2 size-5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    ref={input}
                    id={inputId}
                    type="search"
                    value={value}
                    onChange={(event) => onValueChange(event.target.value)}
                    onKeyDown={onKeyDown}
                    autoComplete="off"
                    spellCheck={false}
                    enterKeyHint="search"
                    aria-describedby={[hint ? hintId : null, statusId].filter(Boolean).join(' ')}
                    className="h-11 bg-card ps-10 pe-11 text-base md:text-base [&::-webkit-search-cancel-button]:hidden"
                    data-testid="page-search-input"
                />
                {value !== '' && (
                    <button
                        type="button"
                        onClick={() => {
                            onValueChange('');
                            // The button disappears; keep the keyboard in the field.
                            input.current?.focus();
                        }}
                        aria-label={clearLabel}
                        className="absolute end-1 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground outline-none hover:bg-muted hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        data-testid="page-search-clear"
                    >
                        <Icon name="cancel-01" className="size-4" />
                    </button>
                )}
            </div>
            {hint && (
                <p id={hintId} className="text-sm text-muted-foreground">
                    {hint}
                </p>
            )}
            <p
                id={statusId}
                role="status"
                aria-live="polite"
                className="min-h-5 text-sm font-medium"
                data-testid="page-search-status"
            >
                {message}
            </p>
        </div>
    );
}

/** A title with the parts that match the search inside <mark> (segments from lib/page-search highlight()). */
export function Highlight({ segments }: { segments: Segment[] }) {
    return (
        <>
            {segments.map((segment, index) =>
                segment.match ? (
                    <mark key={index} className="rounded-sm bg-primary/15 text-inherit dark:bg-primary/35">
                        {segment.text}
                    </mark>
                ) : (
                    segment.text
                ),
            )}
        </>
    );
}
