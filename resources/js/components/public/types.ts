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

/** One quick choice of the Asisten widget: a saved answer (asked through askUrl) or a link (asisten/buka/<n>). */
export interface AsistenChoice {
    position: number;
    kind: 'answer' | 'link' | 'whatsapp';
    label: string;
    /** asisten/buka/<position> for links and WhatsApp; null for answers. */
    url: string | null;
    external: boolean;
}

/** "Tanya Asisten" widget (D-110), PublicProps::asisten(); null while the module or the widget is off. */
export interface AsistenWidget {
    /** GET: CSRF token for the first question (fetched on first use, so a page view starts no session). */
    startUrl: string;
    /** POST (JSON): a typed question or a choice. */
    askUrl: string;
    /** sessionStorage key of the conversation, per language. */
    storageKey: string;
    greeting: string;
    /** The school's own picture, or null (the component's default). */
    picture: string | null;
    whatsappUrl: string | null;
    maxLength: number;
    choices: AsistenChoice[];
    /** Labels, resolved in the page language (Asisten.<key> and App.opensNewTab). */
    texts: Record<string, string>;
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
    asisten: AsistenWidget | null;
    /** Visitor numbers for the footer (Analitik, D-106), formatted; null while switched off. */
    visitors: {
        today: string;
        month: string;
        total: string;
        labels: { today: string; month: string; total: string };
    } | null;
}

/** Props of a page inside PublicLayout. */
export type PublicPageProps<T extends object = Record<string, never>> = PageProps<T & { site: SiteChrome }>;
