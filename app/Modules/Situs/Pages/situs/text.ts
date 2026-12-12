import { useSyncExternalStore } from 'react';

const noSubscribe = () => () => {};

/** False on the server and during hydration, true afterwards: browser-only extras (fold buttons). */
export function useHydrated(): boolean {
    return useSyncExternalStore(
        noSubscribe,
        () => true,
        () => false,
    );
}

function subscribeMotion(callback: () => void): () => void {
    const query = window.matchMedia?.('(prefers-reduced-motion: reduce)');
    query?.addEventListener?.('change', callback);

    return () => query?.removeEventListener?.('change', callback);
}

/** prefers-reduced-motion; true on the server, so nothing moves before the browser has said otherwise. */
export function useReducedMotion(): boolean {
    return useSyncExternalStore(
        subscribeMotion,
        () => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false,
        () => true,
    );
}
