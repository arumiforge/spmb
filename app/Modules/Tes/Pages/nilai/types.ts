import type { Crumb } from '../jadwal';
import type { SessionCard } from '../kehadiran/types';

/** Props of "Komponen Nilai" (KomponenNilaiPresenter) and "Isi Nilai" (IsiNilaiController, IsiNilaiSesiPresenter). */
export type ComponentKind = 'score' | 'grade';
export type ScoreStatus = 'draft' | 'approved' | 'published';

interface PageHead {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
}

/** One component in the settings list; numbers as staff read them ("87,5"), empty when not set. */
export interface ComponentRow {
    id: number;
    name: string;
    code: string;
    kind: ComponentKind;
    min: string;
    max: string;
    weight: string;
    options: string[];
    active: boolean;
    /** Values exist: kind, range and choices are fixed and it cannot be deleted. */
    used: boolean;
    actions: { update: string; toggle: string; destroy: string };
}

export interface ComponentLimits {
    name: number;
    code: number;
    option: number;
    optionsMin: number;
    optionsMax: number;
}

export interface NilaiKomponenProps extends PageHead {
    /** Null while the school has no academic year. */
    year: { id: number; name: string } | null;
    years: { id: number; name: string; current: boolean; url: string }[];
    components: ComponentRow[];
    limits: ComponentLimits;
    actions: { store: string; reorder: string };
}

/** A session with how many applicants who came have every active component filled in. */
export interface ScoreSessionCard extends SessionCard {
    complete: number;
}

export interface NilaiProps extends PageHead {
    today: string;
    sessions: { today: ScoreSessionCard[]; past: ScoreSessionCard[]; upcoming: ScoreSessionCard[] };
    hasComponents: boolean;
    abilities: { components: boolean };
    links: { components: string | null; morePast: string | null };
}

/** A column of the score sheet. */
export interface SheetComponent {
    id: number;
    name: string;
    kind: ComponentKind;
    min: string;
    max: string;
    options: string[];
}

export interface SheetCell {
    /** The stored value as staff read it, empty when there is none. */
    value: string;
    /** Null before the first save. */
    status: ScoreStatus | null;
    /** Where the versions come from, null before the first save. */
    history: string | null;
}

export interface SheetRow {
    /** Registration id. */
    id: number;
    seat: number | null;
    number: string;
    name: string;
    attendance: 'pending' | 'rescheduled' | 'present' | 'absent' | 'finished';
    /** Recorded present or finished. */
    canEnter: boolean;
    note: string;
    /** One of the values is approved or published. */
    noteLocked: boolean;
    complete: boolean;
    /** By component id. */
    cells: Record<string, SheetCell>;
}

export interface NilaiSesiProps extends PageHead {
    /** Name of the session's year when it is not the current one. */
    otherYear: string | null;
    components: SheetComponent[];
    rows: SheetRow[];
    counts: { seated: number; eligible: number; complete: number };
    limits: { note: number };
    actions: { save: string };
    links: { back: string };
}

export interface HistoryVersion {
    version: number;
    value: string | null;
    status: ScoreStatus;
    note: string | null;
    reason: string | null;
    by: string | null;
    at: string;
}
