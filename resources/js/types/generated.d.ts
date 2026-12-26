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
        namespace Analitik {
            namespace Enums {
                export type BreakdownDimension = 'page' | 'referrer' | 'device' | 'language';
            }
        }
        namespace Asisten {
            namespace Enums {
                export type AnswerKind = 'choice' | 'qna' | 'ai' | 'ai_unknown' | 'none' | 'limit' | 'error';
                export type ChoiceKind = 'page' | 'answer' | 'whatsapp';
                export type ChoicePage =
                    | 'panduan-pendaftaran'
                    | 'persyaratan'
                    | 'jadwal'
                    | 'tanya-jawab'
                    | 'daftar'
                    | 'cek-status'
                    | 'pengumuman';
            }
        }
        namespace Berkas {
            namespace Enums {
                export type StudentDocumentStatus = 'belum' | 'diunggah' | 'diterima' | 'ditolak' | 'perlu_diperbaiki';
            }
        }
        namespace Pendaftaran {
            namespace Enums {
                export type AdministrationStatus = 'belum_lengkap' | 'lengkap' | 'ditutup';
                export type ContactPhoneOwner = 'father' | 'mother' | 'guardian' | 'other';
                export type DocumentProgress = 'incomplete' | 'pending' | 'to_follow' | 'complete';
                export type EquipmentStatus = 'belum' | 'sebagian' | 'lengkap';
                export type Gender = 'L' | 'P';
                export type GuardianRelation = 'father' | 'mother' | 'guardian';
                export type InterviewStatus = 'belum' | 'dalam_proses' | 'selesai' | 'pengecualian_disetujui';
                export type OriginSchoolType = 'SD' | 'MI' | 'other';
                export type PaymentStatus = 'belum_bayar' | 'cicilan' | 'lunas' | 'lebih_bayar' | 'bebas_biaya';
                export type RegistrationChannel = 'public' | 'admin';
                export type RegistrationMethod = 'mandiri' | 'dibantu';
                export type RegistrationStatus = 'registered' | 'verified' | 'cancelled';
                export type ReregistrationStatus = 'belum' | 'dalam_proses' | 'sudah' | 'mengundurkan_diri' | 'batal';
                export type ResultStatus = 'none' | 'published';
                export type TestStatus = 'unscheduled' | 'scheduled' | 'present' | 'absent' | 'finished';
            }
        }
        namespace Pengaturan {
            namespace Data {
                export type AcademicYearData = {
                    id: number;
                    code: string;
                    name: string;
                    startsOn: string | null;
                    endsOn: string | null;
                    status: 'draft' | 'active' | 'archived';
                    statusLabel: string;
                    isCurrent: boolean;
                };
                export type ChecklistData = {
                    items: App.Modules.Pengaturan.Data.ChecklistItemData[];
                    done: number;
                    total: number;
                };
                export type ChecklistItemData = {
                    key: string;
                    label: string;
                    hint: string;
                    done: boolean;
                    url: string | null;
                };
                export type ClassStatementData = {
                    id: number;
                    classTypeId: number | null;
                    code: string;
                    text: string;
                    textEn: string | null;
                    textAr: string | null;
                    version: number;
                    isRequired: boolean;
                    isActive: boolean;
                    sortOrder: number;
                };
                export type ClassTypeData = {
                    id: number;
                    code: number;
                    name: string;
                    nameEn: string | null;
                    nameAr: string | null;
                    description: string | null;
                    descriptionEn: string | null;
                    descriptionAr: string | null;
                    isActive: boolean;
                    sortOrder: number;
                    quota: number | null;
                };
                export type DocumentTypeData = {
                    id: number;
                    code: string;
                    name: string;
                    nameEn: string | null;
                    nameAr: string | null;
                    description: string | null;
                    descriptionEn: string | null;
                    descriptionAr: string | null;
                    isRequired: boolean;
                    mayFollow: boolean;
                    maxSizeKb: number;
                    extensions: string[];
                    templatePath: string | null;
                    templateName: string | null;
                    templateEnabled: boolean;
                    templateLabel: string | null;
                    templateLabelEn: string | null;
                    templateLabelAr: string | null;
                    kind: 'upload' | 'paper';
                    kindLabel: string;
                    inForm: boolean;
                    dueSelf: 'registration' | 'reregistration' | 'none';
                    dueAssisted: 'registration' | 'reregistration' | 'none';
                    showOnCard: boolean;
                    sortOrder: number;
                    isActive: boolean;
                };
                export type RegistrationWaveData = {
                    id: number;
                    academicYearId: number;
                    number: number;
                    name: string;
                    nameEn: string | null;
                    nameAr: string | null;
                    opensAt: string;
                    closesAt: string;
                    quota: number | null;
                    quotaMode: 'none' | 'close' | 'online_limit';
                    quotaModeLabel: string;
                    onlineQuota: number | null;
                    announcementAt: string | null;
                    reregistrationStartsAt: string | null;
                    reregistrationEndsAt: string | null;
                    testSchedulePending: boolean;
                    description: string | null;
                    descriptionEn: string | null;
                    descriptionAr: string | null;
                    isActive: boolean;
                    status: 'not_open' | 'open' | 'closed' | 'finished';
                    statusLabel: string;
                };
            }
            namespace Enums {
                export type AcademicYearStatus = 'draft' | 'active' | 'archived';
                export type DocumentDue = 'registration' | 'reregistration' | 'none';
                export type DocumentKind = 'upload' | 'paper';
                export type FieldMode = 'required' | 'optional' | 'staff' | 'hidden';
                export type FieldType =
                    | 'text'
                    | 'long_text'
                    | 'number'
                    | 'digits'
                    | 'phone'
                    | 'email'
                    | 'date'
                    | 'year'
                    | 'choice'
                    | 'yes_no'
                    | 'region'
                    | 'school'
                    | 'class';
                export type FormStatus = 'draft' | 'published' | 'archived';
                export type QuotaMode = 'none' | 'close' | 'online_limit';
                export type SectionKind = 'fields' | 'documents' | 'statements' | 'summary';
                export type WaveStatus = 'not_open' | 'open' | 'closed' | 'finished';
            }
        }
        namespace Pengumuman {
            namespace Data {
                export type AnnouncementArticleData = {
                    title: string;
                    html: string;
                    date: string;
                    isoDate: string;
                    isResult: boolean;
                    listUrl: string;
                    checkStatusUrl: string | null;
                };
                export type AnnouncementItemData = {
                    slug: string;
                    title: string;
                    excerpt: string;
                    date: string;
                    isoDate: string;
                    isResult: boolean;
                    url: string;
                };
                export type AnnouncementListData = {
                    items: App.Modules.Pengumuman.Data.AnnouncementItemData[];
                    page: number;
                    lastPage: number;
                    previousUrl: string | null;
                    nextUrl: string | null;
                    checkStatusUrl: string | null;
                };
            }
            namespace Enums {
                export type AnnouncementKind = 'general' | 'result';
                export type PublicationStatus = 'draft' | 'approved' | 'published';
            }
        }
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
        namespace Situs {
            namespace Data {
                export type BerandaData = {
                    hero: App.Modules.Situs.Data.BerandaHeroData;
                    sections: App.Modules.Situs.Data.BerandaSectionData[];
                    academicYear: string | null;
                    waves: App.Modules.Situs.Data.WaveData[];
                    keyDates: App.Modules.Situs.Data.BerandaKeyDateData[];
                    steps: Array<
                        'registration' | 'documents' | 'test' | 'interview' | 'announcement' | 'reregistration'
                    >;
                    photos: App.Modules.Situs.Data.BerandaPhotoData[];
                    links: App.Modules.Situs.Data.WaveLinksData;
                };
                export type BerandaHeroData = {
                    name: string;
                    tagline: string | null;
                    photo: App.Modules.Situs.Data.BerandaPhotoData | null;
                    logo: string | null;
                };
                export type BerandaKeyDateData = {
                    key: 'opens' | 'closes' | 'announcement' | 'reregistration';
                    wave: string;
                    moment: App.Modules.Situs.Data.WaveMomentData;
                };
                export type BerandaPhotoData = {
                    src: string;
                    width: number;
                    height: number;
                };
                export type BerandaSectionData = {
                    type: 'waves' | 'dates' | 'steps' | 'photos' | 'text';
                    title: string | null;
                    body: string | null;
                };
                export type JadwalData = {
                    academicYear: string | null;
                    intro: string | null;
                    waves: App.Modules.Situs.Data.WaveData[];
                    zone: string;
                    links: App.Modules.Situs.Data.WaveLinksData;
                };
                export type PanduanPendaftaranData = {
                    requirementsUrl: string | null;
                    scheduleUrl: string | null;
                    registerUrl: string | null;
                    qnaUrl: string | null;
                    resultStatusUrl: string | null;
                    announcementsUrl: string | null;
                };
                export type PersyaratanClassData = {
                    code: number;
                    name: string;
                    description: string | null;
                    statements: App.Modules.Situs.Data.PersyaratanStatementData[];
                };
                export type PersyaratanData = {
                    intro: string | null;
                    classes: App.Modules.Situs.Data.PersyaratanClassData[];
                    statements: App.Modules.Situs.Data.PersyaratanStatementData[];
                    documents: App.Modules.Situs.Data.PersyaratanDocumentData[];
                    steps: Array<
                        'registration' | 'documents' | 'test' | 'interview' | 'announcement' | 'reregistration'
                    >;
                };
                export type PersyaratanDocumentData = {
                    code: string;
                    name: string;
                    description: string | null;
                    required: boolean;
                    kind: 'upload' | 'paper';
                    due: 'registration' | 'reregistration';
                    extensions: string[];
                    maxSizeKb: number;
                    exampleUrl: string | null;
                    exampleLabel: string | null;
                };
                export type PersyaratanStatementData = {
                    text: string;
                    required: boolean;
                };
                export type SeoAlternateData = {
                    hreflang: string;
                    href: string;
                };
                export type SeoData = {
                    title: string;
                    shareTitle: string;
                    description: string | null;
                    canonical: string;
                    robots: string;
                    siteName: string;
                    ogLocale: string;
                    ogLocaleAlternates: string[];
                    alternates: App.Modules.Situs.Data.SeoAlternateData[];
                    image: string | null;
                    imageAlt: string;
                    imageWidth: number;
                    imageHeight: number;
                    jsonLd: string[];
                };
                export type TanyaJawabItemData = {
                    id: number;
                    anchor: string;
                    question: string;
                    answer: string;
                };
                export type TanyaJawabPageData = {
                    topics: App.Modules.Situs.Data.TanyaJawabTopicData[];
                    faqJsonLd: string | null;
                    requirementsUrl: string | null;
                    scheduleUrl: string | null;
                };
                export type TanyaJawabTopicData = {
                    anchor: string;
                    title: string;
                    items: App.Modules.Situs.Data.TanyaJawabItemData[];
                };
                export type WaveData = {
                    id: number;
                    name: string;
                    description: string | null;
                    state: 'upcoming' | 'open' | 'closed' | 'finished';
                    opens: App.Modules.Situs.Data.WaveMomentData;
                    closes: App.Modules.Situs.Data.WaveMomentData;
                    quota: number | null;
                    stages: App.Modules.Situs.Data.WaveStageData[];
                };
                export type WaveLinksData = {
                    register: string | null;
                    requirements: string | null;
                    schedule: string | null;
                };
                export type WaveMomentData = {
                    iso: string;
                    date: string;
                    time: string;
                };
                export type WaveStageData = {
                    key: 'registration' | 'test' | 'announcement' | 'reregistration';
                    start: App.Modules.Situs.Data.WaveMomentData | null;
                    end: App.Modules.Situs.Data.WaveMomentData | null;
                    state: 'past' | 'current' | 'upcoming' | 'unscheduled';
                    pending: boolean;
                };
                namespace Staff {
                    export type SiteNewsItemData = {
                        id: number;
                        text: string;
                        textEn: string | null;
                        textAr: string | null;
                        url: string | null;
                        startsOn: string | null;
                        endsOn: string | null;
                        isActive: boolean;
                        state: App.Modules.Situs.Enums.NewsState;
                    };
                    export type SiteQnaItemData = {
                        id: number;
                        topic: string;
                        topicEn: string | null;
                        topicAr: string | null;
                        question: string;
                        questionEn: string | null;
                        questionAr: string | null;
                        answer: string;
                        answerEn: string | null;
                        answerAr: string | null;
                        isPublished: boolean;
                    };
                }
            }
            namespace Enums {
                export type NewsState = 'showing' | 'scheduled' | 'past' | 'hidden';
            }
        }
        namespace Statistik {
            namespace Enums {
                export type Breakdown = 'gelombang' | 'kelas' | 'status' | 'sekolah-asal' | 'wilayah';
            }
        }
        namespace Tes {
            namespace Enums {
                export type AssignmentStatus = 'pending' | 'present' | 'absent' | 'rescheduled' | 'finished';
                export type ComponentKind = 'score' | 'grade';
                export type ResultStatus = 'draft' | 'approved' | 'published';
                export type ScheduleChangeKind = 'allocated' | 'assigned' | 'moved' | 'removed';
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
