/** Props and rows of the score pages. Keep in step with Modules\Tes\Controllers\{NilaiKomponen,Nilai,NilaiSesi}. */
import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

export type ComponentKind = 'score' | 'grade';
export type ScoreStatus = 'draft' | 'approved' | 'published';

export interface Option {
    value: string;
    label: string;
}

/** One component on Pengaturan → Komponen Nilai. Numbers as plain text ("87.5"), '' when empty. */
export interface ComponentRow {
    id: number;
    code: string;
    name: string;
    kind: ComponentKind;
    min: string;
    max: string;
    weight: string;
    options: string[];
    active: boolean;
    /** Results already entered; above 0 the kind, range and options are fixed and delete is gone. */
    results: number;
    links: { update: string; toggle: string; delete: string | null };
}

export interface ComponentLimits {
    codeMax: number;
    nameMax: number;
    valueMin: number;
    valueMax: number;
    weightMax: number;
    optionsMin: number;
    optionsMax: number;
    optionLength: number;
}

export type NilaiKomponenProps = PageProps<{
    year: { id: number; code: string; current: boolean };
    years: Option[];
    components: ComponentRow[];
    limits: ComponentLimits;
    links: { index: string; create: string; order: string };
}>;

/** One session on Isi Nilai. */
export interface ScoreSessionRow {
    id: number;
    date: string;
    day: string;
    today: boolean;
    time: string;
    label: string;
    room: string;
    seated: number;
    /** Present or finished. */
    present: number;
    /** Participants with every active component filled in. */
    complete: number;
    statuses: Record<ScoreStatus, number>;
    url: string;
}

export type NilaiProps = PageProps<{
    sessions: TableResult<ScoreSessionRow>;
    hasAny: boolean;
    hasComponents: boolean;
    components: number;
    options: { dates: Option[]; rooms: Option[] };
    links: { components: string | null };
}>;

/** A column of the score sheet. */
export interface SheetComponent {
    id: number;
    code: string;
    name: string;
    kind: ComponentKind;
    min: string;
    max: string;
    options: string[];
}

export interface SheetCell {
    resultId: number | null;
    /** Stored value as text ('' = empty). */
    value: string;
    status: ScoreStatus | null;
    version: number;
}

export type Attendance = 'pending' | 'rescheduled' | 'present' | 'absent' | 'finished';

export interface SheetRow {
    /** Registration id. */
    id: number;
    seat: number | null;
    number: string;
    name: string;
    attendance: Attendance;
    canEnter: boolean;
    note: string;
    /** A result is approved or published: the note cannot change here. */
    noteLocked: boolean;
    complete: boolean;
    /** Keyed by component id. */
    cells: Record<string, SheetCell>;
}

export type NilaiSesiProps = PageProps<{
    session: { id: number; label: string; day: string; time: string; room: string; editable: boolean };
    components: SheetComponent[];
    rows: SheetRow[];
    counts: { seated: number; eligible: number; complete: number };
    limits: { noteMax: number };
    links: { save: string; back: string; history: string; components: string | null };
}>;

/** One version from GET riwayat/<result id>. */
export interface HistoryVersion {
    version: number;
    value: string | null;
    status: ScoreStatus;
    note: string;
    reason: string;
    by: string;
    at: string;
}
