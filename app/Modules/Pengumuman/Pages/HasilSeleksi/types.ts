import type { TableResult } from '@/lib/table-query';

export interface Crumb {
    label: string;
    href?: string;
}

/** Props of Hasil Seleksi and its settings: keep in step with ResultTable and PengaturanHasilController. */

export type ResultStatus = 'draft' | 'approved' | 'published';

export interface RowAnnouncement {
    id: number;
    title: string;
    /** Families can read it now. */
    visible: boolean;
}

export interface RowResult {
    outcomeId: number;
    outcome: string;
    classId: number | null;
    className: string | null;
    note: string | null;
    status: ResultStatus;
    /** Approved and not yet shown by another announcement. */
    attachable: boolean;
    announcement: RowAnnouncement | null;
}

export interface ResultRow {
    /** Registration id. */
    id: number;
    number: string;
    name: string;
    className: string;
    waveName: string;
    url: string | null;
    /** Null without the module Tes or without values; advice for staff only. */
    score: { total: string | null; weighted: string | null; recommendation: string | null; draft: boolean } | null;
    suggestion: { label: string; reason: string | null } | null;
    result: RowResult | null;
}

export interface ResultCounts {
    total: number;
    none: number;
    draft: number;
    approved: number;
    published: number;
    attachable: number;
    /** Drafts attached to an announcement families can read already. */
    draftVisible: number;
}

export interface Choice {
    value: string;
    label: string;
}

export interface OutcomeChoice {
    id: number;
    /** The code, as the filter uses it. */
    value: string;
    label: string;
    placed: boolean;
    active: boolean;
}

export interface AnnouncementChoice {
    id: number;
    title: string;
    status: string;
    visible: boolean;
    /** Written out by the server, in the school's time. */
    publishAt: string | null;
    attached: number;
}

export interface ResultOptions {
    waves: Choice[];
    classes: (Choice & { active: boolean })[];
    sessions: Choice[];
    outcomes: OutcomeChoice[];
    announcements: AnnouncementChoice[];
}

export interface ResultActions {
    decide: string;
    approve: string;
    reopen: string;
    attach: string;
    settings: string;
}

export interface HasilSeleksiProps {
    [key: string]: unknown;
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    /** Null while the school has no active year. */
    results: (TableResult<ResultRow> & { counts: ResultCounts }) | null;
    options: ResultOptions | null;
    /** The module Tes is on, so scores can be shown. */
    scores: boolean;
    limits: { note: number; reasonMin: number; reasonMax: number; bulk: number };
    abilities: { approve: boolean };
    actions: ResultActions | null;
}

export interface OutcomeRow {
    id: number;
    code: string;
    label: Record<string, string>;
    placed: boolean;
    active: boolean;
    /** Applicants with this outcome. */
    used: number;
    actions: { update: string; toggle: string; delete: string };
}

export interface PengaturanHasilProps {
    [key: string]: unknown;
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    outcomes: OutcomeRow[];
    /** The school's languages, Indonesian first. */
    locales: string[];
    note: Record<string, string>;
    /** Null while the module Tes is off; `url` is null without the permission for Alur Pendaftaran. */
    scores: { shown: boolean; url: string | null } | null;
    limits: { label: number; code: number };
    actions: { store: string; reorder: string; note: string; results: string };
}
