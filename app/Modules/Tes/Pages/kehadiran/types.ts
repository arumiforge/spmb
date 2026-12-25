import type { Crumb } from '../jadwal';

export type AttendanceStatus = 'pending' | 'present' | 'absent' | 'rescheduled' | 'finished';

/** What staff can record; "pending" undoes ("Belum tes"). */
export type RecordStatus = 'pending' | 'present' | 'absent' | 'finished';

export interface SessionCounts {
    seated: number;
    present: number;
    absent: number;
    finished: number;
    /** Not recorded yet. */
    pending: number;
}

export interface SessionCard {
    id: number;
    label: string;
    date: string;
    /** `Rabu, 10 Maret 2027` */
    day: string;
    /** `08:00–10:00` */
    time: string;
    endsAt: string;
    room: string;
    location: string;
    wave: string | null;
    quota: number;
    active: boolean;
    state: 'ended' | 'now' | 'later';
    counts: SessionCounts;
    url: string;
}

/** One of several matches of a search or scan, sent as flash `found`. */
export interface FoundRow {
    id: number;
    number: string;
    name: string;
    note: string;
    url: string;
}

export interface Found {
    more: boolean;
    rows: FoundRow[];
}

export interface Person {
    /** Registration id. */
    id: number;
    number: string;
    name: string;
    className: string | null;
    seat: number | null;
    /** `08:05`, school time. */
    attendedAt: string | null;
}

export interface RosterRow extends Person {
    status: AttendanceStatus;
}

/** The applicant in the scan panel. */
export interface ShownPerson extends Person {
    state: 'here' | 'elsewhere' | 'unscheduled';
    /** Null unless they have a seat in this session. */
    status: AttendanceStatus | null;
    photo: string | null;
    message: string | null;
    other: { label: string; url: string } | null;
    /** Why this person cannot be seated here (by this staff member), or null. */
    obstacle: string | null;
}

export interface KehadiranProps {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    today: string;
    sessions: { today: SessionCard[]; upcoming: SessionCard[]; past: SessionCard[] };
    actions: { find: string };
    links: { morePast: string | null };
}

export interface KehadiranSesiProps {
    title: string;
    description: string;
    breadcrumbs: Crumb[];
    session: SessionCard & { full: boolean };
    roster: RosterRow[];
    shown: ShownPerson | null;
    abilities: { manage: boolean };
    /** `sheet` is null while the attendance sheet does not exist. */
    actions: { scan: string; record: string; remaining: string; move: string; sheet: string | null };
}
