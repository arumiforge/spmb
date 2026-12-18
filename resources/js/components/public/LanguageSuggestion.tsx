import { usePage } from '@inertiajs/react';
import { useCallback, useSyncExternalStore } from 'react';

import { Button } from '@/components/ui/button';
import { Icon } from '@/icons/Icon';
import { useT } from '@/lib/i18n';
import type { Language, SharedProps } from '@/types';

import { languageToOffer, rememberLanguage } from './language-memory';

/** The offer is written in the language it offers, so the visitor can read it (D-109). */
const GO: Record<Language['code'], string> = {
    id: 'Lanjutkan dalam Bahasa Indonesia',
    en: 'Continue in English',
    ar: 'المتابعة باللغة العربية',
};

const STAY: Record<Language['code'], string> = {
    id: 'Tetap di halaman ini',
    en: 'Stay on this page',
    ar: 'البقاء في هذه الصفحة',
};

/** Components that read the offer; told when the visitor chooses, so the bar hides at once. */
const listeners = new Set<() => void>();

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function choose(code: Language['code']): void {
    rememberLanguage(code);
    listeners.forEach((listener) => listener());
}

/**
 * "Lanjutkan dalam bahasa …" (D-109): shown to a visitor who chose another language before and came from outside
 * the site. Never redirects by itself: "go" is a plain link to this page in that language, "stay" keeps the
 * current one and remembers it. Read from browser storage after hydration, so SSR renders nothing here.
 */
export function LanguageSuggestion() {
    const { languages, locale } = usePage<SharedProps>().props;
    const t = useT();
    const offerCode = useSyncExternalStore(
        subscribe,
        useCallback(
            () =>
                languageToOffer(
                    locale,
                    languages.map((language) => language.code),
                    document.referrer,
                    window.location.origin,
                ),
            [languages, locale],
        ),
        () => null,
    );
    const offer = languages.find((language) => language.code === offerCode) ?? null;

    if (!offer) {
        return null;
    }

    const stay = t.or('App.languageSuggestStay', STAY[locale]);

    return (
        <div role="region" aria-label={GO[offer.code]} className="border-b bg-muted/60 print:hidden">
            <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-2 px-4 py-2 text-sm sm:px-6">
                <Icon name="globe" className="size-4 text-primary" />
                <Button asChild size="sm">
                    <a
                        href={offer.url}
                        hrefLang={offer.code}
                        lang={offer.code}
                        dir={offer.dir}
                        onClick={() => choose(offer.code)}
                    >
                        {GO[offer.code]}
                        <Icon name="arrow-right-01-round" flipRtl />
                    </a>
                </Button>
                <Button size="sm" variant="ghost" onClick={() => choose(locale)}>
                    {stay}
                </Button>
            </div>
        </div>
    );
}
