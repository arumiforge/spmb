import type { PageProps } from '@/types';
import type { RegistrationMessages } from '@modules/Pesan/Pages/registration/types';

import type { AdminChanges, AdminDocument } from '../types';

/** One label/value row of the Data tab; values come formatted from the server ('' = not filled in). */
export interface DataRow {
    label: string;
    value: string;
    /** Digits shown in a fixed-width font (NIK, NISN, phone numbers). */
    mono?: boolean;
}

export interface DataSection {
    key: string;
    title: string;
    rows: DataRow[];
    /** Shown instead of (or above) the rows, e.g. "Tidak ada wali." */
    note?: string;
}

export interface Statement {
    id: number;
    text: string;
    version: number;
    agreed: boolean;
    answeredAt: string;
}

/** A status area shown as a badge: group and code as in app/Language/id/Status.php. */
export interface AreaBadge {
    key: string;
    group: string;
    status: string;
    label: string;
}

export interface LaterArea {
    key: 'result' | 'reregistration' | 'payment' | 'equipment';
    group: string;
    status: string;
    /** Re-registration only: the workspace (stage 15), for staff with daftar-ulang.proses. */
    url?: string | null;
}

export interface TestInfo {
    status: string;
    schedule: {
        day: string;
        time: string;
        room: string;
        location: string | null;
        session: string | null;
        seat: number | null;
        /** Assignment status: pending, present, absent, finished, rescheduled. */
        attendance: string;
        attendedAt: string | null;
    } | null;
    /** No seat yet and the wave's schedule is announced later (D-121). */
    pending: boolean;
    /** The applicant's schedule page (tes.kehadiran, not for a cancelled registration), or null. */
    manageUrl: string | null;
    /** Its button text: "Beri jadwal tes" without a seat, "Ubah jadwal tes" with one. */
    manageLabel: string | null;
}

export interface HistoryEntry {
    id: number;
    area: string;
    label: string;
    from: string | null;
    to: string | null;
    reason: string | null;
    /** Staff name; null = the applicant or the system. */
    by: string | null;
    at: string;
}

export interface DuplicateMatch {
    id: number;
    number: string;
    name: string;
    reasons: string[];
    url: string;
}

export interface WhatsAppButtons {
    /** The contact number as typed. */
    phone: string;
    links: Array<{ key: string; label: string; url: string }>;
}

export type DetailProps = PageProps<{
    registration: {
        id: number;
        number: string;
        name: string;
        className: string;
        waveName: string;
        academicYear: string;
        cancelled: boolean;
        possibleDuplicate: boolean;
    };
    areas: AreaBadge[];
    sections: DataSection[];
    statements: Statement[];
    /** Null when the Berkas module is off. */
    documents: AdminDocument[] | null;
    /** Null when the Tes module is off. */
    test: TestInfo | null;
    history: HistoryEntry[];
    /** Null when the Pesan module is off or the user may not send messages (pesan.kirim). */
    messages: RegistrationMessages | null;
    later: LaterArea[];
    changes: AdminChanges;
    duplicates: DuplicateMatch[];
    /** The private link made a moment ago: shown once (only its hash is stored). */
    privateLink: { url: string; whatsapp: string | null } | null;
    whatsapp: WhatsAppButtons | null;
    links: {
        back: string;
        privateLink: string | null;
        reviewDuplicate: string | null;
        card: string | null;
    };
}>;
