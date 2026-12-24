import type { ReactNode } from 'react';

import { OpenSiteButton } from './OpenSiteButton';

/** Bar at the top of a form: when a change shows on the website, and the button that opens the public page. */
export function PublicPageBar({ href, label, children }: { href: string; label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-3 rounded-lg border bg-card p-4 sm:flex-row sm:items-center">
            <p className="flex-1 text-sm text-muted-foreground">{children}</p>
            <OpenSiteButton href={href} label={label} />
        </div>
    );
}
