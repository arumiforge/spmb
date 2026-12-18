import { type ReactNode, useEffect } from 'react';

/**
 * Marks #app with data-ready once React has taken over the page, so browser tests wait before they click
 * (a click on server-rendered HTML before hydration is lost). It renders no element of its own, so the
 * server and browser trees stay the same.
 */
export function AppReady({ el, children }: { el: HTMLElement; children: ReactNode }) {
    useEffect(() => {
        el.setAttribute('data-ready', 'true');
    }, [el]);

    return children;
}
