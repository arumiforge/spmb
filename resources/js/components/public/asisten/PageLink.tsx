import type { ComponentProps, MouseEvent } from 'react';

import { openPage } from './links';

type PageLinkProps = Omit<ComponentProps<'a'>, 'href' | 'onClick'> & {
    href: string;
    /** Called when the page is opened in this tab. */
    onNavigate: () => void;
    /** Called for every tap, also when it opens a new tab. */
    onChoose?: () => void;
};

/**
 * A link in the chat: a page of this website opens without a reload (the chat stays), another address, a file or a
 * tap with Ctrl/Shift opens as usual. Pass only addresses from the server or checked with safeHref().
 */
export function PageLink({ href, onNavigate, onChoose, children, ...props }: PageLinkProps) {
    const own = href.startsWith('/');
    const file = own && /\.[a-z0-9]{2,5}(?:[?#]|$)/i.test(href);
    const newTab = !own || file;

    const click = (event: MouseEvent<HTMLAnchorElement>) => {
        onChoose?.();

        if (newTab || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        onNavigate();
        openPage(href);
    };

    return (
        <a
            {...props}
            href={href}
            target={newTab ? '_blank' : undefined}
            rel={newTab ? 'noopener' : undefined}
            onClick={click}
        >
            {children}
        </a>
    );
}
