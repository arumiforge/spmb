import type { StatusTone } from '@/components/spmb';
import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

/**
 * Props of the Persetujuan Nilai pages (overhaul stage 12). Written by hand: keep in step with
 * Modules\Tes\Controllers\NilaiPersetujuan and NilaiPersetujuanSesi.
 */

export type ScoreStatus = 'draft' | 'approved' | 'published';

/** Badge tones of Status.score (the shared status map has no `score` group). */
export const scoreTones: Record<ScoreStatus, StatusTone> = {
    draft: 'warning',
    approved: 'info',
    published: 'success',
};

export interface ScoreCounts {
    draft: number;
    approved: number;
    published: number;
}

export interface ApprovalSessionRow {
    id: number;
    date: string;
    day: string;
    time: string;
    label: string;
    room: string;
    /** Seated children (not cancelled, not deleted). */
    seated: number;
    /** Seated children with a value for every active component. */
    complete: number;
    /** Results of active components per status. */
    counts: ScoreCounts;
    url: string;
}

export type NilaiPersetujuanProps = PageProps<{
    sessions: TableResult<ApprovalSessionRow>;
    /** Active components of the current year; 0 shows a notice. */
    componentCount: number;
    options: {
        dates: Array<{ value: string; label: string }>;
        rooms: Array<{ value: string; label: string }>;
    };
    links: { components: string | null };
}>;

export interface ScoreComponent {
    id: number;
    name: string;
    kind: 'score' | 'grade';
    /** Weight in the final score, already formatted; null = not weighted. */
    weight: string | null;
}

export interface ScoreCell {
    componentId: number;
    resultId: number | null;
    /** Score (formatted id-ID) or grade; null when not filled in. */
    value: string | null;
    status: ScoreStatus | null;
    /** Note of the staff who entered the value (staff only). */
    note: string | null;
}

export interface ScoreRow {
    /** registrations.id */
    id: number;
    seat: number | null;
    number: string;
    name: string;
    className: string;
    /** test_assignments.status (Status.test). */
    attendance: string;
    cells: ScoreCell[];
    /** Every active component has a value. */
    complete: boolean;
    /** Summary status worked out from the results. */
    status: ScoreStatus;
    total: string | null;
    weightedTotal: string | null;
    /** Committee note (never shown to applicants). */
    recommendation: string | null;
    /** Complete with at least one draft: "Setujui" may take it. */
    canApprove: boolean;
    /** Every component approved or published, at least one approved: "Umumkan" may take it. */
    canPublish: boolean;
}

export interface SessionScoreCounts extends ScoreCounts {
    seated: number;
    complete: number;
    /** Rows "Setujui" would take. */
    toApprove: number;
    /** Rows "Umumkan" would take. */
    toPublish: number;
}

export type NilaiPersetujuanSesiProps = PageProps<{
    session: { id: number; label: string; day: string; time: string; room: string };
    components: ScoreComponent[];
    rows: ScoreRow[];
    counts: SessionScoreCounts;
    links: {
        approve: string;
        publish: string;
        reopen: string;
        note: string;
        back: string;
        /** The entry roster of this session (users with nilai.input), else null. */
        entry: string | null;
    };
}>;
