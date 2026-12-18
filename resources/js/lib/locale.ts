import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';

import type { SharedProps } from '@/types';

type Locale = SharedProps['locale'];
type Dir = SharedProps['dir'];

/**
 * Language and direction of the document (D-109). The root Blade view writes `lang` and `dir` on <html> for the
 * first response (and SSR); Inertia visits do not reload it, so the client keeps both in step on every page.
 */
export function syncDocumentLanguage(props: { locale?: Locale; dir?: Dir } | undefined): void {
    if (typeof document === 'undefined' || !props?.locale) {
        return;
    }

    const html = document.documentElement;
    const dir = props.dir ?? (props.locale === 'ar' ? 'rtl' : 'ltr');

    if (html.lang !== props.locale) {
        html.lang = props.locale;
    }

    if (html.dir !== dir) {
        html.dir = dir;
    }
}

/** Keeps <html lang dir> in step with the current page's shared props. */
export function useDocumentLanguage(): { locale: Locale; dir: Dir } {
    const { locale = 'id', dir = locale === 'ar' ? 'rtl' : 'ltr' } = usePage<SharedProps>().props;

    useEffect(() => syncDocumentLanguage({ locale, dir }), [locale, dir]);

    return { locale, dir };
}

/** Intl locale with Western digits for every language, Arabic included (D-109). */
export function numberLocale(locale: Locale | string): string {
    return `${locale}-u-nu-latn`;
}

export function formatNumber(value: number, locale: Locale | string, options?: Intl.NumberFormatOptions): string {
    return new Intl.NumberFormat(numberLocale(locale), options).format(value);
}

export function formatDate(
    value: Date | string,
    locale: Locale | string,
    options?: Intl.DateTimeFormatOptions,
): string {
    return new Intl.DateTimeFormat(numberLocale(locale), options ?? { dateStyle: 'long' }).format(
        typeof value === 'string' ? new Date(value) : value,
    );
}
