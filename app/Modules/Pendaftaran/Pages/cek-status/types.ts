import type { PublicPageProps } from '@/components/public/types';

/**
 * Props of the applicant pages (overhaul stage 6). Written by hand: keep in step with
 * Modules\Pendaftaran\Controllers\CekStatus (index(), show(), edit()).
 */

export type CekStatusProps = PublicPageProps<{
    /** A number in the school's current format, for the help text. */
    example: string;
    old: { number: string; birth_date: string };
    links: { action: string; register: string | null; home: string };
}>;

/** Area keys in display order; payment and equipment arrive in stages 16 and 17. */
export type AreaKey = 'registration' | 'documents' | 'test' | 'result' | 'payment' | 'equipment';

export interface StatusArea {
    key: AreaKey;
    /** Group of the code in Status.php (applicant, documents, test, result) or `later` for a placeholder. */
    group: string;
    /** Stored code, null while the area has no data yet. */
    status: string | null;
    /** Label in the page's language. */
    label: string;
    help: string;
}

export interface ApplicantDocument {
    /** document_types.id, posted as `document_type_id` when uploading. */
    id: number;
    name: string;
    description: string | null;
    kind: 'upload' | 'paper';
    due: 'registration' | 'reregistration' | 'none';
    /** student_documents.status: belum, diunggah, diterima, ditolak, perlu_diperbaiki. */
    status: string;
    statusLabel: string;
    /** The committee's reason when it asked for a new file. */
    note: string | null;
    fileName: string | null;
    /** Date the committee received a paper document, already formatted. */
    receivedAt: string | null;
    canUpload: boolean;
    accept: string[];
    formats: string;
    maxBytes: number;
    maxLabel: string;
    template: { url: string; label: string } | null;
}

export interface TestInfo {
    schedule: { day: string; time: string; room: string; location: string | null; session: string | null } | null;
    /** The wave's "akan diinformasikan" flag (D-121), only when no schedule is shown. */
    pending: boolean;
    /** Scores, only after the school announced them ("Umumkan"); never notes or recommendations. */
    scores: PublishedScores | null;
}

export interface PublishedScores {
    components: { name: string; kind: 'score' | 'grade'; value: string }[];
    /** Sum of the numeric components, null when there is none. */
    total: string | null;
    weightedTotal: string | null;
    publishedAt: string;
}

/**
 * The admission result, only once it is announced (approved and on a visible result announcement, D-124); the
 * server never sends drafts or scheduled results.
 */
export interface AdmissionResult {
    outcome: string;
    /** Label from the school's settings. */
    outcomeLabel: string;
    /** Whether the result places the child in a class. */
    placed: boolean;
    className: string | null;
    /** The committee's note for this child. */
    note: string | null;
    /** The school's note under every result (Pengaturan → Hasil Seleksi). */
    resultNote: string | null;
    announcement: { title: string; url: string; date: string };
}

export type CardState = 'available' | 'waits' | 'cancelled';

export type CekStatusDataProps = PublicPageProps<{
    registration: {
        number: string;
        name: string;
        className: string;
        waveName: string;
        academicYear: string;
        registeredAt: string;
        registeredAtLabel: string;
        method: string;
        cancelled: boolean;
    };
    areas: StatusArea[];
    /** null until the result is announced, and when the Pengumuman module is off. */
    result: AdmissionResult | null;
    /** Empty when the Berkas module is off. */
    documents: ApplicantDocument[];
    /** null when the Tes module is off. */
    test: TestInfo | null;
    /** null when the Kartu module is off. */
    card: { state: CardState; url: string | null } | null;
    contact: { field: string; label: string; value: string }[];
    links: { edit: string | null; upload: string; signOut: string; home: string; check: string };
}>;

export type CekStatusUbahProps = PublicPageProps<{
    name: string;
    number: string;
    /** Editable FormFields keys on the public form with their mode, in form order. */
    fields: Record<string, 'required' | 'optional'>;
    values: Record<string, string>;
    links: { action: string; back: string; home: string };
}>;
