import type { Crumb } from '../jadwal';

/** Props of the Persetujuan Nilai pages: keep in step with PersetujuanNilaiController and PersetujuanNilaiSesiPresenter. */

export type ScoreStatus = 'draft' | 'approved' | 'published';

export interface ApprovalSession {
    id: number;
    day: string;
    time: string;
    label: string;
    room: string;
    /** Applicants who came, and values per status (active components only). */
    counts: Record<ScoreStatus, number> & { came: number };
    url: string;
}

export interface NilaiPersetujuanProps {
    [key: string]: unknown;
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    sessions: ApprovalSession[];
    filter: 'draf' | null;
    /** Sessions in all, and those with drafts waiting. */
    totals: { all: number; drafts: number };
    hasComponents: boolean;
    links: { all: string; drafts: string; components: string | null };
}

export interface ScoreComponent {
    id: number;
    name: string;
    /** For people ("2,5"); null when the component has no weight. */
    weight: string | null;
}

/** One value; a component without a value has none. */
export interface ScoreValue {
    /** Result id. */
    id: number;
    component: number;
    value: string;
    status: ScoreStatus;
}

export interface ScoreRow {
    /** Registration id. */
    id: number;
    number: string;
    name: string;
    className: string | null;
    seat: number | null;
    attendance: string;
    values: ScoreValue[];
    total: string | null;
    weighted: string | null;
    entryNote: string | null;
    /** The committee's own note. */
    recommendation: string | null;
}

export interface NilaiPersetujuanSesiProps {
    [key: string]: unknown;
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    components: ScoreComponent[];
    rows: ScoreRow[];
    /** Whether the school shows announced values to parents next to the selection result (D-273). */
    parentsSeeScores: boolean;
    limits: { reasonMin: number; textMax: number };
    abilities: { enter: boolean };
    actions: { approve: string; publish: string; reopen: string; note: string; entry: string };
}
