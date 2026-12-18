import type { SharedProps } from '@/types';

type Locale = SharedProps['locale'];

/** localStorage key of the language a visitor last chose with the switcher (D-109). */
export const LANGUAGE_KEY = 'spmb-lang';
/** sessionStorage key: the language offered in this tab ('' when nothing is offered), so the check runs once. */
export const OFFER_KEY = 'spmb-lang-offer';

export function rememberLanguage(code: Locale): void {
    try {
        localStorage.setItem(LANGUAGE_KEY, code);
        sessionStorage.setItem(OFFER_KEY, '');
    } catch {
        // Private mode or blocked storage: the switcher still works, nothing is remembered.
    }
}

/**
 * The language to offer on this page, or null. Never redirects (D-109): the offer is a bar with two links.
 * Offered when the visitor chose another language before, it is switched on here, and they arrived from outside
 * the site; the answer holds for the rest of the tab until they choose.
 */
export function languageToOffer(locale: Locale, available: Locale[], referrer: string, origin: string): Locale | null {
    try {
        const decided = sessionStorage.getItem(OFFER_KEY);

        if (decided !== null) {
            return decided !== '' && decided !== locale && available.includes(decided as Locale)
                ? (decided as Locale)
                : null;
        }

        const remembered = localStorage.getItem(LANGUAGE_KEY) as Locale | null;
        const fromOutside = referrer === '' || !referrer.startsWith(origin);
        const offer =
            remembered && remembered !== locale && available.includes(remembered) && fromOutside ? remembered : null;

        sessionStorage.setItem(OFFER_KEY, offer ?? '');

        return offer;
    } catch {
        return null;
    }
}
