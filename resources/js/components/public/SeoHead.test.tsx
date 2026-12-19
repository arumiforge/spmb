import { render } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import { fontPreloads, seoTags } from './SeoHead';
import type { PageSeo } from './seo-types';

function seo(overrides: Partial<PageSeo> = {}): PageSeo {
    return {
        title: 'Tanya jawab',
        shareTitle: 'Tanya jawab · Sekolah Contoh',
        description: 'Pertanyaan yang sering ditanyakan.',
        canonical: 'https://contoh.test/tanya-jawab',
        robots: 'index, follow',
        siteName: 'Sekolah Contoh',
        ogLocale: 'id_ID',
        ogLocaleAlternates: ['en_US'],
        alternates: [
            { hreflang: 'id', href: 'https://contoh.test/tanya-jawab' },
            { hreflang: 'en', href: 'https://contoh.test/en/tanya-jawab' },
            { hreflang: 'x-default', href: 'https://contoh.test/tanya-jawab' },
        ],
        image: 'https://contoh.test/aset/situs/gambar-bagikan.png?v=abc',
        imageAlt: 'Sekolah Contoh',
        imageWidth: 1200,
        imageHeight: 630,
        jsonLd: ['{"@context":"https://schema.org","@type":"School","name":"Sekolah Contoh"}'],
        ...overrides,
    };
}

/** React 19 hoists <meta> and <link> into document.head and leaves the script in place, so look in the document. */
function head(value: PageSeo): Document {
    render(<div>{seoTags(value)}</div>);

    return document;
}

describe('seoTags', () => {
    it('renders description, robots, canonical and hreflang alternates', () => {
        const el = head(seo());

        expect(el.querySelector('meta[name="description"]')?.getAttribute('content')).toBe(
            'Pertanyaan yang sering ditanyakan.',
        );
        expect(el.querySelector('meta[name="robots"]')?.getAttribute('content')).toBe('index, follow');
        expect(el.querySelector('link[rel="canonical"]')?.getAttribute('href')).toBe('https://contoh.test/tanya-jawab');
        expect([...el.querySelectorAll('link[rel="alternate"]')].map((link) => link.getAttribute('hreflang'))).toEqual([
            'id',
            'en',
            'x-default',
        ]);
    });

    it('renders Open Graph and Twitter tags with the share image', () => {
        const el = head(seo());

        expect(el.querySelector('meta[property="og:title"]')?.getAttribute('content')).toBe(
            'Tanya jawab · Sekolah Contoh',
        );
        expect(el.querySelector('meta[property="og:image"]')?.getAttribute('content')).toContain('gambar-bagikan.png');
        expect(el.querySelector('meta[property="og:image:width"]')?.getAttribute('content')).toBe('1200');
        expect(el.querySelector('meta[property="og:locale:alternate"]')?.getAttribute('content')).toBe('en_US');
        expect(el.querySelector('meta[name="twitter:card"]')?.getAttribute('content')).toBe('summary_large_image');
    });

    it('puts the JSON-LD into a script tag as is', () => {
        const script = head(seo()).querySelector('script[type="application/ld+json"]');

        expect(JSON.parse(script?.innerHTML ?? '{}')).toMatchObject({ '@type': 'School' });
    });

    it('leaves out the description and alternates when there are none', () => {
        const el = head(
            seo({ description: null, alternates: [], ogLocaleAlternates: [], robots: 'noindex, nofollow' }),
        );

        expect(el.querySelector('meta[name="description"]')).toBeNull();
        expect(el.querySelector('link[rel="alternate"]')).toBeNull();
        expect(el.querySelector('meta[name="robots"]')?.getAttribute('content')).toBe('noindex, nofollow');
    });
});

describe('fontPreloads', () => {
    it('preloads the regular and bold Arabic fonts on Arabic pages only', () => {
        render(<div>{fontPreloads('ar')}</div>);

        const links = [...document.querySelectorAll('link[rel="preload"][as="font"]')];
        expect(links).toHaveLength(2);
        expect(links.map((link) => link.getAttribute('href'))).toEqual([
            expect.stringContaining('noto-sans-arabic-arabic-400-normal'),
            expect.stringContaining('noto-sans-arabic-arabic-700-normal'),
        ]);
        expect(links[0]).toHaveAttribute('crossorigin', 'anonymous');
        expect(fontPreloads('id')).toEqual([]);
        expect(fontPreloads('en')).toEqual([]);
    });
});
