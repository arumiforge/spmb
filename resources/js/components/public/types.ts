import type { IconName } from '@/icons/Icon';
import type { PageProps } from '@/types';

/**
 * The public website chrome (`site` prop) from App\Libraries\Inertia\PublicProps::site(); keep the two in step.
 */
export interface SiteNavItem {
    label: string;
    url: string;
    icon: IconName;
    active: boolean;
}

export interface SocialLink {
    network: 'instagram' | 'facebook' | 'youtube' | 'tiktok' | 'whatsapp' | string;
    label: string;
    url: string;
}

export interface FooterLink {
    label: string;
    href: string;
    external: boolean;
}

export interface TickerItem {
    text: string;
    url: string | null;
    external: boolean;
}

export interface HomePopupData {
    title: string;
    /** Safe HTML from the server (Situs AnswerRenderer). */
    html: string;
    image: string | null;
    attachment: { url: string; name: string } | null;
    button: { label: string; url: string; external: boolean } | null;
    frequency: 'once' | 'daily' | 'always';
    version: number;
    preview: boolean;
}

export interface LanguageSuggestion {
    code: 'en' | 'ar';
    dir: 'ltr' | 'rtl';
    text: string;
    go: string;
    stay: string;
    url: string;
    stayUrl: string;
}

export interface SiteChrome {
    nav: SiteNavItem[];
    register: { label: string; url: string } | null;
    logoWide: { light: string; dark: string } | null;
    motto: string;
    tagline: string;
    social: SocialLink[];
    contact: {
        address: string;
        phone: string;
        phoneHref: string;
        whatsapp: string;
        whatsappUrl: string;
        email: string;
    };
    footerLinks: FooterLink[];
    footerText: string;
    year: number;
    developedBy: string;
    partner: { name: string; logo: string | null } | null;
    ticker: { interval: number; items: TickerItem[] } | null;
    popup: HomePopupData | null;
    suggestion: LanguageSuggestion | null;
}

/** Props of a page inside PublicLayout. */
export type PublicPageProps<T extends object = Record<string, never>> = PageProps<T & { site: SiteChrome }>;
