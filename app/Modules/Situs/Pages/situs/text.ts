import { useSyncExternalStore } from 'react';

import { translate } from '@/lib/i18n';
import type { Translations } from '@/types';

type Replacements = Record<string, string | number> | Array<string | number>;

/**
 * `t(key)` with a fallback for a key the language files do not have yet.
 * TODO(coordinator): the keys passed through here are proposed in the stage 7 a1 report
 * (SitusPublik.home.slidesPause, slidesPlay, slideShow); once they are in SitusPublik.php the fallback is unused.
 */
export function textOr(
    t: (key: string, replacements?: Replacements) => string,
    key: string,
    fallback: string,
    replacements?: Replacements,
): string {
    const text = t(key, replacements);

    return text === key ? translate({ fallback } as Translations, 'fallback', replacements) : text;
}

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
