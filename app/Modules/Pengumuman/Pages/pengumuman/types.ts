import type { PublicPageProps } from '@/components/public/types';
import type { StatusTone } from '@/components/spmb';
import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

/**
 * Props of the announcement pages (overhaul stage 13, D-156), built by Modules\Pengumuman\Controllers\Pengumuman,
 * PengumumanForm and Publik\Pengumuman. Keep in step. Dates and publish labels come formatted from the server.
 */

/** What staff see: worked out from status and publish time when the page was built. */
export type AnnouncementState = 'draft' | 'scheduled' | 'live';

export type AnnouncementKind = 'general' | 'result';

/** Code of the `announcement` group in Status.php per state (draft "Draf", approved "Terjadwal", published "Tayang"). */
export type AnnouncementStatusCode = 'draft' | 'approved' | 'published';

export const announcementTones: Record<AnnouncementStatusCode, StatusTone> = {
    draft: 'neutral',
    approved: 'info',
    published: 'success',
};

export interface Option {
    value: string;
    label: string;
}

export interface AnnouncementRow {
    id: number;
    title: string;
    kind: AnnouncementKind;
    wave: string | null;
    state: AnnouncementState;
    statusCode: AnnouncementStatusCode;
    /** "Terjadwal 5 Januari 2027, 08.00 WIB", "Tayang sejak …", "Usulan: …" or "Belum diatur". */
    publishLabel: string;
    url: string;
}

export type PengumumanProps = PageProps<{
    year: { id: number; code: string };
    years: { id: number; code: string; current: boolean }[];
    announcements: TableResult<AnnouncementRow>;
    options: { waves: Option[] };
    canApprove: boolean;
    links: { index: string; create: string };
}>;

export interface AnnouncementVersion {
    locale: 'id' | 'en' | 'ar';
    label: string;
    dir: 'ltr' | 'rtl';
    /** False when the title and body of this language are empty (the website shows Indonesian). */
    translated: boolean;
    title: string;
    /** Safe HTML from the server. */
    html: string;
}

export type PengumumanDetailProps = PageProps<{
    announcement: {
        id: number;
        title: string;
        kind: AnnouncementKind;
        wave: string | null;
        state: AnnouncementState;
        statusCode: AnnouncementStatusCode;
        publishLabel: string;
        publishWhen: string | null;
        slug: string;
        writer: string | null;
        approver: string | null;
        updated: string | null;
        versions: AnnouncementVersion[];
    };
    /** datetime-local value the approval dialog starts from. */
    approveAt: string;
    timezone: string;
    limits: { reasonMin: number; reasonMax: number };
    canApprove: boolean;
    links: {
        back: string;
        edit: string;
        delete: string | null;
        approve: string | null;
        return: string | null;
        publish: string | null;
        public: string | null;
        hasilSeleksi: string | null;
    };
}>;

export interface AnnouncementFormValues {
    academic_year_id: string;
    kind: AnnouncementKind;
    wave_id: string;
    title: string;
    body: string;
    publish_at: string;
    title_en?: string;
    body_en?: string;
    title_ar?: string;
    body_ar?: string;
}

export type PengumumanFormProps = PageProps<{
    year: { id: number; code: string };
    editing: { id: number; state: AnnouncementState; slug: string } | null;
    values: AnnouncementFormValues;
    waves: Option[];
    locales: ('en' | 'ar')[];
    timezone: string;
    limits: { title: number; body: number };
    links: { action: string; cancel: string; hasilSeleksi: string };
}>;

export interface PublicAnnouncementItem {
    slug: string;
    title: string;
    excerpt: string;
    /** "5 Januari 2027" in the page's language. */
    date: string;
    /** "2027-01-05" for <time dateTime>. */
    isoDate: string;
    kind: AnnouncementKind;
    url: string;
}

export interface PublicLinks {
    home: string;
    list: string;
    checkStatus: string | null;
}

export type PublikPengumumanProps = PublicPageProps<{
    announcements: PublicAnnouncementItem[];
    pagination: { page: number; lastPage: number; total: number; previous: string | null; next: string | null };
    academicYear: string;
    links: PublicLinks;
}>;

export type PublikPengumumanDetailProps = PublicPageProps<{
    announcement: {
        slug: string;
        title: string;
        html: string;
        date: string;
        isoDate: string;
        kind: AnnouncementKind;
    };
    links: PublicLinks;
}>;
