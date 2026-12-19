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

// Building an Intl formatter is slow (tens of milliseconds per page on a phone when a list formats every row), so
// each locale and options pair builds one and keeps it.
const numberFormats = new Map<string, Intl.NumberFormat>();
const dateFormats = new Map<string, Intl.DateTimeFormat>();

function cached<T>(cache: Map<string, T>, locale: string, options: object | undefined, build: () => T): T {
    const key = `${locale}|${options ? JSON.stringify(options) : ''}`;
    let format = cache.get(key);

    if (!format) {
        format = build();
        cache.set(key, format);
    }

    return format;
}

export function formatNumber(value: number, locale: Locale | string, options?: Intl.NumberFormatOptions): string {
    // Whole numbers below 1000 read the same in every language with Western digits (no grouping, no sign), and the
    // first Intl formatter of a page costs a phone a few dozen milliseconds of locale data: step numbers, quotas.
    if (!options && Number.isInteger(value) && value >= 0 && value < 1000) {
        return String(value);
    }

    const tag = numberLocale(locale);

    return cached(numberFormats, tag, options, () => new Intl.NumberFormat(tag, options)).format(value);
}

export function formatDate(
    value: Date | string,
    locale: Locale | string,
    options?: Intl.DateTimeFormatOptions,
): string {
    const tag = numberLocale(locale);
    const settings = options ?? { dateStyle: 'long' };

    return cached(dateFormats, tag, settings, () => new Intl.DateTimeFormat(tag, settings)).format(
        typeof value === 'string' ? new Date(value) : value,
    );
}
