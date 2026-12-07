/**
 * Shared props sent with every Inertia page (app/Libraries/Inertia/SharedProps.php).
 * Written by hand: keep this file in step with SharedProps::build().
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

/** Nested translations of the language namespaces the page asked for (CI4 language files). */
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
    t: Translations;
    features: string[];
    [key: string]: unknown;
}

/** Props of a page: its own props plus the shared ones. */
export type PageProps<T extends object = Record<string, never>> = T & SharedProps;
