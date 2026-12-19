import { Head, usePage } from '@inertiajs/react';
import type { ReactElement } from 'react';

import arabicBold from '@fontsource/noto-sans-arabic/files/noto-sans-arabic-arabic-700-normal.woff2?url';
import arabicRegular from '@fontsource/noto-sans-arabic/files/noto-sans-arabic-arabic-400-normal.woff2?url';

import type { PageSeo } from '@/components/public/seo-types';
import type { PublicPageProps } from '@/components/public/types';

/**
 * Head tags of a public page from the `seo` prop (D-149, D-235): title, description, robots, canonical URL, hreflang
 * alternates, Open Graph and Twitter tags with the share image, and the school's JSON-LD. Rendered once by
 * PublicLayout through Inertia's <Head>, so server-side rendering puts them in the HTML; nothing without the prop.
 */
export function SeoHead() {
    const { seo, locale } = usePage<PublicPageProps>().props;

    if (!seo) {
        return null;
    }

    return <Head title={seo.title}>{[...seoTags(seo), ...fontPreloads(locale)]}</Head>;
}

/**
 * Arabic pages fetch the Arabic font (regular for text, bold for headings) with the page instead of after the CSS,
 * so the text is laid out once with it: no shift when it arrives, and no search for a system font on phones that
 * have none. The URLs are the same fingerprinted files the stylesheet uses.
 */
export function fontPreloads(locale: string | undefined): ReactElement[] {
    if (locale !== 'ar') {
        return [];
    }

    return [arabicRegular, arabicBold].map((href, index) => (
        <link
            key={`font-ar-${index}`}
            head-key={`font-ar-${index}`}
            rel="preload"
            as="font"
            type="font/woff2"
            crossOrigin="anonymous"
            href={href}
        />
    ));
}

/**
 * The tags as a flat list (Inertia's <Head> renders only direct children, no fragments). Each tag has a `head-key`,
 * so a page can replace one (e.g. its own description) and client visits update instead of adding.
 */
export function seoTags(seo: PageSeo): ReactElement[] {
    const tags: ReactElement[] = [];
    const meta = (key: string, attributes: Record<string, string>) =>
        tags.push(<meta key={key} head-key={key} {...attributes} />);

    if (seo.description) {
        meta('description', { name: 'description', content: seo.description });
    }

    meta('robots', { name: 'robots', content: seo.robots });
    tags.push(<link key="canonical" head-key="canonical" rel="canonical" href={seo.canonical} />);

    for (const alternate of seo.alternates) {
        const key = `alternate-${alternate.hreflang}`;
        tags.push(
            <link key={key} head-key={key} rel="alternate" hrefLang={alternate.hreflang} href={alternate.href} />,
        );
    }

    meta('og:type', { property: 'og:type', content: 'website' });
    meta('og:site_name', { property: 'og:site_name', content: seo.siteName });
    meta('og:title', { property: 'og:title', content: seo.shareTitle });

    if (seo.description) {
        meta('og:description', { property: 'og:description', content: seo.description });
    }

    meta('og:url', { property: 'og:url', content: seo.canonical });
    meta('og:locale', { property: 'og:locale', content: seo.ogLocale });

    seo.ogLocaleAlternates.forEach((locale) =>
        meta(`og:locale:alternate-${locale}`, { property: 'og:locale:alternate', content: locale }),
    );

    if (seo.image) {
        meta('og:image', { property: 'og:image', content: seo.image });
        meta('og:image:width', { property: 'og:image:width', content: String(seo.imageWidth) });
        meta('og:image:height', { property: 'og:image:height', content: String(seo.imageHeight) });
        meta('og:image:alt', { property: 'og:image:alt', content: seo.imageAlt });
    }

    meta('twitter:card', { name: 'twitter:card', content: seo.image ? 'summary_large_image' : 'summary' });
    meta('twitter:title', { name: 'twitter:title', content: seo.shareTitle });

    if (seo.description) {
        meta('twitter:description', { name: 'twitter:description', content: seo.description });
    }

    if (seo.image) {
        meta('twitter:image', { name: 'twitter:image', content: seo.image });
    }

    seo.jsonLd.forEach((json, index) =>
        tags.push(
            <script
                key={`ld-${index}`}
                head-key={`ld-${index}`}
                type="application/ld+json"
                dangerouslySetInnerHTML={{ __html: json }}
            />,
        ),
    );

    return tags;
}
