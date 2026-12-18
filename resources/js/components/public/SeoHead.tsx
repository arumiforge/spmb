import { Head, usePage } from '@inertiajs/react';

import type { PublicPageProps } from '@/components/public/types';

/**
 * Head tags of a public page from the `seo` prop (D-149, D-235): title and description; nothing without the prop.
 * Rendered once by PublicLayout. Filled in R10 wave 1 (canonical, hreflang, Open Graph, JSON-LD).
 */
export function SeoHead() {
    const seo = usePage<PublicPageProps>().props.seo;

    if (!seo) {
        return null;
    }

    return (
        <Head title={seo.title}>
            {seo.description ? <meta name="description" content={seo.description} head-key="description" /> : null}
        </Head>
    );
}
