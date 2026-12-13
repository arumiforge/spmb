import type { PageProps } from '@/types';

/** Attendance of one participant (test_assignments.status). */
export type AttendanceStatus = 'pending' | 'rescheduled' | 'present' | 'absent' | 'finished';

/** Statuses staff record; "pending" is the undo (back to "Belum tes"). */
export type RecordStatus = 'present' | 'absent' | 'finished' | 'pending';

export interface SessionCounts {
    seated: number;
    present: number;
    absent: number;
    finished: number;
    pending: number;
}

/** A session as Kehadiran::card() sends it. */
export interface SessionCard {
    id: number;
    label: string;
    date: string;
    day: string;
    time: string;
    room: string;
    location: string;
    wave: string | null;
    quota: number;
    active: boolean;
    state: 'later' | 'now' | 'ended';
    counts: SessionCounts;
    url: string;
}

export interface SessionDay {
    date: string;
    day: string;
    sessions: SessionCard[];
}

/** A search result of "Cari peserta" with several matches (flash `found`). */
export interface FoundParticipant {
    id: number;
    number: string;
    name: string;
    session: string;
    url: string;
}

export type KehadiranProps = PageProps<{
    today: { date: string; day: string };
    sessions: { today: SessionCard[]; upcoming: SessionDay[]; past: SessionDay[] };
    links: { find: string };
}>;

export interface RosterRow {
    /** Registration id. */
    id: number;
    seat: number | null;
    number: string;
    name: string;
    className: string;
    status: AttendanceStatus;
    attendedAt: string | null;
}

/** The applicant in the scan panel (after a scan or a search). */
export interface ScanResult {
    state: 'here' | 'elsewhere' | 'unscheduled';
    applicant: {
        id: number;
        number: string;
        name: string;
        gender: string;
        className: string;
        seat: number | null;
        status: AttendanceStatus | null;
        attendedAt: string | null;
        /** Card photo for the face check (tes.kehadiran.foto), null without one. */
        photo: string | null;
    };
    message: string | null;
    other: { label: string; url: string } | null;
}

export interface SessionLinks {
    scan: string;
    record: string;
    remaining: string;
    move: string;
    sheet: string;
    back: string;
}

export type KehadiranSesiProps = PageProps<{
    session: SessionCard & { endsAt: string; full: boolean };
    counts: SessionCounts;
    roster: RosterRow[];
    scan: ScanResult | null;
    links: SessionLinks;
}>;
