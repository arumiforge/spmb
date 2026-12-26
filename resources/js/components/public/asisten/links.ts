import { router } from '@inertiajs/react';

/**
 * The address of a link in an answer when it is allowed: a page of this website (returned as a path) or exactly the
 * committee's WhatsApp link. Everything else (other websites, `//host`, `javascript:`) gives null and stays text.
 */
export function safeHref(url: string | null | undefined, whatsappUrl: string | null): string | null {
    if (!url) {
        return null;
    }

    if (whatsappUrl && url === whatsappUrl) {
        return url;
    }

    if (!url.startsWith('/') && !url.startsWith(`${window.location.origin}/`)) {
        return null;
    }

    // The browser's own reading decides: "/\t/host" and "/\host" lead to another website.
    try {
        const target = new URL(url, window.location.origin);

        return target.origin === window.location.origin ? `${target.pathname}${target.search}${target.hash}` : null;
    } catch {
        return null;
    }
}

/** Opens a page of this website without a reload, so the chat stays; a file or another kind of answer loads normally. */
export function openPage(url: string): void {
    router.visit(url, {
        onHttpException: () => {
            window.location.assign(url);

            return false;
        },
    });
}
