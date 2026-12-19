import { useState } from 'react';

/** One breadcrumb of a scheduling page. */
export interface Crumb {
    label: string;
    url?: string;
}

/** Keeps a side sheet open until its closing animation ends, then drops the form. */
export function useSheet(onClose: () => void) {
    const [open, setOpen] = useState(true);

    return {
        open,
        onOpenChange: (next: boolean) => {
            setOpen(next);
            if (!next) {
                window.setTimeout(onClose, 300);
            }
        },
    };
}

/** `HH:MM–HH:MM`. */
export function timeRange(startsAt: string, endsAt: string): string {
    return `${startsAt}–${endsAt}`;
}
