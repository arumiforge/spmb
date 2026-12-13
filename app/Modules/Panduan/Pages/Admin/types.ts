import type { Breadcrumb, PageProps } from '@/types';

import type { GuideSection } from '../panduan/types';

/** Props of the staff guide pages (Modules\Panduan\Controllers\PanduanPetugas, D-097). Keep in step. */

interface GuideCard {
    slug: string;
    /** "Panduan Panitia". */
    title: string;
    description: string;
    /** Hugeicons name from Config/Roles.php. */
    icon: string;
}

export interface ReadableGuide extends GuideCard {
    url: string;
    /** A guide of one of the user's own roles (listed first); false for the extra guides Super Admin reads. */
    mine: boolean;
    /** The sections as plain text, for the search across the guides. */
    sections: { id: string; title: string; text: string }[];
}

export type PanduanAdminIndexProps = PageProps<{
    title: string;
    description: string;
    breadcrumbs: Breadcrumb[];
    guides: ReadableGuide[];
    /** Staff guides of roles the user does not have: listed without a link. */
    locked: GuideCard[];
    /** Guides on the public site (applicants and parents). */
    public: (GuideCard & { url: string })[];
}>;

export type PanduanAdminShowProps = PageProps<{
    title: string;
    description: string;
    breadcrumbs: Breadcrumb[];
    guide: { slug: string; intro: string; sections: GuideSection[] };
    /** Other guides this user may read. */
    others: { slug: string; title: string; url: string }[];
    links: { index: string };
}>;
