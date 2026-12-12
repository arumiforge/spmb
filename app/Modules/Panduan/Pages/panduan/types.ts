import type { PublicPageProps } from '@/components/public/types';

/** Props of the public guide pages (Modules\Panduan\Controllers\Panduan, overhaul stage 7). Keep in step. */

export interface GuideSection {
    /** Anchor id from the heading, "cara-mendaftar". */
    id: string;
    title: string;
    /** HTML rendered on the server from the trusted Markdown files in the repository (GuideBuilder). */
    html: string;
}

export type PanduanIndexProps = PublicPageProps<{
    guides: { slug: string; title: string; description: string; url: string }[];
    links: { home: string };
}>;

export type PanduanShowProps = PublicPageProps<{
    guide: {
        slug: string;
        title: string;
        description: string;
        /** Text before the first heading (may be ''). */
        intro: string;
        sections: GuideSection[];
    };
    /** Other public guides (usually none). */
    others: { slug: string; title: string; url: string }[];
    /** The committee's WhatsApp, or null. */
    help: { whatsapp: string; url: string } | null;
    /** index: the guide list, or null while this is the only public guide (/panduan redirects here). */
    links: { home: string; index: string | null };
}>;
