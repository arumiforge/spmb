import type { DataTableProps } from '@/components/spmb';

export type AnnouncementState = 'draft' | 'scheduled' | 'live';
export type AnnouncementKind = 'general' | 'result';
export type LocaleCode = 'id' | 'en' | 'ar';

/** Indonesian always; the others only when the school switched them on. */
export type Localized = { id: string } & Partial<Record<LocaleCode, string>>;

export interface AnnouncementRow {
    id: number;
    title: string;
    kind: AnnouncementKind;
    wave: string | null;
    state: AnnouncementState;
    /** Publish time in words, in the school's time zone; a proposal while it is a draft. */
    publishWhen: string | null;
    /** Address on the website, only while the public can open it. */
    publicUrl: string | null;
}

export interface DaftarProps {
    announcements: DataTableProps<AnnouncementRow>['result'];
    year: string | null;
    actions: { index: string; create: string | null };
}

export interface FormulirProps {
    values: {
        kind: AnnouncementKind;
        wave_id: string;
        publish_at: string;
        title: Localized;
        body: Localized;
    };
    /** null while writing a new one. */
    state: AnnouncementState | null;
    kindLocked: boolean;
    waves: Array<{ value: string; label: string }>;
    locales: LocaleCode[];
    timezone: string;
    limits: { title: number; body: number };
    actions: { save: string; cancel: string; preview: string; results: string | null };
}

export interface AnnouncementVersion {
    locale: LocaleCode;
    dir: 'ltr' | 'rtl';
    translated: boolean;
    title: string;
    /** Safe HTML from App\Modules\Pengumuman\Support\AnnouncementText. */
    html: string;
}

export interface AnnouncementStep {
    id: number;
    label: string;
    actor: string | null;
    when: string | null;
    reason: string | null;
}

export interface AnnouncementDetail extends AnnouncementRow {
    slug: string;
    versions: AnnouncementVersion[];
    writer: string | null;
    approver: string | null;
    updated: string | null;
    /** Only for a result announcement. */
    results: { total: number; ready: number; shown: number } | null;
    steps: AnnouncementStep[];
}

export interface DetailProps {
    announcement: AnnouncementDetail;
    /** Start value of the approve dialog, `Y-m-dTH:i` in the school's time zone. */
    approveAt: string;
    timezone: string;
    limits: { reasonMin: number; reasonMax: number };
    abilities: { approve: boolean };
    actions: {
        back: string;
        edit: string;
        delete: string | null;
        approve: string | null;
        publish: string | null;
        return: string | null;
        results: string | null;
    };
}
