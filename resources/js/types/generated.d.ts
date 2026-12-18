declare namespace App {
    namespace Http {
        namespace Data {
            export type AuthData = {
                user: App.Http.Data.AuthUserData | null;
            };
            export type AuthUserData = {
                id: number;
                name: string;
                username: string | null;
                email: string;
                isSupport: boolean;
                isPlatform: boolean;
                roles: string[];
            };
            export type LanguageData = {
                code: 'id' | 'en' | 'ar';
                name: string;
                label: string;
                dir: 'ltr' | 'rtl';
                url: string;
            };
            export type MenuGroupData = {
                label: string;
                items: App.Http.Data.MenuItemData[];
            };
            export type MenuItemData = {
                label: string;
                url: string;
                icon: string | null;
                active: boolean;
            };
            export type SchoolData = {
                name: string;
                shortName: string;
                tagline: string;
                logo: string | null;
                primaryColor: string;
            };
            export type SharedPropsData = {
                auth: App.Http.Data.AuthData;
                can: string[];
                menu: App.Http.Data.MenuGroupData[];
                school: App.Http.Data.SchoolData;
                errors: Record<string, string>;
                locale: 'id' | 'en' | 'ar';
                dir: 'ltr' | 'rtl';
                languages: App.Http.Data.LanguageData[];
                urls: App.Http.Data.UrlsData;
                t: Record<string, unknown>;
                features: string[];
            };
            export type UrlsData = {
                home: string;
                dashboard: string;
                profile: string;
                password: string;
                login: string;
                logout: string;
                guide: string;
            };
        }
    }
}
declare namespace Illuminate {
    export type CursorPaginator<TKey, TValue> = {
        data: TKey extends string ? Record<TKey, TValue> : TValue[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
        meta: {
            path: string;
            per_page: number;
            next_cursor: string | null;
            next_page_url: string | null;
            prev_cursor: string | null;
            prev_page_url: string | null;
        };
    };
    export type CursorPaginatorInterface<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
    export type LengthAwarePaginator<TKey, TValue> = {
        data: TKey extends string ? Record<TKey, TValue> : TValue[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
        meta: {
            total: number;
            current_page: number;
            first_page_url: string;
            from: number | null;
            last_page: number;
            last_page_url: string;
            next_page_url: string | null;
            path: string;
            per_page: number;
            prev_page_url: string | null;
            to: number | null;
        };
    };
    export type LengthAwarePaginatorInterface<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
    namespace LaravelData {
        export type CursorPaginatedDataCollection<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
        export type PaginatedDataCollection<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
    }
}
