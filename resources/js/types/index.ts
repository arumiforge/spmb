/**
 * Shared props sent with every Inertia page (the Laravel HandleInertiaRequests middleware).
 * Written by hand: keep this file in step with the middleware's share().
 */
export interface AuthUser {
    id: number;
    name: string;
    username: string;
    roles: string[];
}

export interface MenuItem {
    label: string;
    url: string;
    icon?: string;
    active: boolean;
}

export interface MenuGroup {
    label: string;
    items: MenuItem[];
}

export interface School {
    name: string;
    shortName: string;
    tagline: string;
    logo: string | null;
    primaryColor: string;
}

export interface Language {
    code: 'id' | 'en' | 'ar';
    name: string;
    label: string;
    dir: 'ltr' | 'rtl';
    /** The current page in this language. */
    url: string;
}

export interface Urls {
    home: string;
    dashboard: string;
    profile: string;
    password: string;
    login: string;
    logout: string;
    /** The guide (`/panduan`), linked from error pages and help buttons. */
    guide: string;
}

/** One breadcrumb; the last one (no url) is the current page. Admin pages pass `breadcrumbs` as a page prop. */
export interface Breadcrumb {
    label: string;
    url?: string | null;
}

/**
 * One-time messages (session flash) in the page's top-level `flash` field (Inertia v3, D-140),
 * read with `usePage().flash`. Keys: message/success, error, warning, info.
 */
export interface Flash {
    message?: string;
    success?: string;
    error?: string;
    warning?: string;
    info?: string;
    [key: string]: unknown;
}

/** Nested translations of the language groups the page asked for (Laravel lang files: App, Kit, Publik, …). */
export interface Translations {
    [key: string]: string | Translations;
}

export interface SharedProps {
    auth: { user: AuthUser | null };
    can: string[];
    menu: MenuGroup[];
    school: School;
    errors: Record<string, string>;
    locale: 'id' | 'en' | 'ar';
    dir: 'ltr' | 'rtl';
    languages: Language[];
    urls: Urls;
    t: Translations;
    features: string[];
    [key: string]: unknown;
}

/** Props of a page: its own props plus the shared ones. */
export type PageProps<T extends object = Record<string, never>> = T & SharedProps;
