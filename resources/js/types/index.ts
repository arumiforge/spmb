/**
 * Shared props sent with every Inertia page (the Laravel HandleInertiaRequests middleware).
 * The server-side shapes come from the laravel-data classes in app/Http/Data, generated into
 * types/generated.d.ts by `composer types`; the aliases below keep the short names pages use.
 */
export type AuthUser = App.Http.Data.AuthUserData;

export type MenuItem = App.Http.Data.MenuItemData;

export type MenuGroup = App.Http.Data.MenuGroupData;

export type School = App.Http.Data.SchoolData;

export type Language = App.Http.Data.LanguageData;

export type Urls = App.Http.Data.UrlsData;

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

export interface SharedProps extends Omit<App.Http.Data.SharedPropsData, 't'> {
    /** Typed loosely on the server (`Record<string, unknown>`); the nested shape is narrowed here. */
    t: Translations;
    [key: string]: unknown;
}

/** Props of a page: its own props plus the shared ones. */
export type PageProps<T extends object = Record<string, never>> = T & SharedProps;
