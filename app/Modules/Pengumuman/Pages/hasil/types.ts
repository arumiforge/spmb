import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

/**
 * Props of Hasil Seleksi (overhaul stage 13). Written by hand: keep in step with
 * Modules\Pengumuman\Controllers\HasilSeleksi.
 */

export type AdmissionStatus = 'draft' | 'approved' | 'published';

export interface RowResult {
    id: number;
    outcome: string;
    outcomeLabel: string;
    placedClassId: number | null;
    placedClass: string | null;
    note: string | null;
    status: AdmissionStatus;
    /** The result announcement it is attached to (not deleted), or null. */
    announcement: { id: number; title: string; visible: boolean } | null;
}

export interface ResultRow {
    /** registrations.id, posted as `registration_ids[]`. */
    id: number;
    number: string;
    name: string;
    classTypeId: number;
    className: string;
    waveName: string;
    /** "Sesi 1 · Sabtu, 12 Juni 2027 · Ruang 1"; null without a seat or without Tes. */
    session: string | null;
    score: { total: string | null; weightedTotal: string | null; status: string } | null;
    result: RowResult | null;
    /** The registration's detail page. */
    url: string;
}

/** Counts of every row that matches the current filter and search (not only this page). */
export interface ResultCounts {
    total: number;
    none: number;
    draft: number;
    approved: number;
    published: number;
    /** Approved and not on a visible announcement: what "Masukkan ke pengumuman" would take. */
    attachable: number;
    /** Drafts still attached to a visible announcement: shown at once when approved. */
    draftOnVisible: number;
}

export interface Option {
    value: string;
    label: string;
}

export interface AnnouncementOption {
    id: number;
    title: string;
    status: 'draft' | 'approved' | 'published';
    /** Formatted publish time, or null when not set. */
    publishAt: string | null;
    visible: boolean;
    attached: number;
}

export type HasilSeleksiProps = PageProps<{
    results: TableResult<ResultRow> & { counts: ResultCounts };
    year: { code: string } | null;
    options: {
        waves: Option[];
        classes: Array<Option & { active: boolean }>;
        sessions: Option[];
        outcomes: Array<Option & { placed: boolean }>;
    };
    /** Result announcements of the year; empty for users who may not approve. */
    announcements: AnnouncementOption[];
    show: { scores: boolean };
    /** What the user may do here (not the shared `can` permission list). */
    access: { decide: boolean; approve: boolean };
    limits: { note: number; reasonMin: number; reasonMax: number };
    links: {
        decide: string;
        approve: string | null;
        reopen: string | null;
        attach: string | null;
        announcements: string | null;
        settings: string | null;
    };
}>;

/** The rows an action works on: the picked rows, or every row of the current filter. */
export type Scope = { kind: 'selected'; rows: ResultRow[] } | { kind: 'filter'; counts: ResultCounts };
