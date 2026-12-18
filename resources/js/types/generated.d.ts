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
                email: string | null;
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
    namespace Modules {
        namespace Referensi {
            namespace Data {
                export type OptionData = {
                    value: string;
                    label: string;
                };
                export type OriginSchoolData = {
                    id: number;
                    name: string;
                    npsn: string | null;
                    level: 'sd' | 'mi' | 'sdlb' | 'paket_a' | 'lainnya';
                    levelLabel: string;
                    status: 'negeri' | 'swasta' | null;
                    statusLabel: string | null;
                    provinceCode: string | null;
                    regencyCode: string | null;
                    districtCode: string | null;
                    villageCode: string | null;
                    provinceName: string | null;
                    regencyName: string | null;
                    districtName: string | null;
                    villageName: string | null;
                    isActive: boolean;
                };
                export type OriginSchoolInput = {
                    name: string;
                    npsn: string | null;
                    level: App.Modules.Referensi.Enums.SchoolLevel;
                    status: App.Modules.Referensi.Enums.SchoolStatus | null;
                    region: App.Modules.Referensi.Data.RegionPathData;
                };
                export type RegionPathData = {
                    provinceCode: string;
                    provinceName: string;
                    regencyCode: string;
                    regencyName: string;
                    districtCode: string;
                    districtName: string;
                    villageCode: string | null;
                    villageName: string | null;
                };
                namespace Platform {
                    export type DatasetVersionData = {
                        dataset: string;
                        version: string;
                        importedAt: string | null;
                    };
                    export type LevelCountData = {
                        level: string;
                        label: string;
                        count: number;
                    };
                    export type ReferenceCountsData = {
                        regions: App.Modules.Referensi.Data.Platform.LevelCountData[];
                        schools: App.Modules.Referensi.Data.Platform.LevelCountData[];
                        inactiveSchools: number;
                    };
                    export type ReferenceSearchData = {
                        query: string;
                        regions: unknown[];
                        schools: unknown[];
                    };
                }
            }
            namespace Enums {
                export type RegionLevel = 1 | 2 | 3 | 4;
                export type SchoolLevel = 'sd' | 'mi' | 'sdlb' | 'paket_a' | 'lainnya';
                export type SchoolStatus = 'negeri' | 'swasta';
            }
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
