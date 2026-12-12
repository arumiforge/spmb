import type { TableResult } from '@/lib/table-query';
import type { PageProps } from '@/types';

/** A choice of a select filter or field. */
export interface Option {
    value: string;
    label: string;
}

/** One session row of the allocation preview (Scheduler::allocate(…, dryRun: true)). */
export interface PreviewSession {
    id: number;
    /** "Sabtu, 12 Juni 2027 · 07.30–09.30 WIB · Ruang 1". */
    label: string;
    sessionLabel: string | null;
    count: number;
    /** First and last registration number placed in this session. */
    first: string;
    last: string;
}

export interface Preview {
    placed: number;
    unplaced: number;
    eligible: number;
    sessions: PreviewSession[];
    unplacedNumbers: string[];
    /** The options the preview was made with; the run posts exactly these. */
    wave: string;
    from: string;
    /** "Semua gelombang · Mulai tanggal 1 Juni 2027". */
    summary: string;
}

export type PenjadwalanProps = PageProps<{
    waves: Option[];
    options: { wave: string; from: string; dateError: string | null };
    summary: { waiting: number; freeSeats: number; openSessions: number; fromLabel: string };
    perWave: Array<{ label: string; count: number }>;
    eligibleNote: string;
    preview: Preview | null;
    links: { run: string; sessions: string; participants: string };
}>;

/** A row of Peserta Tes: an applicant with their seat, or without one (filter "Belum dapat jadwal"). */
export interface ParticipantRow {
    id: number;
    number: string;
    name: string;
    className: string;
    waveName: string;
    seat: {
        day: string;
        time: string;
        sessionLabel: string | null;
        room: string;
        number: number | null;
        /** Assignment status: pending, present, absent, finished, rescheduled. */
        attendance: string;
    } | null;
    links: { detail: string | null; schedule: string };
}

export type PesertaProps = PageProps<{
    participants: TableResult<ParticipantRow>;
    filters: { sessions: Option[]; dates: Option[]; waves: Option[]; classes: Option[] };
    links: { allocation: string | null; log: string };
}>;

/** One row of test_schedule_changes for the change log and the applicant's history. */
export interface ChangeRow {
    id: number;
    /** "3 Juni 2027, 08.15 WIB", and the same in two parts for the table. */
    at: string;
    day: string;
    time: string;
    /** allocated, assigned, moved, removed. */
    kind: string;
    kindLabel: string;
    applicant: { id: number; number: string; name: string; url: string | null; schedule: string };
    from: string | null;
    to: string | null;
    reason: string | null;
    by: string;
}

export type RiwayatJadwalProps = PageProps<{
    changes: TableResult<ChangeRow>;
    range: { dari: string; sampai: string };
    kinds: Option[];
}>;

/** A session the applicant can be given or moved to (Scheduler::choicesFor). */
export interface SessionChoice {
    value: string;
    label: string;
    sessionLabel: string | null;
    free: number;
    quota: number;
    /** Test date before today (offered for a move to staff with tes.atur only). */
    past: boolean;
}

export interface CurrentSeat {
    label: string;
    day: string;
    time: string;
    sessionLabel: string | null;
    room: string;
    location: string | null;
    number: number | null;
    attendance: string;
    attendedAt: string | null;
    past: boolean;
}

export type JadwalPendaftarProps = PageProps<{
    registration: {
        id: number;
        number: string;
        name: string;
        className: string;
        waveName: string;
        cancelled: boolean;
    };
    seat: CurrentSeat | null;
    choices: SessionChoice[];
    canOverQuota: boolean;
    minReason: number;
    maxReason: number;
    notice: string | null;
    actions: { assign: string | null; move: string | null; remove: string | null };
    removeNote: string | null;
    history: ChangeRow[];
    links: { detail: string | null; participants: string; log: string; sessions: string | null };
}>;
