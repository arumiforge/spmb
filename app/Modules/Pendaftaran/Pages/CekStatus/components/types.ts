/**
 * Props of the applicant's status page (`Pendaftaran/CekStatus/Data`, StatusPage) and corrections page
 * (`Pendaftaran/CekStatus/Ubah`, CorrectionController), D-246.
 */
import type { FieldType } from '../../components/types';

export interface StatusRegistration {
    number: string;
    name: string;
    class: string | null;
    wave: string | null;
    year: string | null;
    status: string;
    statusLabel: string;
    cancelled: boolean;
}

export interface DocumentRowProps {
    id: string;
    name: string;
    description: string | null;
    kind: string;
    status: string;
    statusLabel: string;
    /** The committee's note, only while the document was sent back. */
    note: string | null;
    again: boolean;
    canUpload: boolean;
    extensions: string[];
    maxSizeKb: number;
    formats: string | null;
    tooBig: string | null;
    uploadUrl: string | null;
}

export interface ProgressArea {
    key: 'progress';
    title: string;
    status: { value: string; label: string };
    documents: { value: string; label: string };
    verified: boolean;
    cancelled: boolean;
    message: string;
}

export interface DocumentsArea {
    key: 'documents';
    title: string;
    empty: string;
    rows: DocumentRowProps[];
}

/** The announced result of this applicant (ApplicantResult, D-124); texts already in the page's language. */
export interface StatusResult {
    code: string;
    label: string;
    placed: boolean;
    className: string | null;
    /** The committee's note for this applicant. */
    note: string | null;
    /** The school's text under every result, e.g. how to re-register. */
    nextNote: string | null;
    announcement: { title: string; url: string; publishedOn: string };
}

/** The announced test scores (ApplicantScores); values only, never staff notes. */
export interface StatusScores {
    rows: { name: string; value: string }[];
    total: string | null;
    weighted: string | null;
}

/** Both are null until the school announces them, and while the module is off. */
export interface AnnouncementsArea {
    key: 'announcements';
    title: string;
    empty: string;
    result: StatusResult | null;
    scores: StatusScores | null;
}

/** The applicant's test seat (StatusSchedule, D-062); texts already in the page's language. */
export interface ScheduleSeat {
    /** `Y-m-d`. */
    date: string | null;
    /** "Senin, 6 Juli 2027". */
    dateLabel: string | null;
    /** "08.00–10.00". */
    time: string | null;
    room: string | null;
    location: string | null;
    status: string | null;
    statusLabel: string | null;
    instructions: string | null;
}

export interface ScheduleArea {
    key: 'schedule';
    title: string;
    /** "Belum dijadwalkan": shown while there is no seat, or the school does not show schedules. */
    empty: string;
    seat: ScheduleSeat | null;
}

export interface CardArea {
    key: 'card';
    title: string;
    available: boolean;
    url: string | null;
    reason: string | null;
    download: string;
}

export type StatusArea = ProgressArea | DocumentsArea | ScheduleArea | AnnouncementsArea | CardArea;

export interface SummaryRow {
    key: string;
    label: string;
    value: string;
}

export interface StatusPageProps {
    title: string;
    locale: string;
    registration: StatusRegistration;
    areas: StatusArea[];
    summary: SummaryRow[];
    /** The new private link, shown once right after it was made. */
    newLink: string | null;
    actions: { edit: string | null; newLink: string | null; signOut: string | null };
}

export interface CorrectionField {
    key: string;
    type: FieldType;
    label: string;
    help: string | null;
    required: boolean;
    choices: Array<{ value: string; label: string }>;
    max: number | null;
    digits: number | null;
    value: string | null;
}

export interface CorrectionPageProps {
    title: string;
    number: string;
    locale: string;
    fields: CorrectionField[];
    actions: { save: string; back: string };
}

/** A line of the PendaftaranStatusData group with its built-in Indonesian text. */
export type Text = (key: string, fallback: string) => string;
