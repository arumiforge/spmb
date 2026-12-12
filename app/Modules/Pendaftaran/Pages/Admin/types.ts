/**
 * Props shared by the staff pages for registrations (overhaul stage 8). The detail page
 * (`Pendaftaran/Admin/Detail`) shows pieces owned by other parts of the stage:
 *
 * - `documents` comes from `Modules\Berkas\Services\AdminDocuments::forRegistration()` and is drawn by
 *   `Berkas/Pages/components/DocumentsPanel.tsx` (the Berkas queue reuses its review dialog);
 * - `changes` comes from `Modules\Pendaftaran\Services\AdminChanges::props()` and is drawn by
 *   `Pendaftaran/Pages/Admin/components/ChangeActions.tsx`.
 *
 * Keep the PHP builders and these types in step; change them only with the coordinator.
 */

export interface Option {
    value: string;
    label: string;
}

export type DocumentStatus = 'belum' | 'diunggah' | 'diterima' | 'ditolak' | 'perlu_diperbaiki';

/** One active document type of a registration, with the registration's document when there is one. */
export interface AdminDocument {
    /** Document type id as a string: stable React key and form value. */
    key: string;
    /** `student_documents.id`, or null while the registration has no row for this type. */
    id: number | null;
    type: {
        id: number;
        code: string;
        name: string;
        kind: 'upload' | 'paper';
        required: boolean;
        /** `accept` attribute for an upload input ('' for paper). */
        accept: string;
        /** e.g. "PDF, JPG atau PNG" ('' for paper). */
        formats: string;
        maxBytes: number;
        /** e.g. "5 MB". */
        maxLabel: string;
    };
    /** When this registration must hand it in (DocumentTypeModel::dueFor, D-118). */
    due: 'registration' | 'reregistration' | 'none';
    status: DocumentStatus;
    statusLabel: string;
    /** Handed in and accepted in an earlier registration of the same student: never asked again (D-118). */
    acceptedBefore: boolean;
    /** Current file of an upload, or null. */
    file: {
        name: string;
        mime: string;
        /** e.g. "1,2 MB". */
        size: string;
        /** Date and time, Indonesian. */
        uploadedAt: string;
        /** Staff name, or null when the applicant uploaded it. */
        uploadedBy: string | null;
        /** Viewer address (route berkas.lihat): opens the file inline. */
        url: string;
        isImage: boolean;
        isPdf: boolean;
    } | null;
    /** Number of stored versions (1 = only the current file). */
    versions: number;
    /** The committee's note to the applicant (rejected or needs fixing). */
    note: string | null;
    verifiedBy: string | null;
    verifiedAt: string | null;
    /** Paper receipt (D-118): date (Indonesian), officer, note. */
    receivedAt: string | null;
    receivedBy: string | null;
    receiptNote: string | null;
    /** Post addresses for what this user may do now; null = not allowed or not possible in this state. */
    links: {
        /** berkas.periksa: accept, reject or ask to fix the current upload. */
        review: string | null;
        /** berkas.terima-kertas: record the paper document as received. */
        receive: string | null;
        /** berkas.unggah-petugas: upload a file on the applicant's behalf. */
        upload: string | null;
    };
}

/** What a user may change on a registration (built by AdminChanges::props()). */
export interface AdminChanges {
    /** pendaftar.ubah (correct the data in the staff form), or null. */
    editUrl: string | null;
    /** Move to another class with a reason (D-115). */
    classChange: { action: string; current: string; options: Option[] } | null;
    /** Move to another wave of the year with a reason (D-121). */
    waveChange: { action: string; current: string; options: Option[] } | null;
    /** Registration status: registered, verified, cancelled (note required to cancel). */
    statusChange: { action: string; current: string; options: Option[] } | null;
    /** pendaftar.hapus (soft delete with a reason), or null. */
    deleteAction: string | null;
}
